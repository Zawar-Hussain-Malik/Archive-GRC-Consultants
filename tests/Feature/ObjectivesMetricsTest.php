<?php

namespace Tests\Feature;

use App\Models\ComplianceTask;
use App\Models\ManagementReview;
use App\Models\ObjectivePeriod;
use App\Models\PerformanceObjective;
use App\Services\Compliance\Metrics\MetricValue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Support\EvidenceFixtures;
use Tests\Support\IsmsWorkspace;
use Tests\TestCase;

class ObjectivesMetricsTest extends TestCase
{
    use EvidenceFixtures;
    use IsmsWorkspace { setUp as workspaceSetUp; }
    use RefreshDatabase;

    protected function setUp(): void
    {
        $this->workspaceSetUp();
        $this->travelTo(Carbon::parse('2026-12-23 12:00:00', 'UTC'));
    }

    private function person($client)
    {
        return $client->clientUsers()->create(['name' => 'Metric owner <sample>', 'email' => Str::uuid().'@example.test', 'password' => 'Synthetic-metric!123', 'role' => 'member', 'is_active' => true]);
    }

    private function definition($owner, array $extra = []): array
    {
        return ['request_key' => (string) Str::uuid(), 'title' => 'Patching coverage', 'purpose' => 'Track timely remediation for in-scope endpoints.', 'scope' => 'Managed consulting laptops', 'owner_user_id' => $owner->id, 'method' => 'Count compliant in-scope endpoints divided by measured population; report the population and limitations.', 'data_source' => 'Reviewed endpoint inventory export', 'unit' => 'percent', 'comparator' => 'at_least', 'target_low' => '95', 'target_high' => '', 'first_due_date' => '2026-12-24', 'cadence' => 'months', 'interval' => 1, 'timezone' => 'Asia/Karachi', 'remind_days_before' => 7, 'reason' => 'Define the objective and reproducible measurement method.', ...$extra];
    }

    private function objective($module, $owner, array $extra = []): PerformanceObjective
    {
        $this->post('/portal/modules/'.$module->id.'/objectives', $this->definition($owner, $extra))->assertSessionHasNoErrors()->assertRedirect();

        return PerformanceObjective::where('client_module_id', $module->id)->latest('id')->firstOrFail();
    }

    private function url($module, $objective): string
    {
        return '/portal/modules/'.$module->id.'/objectives/'.$objective->id;
    }

    private function token($record, array $extra = []): array
    {
        $record->refresh();

        return ['version' => $record->version, 'content_hash' => $record->content_hash, 'confirm' => 1, 'reason' => 'Reviewed this exact objective or measurement decision.', ...$extra];
    }

    private function approveObjective($module, $objective): void
    {
        foreach (['submit', 'approve'] as $action) {
            $this->post($this->url($module, $objective).'/'.$action, $this->token($objective))->assertSessionHasNoErrors()->assertRedirect();
        }
    }

    private function period($objective): ObjectivePeriod
    {
        return ObjectivePeriod::where('objective_id', $objective->id)->orderBy('sequence')->firstOrFail();
    }

    private function periodUrl($module, $objective, $period): string
    {
        return $this->url($module, $objective).'/periods/'.$period->id;
    }

    private function periodToken($period, array $extra = []): array
    {
        $period->refresh();

        return ['version' => $period->version, 'measurement_id' => $period->latest_measurement_id, 'content_hash' => $period->latestMeasurement?->content_hash, 'confirm' => 1, 'reason' => 'Review actual coverage, value, evidence and interpretation.', ...$extra];
    }

    private function measurementInput(array $extra = []): array
    {
        return ['period_start' => '2026-12-01', 'period_end' => '2026-12-23', 'observed_on' => '2026-12-23', 'value' => '96', 'interpretation' => '96 of 100 sampled endpoints met the approved method; five remote devices were unavailable and excluded as disclosed.', 'evidence_reference' => 'Synthetic endpoint export EP-23 and population sheet', ...$extra];
    }

    private function followup($owner): array
    {
        return ['followup_owner_user_id' => $owner->id, 'followup_due_date' => '2026-12-30', 'followup_action' => 'Investigate unpatched devices and record remediation decisions.'];
    }

