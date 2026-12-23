<?php

namespace App\Services\Compliance\Audits;

use App\Models\ClientModule;
use App\Models\ClientUser;
use App\Models\ComplianceAuditRun;
use App\Models\ComplianceFinding;
use App\Services\Compliance\ComplianceAccess;
use App\Services\Compliance\Registers\RegisterGuard;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class FindingWorkflow
{
    public function __construct(private RegisterGuard $guard, private AuditWorkflow $audits) {}

    public function create(ClientModule $module, ClientUser $actor, array $input): ComplianceFinding
    {
        return DB::transaction(function () use ($module, $actor, $input) {
            [$module, $actor] = $this->guard->lock($module, $actor, empty($input['audit_id']) ? 'edit' : 'decision');
            $data = Validator::make($input, [
                'request_key' => ['required', 'uuid'], 'audit_id' => ['nullable', 'integer', 'min:1'],
                'title' => ['required', 'string', 'max:255'], 'requirement' => ['required', 'string', 'max:5000'],
                'observation' => ['required', 'string', 'max:10000'], 'evidence_reference' => ['required', 'string', 'max:5000'],
                'source_reference' => ['required', 'string', 'max:5000'], 'severity' => ['required', 'in:major,minor,observation,improvement'],
                'owner_user_id' => ['required', 'integer'], 'due_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:9998-12-31'],
                'reason' => ['required', 'string', 'max:2000'],
            ])->validate();
            $owner = $this->guard->user($module, (int) $data['owner_user_id']);
            $values = Arr::except($data, ['request_key', 'reason']);
            $values['owner_user_id'] = $owner->id;
            $values['audit_id'] = empty($data['audit_id']) ? null : (int) $data['audit_id'];
            $hash = $this->guard->hash($values);
            $existing = ComplianceFinding::where('client_module_id', $module->id)->where('request_key', $data['request_key'])->first();
            if ($existing) {
                abort_unless(hash_equals($existing->request_hash, $hash), 409, 'Request key already used for a different finding.');

                return $existing;
            }
            $audit = $values['audit_id'] ? ComplianceAuditRun::whereKey($values['audit_id'])->where('client_module_id', $module->id)->where('client_id', $module->client_id)->lockForUpdate()->firstOrFail() : null;
            if ($audit) {
                abort_unless(app(ComplianceAccess::class)->canEdit($module, $actor) || $audit->auditor_user_id === $actor->id, 403);
                abort_unless($audit->status === 'planned', 409, 'Return the audit report before changing its finding set.');
            }
            $this->guard->sources($module);
            $finding = ComplianceFinding::create([...$values, 'client_id' => $module->client_id, 'client_module_id' => $module->id, 'owner_name' => $owner->name, 'request_key' => $data['request_key'], 'request_hash' => $hash]);
            if ($audit) {
                $audit->version++;
                $audit->save();
            }
            $this->guard->event($module, $actor, 'corrective_action', $finding->id, 'recorded', $data['reason'], ['after' => $finding->toArray()]);

            return $finding;
        });
    }

    public function action(ClientModule $module, ClientUser $actor, ComplianceFinding $finding, string $action, array $input): void
    {
        DB::transaction(function () use ($module, $actor, $finding, $action, $input) {
            $mode = in_array($action, ['effective', 'ineffective', 'reopen'], true) ? 'approve' : (in_array($action, ['submit', 'correct'], true) ? 'decision' : 'edit');
            [$module, $actor] = $this->guard->lock($module, $actor, $mode);
            $finding = ComplianceFinding::whereKey($finding->id)->where('client_module_id', $module->id)->where('client_id', $module->client_id)->lockForUpdate()->firstOrFail();
            $data = $this->audits->exact($finding, $input);
            $before = $finding->toArray();
            if ($action === 'correct') {
                abort_unless($finding->status === 'open' && ! $finding->submission, 409, 'Observed findings cannot be changed after corrective-action results have been submitted.');
                $audit = $finding->audit_id ? ComplianceAuditRun::whereKey($finding->audit_id)->where('client_module_id', $module->id)->lockForUpdate()->firstOrFail() : null;
                abort_unless(app(ComplianceAccess::class)->canEdit($module, $actor) || ($audit && $audit->auditor_user_id === $actor->id), 403);
                abort_if($audit && $audit->status !== 'planned', 409, 'Return the audit report before correcting its observed findings.');
                $correction = Validator::make($input, [
                    'title' => ['required', 'string', 'max:255'], 'requirement' => ['required', 'string', 'max:5000'],
                    'observation' => ['required', 'string', 'max:10000'], 'evidence_reference' => ['required', 'string', 'max:5000'],
                    'source_reference' => ['required', 'string', 'max:5000'], 'severity' => ['required', 'in:major,minor,observation,improvement'],
                ])->validate();
                $finding->fill($correction);
                if ($audit) {
                    $audit->version++;
                    $audit->save();
                }
            } elseif ($action === 'submit') {
                abort_unless($finding->status === 'open', 409);
                abort_unless($finding->owner_user_id === $actor->id, 403, 'Only the named action owner may submit actual results.');
                abort_if($finding->audit_id && $finding->audit?->status !== 'accepted', 409, 'The source audit report must be accepted first.');
                $result = Validator::make($input, [
                    'correction' => ['required', 'string', 'max:10000'], 'root_cause' => ['required', 'string', 'max:10000'],
                    'corrective_action' => ['required', 'string', 'max:10000'], 'completed_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:today'],
                    'verification_reference' => ['required', 'string', 'max:5000'],
                ])->validate();
                $result += ['submitted_by' => $actor->id, 'submitted_by_name' => $actor->name, 'submitted_at' => now()->toIso8601String()];
                $finding->fill(['status' => 'in_review', 'submission' => $result, 'content_hash' => $this->guard->hash($result), 'verification' => null]);
            } elseif (in_array($action, ['effective', 'ineffective'], true)) {
                abort_unless($finding->status === 'in_review' && $finding->submission, 409, 'Submit actual corrective-action results before verification.');
                abort_if($actor->id === $finding->owner_user_id || $actor->id === $finding->submission['submitted_by'], 403, 'A different authorised client approver must verify effectiveness.');
                $verification = Validator::make($input, [
                    'checked_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$finding->submission['completed_on'], 'before_or_equal:today'],
                    'verification_method' => ['required', 'string', 'max:10000'], 'verification_result' => ['required', 'string', 'max:10000'],
                ])->validate();
                $verification += ['outcome' => $action, 'verified_by' => $actor->id, 'verified_by_name' => $actor->name, 'verified_at' => now()->toIso8601String()];
                $finding->fill(['verification' => $verification, 'status' => $action === 'effective' ? 'closed' : 'open', 'closed_at' => $action === 'effective' ? now() : null]);
            } elseif ($action === 'reopen') {
                abort_unless($finding->status === 'closed', 409);
                $finding->fill(['status' => 'open', 'closed_at' => null]);
            } elseif ($action === 'reassign') {
                abort_unless($finding->status === 'open', 409, 'Only open actions can be reassigned.');
                $assignment = Validator::make($input, ['owner_user_id' => ['required', 'integer'], 'due_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:9998-12-31']])->validate();
                $owner = $this->guard->user($module, (int) $assignment['owner_user_id']);
                $finding->fill(['owner_user_id' => $owner->id, 'owner_name' => $owner->name, 'due_date' => $assignment['due_date']]);
            } else {
                abort(404);
            }
            $finding->version++;
            $finding->save();
            $this->guard->event($module, $actor, 'corrective_action', $finding->id, $action, $data['reason'], ['before' => $before, 'after' => $finding->toArray()]);
        });
    }
}
