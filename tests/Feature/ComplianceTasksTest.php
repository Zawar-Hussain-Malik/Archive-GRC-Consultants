<?php

namespace Tests\Feature;

use App\Models\ComplianceTask;
use App\Models\PortalNotification;
use App\Models\TaskSchedule;
use App\Services\Compliance\Tasks\TaskCalendar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\Support\EvidenceFixtures;
use Tests\Support\IsmsWorkspace;
use Tests\TestCase;

class ComplianceTasksTest extends TestCase
{
    use EvidenceFixtures;
    use IsmsWorkspace { setUp as workspaceSetUp; }
    use RefreshDatabase;

    protected function setUp(): void
    {
        $this->workspaceSetUp();
        Storage::fake('local');
        config(['documents.require_malware_scan' => false, 'documents.scanner_path' => null]);
        $this->travelTo(Carbon::parse('2026-12-13 12:00:00', 'UTC'));
    }

    private function schedule($module, $owner, array $extra = []): TaskSchedule
    {
        $this->post('/portal/modules/'.$module->id.'/tasks/schedules', [...$this->base($module), 'title' => 'Quarterly access review', 'instructions' => 'Perform the review and document actual results.', 'owner_user_id' => $owner->id, 'cadence' => 'months', 'interval' => 3, 'anchor_date' => '2026-12-20', 'timezone' => 'Asia/Karachi', 'remind_days_before' => 7, ...$extra])->assertSessionHasNoErrors()->assertRedirect();

        return TaskSchedule::where('client_module_id', $module->id)->latest('id')->firstOrFail();
    }

    private function exactTask(ComplianceTask $task, array $extra = []): array
    {
        $task->refresh();

        return ['version' => $task->version, 'submission_hash' => $task->submission_hash, 'confirm' => 1, 'reason' => 'Reviewed this exact task and operating result.', ...$extra];
    }

    public function test_anchored_monthly_recurrence_does_not_drift_after_short_month(): void
    {
        $this->travelTo(Carbon::parse('2026-01-30 12:00:00', 'UTC'));
        [, $owner,$module] = $this->workspace();
        $schedule = $this->schedule($module, $owner, ['cadence' => 'months', 'interval' => 1, 'anchor_date' => '2026-01-31']);
        $this->assertSame(['2026-01-31', '2026-02-28'], ComplianceTask::where('schedule_id', $schedule->id)->orderBy('due_date')->pluck('due_date')->map(fn ($d) => substr($d, 0, 10))->all());
        $this->travelTo(Carbon::parse('2026-03-02 12:00:00', 'UTC'));
        $this->artisan('compliance:run-tasks')->assertSuccessful();
        $this->assertDatabaseHas('compliance_tasks', ['schedule_id' => $schedule->id, 'due_date' => '2026-03-31']);
        $this->artisan('compliance:run-tasks')->assertSuccessful();
        $this->assertDatabaseCount('compliance_tasks', 3);
    }

    public function test_due_cutoff_respects_task_timezone_and_dst(): void
    {
        [, $owner,$module] = $this->workspace();
        $schedule = $this->schedule($module, $owner, ['cadence' => 'once', 'interval' => 1, 'anchor_date' => '2026-12-13']);
        $task = ComplianceTask::where('schedule_id', $schedule->id)->first();
        $this->assertSame('2026-12-13 19:00:00', $task->due_at->format('Y-m-d H:i:s'));
        $this->travelTo(Carbon::parse('2026-12-13 18:59:59', 'UTC'));
        $this->get('/portal/modules/'.$module->id.'/tasks?filter=overdue')->assertOk()->assertDontSee('Quarterly access review');
        $this->travelTo(Carbon::parse('2026-12-13 19:00:00', 'UTC'));
        $this->get('/portal/modules/'.$module->id.'/tasks?filter=overdue')->assertOk()->assertSee('Quarterly access review');
        $this->assertSame('2026-03-09 04:00:00', app(TaskCalendar::class)->cutoff('2026-03-08', 'America/New_York')->format('Y-m-d H:i:s'));
    }

    public function test_missed_periods_are_bounded_without_skipping_outstanding_work(): void
    {
        [, $owner,$module] = $this->workspace();
        $s = $this->schedule($module, $owner, ['cadence' => 'days', 'interval' => 1, 'anchor_date' => '2020-01-01']);
        $this->assertDatabaseCount('compliance_tasks', 100);
        $this->assertSame(100, $s->next_index);
        $this->artisan('compliance:run-tasks')->assertSuccessful();
        $this->assertDatabaseCount('compliance_tasks', 200);
        $this->assertDatabaseHas('compliance_tasks', ['schedule_id' => $s->id, 'sequence' => 100, 'due_date' => '2020-04-10', 'status' => 'open']);
    }

