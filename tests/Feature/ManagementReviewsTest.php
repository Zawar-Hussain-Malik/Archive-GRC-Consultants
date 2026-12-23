<?php

namespace Tests\Feature;

use App\Models\ComplianceTask;
use App\Models\ManagementReview;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\Support\IsmsWorkspace;
use Tests\TestCase;

class ManagementReviewsTest extends TestCase
{
    use IsmsWorkspace { setUp as workspaceSetUp; }
    use RefreshDatabase;

    protected function setUp(): void
    {
        $this->workspaceSetUp();
        $this->travelTo(Carbon::parse('2026-12-23 12:00:00', 'UTC'));
    }

    private function person($client, string $role = 'member')
    {
        return $client->clientUsers()->create(['name' => 'Review participant <sample>', 'email' => Str::uuid().'@example.test', 'password' => 'Synthetic-review!123', 'role' => $role, 'is_active' => true]);
    }

    private function plan($chair, array $extra = []): array
    {
        return ['request_key' => (string) Str::uuid(), 'title' => 'December management review', 'period_start' => '2026-10-01', 'period_end' => '2026-12-20', 'planned_on' => '2026-12-23', 'timezone' => 'Asia/Karachi', 'chair_user_id' => $chair->id, 'chair_role' => 'Managing director', 'authority_basis' => 'Named client leadership mandate for ISMS decisions.', 'reason' => 'Plan an actual management review.', ...$extra];
    }

    private function review($module, $chair): ManagementReview
    {
        $this->post('/portal/modules/'.$module->id.'/reviews', $this->plan($chair))->assertSessionHasNoErrors()->assertRedirect();

        return ManagementReview::where('client_module_id', $module->id)->latest('id')->firstOrFail();
    }

    private function url($module, $review): string
    {
        return '/portal/modules/'.$module->id.'/reviews/'.$review->id;
    }

    private function token($review, array $extra = []): array
    {
        $review->refresh();

        return ['version' => $review->version, 'content_hash' => $review->content_hash, 'reason' => 'Reviewed this exact management record.', 'confirm' => 1, ...$extra];
    }

    private function minutes($chair, $actionOwner = null, array $extra = []): array
    {
        return [...$this->plan($chair), 'inputs' => [
            'prior_actions' => 'Previous access-review actions remain open; owners reported progress.',
            'context_changes' => 'New remote office considered; approved scope unchanged.',
            'stakeholder_feedback' => 'Client feedback reviewed from meeting FB-12.',
            'performance_objectives' => 'Measurements are not yet configured; management recorded this gap.',
            'audit_findings' => 'Accepted audit AUD-12 and open corrective actions reviewed.',
            'risk_treatment' => 'Risk and treatment decisions reviewed against current references.',
            'improvements_resources' => 'Management allocated operations time and proposed a review improvement.',
        ], 'meeting' => ['held_on' => '2026-12-23', 'attendees' => 'Amina Khan — Managing director, chaired; Operations manager — attended.', 'discussion' => 'Reviewed known inputs, exceptions, gaps and proposed improvements.', 'decisions' => 'Approve daily access reconciliation and allocate operations time.', 'conclusion' => 'Continue the declared ISMS scope; address the recorded measurement gap.', 'chair_attended' => 1, 'no_actions_reason' => $actionOwner ? '' : 'No new action; existing open actions cover the agreed decisions.'],
            'actions' => $actionOwner ? [['title' => 'Implement access reconciliation', 'instructions' => 'Perform the agreed daily reconciliation and record actual results.', 'owner_user_id' => $actionOwner->id, 'due_date' => '2026-12-24', 'resources' => 'Operations team: two hours per week approved.', 'remind_days_before' => 7]] : [], ...$extra];
    }

    private function saveMinutes($module, $review, $chair, $owner = null): void
    {
        $this->post($this->url($module, $review).'/save', [...$this->minutes($chair, $owner), ...$this->token($review)])->assertSessionHasNoErrors()->assertRedirect();
    }

    private function publish($module, $review): void
    {
        foreach (['submit', 'approve'] as $action) {
            $this->post($this->url($module, $review).'/'.$action, $this->token($review, ['confirm_authority' => 1]))->assertSessionHasNoErrors()->assertRedirect();
        }
    }