    public function test_approved_definition_generates_owned_source_obligation_and_missing_is_not_met(): void
    {
        [, $owner, $module] = $this->workspace();
        $objective = $this->objective($module, $owner);
        $this->assertDatabaseCount('objective_periods', 0);
        $this->approveObjective($module, $objective);
        $period = $this->period($objective);
        $task = ComplianceTask::where('objective_period_id', $period->id)->firstOrFail();
        $this->assertSame('2026-12-24', $period->due_date->toDateString());
        $this->assertSame('2026-12-24 19:00:00', $task->due_at->format('Y-m-d H:i:s'));
        $this->assertNull($period->approved_measurement_id);
        $this->get($this->url($module, $objective))->assertOk()->assertSee('No reviewed result');
        $this->assertDatabaseCount('objective_measurements', 0);
    }

    public function test_exact_actual_result_is_reviewed_against_frozen_definition_and_source_task_completes(): void
    {
        [, $owner, $module] = $this->workspace();
        $objective = $this->objective($module, $owner);
        $this->approveObjective($module, $objective);
        $period = $this->period($objective);
        $url = $this->periodUrl($module, $objective, $period);
        $this->post($url.'/submit', [...$this->measurementInput(), ...$this->periodToken($period)])->assertSessionHasNoErrors()->assertRedirect();
        $measurement = $period->fresh()->latestMeasurement;
        $this->assertSame('96.000000', $measurement->data['value']);
        $this->assertSame($objective->content_hash, $measurement->data['definition_hash']);
        $this->assertSame('met', $measurement->outcome);
        $old = $this->periodToken($period);
        $this->post($url.'/approve', $old)->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame($measurement->id, $period->fresh()->approved_measurement_id);
        $this->assertDatabaseHas('compliance_tasks', ['objective_period_id' => $period->id, 'status' => 'completed']);
        $this->post($url.'/approve', $old)->assertStatus(409);
        $this->assertDatabaseCount('objective_measurements', 1);
    }

    public function test_decimal_boundaries_zero_negative_values_and_between_are_exact(): void
    {
        foreach ([
            ['0', 'at_least', '0', null, true], ['-0.000001', 'at_least', '0', null, false],
            ['95.000001', 'at_most', '95', null, false], ['95.000000', 'at_most', '95', null, true],
            ['-1.000001', 'between', '-1.000001', '0.000001', true], ['0.000001', 'between', '-1.000001', '0.000001', true],
            ['0.000002', 'between', '-1.000001', '0.000001', false], ['999999999.999999', 'at_least', '999999999.999998', null, true],
        ] as [$value, $comparator, $low, $high, $expected]) {
            $this->assertSame($expected, MetricValue::compare($value, ['comparator' => $comparator, 'target_low' => $low, 'target_high' => $high]));
        }
    }

    public function test_invalid_numeric_definitions_and_reversed_bounds_are_rejected(): void
    {
        [, $owner, $module] = $this->workspace();
        foreach (['NaN', '1e3', '1000000000', '1.0000001', '1,000'] as $value) {
            $this->post('/portal/modules/'.$module->id.'/objectives', $this->definition($owner, ['target_low' => $value]))->assertSessionHasErrors('target_low');
        }
        $this->post('/portal/modules/'.$module->id.'/objectives', $this->definition($owner, ['comparator' => 'between', 'target_low' => '5', 'target_high' => '4']))->assertSessionHasErrors('target_high');
        $this->assertDatabaseCount('performance_objectives', 0);
    }

    public function test_missed_target_requires_owned_followup_and_issues_it_only_at_approval(): void
    {
        [, $owner, $module] = $this->workspace();
        $objective = $this->objective($module, $owner);
        $this->approveObjective($module, $objective);
        $period = $this->period($objective);
        $url = $this->periodUrl($module, $objective, $period);
        $this->post($url.'/submit', [...$this->measurementInput(['value' => '90']), ...$this->periodToken($period)])->assertSessionHasErrors(['followup_owner_user_id', 'followup_due_date', 'followup_action']);
        $this->post($url.'/submit', [...$this->measurementInput(['value' => '90']), ...$this->followup($owner), ...$this->periodToken($period)])->assertRedirect();
        $measurement = $period->fresh()->latestMeasurement;
        $this->assertSame('missed', $measurement->outcome);
        $this->assertDatabaseMissing('compliance_tasks', ['objective_measurement_id' => $measurement->id]);
        $this->post($url.'/approve', $this->periodToken($period))->assertRedirect();
        $this->assertDatabaseHas('compliance_tasks', ['objective_measurement_id' => $measurement->id, 'status' => 'open', 'owner_user_id' => $owner->id]);
        $this->assertSame('missed', $measurement->fresh()->outcome);
    }

