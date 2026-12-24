<?php

namespace App\Services\Compliance\AccessReviews;

use App\Models\AccessReviewScope;
use App\Models\ClientModule;
use App\Models\ClientUser;
use App\Services\Compliance\ComplianceAccess;
use App\Services\Compliance\Registers\RegisterGuard;
use App\Services\Compliance\Tasks\TaskCalendar;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AccessScopeWorkflow
{
    public function __construct(private RegisterGuard $guard, private TaskCalendar $calendar) {}

    private function profile(ClientModule $module, array $input): array
    {
        $rules = ['resource_name' => ['required', 'string', 'max:255'], 'owner_user_id' => ['required', 'integer'], 'authority_user_id' => ['required', 'integer']];
        foreach (['review_scope', 'access_types', 'population_source', 'review_method', 'review_basis', 'authority_role', 'authority_basis'] as $field) {
            $rules[$field] = ['required', 'string', 'max:5000'];
        }
        $rules += ['first_review_due' => ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:9998-12-31'], 'cadence' => ['required', 'in:once,days,weeks,months,years'], 'interval' => ['required', 'integer', 'min:1', 'max:365'], 'timezone' => ['required', Rule::in(\DateTimeZone::listIdentifiers())], 'remind_days_before' => ['required', 'integer', 'min:0', 'max:90']];
        $data = Validator::make($input, $rules)->validate();
        if ($data['cadence'] === 'once' && (int) $data['interval'] !== 1) {
            throw ValidationException::withMessages(['interval' => 'Use interval 1 for a one-time review.']);
        }
        $owner = $this->guard->user($module, (int) $data['owner_user_id']);
        $data['owner_user_id'] = $owner->id;
        $data['owner_name'] = $owner->name;
        $authority = $this->authority($module, (int) $data['authority_user_id']);
        $data['authority_user_id'] = $authority->id;
        $data['authority_name'] = $authority->name;
        $data['interval'] = (int) $data['interval'];
        $data['remind_days_before'] = (int) $data['remind_days_before'];
        $this->calendar->cutoff($data['first_review_due'], $data['timezone']);

        return $data;
    }

    public function authority(ClientModule $module, int $id): ClientUser
    {
        $user = $module->client->clientUsers()->whereKey($id)->where('is_active', true)->first();
        if (! $user || ! app(ComplianceAccess::class)->canApprove($module, $user)) {
            throw ValidationException::withMessages(['authority_user_id' => 'Select an active client approver with a recorded business mandate for this scope.']);
        }

        return $user;
    }

    public function create(ClientModule $module, ClientUser $actor, array $input): AccessReviewScope
    {
        return DB::transaction(function () use ($module, $actor, $input) {
            [$module, $actor] = $this->guard->lock($module, $actor);
            $meta = Validator::make($input, ['request_key' => ['required', 'uuid'], 'reason' => ['required', 'string', 'max:2000']])->validate();
            $data = $this->profile($module, $input);
            $hash = $this->guard->hash($data);
            $existing = AccessReviewScope::where('client_module_id', $module->id)->where('request_key', $meta['request_key'])->first();
            if ($existing) {
                abort_unless(hash_equals($existing->request_hash, $hash), 409, 'Creation key already used for different scope facts.');

                return $existing;
            }
            $scope = AccessReviewScope::create(['client_id' => $module->client_id, 'client_module_id' => $module->id, 'title' => $data['resource_name'], 'request_key' => $meta['request_key'], 'request_hash' => $hash])->fresh();
            $this->revision($module, $actor, $scope, $data, $meta['reason']);
            $this->guard->event($module, $actor, 'scope', $scope->id, 'created', $meta['reason'], ['after' => $scope->fresh()->toArray()]);

            return $scope->fresh();
        });
    }

    private function revision(ClientModule $module, ClientUser $actor, AccessReviewScope $scope, array $data, string $reason): void
    {
        $data['sources'] = $this->guard->sources($module);
        $revision = $scope->revisions()->create(['client_id' => $module->client_id, 'client_module_id' => $module->id, 'number' => $scope->revisions()->max('number') + 1, 'data' => $data, 'content_hash' => $this->guard->hash($data), 'reason' => $reason, 'created_by' => $actor->id, 'created_by_name' => $actor->name]);
        $scope->fill(['title' => $data['resource_name'], 'status' => 'draft', 'latest_revision_id' => $revision->id])->save();
    }

    public function action(ClientModule $module, ClientUser $actor, AccessReviewScope $scope, string $action, array $input): void
    {
        DB::transaction(function () use ($module, $actor, $scope, $action, $input) {
            [$module, $actor] = $this->guard->lock($module, $actor, in_array($action, ['approve', 'return', 'retire'], true) ? 'approve' : 'edit');
            $scope = AccessReviewScope::whereKey($scope->id)->where('client_id', $module->client_id)->where('client_module_id', $module->id)->lockForUpdate()->firstOrFail();
            $meta = Validator::make($input, ['version' => ['required', 'integer'], 'revision_id' => ['required', 'integer'], 'content_hash' => ['required', 'string', 'size:64'], 'confirm' => ['accepted'], 'reason' => ['required', 'string', 'max:2000']])->validate();
            $revision = $scope->latestRevision;
            abort_unless($scope->version === (int) $meta['version'] && $scope->latest_revision_id === (int) $meta['revision_id'] && hash_equals($revision->content_hash, $meta['content_hash']), 409, 'Access scope profile changed. Reload the exact revision.');
            abort_if($scope->lifecycle === 'retired', 409, 'Retired scope records retain history and cannot publish new profile changes.');
            $before = $scope->toArray();
            if ($action === 'save') {
                abort_if($scope->status === 'in_review', 409, 'Return the submitted profile before editing.');
                $this->revision($module, $actor, $scope, $this->profile($module, $input), $meta['reason']);
            } elseif ($action === 'submit' || $action === 'approve') {
                abort_unless($scope->status === ($action === 'submit' ? 'draft' : 'in_review'), 409);
                abort_unless($revision->data['sources'] === $this->guard->sources($module) && hash_equals($revision->content_hash, $this->guard->hash($revision->data)), 409, 'Company/scope or saved profile changed. Save a new draft against current sources and review it.');
                $this->guard->user($module, $revision->data['owner_user_id']);
                $this->authority($module, $revision->data['authority_user_id']);
                $scope->status = $action === 'submit' ? 'in_review' : 'approved';
                if ($action === 'approve') {
                    $revision->fill(['approved_by' => $actor->id, 'approved_by_name' => $actor->name, 'approved_at' => now()])->save();
                    $scope->approved_revision_id = $revision->id;
                }
            } elseif ($action === 'return') {
                abort_unless($scope->status === 'in_review', 409);
                $scope->status = 'draft';
            } elseif (in_array($action, ['pause', 'resume', 'retire'], true)) {
                abort_unless($scope->approved_revision_id && in_array($scope->lifecycle, $action === 'resume' ? ['paused'] : ['active', 'paused'], true), 409);
                $scope->lifecycle = match ($action) {
                    'pause' => 'paused', 'resume' => 'active', 'retire' => 'retired'
                };
            } else {
                abort(404);
            }
            $scope->version++;
            $scope->save();
            if ($action === 'approve' || $action === 'resume') {
                app(AccessReviewRunner::class)->reconcile($module, $scope, $actor);
                app(AccessReviewRunner::class)->materialise($module, $scope->fresh());
            }
            $this->guard->event($module, $actor, 'scope', $scope->id, $action, $meta['reason'], ['before' => $before, 'after' => $scope->fresh()->toArray(), 'revision' => $scope->fresh()->latestRevision->toArray()]);
        });
    }
}