    public function test_actual_review_is_approved_by_named_chair_and_issues_exact_owned_followup(): void
    {
        [$client, $owner, $module] = $this->workspace();
        $assignee = $this->person($client);
        $review = $this->review($module, $owner);
        $this->assertSame('draft', $review->status);
        $this->saveMinutes($module, $review, $owner, $assignee);
        $data = $review->fresh()->data;
        $this->publish($module, $review);
        $this->assertSame('approved', $review->fresh()->status);
        $this->assertSame($data, $review->fresh()->data);
        $task = ComplianceTask::where('management_review_id', $review->id)->firstOrFail();
        $this->assertSame($assignee->id, $task->owner_user_id);
        $this->assertSame('2026-12-24', $task->due_date->toDateString());
        $this->assertSame('Asia/Karachi', $task->timezone);
        $this->assertSame('2026-12-24 19:00:00', $task->due_at->format('Y-m-d H:i:s'));
        $this->assertSame('open', $task->status);
        $this->assertDatabaseHas('isms_events', ['subject_type' => 'management_review', 'subject_id' => $review->id, 'action' => 'approve', 'actor_id' => $owner->id]);
    }

    public function test_drafts_can_be_incomplete_but_submission_requires_actual_inputs_minutes_and_no_action_reason(): void
    {
        [, $owner, $module] = $this->workspace();
        $review = $this->review($module, $owner);
        $url = $this->url($module, $review);
        $this->post($url.'/save', [...$this->plan($owner), ...$this->token($review), 'inputs' => ['prior_actions' => 'Still collecting prior actions.']])->assertSessionHasNoErrors()->assertRedirect();
        $this->post($url.'/submit', $this->token($review))->assertSessionHasErrors(['meeting.held_on', 'meeting.attendees', 'meeting.decisions', 'meeting.chair_attended', 'inputs.performance_objectives', 'meeting.no_actions_reason']);
        $this->assertDatabaseCount('compliance_tasks', 0);
    }

    public function test_generic_approver_cannot_impersonate_chair_and_authority_confirmation_is_required(): void
    {
        [$client, $owner, $module] = $this->workspace();
        $review = $this->review($module, $owner);
        $this->saveMinutes($module, $review, $owner);
        $this->post($this->url($module, $review).'/submit', $this->token($review))->assertRedirect();
        $other = $this->person($client);
        $module->members()->create(['client_user_id' => $other->id, 'role' => 'approver']);
        $this->actingAs($other, 'client')->post($this->url($module, $review).'/approve', $this->token($review, ['confirm_authority' => 1]))->assertForbidden();
        $this->actingAs($owner, 'client')->post($this->url($module, $review).'/approve', $this->token($review))->assertSessionHasErrors('confirm_authority');
        $this->assertSame('in_review', $review->fresh()->status);
    }

    public function test_delegated_approver_chair_can_approve_without_general_editing_rights(): void
    {
        [$client, $owner, $module] = $this->workspace();
        $chair = $this->person($client);
        $module->members()->create(['client_user_id' => $chair->id, 'role' => 'approver']);
        $review = $this->review($module, $chair);
        $this->saveMinutes($module, $review, $chair, $owner);
        $this->post($this->url($module, $review).'/submit', $this->token($review))->assertRedirect();
        $this->actingAs($chair, 'client')->post($this->url($module, $review).'/approve', $this->token($review, ['confirm_authority' => 1]))->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseCount('compliance_tasks', 1);
    }

    public function test_replayed_creation_is_idempotent_and_replayed_approval_never_duplicates_actions(): void
    {
        [, $owner, $module] = $this->workspace();
        $plan = $this->plan($owner);
        $url = '/portal/modules/'.$module->id.'/reviews';
        $this->post($url, $plan)->assertRedirect();
        $this->post($url, $plan)->assertRedirect();
        $this->post($url, [...$plan, 'title' => 'Changed payload'])->assertStatus(409);
        $this->assertDatabaseCount('management_reviews', 1);
        $review = ManagementReview::firstOrFail();
        $this->saveMinutes($module, $review, $owner, $owner);
        $this->post($this->url($module, $review).'/submit', $this->token($review))->assertRedirect();
        $old = $this->token($review, ['confirm_authority' => 1]);
        $this->post($this->url($module, $review).'/approve', $old)->assertRedirect();
        $this->post($this->url($module, $review).'/approve', $old)->assertStatus(409);
        $this->assertDatabaseCount('compliance_tasks', 1);
    }

