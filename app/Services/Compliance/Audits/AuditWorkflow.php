<?php

namespace App\Services\Compliance\Audits;

use App\Models\ClientModule;
use App\Models\ClientUser;
use App\Models\ComplianceAuditRun;
use App\Services\Compliance\Registers\RegisterGuard;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class AuditWorkflow
{
    public function __construct(private RegisterGuard $guard) {}

    public function create(ClientModule $module, ClientUser $actor, array $input): ComplianceAuditRun
    {
        return DB::transaction(function () use ($module, $actor, $input) {
            [$module, $actor] = $this->guard->lock($module, $actor);
            $data = Validator::make($input, [
                'request_key' => ['required', 'uuid'], 'title' => ['required', 'string', 'max:255'],
                'scope' => ['required', 'string', 'max:5000'], 'criteria' => ['required', 'string', 'max:5000'],
                'planned_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:9998-12-31'],
                'auditor_user_id' => ['required', 'integer'], 'auditee_user_id' => ['required', 'integer'],
                'independence_basis' => ['required', 'string', 'max:5000'], 'reason' => ['required', 'string', 'max:2000'],
            ])->validate();
            $auditor = $this->guard->user($module, (int) $data['auditor_user_id']);
            $auditee = $this->guard->user($module, (int) $data['auditee_user_id']);
            if ($auditor->id === $auditee->id) {
                throw ValidationException::withMessages(['auditor_user_id' => 'Choose an auditor independent of the named process owner.']);
            }
            $values = Arr::except($data, ['request_key', 'reason']);
            $values['auditor_user_id'] = $auditor->id;
            $values['auditee_user_id'] = $auditee->id;
            $hash = $this->guard->hash($values);
            $existing = ComplianceAuditRun::where('client_module_id', $module->id)->where('request_key', $data['request_key'])->first();
            if ($existing) {
                abort_unless(hash_equals($existing->request_hash, $hash), 409, 'Request key already used for a different audit.');

                return $existing;
            }
            $audit = ComplianceAuditRun::create([...$values, 'client_id' => $module->client_id, 'client_module_id' => $module->id, 'auditor_name' => $auditor->name, 'auditee_name' => $auditee->name, 'request_key' => $data['request_key'], 'request_hash' => $hash, 'sources' => $this->guard->sources($module)]);
            $this->guard->event($module, $actor, 'internal_audit', $audit->id, 'planned', $data['reason'], ['after' => $audit->toArray()]);

            return $audit;
        });
    }

    public function action(ClientModule $module, ClientUser $actor, ComplianceAuditRun $audit, string $action, array $input): void
    {
        DB::transaction(function () use ($module, $actor, $audit, $action, $input) {
            [$module, $actor] = $this->guard->lock($module, $actor, match ($action) {
                'report' => 'decision', 'revise' => 'edit', default => 'approve'
            });
            $audit = ComplianceAuditRun::whereKey($audit->id)->where('client_module_id', $module->id)->where('client_id', $module->client_id)->lockForUpdate()->firstOrFail();
            $data = $this->exact($audit, $input);
            $before = $audit->toArray();
            if ($action === 'report') {
                abort_unless($actor->id === $audit->auditor_user_id, 403, 'Only the named auditor may submit actual audit results.');
                abort_unless($audit->status === 'planned', 409, 'Return the report before replacing its results. Accepted reports are immutable.');
                $this->guard->user($module, $audit->auditor_user_id);
                $report = Validator::make($input, [
                    'performed_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:today'],
                    'sampling' => ['required', 'string', 'max:10000'], 'results' => ['required', 'string', 'max:10000'],
                    'limitations' => ['required', 'string', 'max:5000'], 'evidence_reference' => ['required', 'string', 'max:5000'],
                ])->validate();
                $report += ['auditor_id' => $actor->id, 'auditor_name' => $actor->name, 'submitted_at' => now()->toIso8601String(), 'findings' => $audit->findings()->orderBy('id')->get()->map(fn ($finding) => $finding->only(['id', 'title', 'requirement', 'observation', 'evidence_reference', 'severity', 'owner_user_id', 'owner_name', 'due_date']))->all()];
                $audit->fill(['status' => 'in_review', 'report' => $report, 'content_hash' => $this->guard->hash($report)]);
            } elseif ($action === 'revise') {
                abort_unless($audit->status === 'planned', 409, 'Only planned or returned audits may be revised.');
                $plan = Validator::make($input, [
                    'title' => ['required', 'string', 'max:255'], 'scope' => ['required', 'string', 'max:5000'],
                    'criteria' => ['required', 'string', 'max:5000'], 'independence_basis' => ['required', 'string', 'max:5000'],
                    'planned_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:9998-12-31'],
                    'auditor_user_id' => ['required', 'integer'], 'auditee_user_id' => ['required', 'integer', 'different:auditor_user_id'],
                ])->validate();
                $auditor = $this->guard->user($module, (int) $plan['auditor_user_id']);
                $auditee = $this->guard->user($module, (int) $plan['auditee_user_id']);
                $audit->fill([...$plan, 'auditor_name' => $auditor->name, 'auditee_name' => $auditee->name]);
            } elseif ($action === 'cancel') {
                abort_unless($audit->status === 'planned' && ! $audit->report && ! $audit->findings()->exists(), 409, 'Only unperformed audits without findings can be cancelled. Preserve and review any existing audit results.');
                $audit->status = 'cancelled';
            } else {
                abort_unless(in_array($action, ['accept', 'return'], true), 404);
                abort_unless($audit->status === 'in_review' && $audit->report, 409, 'Only a submitted report can be reviewed.');
                $audit->status = $action === 'accept' ? 'accepted' : 'planned';
                $audit->accepted_at = $action === 'accept' ? now() : null;
            }
            $audit->version++;
            $audit->save();
            $this->guard->event($module, $actor, 'internal_audit', $audit->id, $action, $data['reason'], ['before' => $before, 'after' => $audit->toArray()]);
        });
    }

    public function exact($record, array $input): array
    {
        $data = Validator::make($input, ['version' => ['required', 'integer', 'min:1'], 'content_hash' => ['nullable', 'string', 'size:64'], 'confirm' => ['accepted'], 'reason' => ['required', 'string', 'max:2000']])->validate();
        abort_unless($record->version === (int) $data['version'] && hash_equals($record->content_hash ?? '', $data['content_hash'] ?? ''), 409, 'This record changed. Reload and review the exact saved version.');

        return $data;
    }
}
