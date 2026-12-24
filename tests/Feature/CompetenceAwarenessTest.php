<?php

namespace Tests\Feature;

use App\Models\ComplianceTask;
use App\Models\LearningRequirement;
use App\Models\ManagementReview;
use App\Models\ProgrammeDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Support\EvidenceFixtures;
use Tests\Support\IsmsWorkspace;
use Tests\TestCase;

class CompetenceAwarenessTest extends TestCase
{
    use EvidenceFixtures;
    use IsmsWorkspace { setUp as workspaceSetUp; }
    use RefreshDatabase;

    protected function setUp(): void
    {
        $this->workspaceSetUp();
        $this->travelTo(Carbon::parse('2026-12-25 12:00:00', 'UTC'));
    }

    private function person($client, string $role = 'member')
    {
        return $client->clientUsers()->create(['name' => 'Synthetic learner <sample>', 'email' => Str::uuid().'@example.test', 'password' => 'Synthetic-learning!123', 'role' => $role, 'is_active' => true]);
    }

    private function definition($owner, array $extra = []): array
    {
        return ['request_key' => (string) Str::uuid(), 'title' => 'Scoped consulting competence', 'person_name' => 'Synthetic external colleague', 'person_reference' => 'Synthetic person LP-1', 'role_name' => 'Consultant', 'responsibilities' => 'Protect scoped client engagement information.', 'competence_need' => 'Apply classification and safe information handling.', 'assessment_criteria' => 'Demonstrate the specified handling steps and escalation route.', 'planned_action' => 'Guided exercise and review of responsibilities.', 'assessment_method' => 'Observe a practical example and ask scenario questions.', 'awareness_topics' => 'Policy duties, consequences and incident escalation.', 'assessor_competence' => 'Recorded practitioner experience with the scoped process.', 'owner_user_id' => $owner->id, 'authority_user_id' => $owner->id, 'authority_role' => 'People/process owner', 'authority_basis' => 'Documented synthetic learning-review mandate.', 'acknowledgement_mode' => 'not_required', 'acknowledgement_basis' => 'No policy acknowledgement required for this practical reassessment.', 'review_basis' => 'Selected quarterly based on responsibilities and change.', 'first_review_due' => '2026-12-26', 'cadence' => 'months', 'interval' => 3, 'timezone' => 'Asia/Karachi', 'remind_days_before' => 7, 'reason' => 'Prepare role-specific learning and assessment requirement.', ...$extra];
    }

    private function requirement($module, $owner, array $extra = [])
    {
        $this->post('/portal/modules/'.$module->id.'/learning', $this->definition($owner, $extra))->assertSessionHasNoErrors()->assertRedirect();

        return LearningRequirement::where('client_module_id', $module->id)->latest('id')->firstOrFail();
    }

    private function url($module, $requirement): string
    {
        return '/portal/modules/'.$module->id.'/learning/'.$requirement->id;
    }

    private function token($requirement, array $extra = []): array
    {
        $requirement->refresh();

        return ['version' => $requirement->version, 'revision_id' => $requirement->latest_revision_id, 'content_hash' => $requirement->latestRevision->content_hash, 'confirm' => 1, 'reason' => 'Review exact learning requirement and pinned sources.', ...$extra];
    }

    private function publish($module, $requirement): void
    {
        foreach (['submit', 'approve'] as $action) {
            $this->post($this->url($module, $requirement).'/'.$action, $this->token($requirement))->assertSessionHasNoErrors()->assertRedirect();
        } $requirement->refresh();
    }

    private function period($requirement)
    {
        return $requirement->periods()->where('revision_id', $requirement->refresh()->approved_revision_id)->orderBy('sequence')->firstOrFail();
    }

    private function periodUrl($module, $requirement, $period): string
    {
        return $this->url($module, $requirement).'/periods/'.$period->id;
    }

    private function resultToken($period, array $extra = []): array
    {
        $period->refresh();

        return ['period_id' => $period->id, 'revision_id' => $period->revision_id, 'revision_hash' => $period->revision_hash, 'policy_revision_id' => $period->revision->document_revision_id, 'policy_hash' => $period->revision->document_hash, 'version' => $period->version, 'submission_id' => $period->latest_submission_id, 'content_hash' => $period->latestSubmission?->content_hash, 'confirm' => 1, 'confirm_authority' => 1, 'confirm_read' => 1, 'confirm_understanding' => 1, 'decision_basis' => 'Reviewed actual participation, assessment evidence, limitations and acknowledgement separately under my mandate.', 'reason' => 'Record actual learning and assessment evidence.', ...$extra];
    }

    private function actual(array $extra = []): array
    {
        return ['activity_on' => '2026-12-24', 'assessed_on' => '2026-12-25', 'activity_performed' => 'Performed the synthetic scoped information-handling exercise.', 'participation' => 'attended', 'participation_basis' => 'Synthetic exercise attendance and observed participation.', 'assessment_observation' => 'Observed correct classification, sharing and escalation steps.', 'competence_outcome' => 'demonstrated', 'awareness_outcome' => 'demonstrated', 'evidence_reference' => 'Synthetic exercise report LR-1 and observation record.', 'limitations' => 'Manual synthetic practical sample; no claim about all duties.', ...$extra];
    }