    public function test_approved_record_and_saved_input_snapshot_are_immutable(): void
    {
        [, $owner, $module] = $this->workspace();
        $review = $this->review($module, $owner);
        $this->saveMinutes($module, $review, $owner);
        $this->publish($module, $review);
        $snapshot = $review->fresh()->snapshot;
        foreach (['save', 'refresh', 'submit', 'return', 'cancel'] as $action) {
            $this->post($this->url($module, $review).'/'.$action, [...$this->minutes($owner), ...$this->token($review)])->assertStatus(409);
        }
        $this->assertSame($snapshot, $review->fresh()->snapshot);
    }

    public function test_return_and_resubmission_preserve_previous_decisions_and_invalidate_old_tokens(): void
    {
        [, $owner, $module] = $this->workspace();
        $review = $this->review($module, $owner);
        $this->saveMinutes($module, $review, $owner);
        $url = $this->url($module, $review);
        $this->post($url.'/submit', $this->token($review))->assertRedirect();
        $old = $this->token($review);
        $this->post($url.'/return', $old)->assertRedirect();
        $this->post($url.'/approve', [...$old, 'confirm_authority' => 1])->assertStatus(409);
        $this->assertSame('draft', $review->fresh()->status);
        $this->assertStringContainsString('Approve daily access reconciliation', DB::table('isms_events')->where('subject_type', 'management_review')->where('subject_id', $review->id)->where('action', 'return')->value('metadata'));
        $this->saveMinutes($module, $review, $owner);
        $this->publish($module, $review);
        $this->assertSame('approved', $review->fresh()->status);
    }

    public function test_company_source_change_requires_explicit_refresh_before_submission_and_approval(): void
    {
        [, $owner, $module] = $this->workspace();
        $review = $this->review($module, $owner);
        $this->saveMinutes($module, $review, $owner);
        $original = $module->current_activation_id;
        $activation = $module->currentActivation->replicate();
        $activation->number = 2;
        $activation->save();
        $module->update(['current_activation_id' => $activation->id]);
        $url = $this->url($module, $review);
        $this->post($url.'/submit', $this->token($review))->assertStatus(409);
        $this->assertSame($original, $review->fresh()->snapshot['sources']['activation_id']);
        $this->post($url.'/refresh', $this->token($review))->assertRedirect();
        $this->assertSame($activation->id, $review->fresh()->snapshot['sources']['activation_id']);
        $this->publish($module, $review);
    }

    public function test_ineligible_foreign_or_revoked_chair_cannot_authorise_management_decisions(): void
    {
        [$client, $owner, $module] = $this->workspace();
        $member = $this->person($client);
        $this->post('/portal/modules/'.$module->id.'/reviews', $this->plan($member))->assertSessionHasErrors('chair_user_id');
        $module->members()->create(['client_user_id' => $member->id, 'role' => 'approver']);
        $review = $this->review($module, $member);
        $this->saveMinutes($module, $review, $member);
        $this->post($this->url($module, $review).'/submit', $this->token($review))->assertRedirect();
        $module->members()->where('client_user_id', $member->id)->delete();
        $this->actingAs($member, 'client')->post($this->url($module, $review).'/approve', $this->token($review, ['confirm_authority' => 1]))->assertForbidden();
        $this->assertDatabaseCount('compliance_tasks', 0);
    }

    public function test_action_owners_and_resources_are_validated_before_any_publication(): void
    {
        [, $owner, $module] = $this->workspace();
        $review = $this->review($module, $owner);
        [, $foreignOwner] = $this->workspace('Other management client');
        $this->actingAs($owner, 'client');
        $this->saveMinutes($module, $review, $owner, $foreignOwner);
        $this->post($this->url($module, $review).'/submit', $this->token($review))->assertSessionHasErrors('owner_user_id');
        $minutes = $this->minutes($owner, $owner);
        $minutes['actions'][0]['resources'] = '';
        $this->post($this->url($module, $review).'/save', [...$minutes, ...$this->token($review)])->assertRedirect();
        $this->post($this->url($module, $review).'/submit', $this->token($review))->assertSessionHasErrors('actions.0.resources');
        $this->assertDatabaseCount('compliance_tasks', 0);
    }