    public function test_only_named_owner_submits_and_only_programme_approver_reviews(): void
    {
        [$client, $owner, $module] = $this->workspace();
        $member = $this->person($client);
        $objective = $this->objective($module, $member);
        $this->approveObjective($module, $objective);
        $period = $this->period($objective);
        $url = $this->periodUrl($module, $objective, $period);
        $this->post($url.'/submit', [...$this->measurementInput(), ...$this->periodToken($period)])->assertForbidden();
        $this->actingAs($member, 'client')->post($url.'/submit', [...$this->measurementInput(), ...$this->periodToken($period)])->assertRedirect();
        $this->post($url.'/approve', $this->periodToken($period))->assertForbidden();
    }

    public function test_published_targets_and_methods_cannot_be_rewritten_after_results_are_known(): void
    {
        [, $owner, $module] = $this->workspace();
        $objective = $this->objective($module, $owner);
        $this->approveObjective($module, $objective);
        $hash = $objective->fresh()->content_hash;
        $this->post($this->url($module, $objective).'/save', [...$this->definition($owner, ['target_low' => '1']), ...$this->token($objective)])->assertStatus(409);
        $this->assertSame($hash, $objective->fresh()->content_hash);
    }

    public function test_returned_or_withdrawn_results_preserve_versions_and_never_default_to_achieved(): void
    {
        [, $owner, $module] = $this->workspace();
        $objective = $this->objective($module, $owner);
        $this->approveObjective($module, $objective);
        $period = $this->period($objective);
        $url = $this->periodUrl($module, $objective, $period);
        $this->post($url.'/submit', [...$this->measurementInput(), ...$this->periodToken($period)])->assertRedirect();
        $first = $period->fresh()->latestMeasurement;
        $this->post($url.'/return', $this->periodToken($period))->assertRedirect();
        $this->post($url.'/submit', [...$this->measurementInput(['value' => '97']), ...$this->periodToken($period)])->assertRedirect();
        $this->post($url.'/approve', $this->periodToken($period))->assertRedirect();
        $this->post($url.'/withdraw', $this->periodToken($period))->assertRedirect();
        $this->assertNull($period->fresh()->approved_measurement_id);
        $this->assertSame('96.000000', $first->fresh()->data['value']);
        $this->assertDatabaseCount('objective_measurements', 2);
        $this->assertDatabaseHas('compliance_tasks', ['objective_period_id' => $period->id, 'status' => 'open']);
        $this->get($url)->assertOk()->assertSee('No reviewed result');
    }

    public function test_source_measurement_tasks_cannot_be_completed_cancelled_or_rescheduled_directly(): void
    {
        [, $owner, $module] = $this->workspace();
        $objective = $this->objective($module, $owner);
        $this->approveObjective($module, $objective);
        $period = $this->period($objective);
        $task = ComplianceTask::where('objective_period_id', $period->id)->firstOrFail();
        foreach (['submit', 'cancel', 'reschedule', 'approve'] as $action) {
            $this->post('/portal/modules/'.$module->id.'/tasks/'.$task->id.'/'.$action, ['version' => $task->version, 'confirm' => 1, 'reason' => 'Try bypassing the measurement source.'])->assertStatus(409);
        }
        $this->get('/portal/modules/'.$module->id.'/tasks/'.$task->id)->assertOk()->assertSee('Source objective measurement')->assertDontSee('Submit task completion');
    }

    public function test_calendar_anchor_pause_and_resume_retain_periods_without_fabricating_values(): void
    {
        $this->travelTo(Carbon::parse('2026-01-30 12:00:00', 'UTC'));
        [, $owner, $module] = $this->workspace();
        $objective = $this->objective($module, $owner, ['first_due_date' => '2026-01-31']);
        $this->approveObjective($module, $objective);
        $this->assertSame(['2026-01-31', '2026-02-28'], $objective->periods()->orderBy('sequence')->get()->map(fn ($p) => $p->due_date->toDateString())->all());
        $this->post($this->url($module, $objective).'/pause', $this->token($objective))->assertRedirect();
        $this->travelTo(Carbon::parse('2026-04-01 12:00:00', 'UTC'));
        $this->artisan('compliance:run-tasks')->assertSuccessful();
        $this->assertSame(2, $objective->periods()->count());
        $this->post($this->url($module, $objective).'/resume', $this->token($objective))->assertRedirect();
        $this->assertDatabaseHas('objective_periods', ['objective_id' => $objective->id, 'due_date' => '2026-03-31', 'status' => 'open']);
        $this->assertDatabaseCount('objective_measurements', 0);
    }

