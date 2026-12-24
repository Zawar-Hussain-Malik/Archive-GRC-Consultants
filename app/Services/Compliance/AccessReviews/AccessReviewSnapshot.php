<?php

namespace App\Services\Compliance\AccessReviews;

use App\Models\ClientModule;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class AccessReviewSnapshot
{
    public function capture(ClientModule $module): array
    {
        $scopes = DB::table('access_review_scopes')->join('access_scope_revisions', 'access_review_scopes.approved_revision_id', '=', 'access_scope_revisions.id')->where('access_review_scopes.client_id', $module->client_id)->where('access_review_scopes.client_module_id', $module->id);
        $reviews = DB::table('access_review_submissions')->where('client_id', $module->client_id)->where('client_module_id', $module->id)->where('status', 'approved')->whereExists(fn ($q) => $q->selectRaw('1')->from('access_review_periods')->join('access_review_scopes', 'access_review_scopes.id', '=', 'access_review_periods.scope_id')->whereColumn('access_review_periods.approved_submission_id', 'access_review_submissions.id')->whereColumn('access_review_scopes.approved_revision_id', 'access_review_submissions.revision_id')->where('access_review_scopes.client_module_id', $module->id));
        $result = [];
        foreach (['access_scopes' => $scopes, 'access_reviews' => $reviews] as $area => $query) {
            $result[$area] = ['total' => (clone $query)->count(), 'references' => [], 'truncated' => false, 'details_summarised' => true, 'omitted_references' => 0, 'shared_byte_limit' => 65536, 'summary_note' => 'Frozen summaries omit assignment rows and shorten narrative fields. Exact source/submission IDs and hashes identify full immutable records; open source history for complete content.'];
        }
        $scopeRows = (clone $scopes)->orderByDesc('access_review_scopes.id')->limit(100)->get(['access_review_scopes.id', 'access_review_scopes.lifecycle', 'access_review_scopes.approved_revision_id', 'access_scope_revisions.data', 'access_scope_revisions.content_hash']);
        foreach ($scopeRows as $row) {
            $reference = (array) $row;
            $reference['data'] = $this->text(json_decode($row->data, true, 512, JSON_THROW_ON_ERROR), ['resource_name', 'review_scope', 'owner_name', 'authority_name', 'authority_role', 'authority_basis']);
            if (! $this->append($result, 'access_scopes', $reference)) {
                break;
            }
        }
        foreach ((clone $reviews)->orderByDesc('id')->limit(100)->cursor() as $row) {
            $data = json_decode($row->data, true, 512, JSON_THROW_ON_ERROR);
            $reference = Arr::only((array) $row, ['id', 'scope_id', 'period_id', 'revision_id', 'number', 'decision', 'approved_by', 'approved_by_name', 'approved_at', 'content_hash', 'decision_hash']);
            $reference['decision_basis'] = mb_strimwidth($row->decision_basis, 0, 512, '…');
            $reference['data'] = [...Arr::only($data, ['reviewed_on', 'population_as_of', 'population_total', 'coverage', 'reviewed_count', 'decision_counts', 'coverage_owner_user_id', 'coverage_due_date']), ...$this->text($data, ['resource_name', 'scope_reviewed', 'evidence_reference', 'limitations', 'conclusion', 'zero_population_basis', 'coverage_action', 'coverage_owner_name'])];
            if (! $this->append($result, 'access_reviews', $reference)) {
                break;
            }
        }
        foreach ($result as &$area) {
            $area['omitted_references'] = $area['total'] - count($area['references']);
            $area['truncated'] = $area['omitted_references'] > 0;
        }

        return $result;
    }

    private function text(array $data, array $keys): array
    {
        $result = [];
        foreach ($keys as $key) {
            if (isset($data[$key])) {
                $result[$key] = mb_strimwidth($data[$key], 0, 512, '…');
            }
        }

        return $result;
    }

    private function append(array &$result, string $area, array $reference): bool
    {
        $result[$area]['references'][] = $reference;
        if (strlen(json_encode($result, JSON_THROW_ON_ERROR)) > 64000) {
            array_pop($result[$area]['references']);

            return false;
        }

        return true;
    }
}
