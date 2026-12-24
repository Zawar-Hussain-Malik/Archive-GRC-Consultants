<?php

namespace App\Services\Compliance\Suppliers;

use App\Models\ClientModule;
use App\Models\ClientUser;
use App\Models\SupplierRecord;
use App\Services\Compliance\Registers\RegisterGuard;
use App\Services\Compliance\Tasks\TaskCalendar;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SupplierWorkflow
{
    public function __construct(private RegisterGuard $guard, private TaskCalendar $calendar) {}

    private function profile(ClientModule $module, array $input): array
    {
        $rules = ['supplier_name' => ['required', 'string', 'max:255'], 'owner_user_id' => ['required', 'integer'], 'criticality' => ['required', 'in:low,moderate,high,critical']];
        foreach (['service', 'information_access', 'dependencies', 'criticality_basis', 'contract_reference', 'requirements', 'review_method', 'review_basis'] as $field) {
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
        $data['interval'] = (int) $data['interval'];
        $data['remind_days_before'] = (int) $data['remind_days_before'];
        $this->calendar->cutoff($data['first_review_due'], $data['timezone']);

        return $data;
    }

    public function create(ClientModule $module, ClientUser $actor, array $input): SupplierRecord
    {
        return DB::transaction(function () use ($module, $actor, $input) {
            [$module, $actor] = $this->guard->lock($module, $actor);
            $meta = Validator::make($input, ['request_key' => ['required', 'uuid'], 'reason' => ['required', 'string', 'max:2000']])->validate();
            $data = $this->profile($module, $input);
            $hash = $this->guard->hash($data);
            $existing = SupplierRecord::where('client_module_id', $module->id)->where('request_key', $meta['request_key'])->first();
            if ($existing) {
                abort_unless(hash_equals($existing->request_hash, $hash), 409, 'Creation key already used for different supplier facts.');

                return $existing;
            }
            $supplier = SupplierRecord::create(['client_id' => $module->client_id, 'client_module_id' => $module->id, 'title' => $data['supplier_name'], 'request_key' => $meta['request_key'], 'request_hash' => $hash])->fresh();
            $this->revision($module, $actor, $supplier, $data, $meta['reason']);
            $this->guard->event($module, $actor, 'supplier', $supplier->id, 'created', $meta['reason'], ['after' => $supplier->fresh()->toArray()]);

            return $supplier->fresh();
        });
    }

    private function revision(ClientModule $module, ClientUser $actor, SupplierRecord $supplier, array $data, string $reason): void
    {
        $data['sources'] = $this->guard->sources($module);
        $revision = $supplier->revisions()->create(['client_id' => $module->client_id, 'client_module_id' => $module->id, 'number' => $supplier->revisions()->max('number') + 1, 'data' => $data, 'content_hash' => $this->guard->hash($data), 'reason' => $reason, 'created_by' => $actor->id, 'created_by_name' => $actor->name]);
        $supplier->fill(['title' => $data['supplier_name'], 'status' => 'draft', 'latest_revision_id' => $revision->id])->save();
    }

    public function action(ClientModule $module, ClientUser $actor, SupplierRecord $supplier, string $action, array $input): void
    {
        DB::transaction(function () use ($module, $actor, $supplier, $action, $input) {
            [$module, $actor] = $this->guard->lock($module, $actor, in_array($action, ['approve', 'return', 'retire'], true) ? 'approve' : 'edit');
            $supplier = SupplierRecord::whereKey($supplier->id)->where('client_id', $module->client_id)->where('client_module_id', $module->id)->lockForUpdate()->firstOrFail();
            $meta = Validator::make($input, ['version' => ['required', 'integer'], 'revision_id' => ['required', 'integer'], 'content_hash' => ['required', 'string', 'size:64'], 'confirm' => ['accepted'], 'reason' => ['required', 'string', 'max:2000']])->validate();
            $revision = $supplier->latestRevision;
            abort_unless($supplier->version === (int) $meta['version'] && $supplier->latest_revision_id === (int) $meta['revision_id'] && hash_equals($revision->content_hash, $meta['content_hash']), 409, 'Supplier profile changed. Reload the exact revision.');
            abort_if($supplier->lifecycle === 'retired', 409, 'Retired supplier records retain history and cannot publish new profile changes.');
            $before = $supplier->toArray();
            if ($action === 'save') {
                abort_if($supplier->status === 'in_review', 409, 'Return the submitted profile before editing.');
                $this->revision($module, $actor, $supplier, $this->profile($module, $input), $meta['reason']);
            } elseif ($action === 'submit' || $action === 'approve') {
                abort_unless($supplier->status === ($action === 'submit' ? 'draft' : 'in_review'), 409);
                abort_unless($revision->data['sources'] === $this->guard->sources($module) && hash_equals($revision->content_hash, $this->guard->hash($revision->data)), 409, 'Company/scope or saved profile changed. Save a new draft against current sources and review it.');
                $this->guard->user($module, $revision->data['owner_user_id']);
                $supplier->status = $action === 'submit' ? 'in_review' : 'approved';
                if ($action === 'approve') {
                    $revision->fill(['approved_by' => $actor->id, 'approved_by_name' => $actor->name, 'approved_at' => now()])->save();
                    $supplier->approved_revision_id = $revision->id;
                }
            } elseif ($action === 'return') {
                abort_unless($supplier->status === 'in_review', 409);
                $supplier->status = 'draft';
            } elseif (in_array($action, ['pause', 'resume', 'retire'], true)) {
                abort_unless($supplier->approved_revision_id && in_array($supplier->lifecycle, $action === 'resume' ? ['paused'] : ['active', 'paused'], true), 409);
                $supplier->lifecycle = match ($action) {
                    'pause' => 'paused', 'resume' => 'active', 'retire' => 'retired'
                };
            } else {
                abort(404);
            }
            $supplier->version++;
            $supplier->save();
            if ($action === 'approve' || $action === 'resume') {
                app(SupplierRunner::class)->reconcile($module, $supplier, $actor);
                app(SupplierRunner::class)->materialise($module, $supplier->fresh());
            }
            $this->guard->event($module, $actor, 'supplier', $supplier->id, $action, $meta['reason'], ['before' => $before, 'after' => $supplier->fresh()->toArray(), 'revision' => $supplier->fresh()->latestRevision->toArray()]);
        });
    }
}