    public function test_schedule_owner_changes_do_not_rewrite_issued_tasks_and_pause_preserves_them(): void
    {
        [, $owner,$module] = $this->workspace();
        $s = $this->schedule($module, $owner, ['cadence' => 'years', 'interval' => 1]);
        $other = $module->client->clientUsers()->create(['name' => 'New owner', 'email' => 'new@example.test', 'password' => 'Synthetic-password123', 'role' => 'member', 'is_active' => true]);
        $url = '/portal/modules/'.$module->id.'/tasks/schedules/'.$s->id;
        $this->patch($url, ['version' => $s->version, 'title' => 'Updated review', 'instructions' => 'Review revised instructions', 'owner_user_id' => $other->id, 'remind_days_before' => 14, 'reason' => 'Delegate future periods'])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseHas('compliance_tasks', ['schedule_id' => $s->id, 'owner_user_id' => $owner->id, 'title' => 'Quarterly access review']);
        $this->post($url.'/pause', ['version' => $s->fresh()->version, 'reason' => 'Pause future generation', 'confirm' => 1])->assertRedirect();
        $this->travel(400)->days();
        $this->artisan('compliance:run-tasks')->assertSuccessful();
        $this->assertDatabaseCount('compliance_tasks', 1);
        $this->post($url.'/resume', ['version' => $s->fresh()->version, 'reason' => 'Resume and retain missed periods', 'confirm' => 1])->assertRedirect();
        $this->assertDatabaseHas('compliance_tasks', ['schedule_id' => $s->id, 'owner_user_id' => $other->id, 'title' => 'Updated review']);
    }

    public function test_owner_submits_and_client_approver_decides_exact_completion(): void
    {
        [, $owner,$module] = $this->workspace();
        $s = $this->schedule($module, $owner);
        $task = ComplianceTask::where('schedule_id', $s->id)->first();
        $url = '/portal/modules/'.$module->id.'/tasks/'.$task->id;
        $this->get($url)->assertOk()->assertSee('Quarterly access review');
        $this->post($url.'/submit', $this->exactTask($task, ['result' => 'Reviewed actual account population and documented removals.', 'performed_on' => '2026-12-13', 'evidence_reference' => 'Synthetic review report TEST-01']))->assertSessionHasNoErrors()->assertRedirect();
        $stale = $this->exactTask($task);
        $this->post($url.'/approve', $stale)->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame('completed', $task->fresh()->status);
        $this->post($url.'/approve', $stale)->assertStatus(409);
        $this->assertDatabaseHas('isms_events', ['subject_type' => 'task', 'subject_id' => $task->id, 'action' => 'approve']);
        $this->post($url.'/reopen', $this->exactTask($task))->assertRedirect();
        $this->assertSame('open', $task->fresh()->status);
        $this->assertDatabaseHas('isms_events', ['subject_type' => 'task', 'subject_id' => $task->id, 'action' => 'reopen']);
    }

    public function test_manager_cannot_approve_completion_and_cannot_impersonate_another_owner(): void
    {
        [$client,$owner,$module] = $this->workspace();
        $s = $this->schedule($module, $owner);
        $task = ComplianceTask::first();
        $manager = $client->clientUsers()->create(['name' => 'Manager', 'email' => 'manager@example.test', 'password' => 'Synthetic-password123', 'role' => 'member', 'is_active' => true]);
        $module->members()->create(['client_user_id' => $manager->id, 'role' => 'manager']);
        $this->actingAs($manager, 'client');
        $url = '/portal/modules/'.$module->id.'/tasks/'.$task->id;
        $this->post($url.'/submit', $this->exactTask($task, ['result' => 'Not my assigned work', 'performed_on' => '2026-12-13', 'evidence_reference' => 'Other person report']))->assertForbidden();
        $this->actingAs($owner, 'client');
        $this->post($url.'/submit', $this->exactTask($task, ['result' => 'Verified actual review results', 'performed_on' => '2026-12-13', 'evidence_reference' => 'Report TEST-01']))->assertRedirect();
        $this->actingAs($manager, 'client');
        $this->post($url.'/approve', $this->exactTask($task))->assertForbidden();
    }

