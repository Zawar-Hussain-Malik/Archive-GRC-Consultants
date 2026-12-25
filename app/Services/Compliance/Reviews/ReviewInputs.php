<?php

namespace App\Services\Compliance\Reviews;

use App\Models\ClientModule;
use App\Models\ComplianceTask;
use App\Services\Compliance\AccessReviews\AccessReviewSnapshot;
use App\Services\Compliance\Learning\LearningSnapshot;
use App\Services\Compliance\Metrics\MetricSnapshot;
use App\Services\Compliance\Operations\OperationSnapshot;
use App\Services\Compliance\Registers\RegisterGuard;
use App\Services\Compliance\Suppliers\SupplierSnapshot;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class ReviewInputs
{
    public const TOPICS = [
        'prior_actions' => 'Previous management decisions and action progress',
        'context_changes' => 'Changes in business context, interested-party needs and obligations',
        'stakeholder_feedback' => 'Feedback, communications and relevant concerns',
        'performance_objectives' => 'Security performance, monitoring results and objectives',
        'audit_findings' => 'Audit results, findings and corrective-action effectiveness',
        'risk_treatment' => 'Risk assessments, treatments, acceptance and changes',
        'improvements_resources' => 'Improvement opportunities, resource needs and proposed changes',
    ];

    public function __construct(private RegisterGuard $guard) {}

    public function capture(ClientModule $module): array
    {
        $scope = fn (string $table) => DB::table($table)->where('client_id', $module->client_id)->where('client_module_id', $module->id);
        $tasks = ComplianceTask::where('client_id', $module->client_id)->where('client_module_id', $module->id)->currentSource();
        $result = [
            'captured_at' => now()->utc()->toIso8601String(), 'sources' => $this->guard->sources($module),
            'limitations' => 'Current position at capture time; this is not a reconstruction of the selected past review period. Counts and references do not prove effectiveness or evidence freshness. Monitoring/objective results, feedback, resource analysis and missing records need explicit manual input. Lists contain up to 100 references per area; inspect the full register where truncated.',
        ];
        $queries = [
            'audits' => [$scope('compliance_audit_runs'), ['id', 'title', 'status', 'version', 'content_hash', 'accepted_at']],
            'findings' => [$scope('compliance_findings'), ['id', 'title', 'status', 'version', 'owner_name', 'due_date']],
            'risks' => [$scope('isms_records')->where('kind', 'risks'), ['id', 'title', 'status', 'approved_revision_id', 'version']],
            'treatments' => [$scope('isms_records')->where('kind', 'treatments'), ['id', 'title', 'status', 'approved_revision_id', 'version']],
            'evidence' => [$scope('evidence_items'), ['id', 'title', 'status', 'approved_revision_id', 'version']],
            'tasks' => [$tasks, ['id', 'title', 'status', 'owner_name', 'due_date', 'version']],
            'prior_review_actions' => [(clone $tasks)->whereNotNull('management_review_id'), ['id', 'title', 'management_review_id', 'status', 'owner_name', 'due_date', 'version']],
            'prior_reviews' => [$scope('management_reviews')->where('status', 'approved'), ['id', 'title', 'status', 'content_hash', 'approved_at']],
        ];
        foreach ($queries as $name => [$query, $columns]) {
            $total = (clone $query)->count();
            $states = (clone $query)->select('status')->selectRaw('COUNT(*) AS total')->groupBy('status')->pluck('total', 'status')->map(fn ($n) => (int) $n)->all();
            $references = (clone $query)->orderByDesc('id')->limit(100)->get($columns)->map(fn ($row) => $row instanceof Model ? $row->toArray() : (array) $row)->all();
            $result[$name] = ['total' => $total, 'states' => $states, 'references' => $references, 'truncated' => $total > 100];
        }
        $result['tasks']['overdue'] = (clone $tasks)->overdue()->count();
        $result['soa_approved_revision_id'] = $scope('soa_workspaces')->value('approved_revision_id');

        return [...$result, ...app(MetricSnapshot::class)->capture($module), ...app(SupplierSnapshot::class)->capture($module), ...app(AccessReviewSnapshot::class)->capture($module), ...app(LearningSnapshot::class)->capture($module), ...app(OperationSnapshot::class)->capture($module)];
    }
}