    private function followup($owner): array
    {
        return ['followup_owner_user_id' => $owner->id, 'followup_due_date' => '2026-12-31', 'followup_action' => 'Provide further guided practice and reassess the unresolved gap.'];
    }

    private function submit($module, $requirement, $period, array $extra = []): void
    {
        $this->post($this->periodUrl($module, $requirement, $period).'/submit', [...$this->actual($extra), ...$this->resultToken($period)])->assertSessionHasNoErrors()->assertRedirect();
    }

    private function policy($module): ProgrammeDocument
    {
        $this->post('/portal/modules/'.$module->id.'/documents/generate', [...$this->base($module), 'documents' => ['security_policy'], 'expected_versions' => ['security_policy' => 0], 'owner' => 'Synthetic policy owner', 'review_months' => 12, 'change_summary' => 'Prepare synthetic controlled awareness policy.'])->assertSessionHasNoErrors()->assertRedirect();
        $document = ProgrammeDocument::where('client_module_id', $module->id)->where('template_code', 'security_policy')->firstOrFail();
        $this->approvePolicy($module, $document);

        return $document->refresh();
    }

    private function approvePolicy($module, $document): void
    {
        foreach (['submit', 'approve'] as $action) {
            $document->refresh();
            $this->post('/portal/modules/'.$module->id.'/documents/'.$document->id.'/'.$action, ['version' => $document->version, 'revision_id' => $document->latest_revision_id, 'content_hash' => $document->latestRevision->content_hash, 'confirm' => 1, 'confirm_authority' => 1, 'confirm_criteria' => 1])->assertSessionHasNoErrors()->assertRedirect();
        }
    }

    private function portal($document, $participant): array
    {
        return ['acknowledgement_mode' => 'portal', 'policy_document_id' => $document->id, 'participant_user_id' => $participant->id, 'person_name' => 'Ignored impersonating label', 'acknowledgement_basis' => 'The participant must read and acknowledge this exact approved policy release.'];
    }

    public function test_approved_requirement_issues_work_without_claiming_attendance_or_competence(): void
    {
        [, $owner,$module] = $this->workspace();
        $r = $this->requirement($module, $owner);
        $this->assertDatabaseCount('learning_periods', 0);
        $this->publish($module, $r);
        $p = $this->period($r);
        $this->assertNull($p->approved_submission_id);
        $this->assertDatabaseHas('compliance_tasks', ['learning_period_id' => $p->id, 'status' => 'open']);
        $this->get($this->url($module, $r))->assertOk()->assertSee('No current reviewed learning assessment');
        $this->assertDatabaseCount('learning_acknowledgements', 0);
    }

    public function test_attendance_does_not_imply_competence_and_unassessed_outcomes_require_actions(): void
    {
        [, $owner,$module] = $this->workspace();
        $r = $this->requirement($module, $owner);
        $this->publish($module, $r);
        $p = $this->period($r);
        $url = $this->periodUrl($module, $r, $p);
        foreach (['competence_outcome', 'awareness_outcome'] as $field) {
            foreach (['gap', 'not_assessed'] as $value) {
                $this->post($url.'/submit', [...$this->actual([$field => $value]), ...$this->resultToken($p)])->assertSessionHasErrors(['followup_owner_user_id', 'followup_due_date', 'followup_action']);
            }
        }
        $this->submit($module, $r, $p, ['competence_outcome' => 'not_assessed', ...$this->followup($owner)]);
        $this->assertSame('attended', $p->refresh()->latestSubmission->data['participation']);
        $this->assertSame('not_assessed', $p->latestSubmission->data['competence_outcome']);
        $this->assertSame(0, ComplianceTask::whereNotNull('learning_submission_id')->count());
        $this->post($url.'/approve', $this->resultToken($p))->assertRedirect();
        $this->assertDatabaseHas('compliance_tasks', ['learning_submission_id' => $p->refresh()->latest_submission_id, 'status' => 'open']);
    }

    public function test_portal_acknowledgement_is_own_person_and_exact_policy_without_completing_assessment(): void
    {
        [$client,$owner,$module] = $this->workspace();
        $participant = $this->person($client);
        $doc = $this->policy($module);
        $r = $this->requirement($module, $owner, $this->portal($doc, $participant));
        $this->publish($module, $r);
        $p = $this->period($r);
        $url = $this->periodUrl($module, $r, $p);
        $this->assertSame($participant->name, $r->approvedRevision->data['person_name']);
        $this->post($url.'/acknowledge', $this->resultToken($p))->assertForbidden();
        $this->actingAs($participant, 'client')->post($url.'/acknowledge', $this->resultToken($p, ['confirm_read' => 0]))->assertSessionHasErrors('confirm_read');
        $token = $this->resultToken($p);
        $this->post($url.'/acknowledge', $token)->assertSessionHasNoErrors()->assertRedirect();
        $this->post($url.'/acknowledge', $token)->assertStatus(409);
        $this->assertDatabaseHas('learning_acknowledgements', ['period_id' => $p->id, 'participant_user_id' => $participant->id, 'document_revision_id' => $doc->approved_revision_id]);
        $this->assertDatabaseCount('learning_submissions', 0);
        $this->assertDatabaseHas('compliance_tasks', ['learning_period_id' => $p->id, 'status' => 'open']);
    }