    public function test_explicit_reschedule_and_reassignment_preserve_history_and_reject_stale_forms(): void
    {
        [, $owner,$module] = $this->workspace();
        $this->schedule($module, $owner);
        $task = ComplianceTask::first();
        $old = $this->exactTask($task);
        $url = '/portal/modules/'.$module->id.'/tasks/'.$task->id;
        $this->post($url.'/reschedule', [...$old, 'owner_user_id' => $owner->id, 'due_date' => '2026-12-28'])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame('2026-12-28', $task->fresh()->due_date->toDateString());
        $this->post($url.'/cancel', $old)->assertStatus(409);
        $this->post($url.'/cancel', $this->exactTask($task))->assertRedirect();
        $this->assertSame('cancelled', $task->fresh()->status);
        $this->assertDatabaseHas('isms_events', ['subject_type' => 'task', 'subject_id' => $task->id, 'action' => 'reschedule']);
    }

    public function test_local_reminders_are_daily_deduplicated_and_never_send_email(): void
    {
        [, $owner,$module] = $this->workspace();
        $owner->update(['notification_preferences' => ['portal_updates' => true, 'email_updates' => true]]);
        $this->schedule($module, $owner, ['cadence' => 'once', 'interval' => 1, 'anchor_date' => '2026-12-14']);
        Mail::fake();
        Notification::fake();
        $this->artisan('compliance:run-tasks')->assertSuccessful();
        $this->artisan('compliance:run-tasks')->assertSuccessful();
        $this->assertSame(1, $owner->portalNotifications()->where('type', 'compliance_task')->count());
        $this->travel(1)->days();
        $this->artisan('compliance:run-tasks')->assertSuccessful();
        $this->assertSame(2, $owner->portalNotifications()->where('type', 'compliance_task')->count());
        Mail::assertNothingSent();
        Notification::assertNothingSent();
    }

    public function test_in_review_tasks_notify_approvers_and_opted_out_or_inactive_owners_are_not_notified(): void
    {
        [$client,$owner,$module] = $this->workspace();
        $member = $client->clientUsers()->create(['name' => 'Assigned owner', 'email' => 'assigned@example.test', 'password' => 'Synthetic-password123', 'role' => 'member', 'is_active' => true, 'notification_preferences' => ['portal_updates' => false]]);
        $s = $this->schedule($module, $member, ['cadence' => 'once', 'interval' => 1, 'anchor_date' => '2026-12-14']);
        $task = ComplianceTask::first();
        $this->artisan('compliance:run-tasks')->assertSuccessful();
        $this->assertDatabaseCount('portal_notifications', 0);
        $this->actingAs($member, 'client');
        $this->post('/portal/modules/'.$module->id.'/tasks/'.$task->id.'/submit', $this->exactTask($task, ['result' => 'Actual operating review completed', 'performed_on' => '2026-12-13', 'evidence_reference' => 'Local report']))->assertRedirect();
        $this->artisan('compliance:run-tasks')->assertSuccessful();
        $this->assertSame(1, $owner->portalNotifications()->count());
        $this->assertSame(0, $member->portalNotifications()->count());
    }

    public function test_blocked_modules_hide_prior_notifications_and_stop_new_work(): void
    {
        [, $owner,$module] = $this->workspace();
        $this->schedule($module, $owner, ['cadence' => 'days', 'interval' => 1, 'anchor_date' => '2026-12-14']);
        $this->artisan('compliance:run-tasks')->assertSuccessful();
        $notice = $owner->portalNotifications()->firstOrFail();
        $count = ComplianceTask::count();
        $module->update(['access_status' => 'blocked']);
        $this->travel(3)->days();
        $this->artisan('compliance:run-tasks')->assertSuccessful();
        $this->assertSame($count, ComplianceTask::count());
        $this->get('/portal/notifications')->assertOk()->assertDontSee('Quarterly access review');
        $this->get('/portal/notifications/'.$notice->id)->assertNotFound();
        $this->get('/portal/modules/'.$module->id.'/tasks')->assertNotFound();
    }

    public function test_evidence_review_tasks_follow_only_current_approved_releases(): void
    {
        [$client,$owner,$module] = $this->workspace();
        $this->retention($client, $owner);
        $evidence = $this->upload($module);
        $this->artisan('compliance:run-tasks')->assertSuccessful();
        $this->assertDatabaseCount('compliance_tasks', 0);
        $this->approveEvidence($module, $evidence);
        $this->artisan('compliance:run-tasks')->assertSuccessful();
        $task = ComplianceTask::firstOrFail();
        $oldRevision = $evidence->fresh()->approved_revision_id;
        $this->assertSame($oldRevision, $task->evidence_revision_id);
        $this->assertSame('2027-01-13', $task->due_date->toDateString());
        $entry = $this->control($module);
        $this->patch('/portal/modules/'.$module->id.'/evidence/'.$evidence->id, $this->evidenceData($module, ['version' => $evidence->fresh()->version, 'review_due' => '2027-02-13', 'control_links' => [$this->controlLink($entry)]]))->assertRedirect();
        $this->artisan('compliance:run-tasks')->assertSuccessful();
        $this->assertDatabaseCount('compliance_tasks', 1);
        $this->approveEvidence($module, $evidence);
        $this->artisan('compliance:run-tasks')->assertSuccessful();
        $this->assertSame('superseded', $task->fresh()->status);
        $this->assertDatabaseCount('compliance_tasks', 2);
        $this->assertDatabaseHas('compliance_tasks', ['evidence_revision_id' => $evidence->fresh()->approved_revision_id, 'due_date' => '2027-02-13', 'status' => 'open']);
    }

