<?php

namespace App\Services\Compliance\Learning;

use App\Models\ClientModule;
use App\Models\LearningPeriod;
use App\Models\LearningRevision;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class LearningSnapshot
{
    public function capture(ClientModule $module): array
    {
        $requirements = DB::table('learning_requirements')->join('learning_revisions', 'learning_requirements.approved_revision_id', '=', 'learning_revisions.id')->where('learning_requirements.client_id', $module->client_id)->where('learning_requirements.client_module_id', $module->id)->whereIn('learning_revisions.id', LearningRevision::where('client_module_id', $module->id)->currentSource()->select('id'));
        $reviews = DB::table('learning_submissions')->where('client_id', $module->client_id)->where('client_module_id', $module->id)->where('status', 'approved')->whereIn('period_id', LearningPeriod::where('client_module_id', $module->id)->currentSource()->select('id'))->whereExists(fn ($q) => $q->selectRaw('1')->from('learning_periods')->whereColumn('approved_submission_id', 'learning_submissions.id'));
        $result = [];
        foreach (['learning_requirements' => $requirements, 'learning_reviews' => $reviews] as $area => $query) {
            $result[$area] = ['total' => (clone $query)->count(), 'references' => [], 'truncated' => false, 'details_summarised' => true, 'omitted_references' => 0, 'shared_byte_limit' => 65536];
        }
        foreach ((clone $requirements)->orderByDesc('learning_requirements.id')->limit(100)->get(['learning_requirements.id', 'learning_requirements.lifecycle', 'learning_requirements.approved_revision_id', 'learning_revisions.data', 'learning_revisions.content_hash']) as $row) {
            $reference = (array) $row;
            $reference['data'] = $this->text(json_decode($row->data, true, 512, JSON_THROW_ON_ERROR), ['title', 'person_name', 'person_reference', 'role_name', 'competence_need', 'assessment_criteria', 'planned_action', 'awareness_topics', 'acknowledgement_mode']);
            if (! $this->append($result, 'learning_requirements', $reference)) {
                break;
            }
        }
        foreach ((clone $reviews)->orderByDesc('id')->limit(100)->cursor() as $row) {
            $data = json_decode($row->data, true, 512, JSON_THROW_ON_ERROR);
            $reference = Arr::only((array) $row, ['id', 'requirement_id', 'period_id', 'revision_id', 'number', 'content_hash', 'decision_hash', 'approved_by_name', 'approved_at']);
            $reference['data'] = [...Arr::only($data, ['activity_on', 'assessed_on', 'participation', 'competence_outcome', 'awareness_outcome', 'needs_action', 'acknowledgement_mode', 'acknowledged_on', 'document', 'followup_due_date']), ...$this->text($data, ['title', 'person_name', 'person_reference', 'role_name', 'assessment_observation', 'evidence_reference', 'limitations', 'acknowledgement_reference', 'followup_action', 'followup_owner_name'])];
            $reference['decision_basis'] = mb_strimwidth($row->decision_basis, 0, 512, '…');
            $reference['acknowledgement'] = $row->acknowledgement ? Arr::only(json_decode($row->acknowledgement, true, 512, JSON_THROW_ON_ERROR), ['id', 'participant_user_id', 'participant_name', 'document_revision_id', 'document_hash', 'acknowledged_at', 'content_hash']) : null;
            if (! $this->append($result, 'learning_reviews', $reference)) {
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
        $r = [];
        foreach ($keys as $key) {
            if (isset($data[$key])) {
                $r[$key] = mb_strimwidth($data[$key], 0, 512, '…');
            }
        }

        return $r;
    }

    private function append(array &$r, string $key, array $reference): bool
    {
        $r[$key]['references'][] = $reference;
        if (strlen(json_encode($r, JSON_THROW_ON_ERROR)) > 64000) {
            array_pop($r[$key]['references']);

            return false;
        }

        return true;
    }
}