    public function test_portal_acknowledgement_required_at_named_authority_approval_and_recorded_separately(): void
    {
        [$client,$owner,$module] = $this->workspace();
        $participant = $this->person($client);
        $other = $this->person($client, 'account_owner');
        $doc = $this->policy($module);
        $r = $this->requirement($module, $owner, $this->portal($doc, $participant));
        $this->publish($module, $r);
        $p = $this->period($r);
        $url = $this->periodUrl($module, $r, $p);
        $this->submit($module, $r, $p);
        $this->post($url.'/approve', $this->resultToken($p))->assertSessionHasErrors('acknowledgement');
        $this->assertNull($p->refresh()->approved_submission_id);
        $this->actingAs($participant, 'client')->post($url.'/acknowledge', $this->resultToken($p))->assertRedirect();
        $this->actingAs($other, 'client')->post($url.'/approve', $this->resultToken($p))->assertForbidden();
        $this->actingAs($owner, 'client')->post($url.'/approve', $this->resultToken($p))->assertSessionHasNoErrors()->assertRedirect();
        $this->assertNotNull($p->refresh()->approved_submission_id);
        $this->assertNotEmpty($p->acknowledgement->content_hash);
    }

    public function test_external_acknowledgement_requires_actual_date_and_evidence_and_is_not_portal_signature(): void
    {
        [, $owner,$module] = $this->workspace();
        $doc = $this->policy($module);
        $r = $this->requirement($module, $owner, ['acknowledgement_mode' => 'external', 'policy_document_id' => $doc->id, 'acknowledgement_basis' => 'External signed source is recorded by the assessor.']);
        $this->publish($module, $r);
        $p = $this->period($r);
        $url = $this->periodUrl($module, $r, $p);
        $this->post($url.'/submit', [...$this->actual(), ...$this->resultToken($p)])->assertSessionHasErrors(['acknowledged_on', 'acknowledgement_reference']);
        $this->submit($module, $r, $p, ['acknowledged_on' => '2026-12-25', 'acknowledgement_reference' => 'Synthetic external signed-policy register EX-1.']);
        $this->post($url.'/approve', $this->resultToken($p))->assertRedirect();
        $this->assertDatabaseCount('learning_acknowledgements', 0);
        $this->get($url)->assertOk()->assertSee('Externally recorded acknowledgement');
    }

    public function test_new_policy_release_immediately_supersedes_pending_work_and_does_not_reuse_acknowledgement(): void
    {
        [$client,$owner,$module] = $this->workspace();
        $participant = $this->person($client);
        $doc = $this->policy($module);
        $r = $this->requirement($module, $owner, $this->portal($doc, $participant));
        $this->publish($module, $r);
        $p = $this->period($r);
        $url = $this->periodUrl($module, $r, $p);
        $this->actingAs($participant, 'client')->post($url.'/acknowledge', $this->resultToken($p))->assertRedirect();
        $this->actingAs($owner, 'client');
        $oldHash = $p->refresh()->acknowledgement->content_hash;
        $this->patch('/portal/modules/'.$module->id.'/documents/'.$doc->id, ['version' => $doc->version, 'body' => $doc->latestRevision->body."\n\nUpdated synthetic awareness responsibility.", 'change_summary' => 'New policy responsibility.'])->assertSessionHasNoErrors()->assertRedirect();
        $this->approvePolicy($module, $doc);
        $task = ComplianceTask::where('learning_period_id', $p->id)->firstOrFail();
        $this->assertSame('superseded', $task->effectiveStatus());
        $this->assertFalse(ComplianceTask::whereKey($task->id)->outstanding()->exists());
        $this->post($url.'/submit', [...$this->actual(), ...$this->resultToken($p)])->assertStatus(409);
        $this->post($this->url($module, $r).'/save', [...$this->definition($owner, $this->portal($doc, $participant)), ...$this->token($r)])->assertRedirect();
        $this->publish($module, $r);
        $new = $this->period($r);
        $this->assertNull($new->acknowledgement);
        $this->assertSame($oldHash, $p->refresh()->acknowledgement->content_hash);
    }

    public function test_only_named_assessor_saves_or_submits_and_inactive_people_block_approval(): void
    {
        [$client,$owner,$module] = $this->workspace();
        $assessor = $this->person($client);
        $r = $this->requirement($module, $owner, ['owner_user_id' => $assessor->id]);
        $this->publish($module, $r);
        $p = $this->period($r);
        $url = $this->periodUrl($module, $r, $p);
        foreach (['save', 'submit'] as $action) {
            $this->post($url.'/'.$action, [...$this->actual(), ...$this->resultToken($p)])->assertForbidden();
        }$this->actingAs($assessor, 'client');
        $this->submit($module, $r, $p);
        $assessor->update(['is_active' => false]);
        $this->actingAs($owner, 'client')->post($url.'/approve', $this->resultToken($p))->assertSessionHasErrors();
        $this->assertNull($p->refresh()->approved_submission_id);
    }