    public function test_evidence_review_cannot_be_completed_or_rescheduled_outside_evidence_approval(): void
    {
        [$client,$owner,$module] = $this->workspace();
        $this->retention($client, $owner);
        $item = $this->upload($module);
        $this->approveEvidence($module, $item);
        $this->artisan('compliance:run-tasks')->assertSuccessful();
        $task = ComplianceTask::first();
        $this->post('/portal/modules/'.$module->id.'/tasks/'.$task->id.'/submit', $this->exactTask($task, ['result' => 'Shortcut', 'performed_on' => '2026-12-13', 'evidence_reference' => 'No review']))->assertStatus(409);
        $this->post('/portal/modules/'.$module->id.'/tasks/'.$task->id.'/reschedule', $this->exactTask($task, ['owner_user_id' => $owner->id, 'due_date' => '2028-01-01']))->assertStatus(409);
        $this->assertSame('2027-01-13', $item->fresh()->approvedRevision->data['review_due']);
    }

    public function test_foreign_tasks_and_owners_and_cached_inactive_writes_are_denied(): void
    {
        [, $owner,$module] = $this->workspace();
        $this->schedule($module, $owner);
        $task = ComplianceTask::first();
        [, $other,$foreign] = $this->workspace('Other tasks client');
        $this->get('/portal/modules/'.$foreign->id.'/tasks/'.$task->id)->assertNotFound();
        $this->actingAs($owner, 'client');
        $this->post('/portal/modules/'.$module->id.'/tasks/'.$task->id.'/reschedule', $this->exactTask($task, ['owner_user_id' => $other->id, 'due_date' => '2026-12-28']))->assertSessionHasErrors('owner_user_id');
        $owner->update(['role' => 'viewer']);
        $this->post('/portal/modules/'.$module->id.'/tasks/'.$task->id.'/cancel', $this->exactTask($task))->assertForbidden();
    }

    public function test_long_lead_windows_and_leap_year_anchors_are_supported(): void
    {
        [, $owner,$module] = $this->workspace();
        $s = $this->schedule($module, $owner, ['cadence' => 'weeks', 'interval' => 1, 'anchor_date' => '2027-01-20', 'remind_days_before' => 60]);
        $this->assertGreaterThan(1, ComplianceTask::where('schedule_id', $s->id)->count());
        $this->assertSame('2025-02-28', app(TaskCalendar::class)->date('2024-02-29', 'years', 1, 1));
        $this->assertSame('2028-02-29', app(TaskCalendar::class)->date('2024-02-29', 'years', 1, 4));
    }

    public function test_future_performed_dates_and_invalid_one_time_intervals_return_field_errors(): void
    {
        [, $owner,$module] = $this->workspace();
        $this->schedule($module, $owner);
        $task = ComplianceTask::first();
        $this->post('/portal/modules/'.$module->id.'/tasks/'.$task->id.'/submit', $this->exactTask($task, ['result' => 'Actual result', 'performed_on' => '2026-12-14', 'evidence_reference' => 'Report']))->assertSessionHasErrors('performed_on');
        $this->post('/portal/modules/'.$module->id.'/tasks/schedules', [...$this->base($module), 'title' => 'One time', 'instructions' => 'Do the activity', 'owner_user_id' => $owner->id, 'cadence' => 'once', 'interval' => 2, 'anchor_date' => '2026-12-20', 'timezone' => 'UTC', 'remind_days_before' => 7])->assertSessionHasErrors('interval');
        $this->assertSame('open', $task->fresh()->status);
    }

