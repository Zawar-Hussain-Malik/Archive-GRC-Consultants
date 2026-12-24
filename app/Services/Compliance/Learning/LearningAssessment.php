<?php

namespace App\Services\Compliance\Learning;

use App\Models\ClientModule;
use App\Models\EvidenceRevision;
use App\Services\Compliance\Evidence\EvidenceWorkflow;
use App\Services\Compliance\Registers\RegisterGuard;
use App\Services\Compliance\Tasks\TaskCalendar;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class LearningAssessment
{
    public const TEXT = ['activity_performed', 'participation_basis', 'assessment_observation', 'evidence_reference', 'limitations', 'acknowledgement_reference', 'followup_action'];

    public function __construct(private RegisterGuard $guard, private TaskCalendar $calendar) {}

    public static function limit(array $data): void
    {
        if (strlen(json_encode($data, JSON_THROW_ON_ERROR)) > 65536) {
            throw ValidationException::withMessages(['content' => 'This record exceeds 64 KiB. Shorten narratives and reference supporting evidence.']);
        }
    }

    public function draft(array $input): array
    {
        $rules = ['participation' => ['nullable', 'in:attended,partial,not_attended,not_applicable'], 'competence_outcome' => ['nullable', 'in:demonstrated,gap,not_assessed'], 'awareness_outcome' => ['nullable', 'in:demonstrated,gap,not_assessed'], 'followup_owner_user_id' => ['nullable', 'integer', 'min:1'], 'evidence_revision_id' => ['nullable', 'integer', 'min:1']];
        foreach (self::TEXT as $key) {
            $rules[$key] = ['nullable', 'string', 'max:5000'];
        }
        foreach (['activity_on', 'assessed_on', 'acknowledged_on', 'followup_due_date'] as $key) {
            $rules[$key] = ['nullable', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:9998-12-31'];
        }
        $data = Validator::make($input, $rules)->validate();
        self::limit($data);

        return $data;
    }

    public function complete(ClientModule $module, array $profile, array $input): array
    {
        $data = $this->draft($input);
        $rules = ['activity_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:assessed_on'], 'assessed_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.now($profile['timezone'])->toDateString()], 'participation' => ['required'], 'competence_outcome' => ['required'], 'awareness_outcome' => ['required']];
        foreach (['activity_performed', 'participation_basis', 'assessment_observation', 'evidence_reference', 'limitations'] as $key) {
            $rules[$key] = ['required', 'string'];
        }
        if ($profile['acknowledgement_mode'] === 'external') {
            $approvedDay = CarbonImmutable::parse($profile['document']['approved_at'])->setTimezone($profile['timezone'])->toDateString();
            $rules += ['acknowledged_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$approvedDay, 'before_or_equal:'.now($profile['timezone'])->toDateString()], 'acknowledgement_reference' => ['required', 'string']];
        }
        Validator::make($data, $rules)->validate();
        if ($profile['acknowledgement_mode'] !== 'external') {
            unset($data['acknowledged_on'],$data['acknowledgement_reference']);
        }
        $data['needs_action'] = $data['competence_outcome'] !== 'demonstrated' || $data['awareness_outcome'] !== 'demonstrated' || in_array($data['participation'], ['partial', 'not_attended'], true);
        if ($data['needs_action']) {
            Validator::make($data, ['followup_owner_user_id' => ['required', 'integer', 'min:1'], 'followup_due_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$data['assessed_on'], 'before_or_equal:9998-12-31'], 'followup_action' => ['required', 'string']])->validate();
            $owner = $this->guard->user($module, (int) $data['followup_owner_user_id']);
            $data['followup_owner_user_id'] = $owner->id;
            $data['followup_owner_name'] = $owner->name;
            $this->calendar->cutoff($data['followup_due_date'], $profile['timezone']);
        } else {
            unset($data['followup_owner_user_id'],$data['followup_due_date'],$data['followup_action']);
        }
        if (! empty($data['evidence_revision_id'])) {
            $this->proof($module, (int) $data['evidence_revision_id']);
        }
        $data += ['requirement_hash' => $this->guard->hash($profile), 'person_name' => $profile['person_name'], 'person_reference' => $profile['person_reference'], 'role_name' => $profile['role_name'], 'title' => $profile['title'], 'acknowledgement_mode' => $profile['acknowledgement_mode'], 'document' => $profile['document']];
        self::limit($data);

        return $data;
    }

    public function proof(ClientModule $module, int $id): void
    {
        $revision = EvidenceRevision::whereKey($id)->with('item', 'artifact')->first();
        abort_unless($revision && $revision->item->client_id === $module->client_id && $revision->item->client_module_id === $module->id && $revision->item->approved_revision_id === $revision->id && app(EvidenceWorkflow::class)->current($module, $revision), 409, 'Select current approved available evidence in this programme.');
    }
}