    public function test_missing_fields_future_dates_and_absence_never_publish_success(): void
    {
        [, $owner,$module] = $this->workspace();
        $r = $this->requirement($module, $owner);
        $this->publish($module, $r);
        $p = $this->period($r);
        $url = $this->periodUrl($module, $r, $p).'/submit';
        $this->post($url, [...$this->actual(['assessed_on' => '2027-01-01', 'assessment_observation' => '']), ...$this->resultToken($p)])->assertSessionHasErrors(['assessed_on', 'assessment_observation']);
        $this->post($url, [...$this->actual(['activity_on' => '2026-12-26']), ...$this->resultToken($p)])->assertSessionHasErrors('activity_on');
        foreach (['partial', 'not_attended'] as $value) {
            $this->post($url, [...$this->actual(['participation' => $value]), ...$this->resultToken($p)])->assertSessionHasErrors('followup_action');
        }
    }

    public function test_return_withdraw_and_resubmit_preserve_content_ack_and_followups(): void
    {
        [$client,$owner,$module] = $this->workspace();
        $participant = $this->person($client);
        $doc = $this->policy($module);
        $r = $this->requirement($module, $owner, $this->portal($doc, $participant));
        $this->publish($module, $r);
        $p = $this->period($r);
        $url = $this->periodUrl($module, $r, $p);
        $this->actingAs($participant, 'client')->post($url.'/acknowledge', $this->resultToken($p))->assertRedirect();
        $this->actingAs($owner, 'client');
        $ackHash = $p->refresh()->acknowledgement->content_hash;
        $this->submit($module, $r, $p);
        $first = $p->refresh()->latestSubmission;
        $this->post($url.'/return', $this->resultToken($p))->assertRedirect();
        $this->submit($module, $r, $p, ['competence_outcome' => 'gap', ...$this->followup($owner)]);
        $this->post($url.'/approve', $this->resultToken($p))->assertRedirect();
        $second = $p->refresh()->latestSubmission;
        $this->post($url.'/withdraw', $this->resultToken($p))->assertRedirect();
        $this->assertSame('open', $p->refresh()->status);
        $this->assertSame('demonstrated', $first->refresh()->data['competence_outcome']);
        $this->assertSame($ackHash, $p->acknowledgement->content_hash);
        $this->assertDatabaseHas('compliance_tasks', ['learning_submission_id' => $second->id, 'status' => 'open']);
    }

    public function test_draft_preserves_operative_requirement_and_changed_approval_supersedes_old_work(): void
    {
        [, $owner,$module] = $this->workspace();
        $r = $this->requirement($module, $owner);
        $this->publish($module, $r);
        $p = $this->period($r);
        $old = $r->approved_revision_id;
        $this->post($this->url($module, $r).'/save', [...$this->definition($owner, ['competence_need' => 'Additional role-specific competence need.']), ...$this->token($r)])->assertRedirect();
        $this->assertSame($old, $r->refresh()->approved_revision_id);
        $this->publish($module, $r);
        $this->assertSame('superseded', $p->refresh()->effectiveStatus());
        $this->assertNull($this->period($r)->approved_submission_id);
    }

    public function test_company_activation_change_stops_current_queue_until_new_requirement_is_approved(): void
    {
        [, $owner,$module] = $this->workspace();
        $r = $this->requirement($module, $owner);
        $this->publish($module, $r);
        $p = $this->period($r);
        $activation = $module->currentActivation->replicate();
        $activation->number = 2;
        $activation->save();
        $module->update(['current_activation_id' => $activation->id]);
        $task = ComplianceTask::where('learning_period_id', $p->id)->firstOrFail();
        $this->assertFalse(ComplianceTask::whereKey($task->id)->outstanding()->exists());
        $this->post($this->periodUrl($module, $r, $p).'/submit', [...$this->actual(), ...$this->resultToken($p)])->assertStatus(409);
    }

    public function test_source_tasks_cannot_replace_learning_assessment(): void
    {
        [, $owner,$module] = $this->workspace();
        $r = $this->requirement($module, $owner);
        $this->publish($module, $r);
        $p = $this->period($r);
        $task = ComplianceTask::where('learning_period_id', $p->id)->firstOrFail();
        foreach (['submit', 'approve', 'cancel', 'reschedule', 'reopen'] as $action) {
            $this->post('/portal/modules/'.$module->id.'/tasks/'.$task->id.'/'.$action, ['version' => $task->version, 'confirm' => 1, 'reason' => 'Attempt source workflow bypass.'])->assertStatus(409);
        }$this->get('/portal/modules/'.$module->id.'/tasks/'.$task->id)->assertOk()->assertSee('Source learning assessment')->assertDontSee('Submit task completion');
    }

    public function test_cross_tenant_policy_person_and_nested_records_are_rejected(): void
    {
        [, $owner,$module] = $this->workspace();
        $r = $this->requirement($module, $owner);
        $this->publish($module, $r);
        $p = $this->period($r);
        [, $foreign,$otherModule] = $this->workspace('Foreign learning tenant');
        $doc = $this->policy($otherModule);
        $this->get($this->url($otherModule, $r))->assertNotFound();
        $this->get($this->periodUrl($otherModule, $r, $p))->assertNotFound();
        $this->get($this->url($module, $r).'/snapshot')->assertNotFound();
        $this->actingAs($owner, 'client')->post('/portal/modules/'.$module->id.'/learning', $this->definition($owner, $this->portal($doc, $foreign)))->assertSessionHasErrors();
    }