    public function test_stale_proof_blocks_task_approval_and_return_allows_a_fresh_submission(): void
    {
        [$client,$owner,$module] = $this->workspace();
        $this->retention($client, $owner);
        $item = $this->upload($module);
        $this->approveEvidence($module, $item);
        $this->schedule($module, $owner);
        $task = ComplianceTask::first();
        $url = '/portal/modules/'.$module->id.'/tasks/'.$task->id;
        $submission = ['result' => 'Actual results reviewed', 'performed_on' => '2026-12-13', 'evidence_reference' => 'Approved local report', 'evidence_revision_id' => $item->fresh()->approved_revision_id];
        $this->post($url.'/submit', $this->exactTask($task, $submission))->assertSessionHasNoErrors()->assertRedirect();
        $entry = $this->control($module);
        $this->patch('/portal/modules/'.$module->id.'/evidence/'.$item->id, $this->evidenceData($module, ['version' => $item->fresh()->version, 'notes' => 'Clarified approved report', 'control_links' => [$this->controlLink($entry)]]))->assertRedirect();
        $this->approveEvidence($module, $item);
        $this->post($url.'/approve', $this->exactTask($task))->assertStatus(409);
        $this->post($url.'/return', $this->exactTask($task))->assertRedirect();
        $this->post($url.'/submit', $this->exactTask($task, [...$submission, 'evidence_revision_id' => $item->fresh()->approved_revision_id]))->assertRedirect();
        $this->post($url.'/approve', $this->exactTask($task))->assertRedirect();
        $this->assertSame('completed', $task->fresh()->status);
    }

    public function test_reassignment_changes_reminder_recipient_without_resending_to_previous_owner(): void
    {
        [$client,$owner,$module] = $this->workspace();
        $this->schedule($module, $owner, ['cadence' => 'once', 'interval' => 1, 'anchor_date' => '2026-12-14']);
        $task = ComplianceTask::first();
        $this->artisan('compliance:run-tasks')->assertSuccessful();
        $next = $client->clientUsers()->create(['name' => 'Replacement owner', 'email' => 'replacement@example.test', 'password' => 'Synthetic-password123', 'role' => 'member', 'is_active' => true]);
        $this->post('/portal/modules/'.$module->id.'/tasks/'.$task->id.'/reschedule', $this->exactTask($task, ['owner_user_id' => $next->id, 'due_date' => '2026-12-14']))->assertRedirect();
        $this->artisan('compliance:run-tasks')->assertSuccessful();
        $this->artisan('compliance:run-tasks')->assertSuccessful();
        $this->assertSame(1, $owner->portalNotifications()->count());
        $this->assertSame(1, $next->portalNotifications()->count());
        $next->update(['is_active' => false]);
        $this->travel(1)->days();
        $this->artisan('compliance:run-tasks')->assertSuccessful();
        $this->assertSame(2, PortalNotification::where('type', 'compliance_task')->count());
        $this->get('/portal/modules/'.$module->id.'/tasks')->assertOk()->assertSee('Owner unavailable');
    }

    public function test_legacy_notifications_survive_revocation_while_scoped_notices_are_hidden(): void
    {
        [, $owner,$module] = $this->workspace();
        $owner->portalNotifications()->create(['type' => 'legacy', 'title' => 'Legacy engagement update', 'body' => 'Existing workflow remains available.']);
        $this->schedule($module, $owner, ['cadence' => 'once', 'interval' => 1, 'anchor_date' => '2026-12-14']);
        $this->artisan('compliance:run-tasks')->assertSuccessful();
        $module->update(['access_status' => 'blocked']);
        $this->get('/portal/notifications')->assertOk()->assertSee('Legacy engagement update')->assertDontSee('Quarterly access review');
        $this->assertSame(1, $owner->portalNotifications()->unread()->count());
        $this->get(route('portal.dashboard'))->assertOk()->assertSee('Legacy engagement update')->assertDontSee('Compliance reminder:');
    }

    public function test_withdrawn_evidence_is_not_counted_overdue_even_before_reconciliation(): void
    {
        [$client,$owner,$module] = $this->workspace();
        $this->retention($client, $owner);
        $item = $this->upload($module);
        $this->approveEvidence($module, $item);
        $this->artisan('compliance:run-tasks')->assertSuccessful();
        $task = ComplianceTask::first();
        $this->travel(32)->days();
        $this->assertSame(1, ComplianceTask::overdue()->count());
        $this->post('/portal/modules/'.$module->id.'/evidence/'.$item->id.'/withdraw', $this->exact($item))->assertRedirect();
        $this->assertSame(0, ComplianceTask::overdue()->count());
        $this->get('/portal/modules/'.$module->id.'/tasks/'.$task->id)->assertOk()->assertSee('Superseded');
        $this->artisan('compliance:run-tasks')->assertSuccessful();
        $this->assertSame('superseded', $task->fresh()->status);
    }