    public function test_inactive_action_owner_at_approval_rolls_back_all_followup_tasks(): void
    {
        [$client, $owner, $module] = $this->workspace();
        $assignee = $this->person($client);
        $review = $this->review($module, $owner);
        $minutes = $this->minutes($owner, $owner);
        $minutes['actions'][] = [...$minutes['actions'][0], 'title' => 'Second action', 'owner_user_id' => $assignee->id];
        $this->post($this->url($module, $review).'/save', [...$minutes, ...$this->token($review)])->assertRedirect();
        $this->post($this->url($module, $review).'/submit', $this->token($review))->assertRedirect();
        $assignee->update(['is_active' => false]);
        $this->post($this->url($module, $review).'/approve', $this->token($review, ['confirm_authority' => 1]))->assertSessionHasErrors('owner_user_id');
        $this->assertDatabaseCount('compliance_tasks', 0);
        $this->assertSame('in_review', $review->fresh()->status);
    }

    public function test_future_or_preperiod_meeting_and_missing_no_action_reason_cannot_publish(): void
    {
        [, $owner, $module] = $this->workspace();
        $review = $this->review($module, $owner);
        foreach (['2026-12-24', '2026-12-19'] as $date) {
            $minutes = $this->minutes($owner);
            $minutes['meeting']['held_on'] = $date;
            $minutes['meeting']['no_actions_reason'] = '';
            $this->post($this->url($module, $review).'/save', [...$minutes, ...$this->token($review)])->assertRedirect();
            $this->post($this->url($module, $review).'/submit', $this->token($review))->assertSessionHasErrors(['meeting.held_on', 'meeting.no_actions_reason']);
        }
    }

    public function test_followup_reminders_and_completion_use_existing_tasks_without_changing_review_decision(): void
    {
        [$client, $owner, $module] = $this->workspace();
        $assignee = $this->person($client);
        $review = $this->review($module, $owner);
        $this->saveMinutes($module, $review, $owner, $assignee);
        $this->publish($module, $review);
        $hash = $review->fresh()->content_hash;
        Mail::fake();
        $this->artisan('compliance:run-tasks')->assertSuccessful();
        $this->artisan('compliance:run-tasks')->assertSuccessful();
        $this->assertSame(1, $assignee->portalNotifications()->count());
        Mail::assertNothingSent();
        $task = ComplianceTask::where('management_review_id', $review->id)->firstOrFail();
        $taskUrl = '/portal/modules/'.$module->id.'/tasks/'.$task->id;
        $this->actingAs($assignee, 'client')->post($taskUrl.'/submit', ['version' => $task->version, 'confirm' => 1, 'reason' => 'Actual decision action completed.', 'result' => 'Reconciliation performed and checked.', 'performed_on' => '2026-12-23', 'evidence_reference' => 'REC-DEC'])->assertRedirect();
        $this->actingAs($owner, 'client')->post($taskUrl.'/approve', ['version' => $task->fresh()->version, 'submission_hash' => $task->fresh()->submission_hash, 'confirm' => 1, 'reason' => 'Reviewed exact result.'])->assertRedirect();
        $this->assertSame('completed', $task->fresh()->status);
        $this->assertSame($hash, $review->fresh()->content_hash);
        $this->get($taskUrl)->assertOk()->assertSee('Source management review');
    }

    public function test_nested_tenant_ids_blocked_grants_and_archived_clients_are_enforced(): void
    {
        [$client, $owner, $module] = $this->workspace();
        $review = $this->review($module, $owner);
        [, $otherOwner, $otherModule] = $this->workspace('Other review tenant');
        $this->get($this->url($otherModule, $review))->assertNotFound();
        $this->get($this->url($module, $review).'/snapshot')->assertNotFound();
        $this->post($this->url($module, $review).'/approve', $this->token($review, ['confirm_authority' => 1]))->assertNotFound();
        $this->actingAs($owner, 'client');
        $module->update(['access_status' => 'suspended']);
        $this->get($this->url($module, $review))->assertOk();
        $this->post($this->url($module, $review).'/refresh', $this->token($review))->assertForbidden();
        $module->update(['access_status' => 'blocked']);
        $this->get($this->url($module, $review))->assertNotFound();
        $module->update(['access_status' => 'granted']);
        $client->update(['status' => 'archived']);
        $this->post('/portal/modules/'.$module->id.'/reviews', $this->plan($owner))->assertForbidden();
    }