    public function test_suspended_blocked_archived_and_viewer_boundaries(): void
    {
        [$client,$owner,$module] = $this->workspace();
        $r = $this->requirement($module, $owner);
        $module->update(['access_status' => 'suspended']);
        $this->get($this->url($module, $r))->assertOk();
        $this->post($this->url($module, $r).'/submit', $this->token($r))->assertForbidden();
        $module->update(['access_status' => 'blocked']);
        $this->get($this->url($module, $r))->assertNotFound();
        $module->update(['access_status' => 'granted']);
        $owner->update(['role' => 'viewer']);
        $this->post($this->url($module, $r).'/approve', $this->token($r))->assertForbidden();
        $owner->update(['role' => 'account_owner']);
        $client->update(['status' => 'archived']);
        $this->post('/portal/modules/'.$module->id.'/learning', $this->definition($owner))->assertForbidden();
    }

    public function test_stale_forms_and_create_replays_do_not_duplicate_records(): void
    {
        [, $owner,$module] = $this->workspace();
        $data = $this->definition($owner);
        $this->post('/portal/modules/'.$module->id.'/learning', $data)->assertRedirect();
        $this->post('/portal/modules/'.$module->id.'/learning', $data)->assertRedirect();
        $this->post('/portal/modules/'.$module->id.'/learning', [...$data, 'title' => 'Different requirement'])->assertStatus(409);
        $r = LearningRequirement::firstOrFail();
        $stale = $this->token($r);
        $this->post($this->url($module, $r).'/save', [...$data, ...$stale])->assertRedirect();
        $this->post($this->url($module, $r).'/submit', $stale)->assertStatus(409);
        $this->assertDatabaseCount('learning_requirements', 1);
    }

    public function test_required_actions_revalidate_owners_atomically_at_approval(): void
    {
        [$client,$owner,$module] = $this->workspace();
        $worker = $this->person($client);
        $r = $this->requirement($module, $owner);
        $this->publish($module, $r);
        $p = $this->period($r);
        $this->submit($module, $r, $p, ['awareness_outcome' => 'gap', ...$this->followup($worker)]);
        $worker->update(['is_active' => false]);
        $this->post($this->periodUrl($module, $r, $p).'/approve', $this->resultToken($p))->assertSessionHasErrors();
        $this->assertNull($p->refresh()->approved_submission_id);
        $this->assertSame(0, ComplianceTask::whereNotNull('learning_submission_id')->count());
    }

    public function test_approved_evidence_must_still_be_available_at_result_approval(): void
    {
        Storage::fake('local');
        config(['documents.require_malware_scan' => false, 'documents.scanner_path' => null]);
        [$client,$owner,$module] = $this->workspace();
        $this->retention($client, $owner);
        $e = $this->upload($module);
        $this->approveEvidence($module, $e);
        $r = $this->requirement($module, $owner);
        $this->publish($module, $r);
        $p = $this->period($r);
        $this->submit($module, $r, $p, ['evidence_revision_id' => $e->refresh()->approved_revision_id]);
        $this->post('/portal/modules/'.$module->id.'/evidence/'.$e->id.'/withdraw', $this->exact($e))->assertRedirect();
        $this->post($this->periodUrl($module, $r, $p).'/approve', $this->resultToken($p))->assertStatus(409);
    }

    public function test_partial_drafts_malformed_values_and_payload_limits(): void
    {
        [, $owner,$module] = $this->workspace();
        $r = $this->requirement($module, $owner);
        $this->publish($module, $r);
        $p = $this->period($r);
        $url = $this->periodUrl($module, $r, $p);
        $this->post($url.'/save', ['activity_performed' => 'Unfinished observation', ...$this->resultToken($p)])->assertRedirect();
        $this->assertSame('Unfinished observation', $p->refresh()->draft['activity_performed']);
        $this->from($url)->post($url.'/save', ['activity_performed' => ['bad'], ...$this->resultToken($p)])->assertSessionHasErrors();
        $this->get($url)->assertOk();
        $large = array_fill_keys(['activity_performed', 'participation_basis', 'assessment_observation', 'evidence_reference', 'limitations'], str_repeat('界', 5000));
        $this->post($url.'/submit', [...$this->actual($large), ...$this->resultToken($p)])->assertSessionHasErrors('content');
    }

    public function test_period_reassignment_and_unperformed_cancellation_preserve_history(): void
    {
        [$client,$owner,$module] = $this->workspace();
        $former = $this->person($client);
        $r = $this->requirement($module, $owner, ['owner_user_id' => $former->id]);
        $this->publish($module, $r);
        $p = $this->period($r);
        $url = $this->periodUrl($module, $r, $p);
        $former->update(['is_active' => false]);
        $this->post($url.'/reassign', [...$this->resultToken($p), 'owner_user_id' => $owner->id, 'assessor_basis' => 'Reassigned assessor has documented process and practical assessment experience.'])->assertRedirect();
        $this->assertSame($owner->id, $p->refresh()->owner_user_id);
        $this->post($url.'/save', ['activity_performed' => 'Started learning evidence', ...$this->resultToken($p)])->assertRedirect();
        $this->post($url.'/cancel', $this->resultToken($p))->assertStatus(409);
        $this->post($url.'/save', $this->resultToken($p))->assertRedirect();
        $this->post($url.'/cancel', $this->resultToken($p))->assertRedirect();
        $this->assertSame('cancelled', $p->refresh()->status);
    }

