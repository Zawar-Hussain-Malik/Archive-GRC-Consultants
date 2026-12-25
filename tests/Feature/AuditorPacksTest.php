<?php

namespace Tests\Feature;

use App\Models\AuditPack;
use App\Models\AuditPackShare;
use App\Models\ComplianceAuditRun;
use App\Models\ComplianceTask;
use App\Models\EvidenceRevision;
use App\Models\LearningRequirement;
use App\Models\ProgrammeDocument;
use App\Notifications\ClientPortalUpdateNotification;
use App\Services\Compliance\ComplianceAccess;
use App\Services\Compliance\Evidence\EvidenceWorkflow;
use App\Services\Compliance\Packs\PackSources;
use App\Services\Compliance\Packs\PackWorkflow;
use App\Services\Compliance\Registers\RegisterGuard;
use App\Services\PortalNotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\Support\EvidenceFixtures;
use Tests\Support\IsmsWorkspace;
use Tests\TestCase;

class AuditorPacksTest extends TestCase
{
    use EvidenceFixtures;
    use IsmsWorkspace { setUp as workspaceSetUp; }
    use RefreshDatabase;

    protected function setUp(): void
    {
        $this->workspaceSetUp();
        $this->travelTo(Carbon::parse('2026-12-27 12:00:00', 'UTC'));
    }

    private function person($client, string $role = 'auditor')
    {
        return $client->clientUsers()->create(['name' => 'Synthetic pack reader', 'email' => Str::uuid().'@example.test', 'password' => 'Synthetic-auditor!2026', 'role' => $role, 'is_active' => true, 'must_change_password' => false]);
    }

    private function configuration($owner, array $extra = []): array
    {
        return ['request_key' => (string) Str::uuid(), 'title' => 'Synthetic operating ISMS audit pack', 'purpose' => 'Review selected approved records and operating outcomes with stated gaps.', 'audience' => 'Named synthetic external auditor only.', 'confidentiality' => 'Confidential synthetic client-approved material.', 'period_start' => '2026-12-01', 'period_end' => '2026-12-27', 'limitations' => 'Current-position approved baselines; actual records are selected by recorded local dates. Missing sources are explicit.', 'authority_user_id' => $owner->id, 'authority_role' => 'Synthetic release authority', 'authority_basis' => 'Documented client mandate to release this exact material to its intended audience.', 'sections' => ['risks', 'treatments', 'documents', 'evidence', 'audits', 'reviews', 'tasks', 'findings', 'metrics', 'suppliers', 'access', 'learning', 'operations'], 'selections' => [], 'reason' => 'Prepare a bounded synthetic auditor snapshot.', ...$extra];
    }

    private function makePack($module, $owner, array $extra = [])
    {
        $this->post('/portal/modules/'.$module->id.'/packs', $this->configuration($owner, $extra))->assertRedirect()->assertSessionHasNoErrors();

        return AuditPack::where('client_module_id', $module->id)->latest('id')->firstOrFail();
    }

    private function url($module, $pack): string
    {
        return '/portal/modules/'.$module->id.'/packs/'.$pack->id;
    }

    private function token($pack, array $extra = []): array
    {
        $pack->refresh();

        return ['pack_id' => $pack->id, 'version' => $pack->version, 'revision_id' => $pack->latest_revision_id, 'content_hash' => $pack->latestRevision->content_hash, 'confirm' => 1, 'confirm_authority' => 1, 'confirm_limitations' => 1, 'confirm_share' => 1, 'decision_basis' => 'Reviewed exact frozen content, audience, omissions and limitations under the stated release mandate.', 'reason' => 'Synthetic decision on exact saved auditor material.', ...$extra];
    }

    private function publish($module, $pack): void
    {
        foreach (['submit', 'approve'] as $action) {
            $this->post($this->url($module, $pack).'/'.$action, $this->token($pack))->assertRedirect()->assertSessionHasNoErrors();
        }
        $pack->refresh();
    }

    private function share($module, $pack, $reader, array $extra = [])
    {
        $this->post($this->url($module, $pack).'/revisions/'.$pack->approved_revision_id.'/share', [...$this->token($pack), 'recipient_id' => $reader->id, 'expires_at' => '2026-12-28T12:00', ...$extra])->assertRedirect()->assertSessionHasNoErrors();

        return AuditPackShare::where('pack_id', $pack->id)->latest('id')->firstOrFail();
    }

    private function policy($module)
    {
        $this->post('/portal/modules/'.$module->id.'/documents/generate', [...$this->base($module), 'documents' => ['security_policy'], 'expected_versions' => ['security_policy' => 0], 'owner' => 'Synthetic policy owner', 'review_months' => 12, 'change_summary' => 'Prepare synthetic policy.'])->assertRedirect()->assertSessionHasNoErrors();
        $doc = ProgrammeDocument::where('client_module_id', $module->id)->where('template_code', 'security_policy')->firstOrFail();
        foreach (['submit', 'approve'] as $action) {
            $doc->refresh();
            $this->post('/portal/modules/'.$module->id.'/documents/'.$doc->id.'/'.$action, ['version' => $doc->version, 'revision_id' => $doc->latest_revision_id, 'content_hash' => $doc->latestRevision->content_hash, 'confirm' => 1, 'confirm_authority' => 1, 'confirm_criteria' => 1])->assertRedirect()->assertSessionHasNoErrors();
        }

        return $doc->fresh();
    }

    public function test_capture_freezes_approved_baselines_and_policies_without_internal_notes_or_drafts(): void
    {
        [$client, $owner, $module] = $this->workspace();
        $client->update(['notes' => 'SECRET-STAFF-CONSULTANT-NOTE']);
        $doc = $this->policy($module);
        $pack = $this->makePack($module, $owner);
        $body = $pack->latestRevision->data;
        $this->assertSame($module->current_activation_id, $body['core']['scope']['id']);
        $this->assertSame($doc->approved_revision_id, $body['sections']['documents']['items'][0]['revision_id']);
        $this->assertStringNotContainsString('SECRET-STAFF-CONSULTANT-NOTE', json_encode($body));
        $this->assertStringNotContainsString('stored_path', json_encode($body));
        $this->assertNull($pack->approved_revision_id);
        $this->get($this->url($module, $pack))->assertOk()->assertSee('Missing approved SoA')->assertSee('Not a certification result');
    }