    public function test_backfill_is_bounded_and_retirement_keeps_existing_overdue_obligations(): void
    {
        [, $owner, $module] = $this->workspace();
        $objective = $this->objective($module, $owner, ['cadence' => 'days', 'first_due_date' => '2020-01-01']);
        $this->approveObjective($module, $objective);
        $this->assertSame(100, $objective->periods()->count());
        $this->post($this->url($module, $objective).'/retire', $this->token($objective))->assertRedirect();
        $this->artisan('compliance:run-tasks')->assertSuccessful();
        $this->assertSame(100, $objective->periods()->count());
        $this->get($this->url($module, $objective))->assertOk()->assertSee('Overdue');
    }

    public function test_future_actual_data_and_incomplete_proof_cannot_be_submitted(): void
    {
        [, $owner, $module] = $this->workspace();
        $objective = $this->objective($module, $owner);
        $this->approveObjective($module, $objective);
        $period = $this->period($objective);
        $url = $this->periodUrl($module, $objective, $period);
        $this->post($url.'/submit', [...$this->measurementInput(['period_end' => '2026-12-24', 'observed_on' => '2026-12-24', 'value' => '']), ...$this->periodToken($period)])->assertSessionHasErrors(['observed_on', 'value']);
        $this->post($url.'/submit', [...$this->measurementInput(['evidence_reference' => '', 'interpretation' => '']), ...$this->periodToken($period)])->assertSessionHasErrors(['evidence_reference', 'interpretation']);
        $this->assertDatabaseCount('objective_measurements', 0);
    }

    public function test_invalid_followup_owner_at_approval_rolls_back_source_completion_and_followup(): void
    {
        [$client, $owner, $module] = $this->workspace();
        $other = $this->person($client);
        $objective = $this->objective($module, $owner);
        $this->approveObjective($module, $objective);
        $period = $this->period($objective);
        $url = $this->periodUrl($module, $objective, $period);
        $this->post($url.'/submit', [...$this->measurementInput(['value' => '80']), ...$this->followup($other), ...$this->periodToken($period)])->assertRedirect();
        $other->update(['is_active' => false]);
        $this->post($url.'/approve', $this->periodToken($period))->assertSessionHasErrors('owner_user_id');
        $this->assertNull($period->fresh()->approved_measurement_id);
        $this->assertDatabaseHas('compliance_tasks', ['objective_period_id' => $period->id, 'status' => 'in_review']);
        $this->assertDatabaseCount('compliance_tasks', $objective->periods()->count());
    }

    public function test_cross_tenant_nested_ids_and_owners_cannot_be_used(): void
    {
        [, $owner, $module] = $this->workspace();
        $objective = $this->objective($module, $owner);
        $this->approveObjective($module, $objective);
        $period = $this->period($objective);
        [, $otherOwner, $otherModule] = $this->workspace('Foreign metric client');
        $this->get($this->url($otherModule, $objective))->assertNotFound();
        $this->get($this->periodUrl($otherModule, $objective, $period))->assertNotFound();
        $this->get($this->url($module, $objective).'/snapshot')->assertNotFound();
        $this->actingAs($owner, 'client')->post('/portal/modules/'.$module->id.'/objectives', $this->definition($otherOwner))->assertSessionHasErrors('owner_user_id');
    }

    public function test_suspension_blocking_archived_clients_and_base_viewers_are_enforced(): void
    {
        [$client, $owner, $module] = $this->workspace();
        $objective = $this->objective($module, $owner);
        $module->update(['access_status' => 'suspended']);
        $this->get($this->url($module, $objective))->assertOk();
        $this->post($this->url($module, $objective).'/submit', $this->token($objective))->assertForbidden();
        $module->update(['access_status' => 'blocked']);
        $this->get($this->url($module, $objective))->assertNotFound();
        $module->update(['access_status' => 'granted']);
        $owner->update(['role' => 'viewer']);
        $this->post($this->url($module, $objective).'/approve', $this->token($objective))->assertForbidden();
        $owner->update(['role' => 'account_owner']);
        $client->update(['status' => 'archived']);
        $this->post('/portal/modules/'.$module->id.'/objectives', $this->definition($owner))->assertForbidden();
    }