    public function test_anchored_bounded_scheduling_pause_resume_and_retirement(): void
    {
        $this->travelTo(Carbon::parse('2026-01-30 12:00:00', 'UTC'));
        [, $owner,$module] = $this->workspace();
        $r = $this->requirement($module, $owner, ['first_review_due' => '2026-01-31', 'interval' => 1]);
        $this->publish($module, $r);
        $this->assertSame(['2026-01-31', '2026-02-28'], $r->periods()->orderBy('sequence')->get()->map(fn ($p) => $p->due_date->toDateString())->all());
        $this->post($this->url($module, $r).'/pause', $this->token($r))->assertRedirect();
        $this->travelTo(Carbon::parse('2026-04-01', 'UTC'));
        $this->artisan('compliance:run-tasks')->assertSuccessful();
        $this->assertSame(2, $r->periods()->count());
        $this->post($this->url($module, $r).'/resume', $this->token($r))->assertRedirect();
        $this->assertDatabaseHas('learning_periods', ['requirement_id' => $r->id, 'due_date' => '2026-03-31']);
        $this->post($this->url($module, $r).'/retire', $this->token($r))->assertRedirect();
        $backlog = $this->requirement($module, $owner, ['first_review_due' => '2020-01-01', 'cadence' => 'days', 'interval' => 1]);
        $this->publish($module, $backlog);
        $this->assertSame(100, $backlog->periods()->count());
    }

    public function test_bad_calendar_isolation_and_local_reminder_deduplication(): void
    {
        [, $owner,$module] = $this->workspace();
        $bad = $this->requirement($module, $owner);
        $this->publish($module, $bad);
        $good = $this->requirement($module, $owner, ['title' => 'Independent learning requirement', 'cadence' => 'once', 'interval' => 1]);
        $this->publish($module, $good);
        $rev = $bad->approvedRevision;
        $data = $rev->data;
        $data['cadence'] = 'broken';
        $rev->update(['data' => $data]);
        $cursor = $rev->next_index;
        Mail::fake();
        $this->artisan('compliance:run-tasks')->assertFailed();
        $this->artisan('compliance:run-tasks')->assertFailed();
        $this->assertSame($cursor, $rev->refresh()->next_index);
        $this->assertNotNull($rev->generation_error);
        $this->assertSame(1, $owner->portalNotifications()->where('title', 'like', '%Independent learning requirement%')->count());
        Mail::assertNothingSent();
    }

    public function test_history_pages_pin_latest_submission_and_exports_keep_operative_definition(): void
    {
        [, $owner,$module] = $this->workspace();
        $r = $this->requirement($module, $owner);
        $this->publish($module, $r);
        $p = $this->period($r);
        $this->submit($module, $r, $p, ['assessment_observation' => 'Latest exact learning observation.']);
        $this->get($this->periodUrl($module, $r, $p).'?submissions_page=2')->assertOk()->assertSee('Current submission used by decision forms')->assertSee('Latest exact learning observation.');
        $approved = $r->approvedRevision;
        for ($n = 2; $n <= 101; $n++) {
            $draft = $approved->replicate();
            $draft->fill(['number' => $n, 'approved_at' => null, 'approved_by' => null, 'approved_by_name' => null])->save();
        }$r->update(['latest_revision_id' => $draft->id, 'status' => 'draft']);
        $this->get($this->url($module, $r).'/snapshot')->assertOk()->assertHeader('Cache-Control', 'no-store, private')->assertJsonCount(100, 'revisions')->assertJsonPath('approved_requirement.id', $approved->id);
    }

    public function test_management_snapshots_capture_actual_outcomes_without_rewriting_old_packs(): void
    {
        [, $owner,$module] = $this->workspace();
        $r = $this->requirement($module, $owner);
        $this->publish($module, $r);
        $p = $this->period($r);
        $this->submit($module, $r, $p, ['competence_outcome' => 'not_assessed', ...$this->followup($owner)]);
        $this->post($this->periodUrl($module, $r, $p).'/approve', $this->resultToken($p))->assertRedirect();
        $this->post('/portal/modules/'.$module->id.'/reviews', ['request_key' => (string) Str::uuid(), 'title' => 'Learning inputs', 'period_start' => '2026-12-01', 'period_end' => '2026-12-25', 'planned_on' => '2026-12-25', 'timezone' => 'Asia/Karachi', 'chair_user_id' => $owner->id, 'chair_role' => 'Director', 'authority_basis' => 'Synthetic management mandate.', 'reason' => 'Capture actual learning outcomes.'])->assertRedirect();
        $review = ManagementReview::latest('id')->firstOrFail();
        $this->assertSame('not_assessed', $review->snapshot['learning_reviews']['references'][0]['data']['competence_outcome']);
        $frozen = $review->snapshot;
        $this->post($this->url($module, $r).'/save', [...$this->definition($owner, ['competence_need' => 'Changed learning need.']), ...$this->token($r)])->assertRedirect();
        $this->publish($module, $r);
        $this->assertSame($frozen, $review->refresh()->snapshot);
        $this->get('/portal/modules/'.$module->id.'/reviews/'.$review->id)->assertOk()->assertSee('not_assessed');
        $legacy = $review->snapshot;
        unset($legacy['learning_requirements'],$legacy['learning_reviews']);
        $review->update(['snapshot' => $legacy]);
        $this->get('/portal/modules/'.$module->id.'/reviews/'.$review->id)->assertOk();
    }