    public function test_only_named_authority_releases_exact_content_with_limitations_confirmation(): void
    {
        [$client, $owner, $module] = $this->workspace();
        $other = $this->person($client, 'account_owner');
        $pack = $this->makePack($module, $owner);
        $this->post($this->url($module, $pack).'/submit', $this->token($pack))->assertRedirect();
        $this->actingAs($other, 'client')->post($this->url($module, $pack).'/approve', $this->token($pack))->assertForbidden();
        $this->actingAs($owner, 'client')->post($this->url($module, $pack).'/approve', $this->token($pack, ['confirm_limitations' => 0]))->assertSessionHasErrors('confirm_limitations');
        $this->post($this->url($module, $pack).'/approve', $this->token($pack))->assertRedirect()->assertSessionHasNoErrors();
        $this->assertNotNull($pack->fresh()->approved_revision_id);
    }

    public function test_new_draft_and_live_changes_do_not_rewrite_approved_release_or_old_grant(): void
    {
        [$client, $owner, $module] = $this->workspace();
        $reader = $this->person($client);
        $pack = $this->makePack($module, $owner);
        $this->publish($module, $pack);
        $share = $this->share($module, $pack, $reader);
        $old = $pack->approvedRevision->data;
        $this->post($this->url($module, $pack).'/capture', [...$this->configuration($owner, ['title' => 'New unreviewed pack heading']), ...$this->token($pack)])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame($old, $pack->fresh()->approvedRevision->data);
        $this->actingAs($reader, 'client')->get('/portal/shared-packs/'.$share->id.'/download')->assertOk()->assertJsonPath('snapshot.configuration.title', 'Synthetic operating ISMS audit pack')->assertDontSee('New unreviewed pack heading');
    }

    public function test_source_and_open_action_changes_block_stale_release_until_explicit_recapture(): void
    {
        [, $owner, $module] = $this->workspace();
        $pack = $this->makePack($module, $owner);
        ComplianceTask::create(['client_id' => $module->client_id, 'client_module_id' => $module->id, 'title' => 'New actual open action', 'instructions' => 'Perform a synthetic activity.', 'owner_user_id' => $owner->id, 'owner_name' => $owner->name, 'due_date' => '2026-12-31', 'due_at' => '2027-01-01 00:00:00', 'timezone' => 'UTC', 'remind_days_before' => 7, 'origin' => ['kind' => 'manual']]);
        $this->post($this->url($module, $pack).'/submit', $this->token($pack))->assertStatus(409);
        $this->post($this->url($module, $pack).'/capture', [...$this->configuration($owner), ...$this->token($pack)])->assertRedirect()->assertSessionHasNoErrors();
        $this->publish($module, $pack);
        $this->assertCount(1, $pack->fresh()->approvedRevision->data['sections']['tasks']['items']);
    }

    public function test_return_and_history_pagination_keep_exact_latest_content_beside_decisions(): void
    {
        [, $owner, $module] = $this->workspace();
        $pack = $this->makePack($module, $owner);
        $this->post($this->url($module, $pack).'/submit', $this->token($pack))->assertRedirect();
        $this->post($this->url($module, $pack).'/return', $this->token($pack))->assertRedirect();
        $this->post($this->url($module, $pack).'/capture', [...$this->configuration($owner, ['purpose' => 'CORRECTED-EXACT-PACK-PURPOSE']), ...$this->token($pack)])->assertRedirect();
        $this->post($this->url($module, $pack).'/submit', $this->token($pack))->assertRedirect();
        $this->get($this->url($module, $pack).'?revisions_page=2')->assertOk()->assertSee('Exact latest saved release')->assertSee('CORRECTED-EXACT-PACK-PURPOSE');
    }

    public function test_exact_tokens_prevent_cross_pack_and_replay_decisions(): void
    {
        [, $owner, $module] = $this->workspace();
        $a = $this->makePack($module, $owner);
        $b = $this->makePack($module, $owner);
        $token = $this->token($a);
        $this->post($this->url($module, $b).'/submit', $token)->assertStatus(409);
        $this->post($this->url($module, $a).'/submit', $token)->assertRedirect();
        $this->post($this->url($module, $a).'/submit', $token)->assertStatus(409);
    }

    public function test_period_overlap_filters_approved_evidence_and_rejects_explicit_out_of_period_ids(): void
    {
        Storage::fake('private');
        [$client, $owner, $module] = $this->workspace();
        $this->retention($client, $owner);
        $e = $this->upload($module, ['period_start' => '2026-11-25', 'period_end' => '2026-12-01']);
        $this->approveEvidence($module, $e);
        $e->refresh();
        $this->assertSame('2026-12-01', $e->approvedRevision->data['period_end']);
        $this->assertSame(1, EvidenceRevision::whereHas('decisions', fn ($d) => $d->where('decision', 'approve'))->count());
        $query = app(PackSources::class)->query($module, 'evidence', $this->configuration($owner));
        $this->assertSame(1, $query->count());
        $pack = $this->makePack($module, $owner);
        $this->assertCount(1, $pack->latestRevision->data['sections']['evidence']['items']);
        $this->post('/portal/modules/'.$module->id.'/packs', $this->configuration($owner, ['period_start' => '2026-12-02', 'selections' => ['evidence' => (string) $e->approved_revision_id]]))->assertSessionHasErrors('selections.evidence');
    }

    public function test_foreign_unapproved_and_malformed_selections_fail_atomically(): void
    {
        [, $owner, $module] = $this->workspace();
        $doc = $this->policy($module);
        $this->post('/portal/modules/'.$module->id.'/packs', $this->configuration($owner, ['selections' => ['documents' => '999999']]))->assertSessionHasErrors('selections.documents');
        $this->post('/portal/modules/'.$module->id.'/packs', $this->configuration($owner, ['selections' => ['documents' => ['bad']]]))->assertSessionHasErrors();
        $this->assertDatabaseCount('audit_packs', 0);
        $pack = $this->makePack($module, $owner, ['selections' => ['documents' => '#'.$doc->id]]);
        $this->assertCount(1, $pack->latestRevision->data['sections']['documents']['items']);
    }

    public function test_unapproved_or_non_auditor_accounts_cannot_receive_shared_releases(): void
    {
        [$client, $owner, $module] = $this->workspace();
        $reader = $this->person($client);
        $viewer = $this->person($client, 'viewer');
        $pack = $this->makePack($module, $owner);
        $this->post($this->url($module, $pack).'/revisions/'.$pack->latest_revision_id.'/share', [...$this->token($pack), 'recipient_id' => $reader->id, 'expires_at' => '2026-12-28T12:00'])->assertStatus(409);
        $this->publish($module, $pack);
        $this->post($this->url($module, $pack).'/revisions/'.$pack->approved_revision_id.'/share', [...$this->token($pack), 'recipient_id' => $viewer->id, 'expires_at' => '2026-12-28T12:00'])->assertSessionHasErrors('recipient_id');
        $this->assertDatabaseCount('audit_pack_shares', 0);
    }