    public function test_definition_replay_stale_save_and_return_are_exact_and_do_not_duplicate_periods(): void
    {
        [, $owner, $module] = $this->workspace();
        $data = $this->definition($owner);
        $this->post('/portal/modules/'.$module->id.'/objectives', $data)->assertRedirect();
        $this->post('/portal/modules/'.$module->id.'/objectives', $data)->assertRedirect();
        $this->post('/portal/modules/'.$module->id.'/objectives', [...$data, 'target_low' => '90'])->assertStatus(409);
        $objective = PerformanceObjective::firstOrFail();
        $old = $this->token($objective);
        $this->post($this->url($module, $objective).'/save', [...$data, ...$old, 'target_low' => '94'])->assertRedirect();
        $this->post($this->url($module, $objective).'/submit', $old)->assertStatus(409);
        $this->post($this->url($module, $objective).'/submit', $this->token($objective))->assertRedirect();
        $this->post($this->url($module, $objective).'/return', $this->token($objective))->assertRedirect();
        $this->assertSame('draft', $objective->fresh()->status);
        $this->approveObjective($module, $objective);
        $count = $objective->periods()->count();
        $this->artisan('compliance:run-tasks')->assertSuccessful();
        $this->assertSame($count, $objective->periods()->count());
    }

    public function test_period_cancellation_is_explicit_without_recording_achievement(): void
    {
        [, $owner, $module] = $this->workspace();
        $objective = $this->objective($module, $owner);
        $this->approveObjective($module, $objective);
        $period = $this->period($objective);
        $this->post($this->periodUrl($module, $objective, $period).'/cancel', $this->periodToken($period))->assertRedirect();
        $this->assertSame('cancelled', $period->fresh()->status);
        $this->assertNull($period->approved_measurement_id);
        $this->assertDatabaseHas('compliance_tasks', ['objective_period_id' => $period->id, 'status' => 'cancelled']);
    }

    public function test_source_reminders_are_local_deduplicated_and_missing_periods_become_overdue(): void
    {
        [, $owner, $module] = $this->workspace();
        $objective = $this->objective($module, $owner, ['cadence' => 'once']);
        $this->approveObjective($module, $objective);
        Mail::fake();
        $this->artisan('compliance:run-tasks')->assertSuccessful();
        $this->artisan('compliance:run-tasks')->assertSuccessful();
        $this->assertSame(1, $owner->portalNotifications()->count());
        $this->travel(3)->days();
        $this->get($this->url($module, $objective))->assertOk()->assertSee('Overdue')->assertSee('No reviewed result');
        Mail::assertNothingSent();
    }

    public function test_bad_calendar_definition_is_isolated_from_other_reminders_and_retains_cursor(): void
    {
        [, $owner, $module] = $this->workspace();
        $bad = $this->objective($module, $owner, ['cadence' => 'once']);
        $this->approveObjective($module, $bad);
        $other = $this->objective($module, $owner, ['cadence' => 'once', 'title' => 'Independent objective']);
        $this->approveObjective($module, $other);
        $bad->refresh();
        $data = $bad->data;
        $data['cadence'] = 'broken';
        $bad->update(['data' => $data, 'next_index' => 0]);
        $this->artisan('compliance:run-tasks')->assertFailed();
        $this->assertNotNull($bad->fresh()->generation_error);
        $this->assertSame(0, $bad->fresh()->next_index);
        $this->assertTrue($owner->portalNotifications()->where('title', 'like', '%Independent objective%')->exists());
    }