    public function test_exact_person_searches_and_malformed_definition_recovery(): void
    {
        [$client,$owner,$module] = $this->workspace();
        $r = $this->requirement($module, $owner);
        $this->from($this->url($module, $r))->post($this->url($module, $r).'/save', [...$this->definition($owner), ...$this->token($r), 'person_name' => ['bad'], 'participant_user_id' => ['bad']])->assertSessionHasErrors();
        $this->get($this->url($module, $r))->assertOk();
        for ($i = 0; $i < 101; $i++) {
            $this->person($client);
        }$last = $this->person($client, 'account_owner');
        $this->get('/portal/modules/'.$module->id.'/learning?owner_search=%23'.$last->id.'&authority_search=%23'.$last->id.'&participant_search=%23'.$last->id)->assertOk()->assertSee('value="'.$last->id.'"', false);
        $this->get('/portal/modules/'.$module->id)->assertOk()->assertSee('Competence and awareness');
    }

    public function test_old_fresh_period_form_cannot_acknowledge_a_new_policy_release(): void
    {
        [$client,$owner,$module] = $this->workspace();
        $participant = $this->person($client);
        $doc = $this->policy($module);
        $r = $this->requirement($module, $owner, $this->portal($doc, $participant));
        $this->publish($module, $r);
        $old = $this->period($r);
        $oldToken = $this->resultToken($old);
        $this->patch('/portal/modules/'.$module->id.'/documents/'.$doc->id, ['version' => $doc->version, 'body' => $doc->latestRevision->body."\n\nNew exact release responsibility.", 'change_summary' => 'New exact policy release.'])->assertRedirect();
        $this->approvePolicy($module, $doc);
        $this->post($this->url($module, $r).'/save', [...$this->definition($owner, $this->portal($doc, $participant)), ...$this->token($r)])->assertRedirect();
        $this->publish($module, $r);
        $new = $this->period($r);
        $this->assertSame($oldToken['version'], $new->version);
        $this->actingAs($participant, 'client')->post($this->periodUrl($module, $r, $new).'/acknowledge', $oldToken)->assertStatus(409);
        $this->assertDatabaseCount('learning_acknowledgements', 0);
    }

    public function test_changed_acknowledgement_hash_blocks_record_approval(): void
    {
        [$client,$owner,$module] = $this->workspace();
        $participant = $this->person($client);
        $doc = $this->policy($module);
        $r = $this->requirement($module, $owner, $this->portal($doc, $participant));
        $this->publish($module, $r);
        $p = $this->period($r);
        $url = $this->periodUrl($module, $r, $p);
        $this->actingAs($participant, 'client')->post($url.'/acknowledge', $this->resultToken($p))->assertRedirect();
        $this->actingAs($owner, 'client');
        $this->submit($module, $r, $p);
        DB::table('learning_acknowledgements')->where('period_id', $p->id)->update(['content_hash' => str_repeat('0', 64)]);
        $this->post($url.'/approve', $this->resultToken($p))->assertStatus(409);
        $this->assertNull($p->refresh()->approved_submission_id);
    }

    public function test_external_acknowledgement_cannot_predate_the_exact_policy_approval(): void
    {
        [, $owner,$module] = $this->workspace();
        $doc = $this->policy($module);
        $r = $this->requirement($module, $owner, ['acknowledgement_mode' => 'external', 'policy_document_id' => $doc->id]);
        $this->publish($module, $r);
        $p = $this->period($r);
        $this->post($this->periodUrl($module, $r, $p).'/submit', [...$this->actual(['acknowledged_on' => '2000-01-01', 'acknowledgement_reference' => 'Historical source predates this exact release.']), ...$this->resultToken($p)])->assertSessionHasErrors('acknowledged_on');
        $this->assertDatabaseCount('learning_submissions', 0);
    }

    public function test_recurring_issuance_rechecks_assessor_participant_and_authority_eligibility(): void
    {
        [$client, $owner, $module] = $this->workspace();
        $assessor = $this->person($client);
        $participant = $this->person($client);
        $doc = $this->policy($module);
        foreach (['assessor', 'participant', 'authority'] as $kind) {
            $this->travelTo(Carbon::parse('2026-12-25 12:00:00', 'UTC'));
            $r = $this->requirement($module, $owner, [...$this->portal($doc, $participant), 'owner_user_id' => $assessor->id]);
            $this->publish($module, $r);
            $cursor = $r->approvedRevision->next_index;
            if ($kind === 'authority') {
                $owner->update(['role' => 'member']);
            } elseif ($kind === 'assessor') {
                $assessor->update(['is_active' => false]);
            } else {
                $participant->update(['is_active' => false]);
            }
            $this->travelTo(Carbon::parse('2027-04-01 12:00:00', 'UTC'));
            $this->artisan('compliance:run-tasks')->assertFailed();
            $this->assertSame(1, $r->periods()->count());
            $this->assertSame($cursor, $r->approvedRevision->refresh()->next_index);
            $owner->update(['role' => 'account_owner']);
            $assessor->update(['is_active' => true]);
            $participant->update(['is_active' => true]);
        }
    }