    public function test_shared_reader_sees_only_exact_release_and_no_other_auditors_or_internal_history(): void
    {
        [$client, $owner, $module] = $this->workspace();
        $reader = $this->person($client);
        $other = $this->person($client);
        $pack = $this->makePack($module, $owner);
        $this->publish($module, $pack);
        $share = $this->share($module, $pack, $reader);
        $otherShare = $this->share($module, $pack, $other);
        $this->actingAs($reader, 'client')->get('/portal/shared-packs/'.$share->id)->assertOk()->assertSee('Synthetic operating ISMS audit pack')->assertDontSee('Conversations')->assertDontSee($other->email)->assertDontSee('Sharing history');
        $this->get('/portal/shared-packs/'.$otherShare->id)->assertNotFound();
        $this->get('/portal/shared-packs/'.$share->id.'/download')->assertOk()->assertHeader('Cache-Control', 'no-store, private')->assertJsonMissingPath('shares')->assertJsonMissingPath('history')->assertJsonPath('approval.actor_id', $owner->id);
        $this->get('/portal/shared-packs/'.$share->id.'/print')->assertOk()->assertSee('<details open>', false)->assertDontSee('Sharing history');
    }

    public function test_expiry_revocation_and_selected_revision_withdrawal_take_effect_immediately(): void
    {
        [$client, $owner, $module] = $this->workspace();
        $reader = $this->person($client);
        $pack = $this->makePack($module, $owner);
        $this->publish($module, $pack);
        $share = $this->share($module, $pack, $reader);
        $this->travelTo(Carbon::parse('2026-12-28 12:00', 'UTC'));
        $this->actingAs($reader, 'client')->get('/portal/shared-packs/'.$share->id.'/download')->assertNotFound();
        $this->travelTo(Carbon::parse('2026-12-27 12:00', 'UTC'));
        $this->actingAs($owner, 'client');
        $this->post($this->url($module, $pack).'/shares/'.$share->id.'/revoke', [...$this->token($pack), 'share_version' => $share->version])->assertRedirect()->assertSessionHasNoErrors();
        $this->actingAs($reader, 'client')->get('/portal/shared-packs/'.$share->id)->assertNotFound();
        $this->actingAs($owner, 'client');
        $freshShare = $this->share($module, $pack, $reader);
        $this->post($this->url($module, $pack).'/revisions/'.$pack->approved_revision_id.'/withdraw', $this->token($pack))->assertRedirect();
        $this->actingAs($reader, 'client')->get('/portal/shared-packs/'.$freshShare->id.'/download')->assertNotFound();
    }

    public function test_share_expiry_requires_explicit_future_time_and_is_bounded(): void
    {
        [$client, $owner, $module] = $this->workspace();
        $reader = $this->person($client);
        $pack = $this->makePack($module, $owner);
        $this->publish($module, $pack);
        foreach (['2026-12-27T11:59', '2030-01-01T00:00', null] as $expiry) {
            $this->post($this->url($module, $pack).'/revisions/'.$pack->approved_revision_id.'/share', [...$this->token($pack), 'recipient_id' => $reader->id, 'expires_at' => $expiry])->assertSessionHasErrors('expires_at');
        }
        $this->assertDatabaseCount('audit_pack_shares', 0);
    }

    public function test_auditor_role_cannot_enter_ordinary_portal_routes_or_gain_module_rights(): void
    {
        [$client, $owner, $module] = $this->workspace();
        $reader = $this->person($client);
        $module->members()->create(['client_id' => $client->id, 'client_user_id' => $reader->id, 'role' => 'approver', 'assigned_by_client_user_id' => $owner->id]);
        $this->actingAs($reader, 'client');
        foreach (['/portal/company', '/portal/modules', '/portal/modules/'.$module->id, '/portal/history', '/portal/conversations', '/portal/notifications', '/portal/modules/'.$module->id.'/packs'] as $url) {
            $this->get($url)->assertNotFound();
        }
        $access = app(ComplianceAccess::class);
        $this->assertFalse($access->canRead($module, $reader));
        $this->assertFalse($access->canApprove($module, $reader));
        $this->post('/portal/modules/'.$module->id.'/company', [])->assertNotFound();
    }

    public function test_auditor_login_lands_in_scoped_inbox_and_password_security_remains_available(): void
    {
        [$client] = $this->workspace();
        $reader = $this->person($client);
        auth('client')->logout();
        $this->post('/portal/login', ['email' => $reader->email, 'password' => 'Synthetic-auditor!2026'])->assertRedirect('/portal/shared-packs');
        $this->get('/portal/shared-packs')->assertOk()->assertSee('No active shared releases')->assertDontSee('Notifications');
        $this->get('/portal/security')->assertOk()->assertDontSee('Conversations');
    }

    public function test_role_change_and_ineligible_grantor_or_recipient_block_reads(): void
    {
        [$client, $owner, $module] = $this->workspace();
        $reader = $this->person($client);
        $pack = $this->makePack($module, $owner);
        $this->publish($module, $pack);
        $share = $this->share($module, $pack, $reader);
        $owner->update(['is_active' => false]);
        $this->actingAs($reader, 'client')->get('/portal/shared-packs/'.$share->id)->assertNotFound();
        $owner->update(['is_active' => true]);
        $reader->update(['role' => 'member']);
        $this->get('/portal/shared-packs/'.$share->id)->assertNotFound();
    }

    public function test_suspension_block_archival_and_foreign_tenants_deny_shared_access(): void
    {
        [$client, $owner, $module] = $this->workspace();
        $reader = $this->person($client);
        $pack = $this->makePack($module, $owner);
        $this->publish($module, $pack);
        $share = $this->share($module, $pack, $reader);
        $this->actingAs($reader, 'client');
        foreach (['suspended', 'blocked', 'archived'] as $state) {
            $module->update(['access_status' => $state]);
            $this->get('/portal/shared-packs/'.$share->id)->assertNotFound();
        }
        $module->update(['access_status' => 'granted']);
        $client->update(['status' => 'archived']);
        $this->get('/portal/shared-packs/'.$share->id)->assertNotFound();
        [, $foreign] = $this->workspace('Foreign pack client');
        $this->actingAs($foreign, 'client')->get($this->url($module, $pack))->assertNotFound();
    }