    public function test_base_viewer_cannot_prepare_or_approve_even_with_programme_role(): void
    {
        [$client, $owner, $module] = $this->workspace();
        $review = $this->review($module, $owner);
        $viewer = $this->person($client, 'viewer');
        $module->members()->create(['client_user_id' => $viewer->id, 'role' => 'approver']);
        $this->actingAs($viewer, 'client')->post($this->url($module, $review).'/approve', $this->token($review, ['confirm_authority' => 1]))->assertForbidden();
        $this->post('/portal/modules/'.$module->id.'/reviews', $this->plan($owner))->assertForbidden();
    }

    public function test_input_snapshot_is_scoped_bounded_and_explicit_about_unavailable_measurements(): void
    {
        [$client, $owner, $module] = $this->workspace();
        $rows = [];
        for ($i = 1; $i <= 105; $i++) {
            $rows[] = ['client_id' => $client->id, 'client_module_id' => $module->id, 'request_key' => (string) Str::uuid(), 'request_hash' => str_repeat('a', 64), 'title' => 'Audit reference '.$i, 'scope' => 'Synthetic scope', 'criteria' => 'Synthetic criteria', 'planned_on' => '2026-12-20', 'auditor_user_id' => $owner->id, 'auditee_user_id' => $owner->id, 'auditor_name' => 'Synthetic', 'auditee_name' => 'Synthetic', 'independence_basis' => 'Fixture only', 'sources' => '{}', 'status' => 'accepted', 'version' => 1, 'created_at' => now(), 'updated_at' => now()];
        }
        DB::table('compliance_audit_runs')->insert($rows);
        $review = $this->review($module, $owner);
        $snapshot = $review->snapshot;
        $this->assertSame(105, $snapshot['audits']['total']);
        $this->assertCount(100, $snapshot['audits']['references']);
        $this->assertTrue($snapshot['audits']['truncated']);
        $this->assertArrayHasKey('captured_at', $snapshot);
        $this->assertStringContainsString('manual', strtolower($snapshot['limitations']));
        $this->get($this->url($module, $review))->assertOk()->assertSee('105')->assertSee('100');
    }

    public function test_draft_without_minutes_can_be_cancelled_but_actual_meetings_cannot_be_erased(): void
    {
        [, $owner, $module] = $this->workspace();
        $review = $this->review($module, $owner);
        $this->post($this->url($module, $review).'/cancel', $this->token($review))->assertRedirect();
        $this->assertSame('cancelled', $review->fresh()->status);
        $other = $this->review($module, $owner);
        $this->saveMinutes($module, $other, $owner);
        $this->post($this->url($module, $other).'/cancel', $this->token($other))->assertStatus(409);
    }

    public function test_snapshot_export_is_private_and_retains_original_decision_after_task_reschedule(): void
    {
        [, $owner, $module] = $this->workspace();
        $review = $this->review($module, $owner);
        $this->saveMinutes($module, $review, $owner, $owner);
        $this->publish($module, $review);
        $task = ComplianceTask::where('management_review_id', $review->id)->firstOrFail();
        $this->post('/portal/modules/'.$module->id.'/tasks/'.$task->id.'/reschedule', ['version' => $task->version, 'confirm' => 1, 'reason' => 'Explicit later implementation decision.', 'owner_user_id' => $owner->id, 'due_date' => '2027-01-15'])->assertRedirect();
        $response = $this->get($this->url($module, $review).'/snapshot')->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $data = $response->json();
        $this->assertSame('2026-12-24', $data['review']['data']['actions'][0]['due_date']);
        $this->assertSame('2027-01-15', $data['followups'][0]['due_date']);
        $this->assertNotEmpty($data['exported_at']);
        $this->assertSame('approved', $data['review']['status']);
    }