    public function test_replays_stale_schedule_edits_and_invalid_dates_cannot_change_cadence(): void
    {
        [, $owner,$module] = $this->workspace();
        $s = $this->schedule($module, $owner);
        $url = '/portal/modules/'.$module->id.'/tasks/schedules/'.$s->id;
        $data = ['version' => $s->version, 'title' => 'Updated title', 'instructions' => 'Same accountable activity', 'owner_user_id' => $owner->id, 'remind_days_before' => 5, 'reason' => 'Update lead'];
        $this->patch($url, $data)->assertRedirect();
        $this->patch($url, $data)->assertStatus(409);
        $this->patch($url, [...$data, 'version' => $s->fresh()->version, 'cadence' => 'days'])->assertSessionHasErrors('cadence');
        $task = ComplianceTask::first();
        $this->post('/portal/modules/'.$module->id.'/tasks/'.$task->id.'/reschedule', $this->exactTask($task, ['owner_user_id' => $owner->id, 'due_date' => 'January 1 2027']))->assertSessionHasErrors('due_date');
        $this->assertSame('months', $s->fresh()->cadence);
    }

    public function test_review_non_owner_approver_must_wait_for_named_owner_submission(): void
    {
        [$client,$owner,$module] = $this->workspace();
        $this->schedule($module, $owner);
        $task = ComplianceTask::first();
        $approver = $client->clientUsers()->create(['name' => 'Delegated approver', 'email' => 'approver@example.test', 'password' => 'Synthetic-password123', 'role' => 'member', 'is_active' => true]);
        $module->members()->create(['client_user_id' => $approver->id, 'role' => 'approver']);
        $url = '/portal/modules/'.$module->id.'/tasks/'.$task->id;
        $result = ['result' => 'Actual result', 'performed_on' => '2026-12-13', 'evidence_reference' => 'Reviewed report'];
        $this->actingAs($approver, 'client');
        $this->post($url.'/submit', $this->exactTask($task, $result))->assertForbidden();
        $this->get($url)->assertOk()->assertDontSee('Submit task completion');
        $this->actingAs($owner, 'client');
        $this->post($url.'/submit', $this->exactTask($task, $result))->assertRedirect();
        $this->actingAs($approver, 'client');
        $this->post($url.'/approve', $this->exactTask($task))->assertRedirect();
        $this->assertSame('completed', $task->fresh()->status);
    }

    public function test_review_skipped_civil_date_is_audited_without_blocking_other_work(): void
    {
        [$client,$owner,$module] = $this->workspace();
        $bad = $this->schedule($module, $owner, ['cadence' => 'days', 'interval' => 1, 'anchor_date' => '2011-09-01', 'timezone' => 'Pacific/Apia']);
        $other = $this->schedule($module, $owner, ['title' => 'Unrelated operating task', 'cadence' => 'once', 'interval' => 1, 'anchor_date' => '2026-12-14']);
        $this->retention($client, $owner);
        $item = $this->upload($module);
        $this->approveEvidence($module, $item);
        $this->artisan('compliance:run-tasks')->assertSuccessful();
        $adjusted = ComplianceTask::where('schedule_id', $bad->id)->where('sequence', 120)->firstOrFail();
        $this->assertSame('2011-12-31', $adjusted->due_date->toDateString());
        $this->assertSame('2011-12-30', $adjusted->origin['scheduled_due_date']);
        $this->assertNotEmpty($adjusted->origin['calendar_adjustment']);
        $this->assertSame(200, $bad->fresh()->next_index);
        $this->assertDatabaseHas('compliance_tasks', ['evidence_revision_id' => $item->fresh()->approved_revision_id]);
        $unrelated = $other->tasks()->first();
        $this->assertSame(1, PortalNotification::where('data->task_id', $unrelated->id)->count());
        $this->assertDatabaseHas('isms_events', ['subject_type' => 'task', 'subject_id' => $adjusted->id, 'action' => 'calendar_adjusted']);
    }