    public function test_attachment_download_is_pinned_to_exact_shared_evidence_and_retention(): void
    {
        Storage::fake('private');
        [$client, $owner, $module] = $this->workspace();
        $this->retention($client, $owner);
        $e = $this->upload($module);
        $this->approveEvidence($module, $e);
        $e->refresh();
        $reader = $this->person($client);
        $pack = $this->makePack($module, $owner);
        $this->publish($module, $pack);
        $share = $this->share($module, $pack, $reader);
        $this->actingAs($reader, 'client')->get('/portal/shared-packs/'.$share->id.'/evidence/'.$e->approved_revision_id)->assertOk()->assertHeader('Content-Type', 'application/octet-stream')->assertHeader('Cache-Control', 'no-store, private')->assertSee('Synthetic actual access review record.');
        $this->get('/portal/shared-packs/'.$share->id.'/evidence/999999')->assertNotFound();
        $e->approvedRevision->artifact->update(['disposed_at' => now()]);
        $this->get('/portal/shared-packs/'.$share->id.'/evidence/'.$e->approved_revision_id)->assertStatus(410);
        $this->get('/portal/shared-packs/'.$share->id.'/download')->assertOk()->assertJsonCount(1, 'snapshot.sections.evidence.items');
    }

    public function test_selected_evidence_withdrawal_and_integrity_failure_deny_attachment(): void
    {
        Storage::fake('private');
        [$client, $owner, $module] = $this->workspace();
        $this->retention($client, $owner);
        $e = $this->upload($module);
        $this->approveEvidence($module, $e);
        $e->refresh();
        $reader = $this->person($client);
        $pack = $this->makePack($module, $owner);
        $this->publish($module, $pack);
        $share = $this->share($module, $pack, $reader);
        $this->post('/portal/modules/'.$module->id.'/evidence/'.$e->id.'/withdraw', $this->exact($e))->assertRedirect()->assertSessionHasNoErrors();
        $this->actingAs($reader, 'client')->get('/portal/shared-packs/'.$share->id.'/evidence/'.$e->approved_revision_id)->assertStatus(410);
    }

    public function test_pack_and_decision_bodies_are_immutable_and_tampered_snapshot_cannot_be_served(): void
    {
        [$client, $owner, $module] = $this->workspace();
        $reader = $this->person($client);
        $pack = $this->makePack($module, $owner);
        $this->publish($module, $pack);
        $share = $this->share($module, $pack, $reader);
        foreach ([$pack->approvedRevision, $pack->decisions()->firstOrFail()] as $row) {
            try {
                $row->update(['content_hash' => str_repeat('a', 64)]);
                $this->fail('Immutable pack changed.');
            } catch (\LogicException $e) {
                $this->assertStringContainsString('cannot', $e->getMessage());
            }
        }
        $body = $pack->approvedRevision->data;
        $body['configuration']['title'] = 'Tampered frozen content';
        DB::table('audit_pack_revisions')->where('id', $pack->approved_revision_id)->update(['data' => json_encode($body)]);
        $this->actingAs($reader, 'client')->get('/portal/shared-packs/'.$share->id.'/download')->assertStatus(409);
    }

    public function test_private_preparation_export_pins_operative_release_and_approval_separately(): void
    {
        [, $owner, $module] = $this->workspace();
        $pack = $this->makePack($module, $owner);
        $this->publish($module, $pack);
        $this->get($this->url($module, $pack).'/snapshot')->assertOk()->assertHeader('Cache-Control', 'no-store, private')->assertJsonPath('approved_release.id', $pack->approved_revision_id)->assertJsonPath('approval.actor_id', $owner->id);
        auth('client')->logout();
        $this->get($this->url($module, $pack).'/snapshot')->assertRedirect('/portal/login');
    }

    public function test_exact_recipient_search_and_scalar_recovery_are_safe(): void
    {
        [$client,$owner,$module] = $this->workspace();
        for ($n = 0; $n < 101; $n++) {
            $this->person($client);
        } $last = $this->person($client);
        $last->update(['name' => 'Exact late auditor']);
        $pack = $this->makePack($module, $owner);
        $this->get($this->url($module, $pack).'?recipient_search=%23'.$last->id)->assertOk()->assertSee('Exact late auditor');
        $this->from('/portal/modules/'.$module->id.'/packs')->post('/portal/modules/'.$module->id.'/packs', $this->configuration($owner, ['title' => ['bad'], 'selections' => ['documents' => ['bad']]]))->assertSessionHasErrors();
        $this->get('/portal/modules/'.$module->id.'/packs')->assertOk();
    }