    public function test_management_review_captures_actual_reviewed_values_without_rewriting_old_pack(): void
    {
        [, $owner, $module] = $this->workspace();
        $objective = $this->objective($module, $owner, ['cadence' => 'once']);
        $this->approveObjective($module, $objective);
        $period = $this->period($objective);
        $url = $this->periodUrl($module, $objective, $period);
        $this->post($url.'/submit', [...$this->measurementInput(), ...$this->periodToken($period)])->assertRedirect();
        $this->post($url.'/approve', $this->periodToken($period))->assertRedirect();
        $this->post('/portal/modules/'.$module->id.'/reviews', ['request_key' => (string) Str::uuid(), 'title' => 'Review actual performance', 'period_start' => '2026-12-01', 'period_end' => '2026-12-23', 'planned_on' => '2026-12-23', 'timezone' => 'Asia/Karachi', 'chair_user_id' => $owner->id, 'chair_role' => 'Director', 'authority_basis' => 'Documented management mandate', 'reason' => 'Capture exact reviewed performance.'])->assertRedirect();
        $review = ManagementReview::latest('id')->firstOrFail();
        $this->assertSame(1, $review->snapshot['measurements']['total']);
        $this->assertSame('96.000000', $review->snapshot['measurements']['references'][0]['data']['value']);
        $frozen = $review->snapshot;
        $this->post($url.'/withdraw', $this->periodToken($period))->assertRedirect();
        $this->get('/portal/modules/'.$module->id.'/reviews/'.$review->id)->assertOk()->assertSee('96.000000');
        $this->assertSame($frozen, $review->fresh()->snapshot);
        $this->post('/portal/modules/'.$module->id.'/reviews/'.$review->id.'/refresh', ['version' => $review->version, 'content_hash' => $review->content_hash, 'confirm' => 1, 'reason' => 'Explicitly refresh withdrawn performance references.'])->assertRedirect();
        $this->assertSame(0, $review->fresh()->snapshot['measurements']['total']);
        $legacy = $review->snapshot;
        unset($legacy['objectives'], $legacy['measurements']);
        $review->update(['snapshot' => $legacy]);
        $this->get('/portal/modules/'.$module->id.'/reviews/'.$review->id)->assertOk();
    }

    public function test_uploaded_proof_must_still_be_current_and_available_at_measurement_approval(): void
    {
        Storage::fake('local');
        config(['documents.require_malware_scan' => false, 'documents.scanner_path' => null]);
        [$client, $owner, $module] = $this->workspace();
        $this->retention($client, $owner);
        $evidence = $this->upload($module);
        $this->approveEvidence($module, $evidence);
        $objective = $this->objective($module, $owner, ['cadence' => 'once']);
        $this->approveObjective($module, $objective);
        $period = $this->period($objective);
        $url = $this->periodUrl($module, $objective, $period);
        $this->post($url.'/submit', [...$this->measurementInput(['evidence_revision_id' => $evidence->fresh()->approved_revision_id]), ...$this->periodToken($period)])->assertRedirect();
        $this->post('/portal/modules/'.$module->id.'/evidence/'.$evidence->id.'/withdraw', $this->exact($evidence))->assertRedirect();
        $this->post($url.'/approve', $this->periodToken($period))->assertStatus(409);
        $this->assertNull($period->fresh()->approved_measurement_id);
    }

    public function test_private_export_filtering_and_malformed_form_recovery_are_available(): void
    {
        [, $owner, $module] = $this->workspace();
        $objective = $this->objective($module, $owner);
        $this->get($this->url($module, $objective).'/snapshot')->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $this->get('/portal/modules/'.$module->id.'/objectives?owner_search=%23'.$owner->id)->assertOk();
        $this->get('/portal/modules/'.$module->id.'/objectives?filter=active')->assertOk()->assertDontSee('Patching coverage');
        $this->get('/portal/modules/'.$module->id)->assertOk()->assertSee('Objectives and measurements');
        $this->from($this->url($module, $objective))->post($this->url($module, $objective).'/save', [...$this->definition($owner), ...$this->token($objective), 'title' => ['invalid'], 'owner_user_id' => ['invalid']])->assertSessionHasErrors();
        $this->get($this->url($module, $objective))->assertOk();
    }

    public function test_unavailable_measurement_owner_can_be_explicitly_reassigned_without_changing_target(): void
    {
        [$client, $owner, $module] = $this->workspace();
        $former = $this->person($client);
        $objective = $this->objective($module, $former);
        $this->approveObjective($module, $objective);
        $period = $this->period($objective);
        $former->update(['is_active' => false]);
        $hash = $objective->fresh()->content_hash;
        $old = $this->periodToken($period);
        $url = $this->periodUrl($module, $objective, $period);
        $this->post($url.'/reassign', [...$old, 'owner_user_id' => $owner->id])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame($owner->id, $period->fresh()->owner_user_id);
        $this->assertSame($hash, $objective->fresh()->content_hash);
        $this->assertDatabaseHas('compliance_tasks', ['objective_period_id' => $period->id, 'owner_user_id' => $owner->id]);
        $this->post($url.'/submit', [...$this->measurementInput(), ...$old])->assertStatus(409);
        $this->post($url.'/submit', [...$this->measurementInput(), ...$this->periodToken($period)])->assertRedirect();
    }
}