    public function test_reassigned_assessor_requires_own_competence_basis_and_submission_pins_it(): void
    {
        [$client,$owner,$module] = $this->workspace();
        $newAssessor = $this->person($client);
        $r = $this->requirement($module, $owner);
        $this->publish($module, $r);
        $p = $this->period($r);
        $url = $this->periodUrl($module, $r, $p);
        $this->post($url.'/reassign', [...$this->resultToken($p), 'owner_user_id' => $newAssessor->id])->assertSessionHasErrors('assessor_basis');
        $basis = 'Replacement assessor has recorded practical training and supervised assessment experience.';
        $this->post($url.'/reassign', [...$this->resultToken($p), 'owner_user_id' => $newAssessor->id, 'assessor_basis' => $basis])->assertSessionHasNoErrors()->assertRedirect();
        $this->actingAs($newAssessor, 'client');
        $this->submit($module, $r, $p);
        $this->assertSame($basis, $p->refresh()->latestSubmission->data['assessor_basis']);
        $this->assertSame($newAssessor->id, $p->latestSubmission->data['assessor_user_id']);
    }

    public function test_requirement_events_reference_immutable_content_without_duplicating_profiles(): void
    {
        [, $owner,$module] = $this->workspace();
        $large = array_fill_keys(['responsibilities', 'competence_need', 'assessment_criteria', 'planned_action', 'assessment_method', 'awareness_topics', 'assessor_competence', 'authority_basis', 'review_basis', 'acknowledgement_basis'], str_repeat('x', 3000));
        $r = $this->requirement($module, $owner, $large);
        $this->publish($module, $r);
        $event = DB::table('isms_events')->where('subject_type', 'requirement')->where('subject_id', $r->id)->where('action', 'approve')->first();
        $this->assertLessThan(16384, strlen($event->metadata));
        $metadata = json_decode($event->metadata, true);
        $this->assertSame($r->approvedRevision->content_hash, $metadata['revision']['content_hash']);
        $this->assertArrayNotHasKey('data', $metadata['revision']);
    }

    public function test_approval_and_history_pages_show_the_exact_uploaded_evidence_release(): void
    {
        Storage::fake('local');
        config(['documents.require_malware_scan' => false, 'documents.scanner_path' => null]);
        [$client,$owner,$module] = $this->workspace();
        $this->retention($client, $owner);
        $e = $this->upload($module);
        $this->approveEvidence($module, $e);
        $r = $this->requirement($module, $owner);
        $this->publish($module, $r);
        $p = $this->period($r);
        $id = $e->refresh()->approved_revision_id;
        $this->submit($module, $r, $p, ['evidence_revision_id' => $id]);
        $this->get($this->periodUrl($module, $r, $p).'?submissions_page=2')->assertOk()->assertSee('Uploaded evidence release #'.$id);
    }

    public function test_scope_and_methodology_documents_cannot_be_selected_as_policies(): void
    {
        [, $owner,$module] = $this->workspace();
        $doc = $this->policy($module);
        $scopeDoc = $doc->replicate();
        $scopeDoc->template_code = 'scope';
        $scopeDoc->title = 'Scope document is not a policy';
        $scopeDoc->save();
        $this->post('/portal/modules/'.$module->id.'/learning', $this->definition($owner, ['acknowledgement_mode' => 'external', 'policy_document_id' => $scopeDoc->id]))->assertSessionHasErrors('policy_document_id');
        $this->get('/portal/modules/'.$module->id.'/learning')->assertOk()->assertDontSee('Scope document is not a policy');
    }

    public function test_management_view_renders_frozen_requirements_even_without_actual_results(): void
    {
        [, $owner,$module] = $this->workspace();
        $r = $this->requirement($module, $owner, ['competence_need' => 'Frozen planned competence need without a result yet.']);
        $this->publish($module, $r);
        $this->post('/portal/modules/'.$module->id.'/reviews', ['request_key' => (string) Str::uuid(), 'title' => 'Planned learning needs', 'period_start' => '2026-12-01', 'period_end' => '2026-12-25', 'planned_on' => '2026-12-25', 'timezone' => 'Asia/Karachi', 'chair_user_id' => $owner->id, 'chair_role' => 'Director', 'authority_basis' => 'Synthetic management mandate.', 'reason' => 'Capture unassessed learning requirements.'])->assertRedirect();
        $review = ManagementReview::latest('id')->firstOrFail();
        $this->get('/portal/modules/'.$module->id.'/reviews/'.$review->id)->assertOk()->assertSee('Captured approved person/role requirements')->assertSee('Frozen planned competence need without a result yet.');
    }

    public function test_migration_roundtrips_source_constraints_on_both_engines(): void
    {
        $this->assertTrue(app()->environment('testing'));
        if (config('database.default') === 'mysql') {
            $this->assertSame('archive_laravel_testing', config('database.connections.mysql.database'));
        }$migration = require database_path('migrations/2026_12_25_000016_create_learning_records.php');
        $migration->down();
        $this->assertFalse(Schema::hasTable('learning_requirements'));
        $migration->up();
        $this->assertTrue(Schema::hasTable('learning_requirements'));
    }
}