    public function test_no_auditor_can_be_selected_as_operating_owner_or_approver(): void
    {
        [$client,$owner,$module] = $this->workspace();
        $reader = $this->person($client);
        try {
            app(RegisterGuard::class)->user($module, $reader->id);
            $this->fail('Auditor eligible for operating ownership.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('owner_user_id', $e->errors());
        }
        $this->get('/portal/modules/'.$module->id.'/operations/incidents')->assertOk()->assertDontSee('Synthetic pack reader');
    }

    public function test_membership_cannot_assign_an_auditor_programme_roles_and_module_links_to_packs(): void
    {
        [$client,$owner,$module] = $this->workspace();
        $reader = $this->person($client);
        $this->post('/portal/modules/'.$module->id.'/members', ['client_user_id' => $reader->id, 'role' => 'manager'])->assertSessionHasErrors('client_user_id');
        $this->get('/portal/modules/'.$module->id)->assertOk()->assertSee('Combined auditor packs');
    }

    public function test_preparation_and_reader_pages_have_no_store_headers_and_forced_rotation_is_enforced(): void
    {
        [$client,$owner,$module] = $this->workspace();
        $pack = $this->makePack($module, $owner);
        $this->get('/portal/modules/'.$module->id.'/packs')->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $this->get($this->url($module, $pack))->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $reader = $this->person($client);
        $reader->update(['must_change_password' => true]);
        $this->actingAs($reader, 'client')->get('/portal/shared-packs')->assertRedirect('/portal/security');
    }

    public function test_source_changes_after_submission_block_approval_without_mutating_prior_capture(): void
    {
        [, $owner,$module] = $this->workspace();
        $pack = $this->makePack($module, $owner);
        $before = $pack->latestRevision->data;
        $this->post($this->url($module, $pack).'/submit', $this->token($pack))->assertRedirect();
        $this->policy($module);
        $this->post($this->url($module, $pack).'/approve', $this->token($pack))->assertStatus(409);
        $this->assertSame($before, $pack->fresh()->latestRevision->data);
        $this->assertNull($pack->approved_revision_id);
    }

    private function sourceTask($module, $owner, int $n)
    {
        return ComplianceTask::create(['client_id' => $module->client_id, 'client_module_id' => $module->id, 'title' => 'Synthetic open action '.$n, 'instructions' => 'Perform actual synthetic work '.$n, 'owner_user_id' => $owner->id, 'owner_name' => $owner->name, 'due_date' => '2026-12-31', 'due_at' => '2027-01-01 00:00:00', 'timezone' => 'UTC', 'remind_days_before' => 7, 'origin' => ['kind' => 'manual']])->fresh();
    }

    public function test_omitted_counts_and_exact_subsets_disclose_bounded_scope(): void
    {
        [, $owner,$module] = $this->workspace();
        for ($n = 0; $n < 102; $n++) {
            $last = $this->sourceTask($module, $owner, $n);
        }
        $pack = $this->makePack($module, $owner, ['sections' => ['tasks']]);
        $area = $pack->latestRevision->data['sections']['tasks'];
        $this->assertCount(100, $area['items']);
        $this->assertSame(2, $area['omitted']);
        $subset = $this->makePack($module, $owner, ['sections' => ['tasks'], 'selections' => ['tasks' => (string) $last->id]]);
        $area = $subset->latestRevision->data['sections']['tasks'];
        $this->assertCount(1, $area['items']);
        $this->assertSame(101, $area['omitted']);
        $this->assertSame($last->id, $area['items'][0]['id']);
    }

    public function test_byte_limit_rejects_oversized_approved_source_sets_without_partial_packs(): void
    {
        [, $owner,$module] = $this->workspace();
        $original = $this->policy($module);
        $revision = $original->approvedRevision;
        $approval = $revision->approval;
        for ($n = 0; $n < 90; $n++) {
            $doc = $original->replicate();
            $doc->fill(['template_code' => 'synthetic_large_'.$n, 'title' => 'Synthetic large approved record '.$n, 'latest_revision_id' => null, 'approved_revision_id' => null])->save();
            $r = $revision->replicate();
            $r->fill(['document_id' => $doc->id, 'template_code' => $doc->template_code, 'body' => str_repeat('Synthetic approved content. ', 7500)]);
            $r->content_hash = app(RegisterGuard::class)->hash($r->only(['body', 'template_code', 'template_release', 'company_revision_id', 'activation_id', 'settings']));
            $r->save();
            $a = $approval->replicate();
            $a->fill(['revision_id' => $r->id, 'content_hash' => $r->content_hash])->save();
            $doc->update(['latest_revision_id' => $r->id, 'approved_revision_id' => $r->id]);
        }
        $this->post('/portal/modules/'.$module->id.'/packs', $this->configuration($owner, ['sections' => ['documents']]))->assertSessionHasErrors('content');
        $this->assertDatabaseCount('audit_packs', 0);
    }

    public function test_risk_treatment_and_exact_methodology_releases_are_frozen_with_approvals(): void
    {
        [, $owner,$module] = $this->workspace();
        $this->method($module, $owner->id);
        $asset = $this->asset($module, $owner->id);
        $risk = $this->risk($module, $owner->id, $asset);
        $plan = $this->plan($module, $owner->id, $risk);
        $pack = $this->makePack($module, $owner, ['sections' => ['risks', 'treatments']]);
        $body = $pack->latestRevision->data;
        $this->assertSame($risk->id, $body['sections']['risks']['items'][0]['id']);
        $this->assertSame($plan->id, $body['sections']['treatments']['items'][0]['id']);
        $this->assertNotEmpty($body['sections']['risks']['items'][0]['approval']);
        $this->assertSame('risk_methodology', $body['dependencies']['documents'][0]['data']['template_code']);
    }

    public function test_actual_audit_period_filter_excludes_unaccepted_and_outside_reports(): void
    {
        [$client,$owner,$module] = $this->workspace();
        $auditor = $this->person($client, 'member');
        $sources = app(RegisterGuard::class)->sources($module);
        foreach ([['accepted', '2026-12-01'], ['accepted', '2026-11-30'], ['in_review', '2026-12-10']] as [$status,$date]) {
            $report = ['performed_on' => $date, 'sampling' => 'Synthetic actual sample.', 'results' => 'Observed synthetic operating result.', 'limitations' => 'Single synthetic sample.', 'evidence_reference' => 'Synthetic accepted audit report.'];
            ComplianceAuditRun::create(['client_id' => $client->id, 'client_module_id' => $module->id, 'request_key' => (string) Str::uuid(), 'request_hash' => str_repeat('a', 64), 'title' => 'Synthetic '.$status.' '.$date, 'scope' => 'Synthetic scope', 'criteria' => 'Synthetic client-approved criteria', 'planned_on' => $date, 'auditor_user_id' => $auditor->id, 'auditee_user_id' => $owner->id, 'auditor_name' => $auditor->name, 'auditee_name' => $owner->name, 'independence_basis' => 'Separate synthetic auditor and process owner.', 'sources' => $sources, 'status' => $status, 'report' => $report, 'content_hash' => app(RegisterGuard::class)->hash($report), 'accepted_at' => $status === 'accepted' ? now() : null]);
        }
        $pack = $this->makePack($module, $owner, ['sections' => ['audits']]);
        $items = $pack->latestRevision->data['sections']['audits']['items'];
        $this->assertCount(1, $items);
        $this->assertSame('2026-12-01', $items[0]['report']['performed_on']);
    }

    public function test_withdrawal_of_old_release_does_not_withdraw_newer_independently_shared_release(): void
    {
        [$client,$owner,$module] = $this->workspace();
        $reader = $this->person($client);
        $pack = $this->makePack($module, $owner);
        $this->publish($module, $pack);
        $old = $pack->approvedRevision;
        $oldShare = $this->share($module, $pack, $reader);
        $this->post($this->url($module, $pack).'/capture', [...$this->configuration($owner, ['title' => 'New independently shared release']), ...$this->token($pack)])->assertRedirect();
        $this->publish($module, $pack);
        $newShare = $this->share($module, $pack, $reader);
        $this->post($this->url($module, $pack).'/revisions/'.$old->id.'/withdraw', $this->token($pack, ['revision_id' => $old->id, 'content_hash' => $old->content_hash]))->assertRedirect()->assertSessionHasNoErrors();
        $this->actingAs($reader, 'client')->get('/portal/shared-packs/'.$oldShare->id)->assertNotFound();
        $this->get('/portal/shared-packs/'.$newShare->id.'/download')->assertOk()->assertJsonPath('snapshot.configuration.title', 'New independently shared release');
    }

    public function test_share_and_revoke_replay_are_bound_to_exact_pack_and_share_versions(): void
    {
        [$client,$owner,$module] = $this->workspace();
        $reader = $this->person($client);
        $pack = $this->makePack($module, $owner);
        $this->publish($module, $pack);
        $token = [...$this->token($pack), 'recipient_id' => $reader->id, 'expires_at' => '2026-12-28T12:00'];
        $url = $this->url($module, $pack).'/revisions/'.$pack->approved_revision_id.'/share';
        $this->post($url, $token)->assertRedirect();
        $this->post($url, $token)->assertStatus(409);
        $this->assertDatabaseCount('audit_pack_shares', 1);
        $share = AuditPackShare::firstOrFail();
        $token = [...$this->token($pack), 'share_version' => $share->version];
        $url = $this->url($module, $pack).'/shares/'.$share->id.'/revoke';
        $this->post($url, $token)->assertRedirect();
        $this->post($url, $token)->assertStatus(409);
    }

    public function test_reader_download_excludes_internal_release_and_grant_reasons(): void
    {
        [$client,$owner,$module] = $this->workspace();
        $reader = $this->person($client);
        $pack = $this->makePack($module, $owner);
        $this->post($this->url($module, $pack).'/submit', $this->token($pack))->assertRedirect();
        $this->post($this->url($module, $pack).'/approve', $this->token($pack, ['reason' => 'INTERNAL-RELEASE-REVIEW-REASON']))->assertRedirect()->assertSessionHasNoErrors();
        $pack->refresh();
        $share = $this->share($module, $pack, $reader, ['reason' => 'INTERNAL-GRANT-REASON']);
        $this->actingAs($reader, 'client')->get('/portal/shared-packs/'.$share->id.'/download')->assertOk()->assertDontSee('INTERNAL-RELEASE-REVIEW-REASON')->assertDontSee('INTERNAL-GRANT-REASON')->assertJsonPath('approval.actor_id', $owner->id);
    }

    public function test_converted_auditors_never_receive_workspace_portal_or_email_notifications(): void
    {
        Notification::fake();
        [$client,$owner] = $this->workspace();
        $reader = $this->person($client, 'member');
        $reader->update(['notification_preferences' => ['portal_updates' => true, 'email_updates' => true], 'role' => 'auditor']);
        app(PortalNotificationService::class)->notifyClient($client, 'document', 'Private workspace title', 'PRIVATE-WORKSPACE-SUMMARY', '/portal/history');
        $this->assertDatabaseMissing('portal_notifications', ['client_user_id' => $reader->id]);
        Notification::assertNotSentTo($reader, ClientPortalUpdateNotification::class);
        $this->assertDatabaseHas('portal_notifications', ['client_user_id' => $owner->id]);
    }

    public function test_form_shaped_blank_selections_recapture_can_be_submitted_without_false_source_conflict(): void
    {
        [, $owner,$module] = $this->workspace();
        $pack = $this->makePack($module, $owner);
        $this->post($this->url($module, $pack).'/capture', [...$this->configuration($owner, ['selections' => array_fill_keys(array_keys(PackSources::SECTIONS), '')]), ...$this->token($pack)])->assertRedirect()->assertSessionHasNoErrors();
        $this->publish($module, $pack);
        $this->assertNotNull($pack->approved_revision_id);
    }

    private function evidencePackFixture(): array
    {
        Storage::fake('private');
        [$client,$owner,$module] = $this->workspace();
        $this->retention($client, $owner);
        $e = $this->upload($module);
        $this->approveEvidence($module, $e);
        $e->refresh();
        $reader = $this->person($client);
        $pack = $this->makePack($module, $owner);
        $this->publish($module, $pack);
        $share = $this->share($module, $pack, $reader);

        return [$client, $owner, $module, $reader, $pack, $share, $e];
    }

    private function afterAvailability(callable $interleave): void
    {
        $real = app(EvidenceWorkflow::class);
        $mock = \Mockery::mock(EvidenceWorkflow::class)->makePartial();
        $mock->shouldReceive('available')->once()->andReturnUsing(function ($artifact) use ($real, $interleave) {
            $real->available($artifact);
            $interleave();
        });
        $this->app->instance(EvidenceWorkflow::class, $mock);
    }

    public function test_rendered_share_revoke_form_posts_its_exact_release_hash(): void
    {
        [$client, $owner, $module] = $this->workspace();
        $reader = $this->person($client);
        $pack = $this->makePack($module, $owner);
        $this->publish($module, $pack);
        $share = $this->share($module, $pack, $reader);
        $html = $this->get($this->url($module, $pack))->assertOk()->getContent();
        $dom = new \DOMDocument;
        $dom->loadHTML($html, LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new \DOMXPath($dom);
        $input = [];
        foreach ($xpath->query('//form[contains(@action,"/shares/'.$share->id.'/revoke")]/input[@name]') as $node) {
            $input[$node->getAttribute('name')] = $node->getAttribute('value');
        }
        $this->assertSame($share->revision_hash, $input['content_hash'] ?? null);
        $this->post($this->url($module, $pack).'/shares/'.$share->id.'/revoke', [...$input, 'reason' => 'Revoke through the actual rendered exact form.', 'confirm' => 1])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertNotNull($share->fresh()->revoked_at);
    }

    public function test_attachment_expiry_during_availability_check_is_rechecked_before_bytes(): void
    {
        [, $owner,$module,$reader,$pack,$share,$e] = $this->evidencePackFixture();
        $this->afterAvailability(fn () => $this->travelTo($share->expires_at->addMinute()));
        $this->actingAs($reader, 'client')->get('/portal/shared-packs/'.$share->id.'/evidence/'.$e->approved_revision_id)->assertNotFound();
    }

    public function test_evidence_withdrawal_interleaved_with_download_cannot_serve_bytes(): void
    {
        [, $owner,$module,$reader,$pack,$share,$e] = $this->evidencePackFixture();
        $this->afterAvailability(function () use ($owner, $e) {
            app(EvidenceWorkflow::class);
            $e->approvedRevision->decisions()->create(['decision' => 'withdraw', 'actor_id' => $owner->id, 'actor_name' => $owner->name, 'reason' => 'Synthetic concurrent withdrawal.', 'content_hash' => $e->approvedRevision->content_hash]);
        });
        $this->actingAs($reader, 'client')->get('/portal/shared-packs/'.$share->id.'/evidence/'.$e->approved_revision_id)->assertStatus(410);
    }

    public function test_pack_withdrawal_interleaved_with_download_cannot_serve_bytes(): void
    {
        [, $owner,$module,$reader,$pack,$share,$e] = $this->evidencePackFixture();
        $this->afterAvailability(function () use ($owner, $module, $pack) {
            app(PackWorkflow::class)->action($module, $owner, $pack, 'withdraw', $this->token($pack), $pack->approved_revision_id);
        });
        $this->actingAs($reader, 'client')->get('/portal/shared-packs/'.$share->id.'/evidence/'.$e->approved_revision_id)->assertNotFound();
    }

    public function test_grantor_ineligibility_interleaved_with_download_cannot_serve_bytes(): void
    {
        [, $owner,$module,$reader,$pack,$share,$e] = $this->evidencePackFixture();
        $this->afterAvailability(fn () => $owner->update(['is_active' => false]));
        $this->actingAs($reader, 'client')->get('/portal/shared-packs/'.$share->id.'/evidence/'.$e->approved_revision_id)->assertNotFound();
    }

    public function test_withdrawn_newer_grants_do_not_hide_older_active_inbox_entries_and_cards_are_metadata_only(): void
    {
        [$client,$owner,$module] = $this->workspace();
        $reader = $this->person($client);
        $valid = $this->makePack($module, $owner, ['title' => 'VISIBLE-OLDER-APPROVED-PACK']);
        $this->publish($module, $valid);
        $this->share($module, $valid, $reader);
        $withdrawn = $this->makePack($module, $owner, ['title' => 'Withdrawn newer pack']);
        $this->publish($module, $withdrawn);
        for ($n = 0; $n < 20; $n++) {
            $this->share($module, $withdrawn, $reader);
        }
        $this->post($this->url($module, $withdrawn).'/revisions/'.$withdrawn->approved_revision_id.'/withdraw', $this->token($withdrawn))->assertRedirect();
        $this->actingAs($reader, 'client')->get('/portal/shared-packs')->assertOk()->assertSee('VISIBLE-OLDER-APPROVED-PACK')->assertDontSee('No active shared releases')->assertViewHas('shares', fn ($cards) => count($cards) === 1 && is_array($cards[0]) && ! array_key_exists('snapshot', $cards[0]));
    }

    public function test_reader_json_carries_own_exact_grant_scope_and_utc_expiry(): void
    {
        [$client,$owner,$module] = $this->workspace();
        $reader = $this->person($client);
        $pack = $this->makePack($module, $owner);
        $this->publish($module, $pack);
        $share = $this->share($module, $pack, $reader);
        $this->actingAs($reader, 'client')->get('/portal/shared-packs/'.$share->id.'/download')->assertOk()->assertJsonPath('grant.revision_id', $pack->approved_revision_id)->assertJsonPath('grant.expires_at', '2026-12-28T12:00:00+00:00')->assertJsonMissingPath('grant.reason');
    }

    private function riskPlan($module, $owner): array
    {
        $this->method($module, $owner->id);
        $risk = $this->risk($module, $owner->id, $this->asset($module, $owner->id));
        $plan = $this->plan($module, $owner->id, $risk);

        return [$risk->fresh(), $plan->fresh()];
    }

    private function acceptRisk($module, $owner, $risk): int
    {
        $this->post('/portal/modules/'.$module->id.'/registers/risks/'.$risk->id.'/acceptance', [...$this->decision($risk), 'reason' => 'Named owner requests the stated synthetic residual exposure.', 'expires_at' => '2027-01-31'])->assertRedirect()->assertSessionHasNoErrors();
        $id = DB::table('risk_acceptances')->latest('id')->value('id');
        $this->post('/portal/modules/'.$module->id.'/registers/acceptances/'.$id.'/approve', ['reason' => 'Named authority expressly accepts this exact client risk request.', 'confirm' => 1])->assertRedirect()->assertSessionHasNoErrors();

        return $id;
    }

    public function test_risk_acceptance_and_treatment_execution_are_separate_frozen_decisions(): void
    {
        [, $owner,$module] = $this->workspace();
        [$risk,$plan] = $this->riskPlan($module, $owner);
        $id = $this->acceptRisk($module, $owner, $risk);
        $this->post('/portal/modules/'.$module->id.'/registers/treatments/'.$plan->id.'/progress', [...$this->decision($plan), 'execution_state' => 'implemented', 'observed_at' => '2026-12-27', 'notes' => 'Recorded actual synthetic implementation.', 'evidence_reference' => 'Synthetic execution verification EX-PACK.'])->assertRedirect()->assertSessionHasNoErrors();
        $pack = $this->makePack($module, $owner, ['sections' => ['risks', 'treatments']]);
        $riskItem = $pack->latestRevision->data['sections']['risks']['items'][0];
        $planItem = $pack->latestRevision->data['sections']['treatments']['items'][0];
        $this->assertArrayHasKey('risk_acceptances', $riskItem);
        $this->assertSame('Effective client acceptance', $riskItem['risk_acceptances']['items'][0]['state_at_capture']);
        $this->assertSame($id, $riskItem['risk_acceptances']['items'][0]['id']);
        $this->assertSame('implemented', $planItem['execution']['current_reported_state']);
    }

    public function test_new_or_revoked_acceptance_and_execution_changes_block_stale_release(): void
    {
        [, $owner,$module] = $this->workspace();
        [$risk,$plan] = $this->riskPlan($module, $owner);
        $pack = $this->makePack($module, $owner, ['sections' => ['risks', 'treatments']]);
        $id = $this->acceptRisk($module, $owner, $risk);
        $this->post($this->url($module, $pack).'/submit', $this->token($pack))->assertStatus(409);
        $this->post($this->url($module, $pack).'/capture', [...$this->configuration($owner, ['sections' => ['risks', 'treatments']]), ...$this->token($pack)])->assertRedirect();
        $this->post('/portal/modules/'.$module->id.'/registers/acceptances/'.$id.'/revoke', ['reason' => 'Synthetic authority revokes the exact acceptance.', 'confirm' => 1])->assertRedirect();
        $this->post($this->url($module, $pack).'/submit', $this->token($pack))->assertStatus(409);
    }

    public function test_relevant_approved_residual_observations_are_included_beside_the_plan(): void
    {
        [, $owner,$module] = $this->workspace();
        [$risk,$plan] = $this->riskPlan($module, $owner);
        $this->post('/portal/modules/'.$module->id.'/registers/treatments/'.$plan->id.'/progress', [...$this->decision($plan), 'execution_state' => 'implemented', 'observed_at' => '2026-12-27', 'notes' => 'Recorded actual synthetic implementation.', 'evidence_reference' => 'Synthetic execution verification.'])->assertRedirect()->assertSessionHasNoErrors();
        $observation = $this->create($module, 'observations', ['title' => 'Synthetic approved observed residual', 'owner_user_id' => $owner->id, 'parent_id' => $risk->id, 'related_record_id' => $plan->id, 'likelihood' => 1, 'c' => 2, 'i' => 1, 'a' => 1, 'observed_at' => '2026-12-27', 'evidence_reference' => 'Synthetic operating observation.', 'assessment_basis' => 'Observed completed synthetic changes.']);
        $this->approve($module, $observation);
        $pack = $this->makePack($module, $owner, ['sections' => ['risks', 'treatments']]);
        $item = $pack->latestRevision->data['sections']['treatments']['items'][0];
        $this->assertArrayHasKey('residual_observations', $item);
        $this->assertSame($observation->id, $item['residual_observations']['items'][0]['id']);
    }

    private function approvedLearning($module, $owner): array
    {
        $definition = ['request_key' => (string) Str::uuid(), 'title' => 'Synthetic learning source', 'person_name' => 'Synthetic external colleague', 'person_reference' => 'PACK-L1', 'role_name' => 'Consultant', 'responsibilities' => 'Handle scoped information.', 'competence_need' => 'Apply safe handling.', 'assessment_criteria' => 'Demonstrate the approved steps.', 'planned_action' => 'Guided exercise.', 'assessment_method' => 'Observed practical scenario.', 'awareness_topics' => 'Policy and incident duties.', 'assessor_competence' => 'Recorded practitioner experience.', 'owner_user_id' => $owner->id, 'authority_user_id' => $owner->id, 'authority_role' => 'People/process authority', 'authority_basis' => 'Documented learning mandate.', 'acknowledgement_mode' => 'not_required', 'acknowledgement_basis' => 'Practical assessment with no policy acknowledgement.', 'review_basis' => 'Selected for the role.', 'first_review_due' => '2026-12-27', 'cadence' => 'once', 'interval' => 1, 'timezone' => 'UTC', 'remind_days_before' => 7, 'reason' => 'Record actual learning source for pack.'];
        $base = '/portal/modules/'.$module->id.'/learning';
        $this->post($base, $definition)->assertRedirect()->assertSessionHasNoErrors();
        $r = LearningRequirement::latest('id')->firstOrFail();
        $token = function () use ($r) {
            $r->refresh();

            return ['version' => $r->version, 'revision_id' => $r->latest_revision_id, 'content_hash' => $r->latestRevision->content_hash, 'confirm' => 1, 'reason' => 'Review exact synthetic learning source.'];
        };
        foreach (['submit', 'approve'] as $a) {
            $this->post($base.'/'.$r->id.'/'.$a, $token())->assertRedirect()->assertSessionHasNoErrors();
        }$r->refresh();
        $p = $r->periods()->firstOrFail();
        $ptoken = function () use ($p) {
            $p->refresh();

            return ['period_id' => $p->id, 'revision_id' => $p->revision_id, 'revision_hash' => $p->revision_hash, 'policy_revision_id' => null, 'policy_hash' => null, 'version' => $p->version, 'submission_id' => $p->latest_submission_id, 'content_hash' => $p->latestSubmission?->content_hash, 'confirm' => 1, 'confirm_authority' => 1, 'decision_basis' => 'Reviewed actual practical observations.', 'reason' => 'Review actual learning.'];
        };
        $this->post($base.'/'.$r->id.'/periods/'.$p->id.'/submit', [...$ptoken(), 'activity_on' => '2026-12-26', 'assessed_on' => '2026-12-27', 'activity_performed' => 'Performed synthetic safe-handling scenario.', 'participation' => 'attended', 'participation_basis' => 'Observed participation.', 'assessment_observation' => 'Demonstrated the required steps.', 'competence_outcome' => 'demonstrated', 'awareness_outcome' => 'demonstrated', 'evidence_reference' => 'Synthetic practical record.', 'limitations' => 'One observed sample.'])->assertRedirect()->assertSessionHasNoErrors();
        $this->post($base.'/'.$r->id.'/periods/'.$p->id.'/approve', $ptoken())->assertRedirect()->assertSessionHasNoErrors();
        $submission = $p->fresh()->latestSubmission;
        $this->post($base.'/'.$r->id.'/save', [...$definition, ...$token(), 'competence_need' => 'Revised later competence requirement.'])->assertRedirect()->assertSessionHasNoErrors();
        foreach (['submit', 'approve'] as $a) {
            $this->post($base.'/'.$r->id.'/'.$a, $token())->assertRedirect()->assertSessionHasNoErrors();
        }

        return [$r->fresh(), $submission];
    }

    public function test_historical_assessment_definition_and_source_decision_hash_are_explicit(): void
    {
        [, $owner,$module] = $this->workspace();
        [$requirement,$submission] = $this->approvedLearning($module, $owner);
        $pack = $this->makePack($module, $owner, ['sections' => ['learning']]);
        $item = $pack->latestRevision->data['sections']['learning']['items'][0];
        $this->assertArrayHasKey('role', $item['definition']);
        $this->assertSame('definition_used_for_this_result', $item['definition']['role']);
        $this->assertFalse($item['definition']['still_operative_at_capture']);
        $this->assertSame($submission->decision_hash, $item['decision_hash']);
    }

    public function test_exact_dependency_documents_have_independently_verifiable_item_hashes(): void
    {
        [, $owner,$module] = $this->workspace();
        $this->riskPlan($module, $owner);
        $pack = $this->makePack($module, $owner, ['sections' => ['risks']]);
        $item = $pack->latestRevision->data['dependencies']['documents'][0];
        $this->assertArrayHasKey('item_hash', $item);
        $this->assertSame($item['item_hash'], app(RegisterGuard::class)->hash(Arr::except($item, ['item_hash'])));
    }

    public function test_rollback_cannot_leave_auditor_accounts_to_gain_legacy_workspace_permissions(): void
    {
        [$client] = $this->workspace();
        $this->person($client);
        $migration = require database_path('migrations/2026_12_27_000018_create_auditor_packs.php');
        $blocked = null;
        try {
            $migration->down();
        } catch (\RuntimeException $e) {
            $blocked = $e;
        }$this->assertNotNull($blocked, 'Rollback must stop before removing pack security boundaries.');
        $this->assertStringContainsString('auditor-only accounts', $blocked->getMessage());
        $this->assertTrue(Schema::hasTable('audit_packs'));
    }

    public function test_migration_roundtrip_uses_isolated_database(): void
    {
        if (DB::connection()->getDriverName() === 'mysql') {
            $this->assertSame('archive_laravel_testing', DB::connection()->getDatabaseName());
        }
        $migration = require database_path('migrations/2026_12_27_000018_create_auditor_packs.php');
        $migration->down();
        $this->assertFalse(Schema::hasTable('audit_packs'));
        $migration->up();
        $this->assertTrue(Schema::hasTable('audit_pack_shares'));
    }
}
