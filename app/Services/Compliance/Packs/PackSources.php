<?php

namespace App\Services\Compliance\Packs;

use App\Models\AccessReviewSubmission;
use App\Models\ClientModule;
use App\Models\CompanyProfileRevision;
use App\Models\ComplianceAuditRun;
use App\Models\ComplianceFinding;
use App\Models\ComplianceTask;
use App\Models\EvidenceRevision;
use App\Models\IsmsRecord;
use App\Models\LearningRevision;
use App\Models\LearningSubmission;
use App\Models\ManagementReview;
use App\Models\ModuleActivation;
use App\Models\ObjectiveMeasurement;
use App\Models\OperationalCase;
use App\Models\ProgrammeDocument;
use App\Models\ProgrammeDocumentRevision;
use App\Models\RiskMethod;
use App\Models\SoaRevision;
use App\Models\SoaWorkspace;
use App\Models\SupplierReviewSubmission;
use App\Services\Compliance\Documents\DocumentWorkflow;
use App\Services\Compliance\Evidence\EvidenceWorkflow;
use App\Services\Compliance\Registers\RegisterGuard;
use App\Services\Compliance\Registers\SoaWorkflow;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class PackSources
{
    public const SECTIONS = ['risks' => 'Approved risk releases', 'treatments' => 'Approved treatment releases', 'documents' => 'Approved controlled documents', 'evidence' => 'Approved evidence (select revision IDs)', 'audits' => 'Accepted actual audit reports', 'reviews' => 'Approved management reviews', 'tasks' => 'Current outstanding tasks', 'findings' => 'Current open findings/actions', 'metrics' => 'Approved actual objective measurements', 'suppliers' => 'Approved actual supplier assessments', 'access' => 'Approved actual access reviews', 'learning' => 'Approved actual learning assessments', 'operations' => 'Reviewed incidents, changes and exceptions'];

    public function __construct(private RegisterGuard $guard) {}

    public function core(ClientModule $module): array
    {
        $sources = $this->guard->sources($module);
        $company = CompanyProfileRevision::whereKey($sources['company_revision_id'])->where('client_id', $module->client_id)->firstOrFail();
        $scope = ModuleActivation::whereKey($sources['activation_id'])->where('client_module_id', $module->id)->firstOrFail();
        $workspace = SoaWorkspace::where('client_module_id', $module->id)->where('client_id', $module->client_id)->first();
        $soa = $workspace?->approved_revision_id ? SoaRevision::whereKey($workspace->approved_revision_id)->where('workspace_id', $workspace->id)->first() : null;
        $approval = $soa ? DB::table('soa_approvals')->where('revision_id', $soa->id)->where('content_hash', $soa->content_hash)->first() : null;

        return ['sources' => $sources, 'company' => ['id' => $company->id, 'source_hash' => $company->content_hash, 'data' => $company->data, 'approved_by_name' => $company->approved_by_name, 'approved_at' => $company->approved_at?->toIso8601String()], 'scope' => ['id' => $scope->id, 'source_hash' => $scope->content_hash, 'context' => $scope->context, 'company_revision_id' => $scope->company_profile_revision_id, 'approved_by_name' => $scope->approved_by_name, 'approved_at' => $scope->approved_at?->toIso8601String()], 'soa' => $soa && $approval ? ['id' => $soa->id, 'number' => $soa->number, 'source_hash' => $soa->content_hash, 'data' => $soa->data, 'approval' => array_intersect_key((array) $approval, array_flip(['approved_by', 'approved_by_name', 'created_at', 'content_hash'])), 'current_at_capture' => app(SoaWorkflow::class)->snapshotCurrent($module, $soa->data)] : null];
    }

    public function query(ClientModule $m, string $section, array $c)
    {
        $model = match ($section) {
            'risks','treatments' => IsmsRecord::class,'documents' => ProgrammeDocument::class,'evidence' => EvidenceRevision::class,'audits' => ComplianceAuditRun::class,'reviews' => ManagementReview::class,'tasks' => ComplianceTask::class,'findings' => ComplianceFinding::class,'metrics' => ObjectiveMeasurement::class,'suppliers' => SupplierReviewSubmission::class,'access' => AccessReviewSubmission::class,'learning' => LearningSubmission::class,'operations' => OperationalCase::class
        };
        $q = $section === 'evidence' ? $model::whereHas('item', fn ($e) => $e->where('client_id', $m->client_id)->where('client_module_id', $m->id)) : $model::where('client_id', $m->client_id)->where('client_module_id', $m->id);
        $start = $c['period_start'];
        $end = $c['period_end'];

        return match ($section) {
            'risks','treatments' => $q->where('kind', $section)->whereNotNull('approved_revision_id')->with('approvedRevision'),
            'documents' => $q->whereNotNull('approved_revision_id')->with('approvedRevision.approval')->whereHas('approvedRevision.approval'),
            'evidence' => $q->whereHas('decisions', fn ($d) => $d->where('decision', 'approve'))->whereDoesntHave('decisions', fn ($d) => $d->where('decision', 'withdraw'))->where('data->period_start', '<=', $end)->where('data->period_end', '>=', $start)->with('item', 'artifact', 'decisions'),
            'audits' => $q->where('status', 'accepted')->whereBetween('report->performed_on', [$start, $end]),
            'reviews' => $q->where('status', 'approved')->where('period_start', '<=', $end)->where('period_end', '>=', $start),
            'tasks' => $q->outstanding(),
            'findings' => $q->where('status', '!=', 'closed')->where(fn ($f) => $f->whereNull('audit_id')->orWhereHas('audit', fn ($a) => $a->where('status', 'accepted'))),
            'metrics' => $q->where('status', 'approved')->whereBetween('data->observed_on', [$start, $end]),
            'suppliers','access' => $q->where('status', 'approved')->whereBetween('data->reviewed_on', [$start, $end]),
            'learning' => $q->where('status', 'approved')->whereBetween('data->assessed_on', [$start, $end]),
            'operations' => $q->whereNotNull('approved_request_id')->with('approvedRequest', 'closedRevision')->where(function ($o) use ($start, $end) {
                $o->whereHas('closedRevision', fn ($r) => $r->whereBetween('data->fields->performed_on', [$start, $end]))->orWhereHas('approvedRequest', fn ($r) => $r->whereBetween('data->fields->discovered_at', [$start.'T00:00', $end.'T23:59'])->orWhereBetween('data->fields->planned_on', [$start, $end])->orWhere(fn ($e) => $e->where('data->fields->starts_on', '<=', $end)->where('data->fields->expires_on', '>=', $start)));
            }),
        };
    }

    public function document(ClientModule $m, ProgrammeDocumentRevision $r): array
    {
        $parent = ProgrammeDocument::whereKey($r->document_id)->where('client_id', $m->client_id)->where('client_module_id', $m->id)->first();
        abort_unless($parent && $r->approval && hash_equals($r->approval->content_hash, $r->content_hash), 409, 'A referenced document release is not approved in this programme.');
        $canonical = $r->only(['body', 'template_code', 'template_release', 'company_revision_id', 'activation_id', 'settings']);
        abort_unless(hash_equals($r->content_hash, $this->guard->hash($canonical)), 409, 'Referenced document integrity changed.');

        return ['id' => $parent->id, 'revision_id' => $r->id, 'number' => $r->number, 'title' => $parent->title, 'source_hash' => $r->content_hash, 'data' => $canonical, 'approval' => $r->approval->only(['approved_by', 'approved_by_name', 'approved_at', 'content_hash']), 'current_at_capture' => $parent->approved_revision_id === $r->id && ! app(DocumentWorkflow::class)->stale($m, $r)];
    }

    public function entry(ClientModule $m, string $s, $row, array $c): array
    {
        if (in_array($s, ['risks', 'treatments'], true)) {
            $r = $row->approvedRevision;
            $decision = DB::table('isms_decisions')->where('revision_id', $r->id)->where('content_hash', $r->content_hash)->first();
            abort_unless($decision, 409, 'A selected register release has no matching approval.');
            $current = true;
            try {
                $this->guard->current($m, $r->data);
            } catch (\Throwable) {
                $current = false;
            }

            return ['id' => $row->id, 'revision_id' => $r->id, 'title' => $r->data['fields']['title'] ?? $row->title, 'source_hash' => $r->content_hash, 'data' => $r->data, 'approval' => array_intersect_key((array) $decision, array_flip(['approved_by', 'approved_by_name', 'approved_at', 'content_hash'])), 'current_at_capture' => $current, ...app(PackRiskState::class)->capture($m, $row, $r)];
        }
        if ($s === 'documents') {
            return $this->document($m, $row->approvedRevision);
        }
        if ($s === 'evidence') {
            $artifact = $row->artifact;
            abort_unless($artifact && $row->item->client_id === $m->client_id && $row->item->client_module_id === $m->id, 409);
            $available = true;
            try {
                app(EvidenceWorkflow::class)->available($artifact);
            } catch (HttpExceptionInterface) {
                $available = false;
            }
            $decision = $row->decisions->where('decision', 'approve')->first();

            return ['id' => $row->id, 'record_id' => $row->evidence_item_id, 'revision_id' => $row->id, 'number' => $row->number, 'title' => $row->data['title'], 'source_hash' => $row->content_hash, 'data' => $row->data, 'approval' => $decision->only(['actor_id', 'actor_name', 'created_at', 'content_hash']), 'artifact' => ['id' => $artifact->id, 'sha256' => $artifact->sha256, 'original_name' => $artifact->original_name, 'expires_at' => $artifact->expires_at?->toIso8601String(), 'scan_status' => $artifact->scan_status], 'available_at_capture' => $available, 'current_at_capture' => $row->item->approved_revision_id === $row->id && app(EvidenceWorkflow::class)->current($m, $row)];
        }
        if ($s === 'audits') {
            return ['id' => $row->id, 'title' => $row->title, 'source_hash' => $row->content_hash, 'scope' => $row->scope, 'criteria' => $row->criteria, 'report' => $row->report, 'accepted_at' => $row->accepted_at?->toIso8601String()];
        }
        if ($s === 'reviews') {
            return ['id' => $row->id, 'title' => $row->title, 'source_hash' => $row->content_hash, 'data' => $row->package(), 'approval' => $row->only(['approved_by', 'approved_by_name', 'approved_at'])];
        }
        if ($s === 'tasks') {
            return [...$row->only(['id', 'title', 'instructions', 'status', 'owner_user_id', 'owner_name', 'timezone', 'origin', 'version']), 'due_date' => $row->due_date->toDateString(), 'source_hash' => $this->guard->hash($row->only(['id', 'version', 'status', 'submission_hash']))];
        }
        if ($s === 'findings') {
            return [...$row->only(['id', 'audit_id', 'title', 'requirement', 'observation', 'evidence_reference', 'severity', 'status', 'owner_user_id', 'owner_name', 'version']), 'due_date' => $row->due_date->toDateString(), 'source_hash' => $this->guard->hash($row->only(['id', 'version', 'status']))];
        }
        if ($s === 'operations') {
            $closure = $row->closedRevision;
            $date = $closure?->data['fields']['performed_on'] ?? null;
            if ($date && ($date < $c['period_start'] || $date > $c['period_end'])) {
                $closure = null;
            }

            return ['id' => $row->id, 'title' => $row->title, 'kind' => $row->kind, 'status_at_capture' => $row->status, 'effective_status_at_capture' => $row->effectiveStatus(), 'request' => ['revision_id' => $row->approvedRequest->id, 'source_hash' => $row->approvedRequest->content_hash, 'data' => $row->approvedRequest->data], 'actual_closure' => $closure ? ['revision_id' => $closure->id, 'source_hash' => $closure->content_hash, 'data' => $closure->data] : null, 'approvals' => $row->decisions()->where('action', 'approve')->whereIn('revision_id', array_filter([$row->approved_request_id, $closure?->id]))->orderBy('id')->get()->map(fn ($d) => $d->only(['id', 'revision_id', 'actor_id', 'actor_name', 'data', 'content_hash', 'created_at']))->all()];
        }
        $entry = $row->only(['id', 'objective_id', 'supplier_id', 'scope_id', 'requirement_id', 'period_id', 'revision_id', 'number', 'data', 'status', 'outcome', 'recommendation', 'decision', 'decision_basis', 'decision_hash', 'content_hash', 'approved_by', 'approved_by_name', 'approved_at', 'acknowledgement']);
        $entry['source_hash'] = $row->content_hash;
        if (in_array($s, ['suppliers', 'access', 'learning'], true)) {
            $table = match ($s) {
                'suppliers' => 'supplier_revisions','access' => 'access_scope_revisions','learning' => 'learning_revisions'
            };
            $definition = DB::table($table)->where('id', $row->revision_id)->where('client_id', $m->client_id)->where('client_module_id', $m->id)->first();
            abort_unless($definition, 409, 'An approved actual record lost its scoped definition.');
            [$parentTable,$foreign] = match ($s) {
                'suppliers' => ['supplier_records', 'supplier_id'],'access' => ['access_review_scopes', 'scope_id'],'learning' => ['learning_requirements', 'requirement_id']
            };
            $operative = DB::table($parentTable)->where('client_id', $m->client_id)->where('client_module_id', $m->id)->where('id', $row->$foreign)->value('approved_revision_id');
            $definitionData = json_decode($definition->data, true, 512, JSON_THROW_ON_ERROR);
            $currentSources = ($definitionData['sources'] ?? []) === $this->guard->sources($m);
            if ($s === 'learning') {
                $currentSources = LearningRevision::whereKey($definition->id)->currentSource()->exists();
            }
            $entry['definition'] = ['id' => $definition->id, 'data' => $definitionData, 'source_hash' => $definition->content_hash, 'role' => 'definition_used_for_this_result', 'still_operative_at_capture' => (int) $operative === $definition->id, 'current_source_at_capture' => $currentSources];
        }

        return $entry;
    }

    public function documentDependencies(ClientModule $m, array $body): array
    {
        $ids = [];
        $walk = function (array $values) use (&$walk, &$ids, $m) {
            foreach ($values as $key => $value) {
                if ($key === 'document_revision_id' && is_numeric($value)) {
                    $ids[(int) $value] = true;
                }if ($key === 'document' && is_array($value) && isset($value['revision_id'])) {
                    $ids[(int) $value['revision_id']] = true;
                }if ($key === 'documents' && is_array($value)) {
                    foreach ($value as $doc) {
                        if (is_array($doc) && isset($doc['revision_id'])) {
                            $ids[(int) $doc['revision_id']] = true;
                        }
                    }
                }if ($key === 'method_id' && is_numeric($value)) {
                    $method = RiskMethod::whereKey($value)->where('client_module_id', $m->id)->first();
                    if ($method) {
                        $ids[$method->document_revision_id] = true;
                    }
                }if (is_array($value)) {
                    $walk($value);
                }
            }
        };
        $walk($body);
        abort_if(count($ids) > 100, 422, 'This snapshot references more than100document releases; narrow the pack.');
        $result = [];
        $included = [];
        foreach ($body['sections']['documents']['items'] ?? [] as $d) {
            $included[$d['revision_id']] = true;
        }
        ksort($ids);
        foreach (array_keys($ids) as $id) {
            if (isset($included[$id])) {
                continue;
            }$r = ProgrammeDocumentRevision::whereKey($id)->with('approval')->first();
            abort_unless($r, 409, 'Referenced document release is unavailable.');
            $item = $this->document($m, $r);
            $item['item_hash'] = $this->guard->hash($item);
            $result[] = $item;
        }

        return $result;
    }
}