    public function test_people_search_pages_filters_and_old_form_values_are_available(): void
    {
        [$client, $owner, $module] = $this->workspace();
        $review = $this->review($module, $owner);
        $this->get('/portal/modules/'.$module->id.'/reviews?chair_search=%23'.$owner->id)->assertOk()->assertSee('December management review');
        $this->get($this->url($module, $review).'?owner_search=%23'.$owner->id)->assertOk()->assertSee('Review inputs')->assertSee('Save review draft');
        $this->get('/portal/modules/'.$module->id.'/reviews?filter=approved')->assertOk()->assertDontSee('December management review');
        $this->get('/portal/modules/'.$module->id)->assertOk()->assertSee('Management reviews');
        $this->from($this->url($module, $review))->post($this->url($module, $review).'/save', [...$this->plan($owner), ...$this->token($review), 'meeting' => ['held_on' => 'invalid', 'discussion' => 'Preserve this draft input.']])->assertSessionHasErrors('meeting.held_on')->assertSessionHasInput('meeting.discussion', 'Preserve this draft input.');
    }

    public function test_malformed_action_rows_and_nested_form_values_recover_without_server_errors(): void
    {
        [, $owner, $module] = $this->workspace();
        $review = $this->review($module, $owner);
        $url = $this->url($module, $review);
        foreach ([['invalid row'], 'invalid list'] as $actions) {
            $this->from($url)->post($url.'/save', [...$this->plan($owner), ...$this->token($review), 'actions' => $actions])->assertSessionHasErrors();
            $this->get($url)->assertOk();
        }
        $this->from($url)->post($url.'/save', [...$this->plan($owner), ...$this->token($review), 'title' => ['invalid'], 'chair_user_id' => ['invalid'], 'meeting' => ['discussion' => ['invalid']], 'actions' => [['title' => ['invalid']]]])->assertSessionHasErrors();
        $this->get($url)->assertOk();
        $this->assertSame('draft', $review->fresh()->status);
    }

    public function test_due_dates_and_meeting_dates_respect_explicit_timezone_and_supported_calendar(): void
    {
        [, $owner, $module] = $this->workspace();
        $this->travelTo(Carbon::parse('2026-12-23 20:00:00', 'UTC'));
        $review = $this->review($module, $owner);
        $minutes = $this->minutes($owner, $owner);
        $minutes['meeting']['held_on'] = '2026-12-24';
        $this->post($this->url($module, $review).'/save', [...$minutes, ...$this->token($review)])->assertRedirect();
        $this->publish($module, $review);
        $this->assertSame('approved', $review->fresh()->status);
    }

    public function test_stale_saves_and_bad_hashes_cannot_change_review_package(): void
    {
        [, $owner, $module] = $this->workspace();
        $review = $this->review($module, $owner);
        $old = $this->token($review);
        $this->saveMinutes($module, $review, $owner);
        $hash = $review->fresh()->content_hash;
        $this->post($this->url($module, $review).'/save', [...$this->plan($owner), ...$old])->assertStatus(409);
        $this->post($this->url($module, $review).'/submit', $this->token($review, ['content_hash' => str_repeat('0', 64)]))->assertStatus(409);
        $this->assertSame($hash, $review->fresh()->content_hash);
    }

    public function test_saved_draft_keeps_blank_followup_rows_available_without_javascript(): void
    {
        [, $owner, $module] = $this->workspace();
        $review = $this->review($module, $owner);
        $this->saveMinutes($module, $review, $owner, $owner);
        $response = $this->get($this->url($module, $review))->assertOk();
        $html = new \DOMDocument;
        @$html->loadHTML($response->getContent());
        $xpath = new \DOMXPath($html);
        $this->assertSame(4, $xpath->query('//div[@data-review-actions]/fieldset')->length);
        $this->assertSame(1, $xpath->query('//div[@data-review-actions]//input[@name="actions[1][title]" and @value=""]')->length);
        $minutes = $this->minutes($owner, $owner);
        $minutes['actions'][] = [...$minutes['actions'][0], 'title' => 'Second decision action'];
        $this->post($this->url($module, $review).'/save', [...$minutes, ...$this->token($review)])->assertRedirect();
        $this->assertCount(2, $review->fresh()->data['actions']);
    }
}