    public function test_review_legacy_unrepresentable_evidence_deadline_is_flagged_not_poisoned(): void
    {
        [$client,$owner,$module] = $this->workspace();
        $this->retention($client, $owner);
        $item = $this->upload($module);
        $this->approveEvidence($module, $item);
        $old = $item->fresh()->approvedRevision;
        $data = $old->data;
        $data['review_due'] = '9999-12-31';
        $hash = hash('sha256', json_encode($data));
        $legacy = $item->revisions()->create(['artifact_id' => $old->artifact_id, 'number' => 2, 'data' => $data, 'content_hash' => $hash, 'change_reason' => 'Legacy data before supported deadline validation.', 'created_by' => $owner->id, 'created_by_name' => $owner->name]);
        foreach ($old->links as $link) {
            $copy = $link->replicate();
            $copy->revision_id = $legacy->id;
            $copy->save();
        }
        $legacy->decisions()->create(['decision' => 'approve', 'actor_id' => $owner->id, 'actor_name' => $owner->name, 'reason' => 'Legacy approval fixture', 'content_hash' => $hash]);
        $item->update(['latest_revision_id' => $legacy->id, 'approved_revision_id' => $legacy->id, 'status' => 'approved']);
        $this->schedule($module, $owner, ['cadence' => 'once', 'interval' => 1, 'anchor_date' => '2026-12-14']);
        $this->artisan('compliance:run-tasks')->assertSuccessful();
        $task = ComplianceTask::where('evidence_revision_id', $legacy->id)->firstOrFail();
        $this->assertSame('blocked', $task->status);
        $this->assertNotEmpty($task->origin['calendar_issue']);
        $this->assertSame(1, PortalNotification::where('data->task_id', $task->id)->count());
        $this->assertSame(2, ComplianceTask::outstanding()->count());
        $this->get('/portal/modules/'.$module->id.'/tasks/'.$task->id)->assertOk()->assertSee('Calendar needs attention');
    }

    public function test_review_out_of_range_dates_are_rejected_before_ingestion(): void
    {
        [$client,$owner,$module] = $this->workspace();
        $this->post('/portal/modules/'.$module->id.'/tasks/schedules', [...$this->base($module), 'title' => 'Out of range', 'instructions' => 'Do not issue an invalid cutoff', 'owner_user_id' => $owner->id, 'cadence' => 'once', 'interval' => 1, 'anchor_date' => '9999-12-31', 'timezone' => 'UTC', 'remind_days_before' => 7])->assertSessionHasErrors('anchor_date');
        $this->retention($client, $owner);
        $entry = $this->control($module);
        $this->post('/portal/modules/'.$module->id.'/evidence', $this->evidenceData($module, ['review_due' => '9999-12-31', 'control_links' => [$this->controlLink($entry)], 'document' => UploadedFile::fake()->createWithContent('report.txt', 'Synthetic report')]))->assertSessionHasErrors('review_due');
        $this->assertDatabaseCount('evidence_items', 0);
    }

    public function test_review_early_completion_notifies_approver_before_due_reminder_window(): void
    {
        [, $owner,$module] = $this->workspace();
        $this->schedule($module, $owner, ['anchor_date' => '2027-06-01', 'cadence' => 'once', 'interval' => 1]);
        $task = ComplianceTask::first();
        $this->post('/portal/modules/'.$module->id.'/tasks/'.$task->id.'/submit', $this->exactTask($task, ['result' => 'Activity actually completed ahead of due date', 'performed_on' => '2026-12-13', 'evidence_reference' => 'Verified early result']))->assertRedirect();
        $this->artisan('compliance:run-tasks')->assertSuccessful();
        $this->assertSame(1, $owner->portalNotifications()->where('type', 'compliance_task')->count());
    }

    private function optionCount(string $html, string $name, string $value): int
    {
        $before = libxml_use_internal_errors(true);
        $dom = new \DOMDocument;
        try {
            $dom->loadHTML($html, LIBXML_NONET);

            return (new \DOMXPath($dom))->query('//select[@name="'.$name.'"]/option[@value="'.$value.'"]')->length;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($before);
        }
    }

    public function test_review_inactive_owner_requires_explicit_reassignment_and_source_guidance(): void
    {
        [$client,$owner,$module] = $this->workspace();
        $assigned = $client->clientUsers()->create(['name' => 'Departed owner', 'email' => 'departed@example.test', 'password' => 'Synthetic-password123', 'role' => 'member', 'is_active' => true]);
        $this->schedule($module, $assigned);
        $task = ComplianceTask::first();
        $assigned->update(['is_active' => false]);
        $html = $this->get('/portal/modules/'.$module->id.'/tasks/'.$task->id)->assertOk()->getContent();
        $this->assertSame(1, $this->optionCount($html, 'owner_user_id', ''));
        $this->post('/portal/modules/'.$module->id.'/tasks/'.$task->id.'/reschedule', $this->exactTask($task, ['owner_user_id' => '', 'due_date' => '2026-12-28']))->assertSessionHasErrors('owner_user_id');
        $this->assertSame($assigned->id, $task->fresh()->owner_user_id);
        $this->retention($client, $owner);
        $item = $this->upload($module);
        $this->approveEvidence($module, $item);
        $this->artisan('compliance:run-tasks')->assertSuccessful();
        $source = ComplianceTask::whereNotNull('evidence_revision_id')->first();
        $owner->update(['is_active' => false]);
        $assigned->update(['is_active' => true]);
        $this->actingAs($assigned->fresh(), 'client');
        $this->get('/portal/modules/'.$module->id.'/tasks/'.$source->id)->assertOk()->assertSee('Revise the owner through source evidence')->assertDontSee('manager must reassign');
    }

    public function test_review_exact_id_search_reaches_owners_and_evidence_beyond_name_caps(): void
    {
        [$client,$owner,$module] = $this->workspace();
        $rows = [];
        for ($i = 0; $i < 101; $i++) {
            $rows[] = ['client_id' => $client->id, 'name' => 'Identical owner', 'email' => 'same-'.$i.'@example.test', 'password' => $owner->password, 'role' => 'member', 'is_active' => true];
        }DB::table('client_users')->insert($rows);
        $id = $client->clientUsers()->max('id');
        $html = $this->get('/portal/modules/'.$module->id.'/tasks/schedules?owner_search=%23'.$id)->assertOk()->getContent();
        $this->assertSame(1, $this->optionCount($html, 'owner_user_id', (string) $id));
        $this->retention($client, $owner);
        $item = $this->upload($module);
        $this->approveEvidence($module, $item);
        $this->schedule($module, $owner);
        $task = ComplianceTask::first();
        $html = $this->get('/portal/modules/'.$module->id.'/tasks/'.$task->id.'?evidence_search=%23'.$item->fresh()->approved_revision_id)->assertOk()->getContent();
        $this->assertSame(1, $this->optionCount($html, 'evidence_revision_id', (string) $item->fresh()->approved_revision_id));
    }

    public function test_review_zero_evidence_reference_is_not_recorded_as_a_valid_optional_proof(): void
    {
        [, $owner,$module] = $this->workspace();
        $this->schedule($module, $owner);
        $task = ComplianceTask::first();
        $this->post('/portal/modules/'.$module->id.'/tasks/'.$task->id.'/submit', $this->exactTask($task, ['result' => 'Actual activity', 'performed_on' => '2026-12-13', 'evidence_reference' => 'A separate report', 'evidence_revision_id' => 0]))->assertSessionHasErrors('evidence_revision_id');
        $this->assertSame('open', $task->fresh()->status);
    }

    public function test_review_existing_source_reconciliation_has_bounded_query_cost(): void
    {
        [$client,$owner,$module] = $this->workspace();
        $this->retention($client, $owner);
        for ($i = 0; $i < 25; $i++) {
            Cache::flush();
            $item = $this->upload($module);
            $this->approveEvidence($module, $item);
        }
        $this->artisan('compliance:run-tasks')->assertSuccessful();
        DB::flushQueryLog();
        DB::enableQueryLog();
        try {
            $this->artisan('compliance:run-tasks')->assertSuccessful();
            $count = count(DB::getQueryLog());
        } finally {
            DB::disableQueryLog();
        }
        $this->assertLessThan(30, $count, 'Already issued sources should not require per-release owner and task lookups.');
        $this->assertDatabaseCount('compliance_tasks', 25);
    }

    public function test_review_one_invalid_schedule_does_not_roll_back_unrelated_reminders(): void
    {
        [, $owner,$module] = $this->workspace();
        $bad = $this->schedule($module, $owner, ['cadence' => 'once', 'interval' => 1, 'anchor_date' => '2026-12-14']);
        $other = $this->schedule($module, $owner, ['title' => 'Unaffected reminder', 'cadence' => 'once', 'interval' => 1, 'anchor_date' => '2026-12-14']);
        DB::table('task_schedules')->where('id', $bad->id)->update(['timezone' => 'Invalid/LegacyZone']);
        $this->artisan('compliance:run-tasks')->assertExitCode(1);
        $this->assertSame(1, PortalNotification::where('data->task_id', $other->tasks()->first()->id)->count());
        $this->assertNotEmpty($bad->fresh()->generation_error);
    }

    public function test_long_evidence_titles_and_due_dates_after_2038_work_on_both_databases(): void
    {
        [$client,$owner,$module] = $this->workspace();
        $this->retention($client, $owner);
        $item = $this->upload($module, ['title' => str_repeat('R', 255)]);
        $this->approveEvidence($module, $item);
        $this->schedule($module, $owner, ['cadence' => 'once', 'interval' => 1, 'anchor_date' => '2040-01-01']);
        $this->artisan('compliance:run-tasks')->assertSuccessful();
        $this->assertDatabaseCount('compliance_tasks', 2);
        $this->assertLessThanOrEqual(255, mb_strlen(ComplianceTask::whereNotNull('evidence_revision_id')->first()->title));
        $this->assertSame('2040-01-01', ComplianceTask::whereNotNull('schedule_id')->first()->due_date->toDateString());
    }
}
