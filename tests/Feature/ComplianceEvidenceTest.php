<?php

namespace Tests\Feature;

use App\Models\ClientModule;
use App\Models\EvidenceItem;
use App\Models\SoaEntry;
use App\Models\SoaWorkspace;
use App\Models\User;
use App\Services\Compliance\Evidence\EvidenceStorage;
use App\Services\Compliance\Evidence\EvidenceWorkflow;
use App\Services\Compliance\Registers\SoaWorkflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Support\IsmsWorkspace;
use Tests\TestCase;

class ComplianceEvidenceTest extends TestCase
{
    use IsmsWorkspace { setUp as workspaceSetUp; }
    use RefreshDatabase;

    protected function setUp(): void
    {
        $this->workspaceSetUp();
        Storage::fake('local');
        config(['documents.require_malware_scan' => false, 'documents.scanner_path' => null]);
    }

    private function retention($client, $owner): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin, 'web')->post('/admin/clients/'.$client->id.'/evidence-policy', ['retention_days' => 90, 'reason' => 'Explicit synthetic test retention.'])->assertSessionHasNoErrors()->assertRedirect();
        $this->actingAs($owner, 'client');
    }

    private function evidenceData(ClientModule $module, array $extra = []): array
    {
        $policy = DB::table('evidence_policies')->where('client_id', $module->client_id)->first();
        $policyHash = $policy ? hash('sha256', json_encode(['retention_days' => (int) $policy->retention_days, 'reason' => (string) $policy->reason, 'selected_by' => (int) $policy->selected_by, 'updated_at' => (string) $policy->updated_at])) : '';

        return [...$this->base($module), 'expected_policy_hash' => $policyHash, 'title' => 'Access review evidence', 'owner_user_id' => $module->client->clientUsers()->first()->id, 'activity' => 'Quarterly access review', 'scope' => 'Consulting client information system', 'source' => 'Manual export from test system', 'frequency' => 'Quarterly', 'period_start' => now()->subDays(10)->toDateString(), 'period_end' => now()->toDateString(), 'observed_at' => now()->toDateString(), 'review_due' => now()->addMonth()->toDateString(), 'notes' => 'Reviewed sample and recorded actual actions.', 'consent' => 1, ...$extra];
    }

    private function control(ClientModule $module): SoaEntry
    {
        $this->post('/portal/modules/'.$module->id.'/soa/initialize')->assertRedirect();

        return SoaEntry::where('workspace_id', SoaWorkspace::where('client_module_id', $module->id)->value('id'))->firstOrFail();
    }

    private function controlLink(SoaEntry $entry): array
    {
        return ['entry_id' => $entry->id, 'version' => $entry->version, 'content_hash' => $entry->content_hash];
    }

    private function upload(ClientModule $module, array $extra = []): EvidenceItem
    {
        $entry = $this->control($module);
        $this->post('/portal/modules/'.$module->id.'/evidence', $this->evidenceData($module, ['control_links' => [$this->controlLink($entry)], 'document' => UploadedFile::fake()->createWithContent('review.txt', 'Synthetic actual access review record.'), ...$extra]))->assertSessionHasNoErrors()->assertRedirect();

        return EvidenceItem::where('client_module_id', $module->id)->latest('id')->firstOrFail();
    }

    private function exact(EvidenceItem $item): array
    {
        $item->refresh();

        return ['version' => $item->version, 'revision_id' => $item->latest_revision_id, 'content_hash' => $item->latestRevision->content_hash, 'confirm' => 1, 'reason' => 'I reviewed the exact artifact, period, scope and links.'];
    }

    private function approveEvidence(ClientModule $module, EvidenceItem $item): void
    {
        foreach (['submit', 'approve'] as $action) {
            $this->post('/portal/modules/'.$module->id.'/evidence/'.$item->id.'/'.$action, $this->exact($item))->assertSessionHasNoErrors()->assertRedirect();
        }
    }

    public function test_upload_review_approval_and_private_integrity_checked_download(): void
    {
        [$client,$owner,$module] = $this->workspace();
        $this->retention($client, $owner);
        $item = $this->upload($module);
        $this->get('/portal/modules/'.$module->id.'/evidence/'.$item->id)->assertOk()->assertSee('Scanner unavailable');
        $this->approveEvidence($module, $item);
        $revision = $item->fresh()->approvedRevision;
        $url = '/portal/modules/'.$module->id.'/evidence/'.$item->id.'/revisions/'.$revision->id.'/download';
        $this->get($url)->assertOk()->assertHeader('Cache-Control', 'no-store, private')->assertHeader('Content-Type', 'application/octet-stream');
        $this->assertDatabaseHas('evidence_decisions', ['revision_id' => $revision->id, 'decision' => 'approve', 'actor_name' => $owner->name]);
        $this->assertDatabaseHas('isms_events', ['subject_type' => 'evidence', 'subject_id' => $item->id, 'action' => 'download']);
        Storage::disk('local')->put($revision->artifact->stored_path, 'Changed bytes');
        $this->get($url)->assertStatus(423);
    }

    public function test_evidence_can_link_exact_risk_plan_and_control_without_changing_scores_or_execution(): void
    {
        [$client,$owner,$module] = $this->workspace();
        $this->retention($client, $owner);
        $this->method($module, $owner->id);
        $asset = $this->asset($module, $owner->id);
        $risk = $this->risk($module, $owner->id, $asset);
        $plan = $this->plan($module, $owner->id, $risk);
        $item = $this->upload($module, ['record_links' => [['record_id' => $risk->id, 'revision_id' => $risk->fresh()->approved_revision_id], ['record_id' => $plan->id, 'revision_id' => $plan->fresh()->approved_revision_id]]]);
        $this->approveEvidence($module, $item);
        $this->assertDatabaseCount('evidence_links', 3);
        $this->assertSame(12, $risk->fresh()->approvedRevision->data['scores']['current']);
        $this->assertDatabaseCount('treatment_updates', 0);
        $this->assertDatabaseCount('risk_acceptances', 0);
        $this->get('/portal/modules/'.$module->id.'/registers/risks/'.$risk->id)->assertOk()->assertSee('Access review evidence');
        $this->get('/portal/modules/'.$module->id.'/registers/treatments/'.$plan->id)->assertOk()->assertSee('Access review evidence');
        $entry = $this->control($module);
        $this->get('/portal/modules/'.$module->id.'/soa/entries/'.$entry->id)->assertOk()->assertSee('Access review evidence');
    }

    public function test_replacement_and_metadata_revisions_preserve_approved_artifacts_and_retention(): void
    {
        [$client,$owner,$module] = $this->workspace();
        $this->retention($client, $owner);
        $item = $this->upload($module);
        $this->approveEvidence($module, $item);
        $old = $item->fresh()->approvedRevision;
        $entry = $this->control($module);
        $data = $this->evidenceData($module, ['version' => $item->fresh()->version, 'title' => 'Corrected description', 'control_links' => [$this->controlLink($entry)]]);
        $url = '/portal/modules/'.$module->id.'/evidence/'.$item->id;
        $this->patch($url, $data)->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame($old->id, $item->fresh()->approved_revision_id);
        $this->assertSame($old->artifact_id, $item->fresh()->latestRevision->artifact_id);
        $this->assertDatabaseCount('evidence_artifacts', 1);
        $this->patch($url, [...$data, 'version' => $item->fresh()->version, 'document' => UploadedFile::fake()->createWithContent('new.txt', 'New reviewed bytes.')])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseCount('evidence_artifacts', 2);
        $this->assertSame('Access review evidence', $old->fresh()->data['title']);
        Storage::disk('local')->assertExists($old->artifact->stored_path);
        $this->get($url)->assertOk()->assertSee('Approved release 1');
    }

    public function test_retention_and_links_are_required_before_ingestion(): void
    {
        [$client,$owner,$module] = $this->workspace();
        $entry = $this->control($module);
        $data = $this->evidenceData($module, ['control_links' => [$this->controlLink($entry)], 'document' => UploadedFile::fake()->createWithContent('a.txt', 'Real file text')]);
        $this->post('/portal/modules/'.$module->id.'/evidence', $data)->assertSessionHasErrors('document');
        $this->retention($client, $owner);
        $this->post('/portal/modules/'.$module->id.'/evidence', [...$data, 'control_links' => []])->assertSessionHasErrors('links');
        $this->assertDatabaseCount('evidence_items', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_bad_types_and_quarantined_signatures_cannot_be_reviewed_or_downloaded(): void
    {
        [$client,$owner,$module] = $this->workspace();
        $this->retention($client, $owner);
        $entry = $this->control($module);
        $data = $this->evidenceData($module, ['control_links' => [$this->controlLink($entry)]]);
        $this->post('/portal/modules/'.$module->id.'/evidence', [...$data, 'document' => UploadedFile::fake()->createWithContent('fake.png', 'This is plain text')])->assertSessionHasErrors('document');
        $item = $this->upload($module, ['document' => UploadedFile::fake()->createWithContent('blocked.txt', 'EICAR-STANDARD-ANTIVIRUS-TEST-FILE')]);
        $this->post('/portal/modules/'.$module->id.'/evidence/'.$item->id.'/submit', $this->exact($item))->assertStatus(423);
        $this->get('/portal/modules/'.$module->id.'/evidence/'.$item->id.'/revisions/'.$item->latest_revision_id.'/download')->assertStatus(423);
    }

    public function test_required_scanner_blocks_unscanned_files_even_after_approval(): void
    {
        [$client,$owner,$module] = $this->workspace();
        $this->retention($client, $owner);
        $item = $this->upload($module);
        $this->approveEvidence($module, $item);
        config(['documents.require_malware_scan' => true]);
        $this->get('/portal/modules/'.$module->id.'/evidence/'.$item->id.'/revisions/'.$item->latest_revision_id.'/download')->assertStatus(423);
        $this->get('/portal/modules/'.$module->id.'/evidence/'.$item->id)->assertOk()->assertSee('Unavailable');
    }

    public function test_changed_control_or_scope_blocks_submission_and_marks_old_approval_stale(): void
    {
        [$client,$owner,$module] = $this->workspace();
        $this->retention($client, $owner);
        $item = $this->upload($module);
        $this->approveEvidence($module, $item);
        $entry = $this->control($module);
        $entry->update(['version' => $entry->version + 1, 'content_hash' => str_repeat('a', 64)]);
        $this->get('/portal/modules/'.$module->id.'/evidence/'.$item->id)->assertOk()->assertSee('Reassessment required');
        $this->assertFalse(app(EvidenceWorkflow::class)->current($module, $item->fresh()->approvedRevision));
        $this->post('/portal/modules/'.$module->id.'/evidence/'.$item->id.'/submit', $this->exact($item))->assertStatus(409);
    }

    public function test_review_expiry_and_withdrawal_preserve_named_history(): void
    {
        [$client,$owner,$module] = $this->workspace();
        $this->retention($client, $owner);
        $item = $this->upload($module);
        $this->approveEvidence($module, $item);
        $this->travel(32)->days();
        $this->assertFalse(app(EvidenceWorkflow::class)->current($module, $item->fresh()->approvedRevision));
        $this->travelBack();
        $this->post('/portal/modules/'.$module->id.'/evidence/'.$item->id.'/withdraw', $this->exact($item))->assertSessionHasNoErrors()->assertRedirect();
        $this->assertNull($item->fresh()->approved_revision_id);
        $this->assertDatabaseHas('evidence_decisions', ['revision_id' => $item->latest_revision_id, 'decision' => 'withdraw']);
        $this->assertDatabaseCount('evidence_revisions', 1);
    }

    public function test_foreign_nested_links_and_viewer_writes_are_denied(): void
    {
        [$client,$owner,$module] = $this->workspace();
        $this->retention($client, $owner);
        $item = $this->upload($module);
        [, $foreign,$other] = $this->workspace('Other evidence client');
        $entry = $this->control($other);
        $this->get('/portal/modules/'.$other->id.'/evidence/'.$item->id)->assertNotFound();
        $this->get('/portal/modules/'.$other->id.'/evidence/'.$item->id.'/revisions/'.$item->latest_revision_id.'/download')->assertNotFound();
        $this->actingAs($owner, 'client');
        $this->post('/portal/modules/'.$module->id.'/evidence', $this->evidenceData($module, ['control_links' => [$this->controlLink($entry)], 'document' => UploadedFile::fake()->createWithContent('x.txt', 'Synthetic record')]))->assertSessionHasErrors('links');
        $owner->update(['role' => 'viewer']);
        $this->post('/portal/modules/'.$module->id.'/evidence/'.$item->id.'/submit', $this->exact($item))->assertForbidden();
    }

    public function test_replayed_upload_and_stale_approval_forms_do_not_duplicate_or_approve_new_revision(): void
    {
        [$client,$owner,$module] = $this->workspace();
        $this->retention($client, $owner);
        $entry = $this->control($module);
        $data = $this->evidenceData($module, ['control_links' => [$this->controlLink($entry)], 'document' => UploadedFile::fake()->createWithContent('a.txt', 'Synthetic record')]);
        $url = '/portal/modules/'.$module->id.'/evidence';
        $this->post($url, $data)->assertRedirect();
        $this->post($url, $data)->assertRedirect();
        $this->assertDatabaseCount('evidence_items', 1);
        $item = EvidenceItem::first();
        $old = $this->exact($item);
        $this->patch($url.'/'.$item->id, [...$data, 'version' => $item->version, 'title' => 'Revised evidence'])->assertRedirect();
        $this->post($url.'/'.$item->id.'/approve', $old)->assertStatus(409);
    }

    public function test_disposal_obeys_holds_and_removes_shared_artifact_once_without_erasing_history(): void
    {
        [$client,$owner,$module] = $this->workspace();
        $this->retention($client, $owner);
        $item = $this->upload($module);
        $this->approveEvidence($module, $item);
        $item->refresh();
        $path = $item->approvedRevision->artifact->stored_path;
        $artifactId = $item->approvedRevision->artifact_id;
        $entry = $this->control($module);
        $this->patch('/portal/modules/'.$module->id.'/evidence/'.$item->id, $this->evidenceData($module, ['version' => $item->version, 'notes' => 'Clarified scope without replacing the file.', 'control_links' => [$this->controlLink($entry)]]))->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame($artifactId, $item->fresh()->latestRevision->artifact_id);
        $this->assertDatabaseCount('evidence_artifacts', 1);
        DB::table('evidence_items')->where('id', $item->id)->update(['on_hold' => true]);
        $this->travel(91)->days();
        $this->artisan('compliance:expire-evidence')->assertSuccessful();
        Storage::disk('local')->assertExists($path);
        DB::table('evidence_items')->where('id', $item->id)->update(['on_hold' => false]);
        $this->artisan('compliance:expire-evidence')->assertSuccessful();
        Storage::disk('local')->assertMissing($path);
        $this->assertDatabaseCount('evidence_revisions', 2);
        $this->assertDatabaseHas('evidence_decisions', ['decision' => 'approve']);
        $this->artisan('compliance:expire-evidence')->assertSuccessful();
        $this->assertSame(1, DB::table('isms_events')->where('subject_type', 'evidence')->where('subject_id', $item->id)->where('action', 'artifact_disposed')->count());
        $this->get('/portal/modules/'.$module->id.'/evidence/'.$item->id.'/revisions/'.$item->latest_revision_id.'/download')->assertStatus(410);
    }

    public function test_actual_link_form_preserves_expected_versions_and_saves_selected_targets(): void
    {
        [$client,$owner,$module] = $this->workspace();
        $this->retention($client, $owner);
        $entry = $this->control($module);
        $url = '/portal/modules/'.$module->id.'/evidence';
        $this->get($url)->assertOk()->assertSee('control_versions['.$entry->id.']', false);
        $data = $this->evidenceData($module, ['link_form' => 1, 'control_ids' => [$entry->id], 'control_versions' => [$entry->id => $entry->version], 'control_hashes' => [$entry->id => $entry->content_hash], 'document' => UploadedFile::fake()->createWithContent('review.txt', 'Synthetic review results')]);
        $this->post($url, $data)->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseHas('evidence_links', ['entry_id' => $entry->id, 'entry_version' => 0]);
        $entry->update(['version' => 1, 'content_hash' => str_repeat('b', 64)]);
        $this->post($url, [...$data, 'request_key' => (string) Str::uuid()])->assertStatus(409);
    }

    public function test_manager_can_submit_but_only_client_approver_can_approve_or_withdraw(): void
    {
        [$client,$owner,$module] = $this->workspace();
        $this->retention($client, $owner);
        $item = $this->upload($module);
        $manager = $client->clientUsers()->create(['name' => 'Manager', 'email' => 'manager@example.test', 'password' => 'Synthetic-password123', 'role' => 'member', 'is_active' => true]);
        $module->members()->create(['client_user_id' => $manager->id, 'role' => 'manager']);
        $this->actingAs($manager, 'client');
        $url = '/portal/modules/'.$module->id.'/evidence/'.$item->id;
        $this->post($url.'/submit', $this->exact($item))->assertSessionHasNoErrors()->assertRedirect();
        $this->post($url.'/approve', $this->exact($item))->assertForbidden();
        $this->actingAs($owner, 'client');
        $this->post($url.'/approve', $this->exact($item))->assertSessionHasNoErrors()->assertRedirect();
        $this->actingAs($manager, 'client');
        $this->post($url.'/withdraw', $this->exact($item))->assertForbidden();
    }

    public function test_stale_submitted_evidence_can_be_returned_and_fresh_actor_revocation_is_enforced(): void
    {
        [$client,$owner,$module] = $this->workspace();
        $this->retention($client, $owner);
        $item = $this->upload($module);
        $url = '/portal/modules/'.$module->id.'/evidence/'.$item->id;
        $this->post($url.'/submit', $this->exact($item))->assertRedirect();
        $this->control($module)->update(['version' => 1, 'content_hash' => str_repeat('c', 64)]);
        $this->post($url.'/approve', $this->exact($item))->assertStatus(409);
        $this->post($url.'/return', $this->exact($item))->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame('draft', $item->fresh()->status);
        DB::table('client_users')->where('id', $owner->id)->update(['is_active' => false]);
        try {
            app(EvidenceWorkflow::class)->decide($module, $owner, $item, 'submit', $this->exact($item));
            $this->fail('Cached inactive actor accepted');
        } catch (HttpException $e) {
            $this->assertSame(404, $e->getStatusCode());
        }
    }

    public function test_retention_policy_and_holds_require_staff_admin_and_future_files_only(): void
    {
        [$client,$owner,$module] = $this->workspace();
        $this->retention($client, $owner);
        $item = $this->upload($module);
        $artifact = $item->latestRevision->artifact;
        $expiry = $artifact->expires_at->toDateTimeString();
        $editor = User::factory()->create(['role' => 'editor']);
        $this->actingAs($editor, 'web')->post('/admin/clients/'.$client->id.'/evidence-policy', ['retention_days' => 1, 'reason' => 'Forbidden change'])->assertNotFound();
        $this->assertDatabaseHas('evidence_policies', ['client_id' => $client->id, 'retention_days' => 90]);
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin, 'web')->post('/admin/clients/'.$client->id.'/evidence-policy', ['retention_days' => 1, 'reason' => 'Future files only'])->assertRedirect();
        $this->assertSame($expiry, $artifact->fresh()->expires_at->toDateTimeString());
        $this->post('/admin/clients/'.$client->id.'/evidence/'.$item->id.'/hold', ['on_hold' => 1, 'hold_version' => $item->fresh()->hold_version, 'reason' => 'Preserve for synthetic review'])->assertRedirect();
        $this->assertTrue($item->fresh()->on_hold);
        $this->get('/admin/clients/'.$client->id.'/modules')->assertOk()->assertSee('Evidence file retention');
    }

    public function test_local_storage_only_and_iso_dates_are_enforced_without_orphan_files(): void
    {
        [$client,$owner,$module] = $this->workspace();
        $this->retention($client, $owner);
        $entry = $this->control($module);
        $url = '/portal/modules/'.$module->id.'/evidence';
        $data = $this->evidenceData($module, ['control_links' => [$this->controlLink($entry)], 'document' => UploadedFile::fake()->createWithContent('safe.txt', 'Synthetic review record')]);
        $this->post($url, [...$data, 'observed_at' => 'January 1 2020'])->assertSessionHasErrors('observed_at');
        config(['filesystems.disks.local.driver' => 's3']);
        $this->post($url, $data)->assertStatus(503);
        $this->assertDatabaseCount('evidence_items', 0);
        $this->assertDatabaseCount('evidence_artifacts', 0);
    }

    public function test_expiry_cleanup_removes_old_orphans_but_preserves_recent_and_referenced_files(): void
    {
        [$client,$owner,$module] = $this->workspace();
        $this->retention($client, $owner);
        $item = $this->upload($module);
        $old = dirname($item->latestRevision->artifact->stored_path).'/'.Str::uuid().'.artifact';
        $recent = dirname($item->latestRevision->artifact->stored_path).'/'.Str::uuid().'.artifact';
        Storage::disk('local')->put($old, 'Abandoned synthetic upload');
        Storage::disk('local')->put($recent, 'In-flight upload');
        touch(Storage::disk('local')->path($old), now()->subDays(2)->timestamp);
        $this->artisan('compliance:expire-evidence')->assertSuccessful();
        Storage::disk('local')->assertMissing($old);
        Storage::disk('local')->assertExists($recent);
        Storage::disk('local')->assertExists($item->latestRevision->artifact->stored_path);
    }

    public function test_saved_owner_outside_bounded_choices_remains_available_when_editing(): void
    {
        [$client,$owner,$module] = $this->workspace();
        $this->retention($client, $owner);
        $rows = [];
        for ($i = 1; $i <= 101; $i++) {
            $rows[] = ['client_id' => $client->id, 'name' => 'Filler '.$i, 'email' => 'filler-'.$i.'@example.test', 'password' => $owner->password, 'role' => 'member', 'is_active' => true];
        }
        DB::table('client_users')->insert($rows);
        $selected = $client->clientUsers()->create(['name' => 'Outside bounded owner', 'email' => 'outside@example.test', 'password' => 'Synthetic-password123', 'role' => 'member', 'is_active' => true]);
        $item = $this->upload($module, ['owner_user_id' => $selected->id]);
        $this->get('/portal/modules/'.$module->id.'/evidence/'.$item->id)->assertOk()->assertSee('Outside bounded owner');
    }

    public function test_review_cleanup_preserves_unclassified_files_owned_by_another_database(): void
    {
        [$client,$owner,$module] = $this->workspace();
        $this->retention($client, $owner);
        $item = $this->upload($module);
        $foreign = 'compliance-evidence/900/900/'.Str::uuid().'.artifact';
        Storage::disk('local')->put($foreign, 'Retained by a different database with a disposal hold');
        touch(Storage::disk('local')->path($foreign), now()->subDays(2)->timestamp);
        $normal = DB::getDefaultConnection();
        config(['database.connections.foreign_evidence' => ['driver' => 'sqlite', 'database' => Storage::disk('local')->path('other-database.sqlite'), 'prefix' => '']]);
        try {
            DB::setDefaultConnection('foreign_evidence');
            $foreignRoot = EvidenceStorage::root();
        } finally {
            DB::setDefaultConnection($normal);
        }
        $foreignNamespaced = $foreignRoot.'/'.$client->id.'/'.$item->id.'/'.Str::uuid().'.artifact';
        Storage::disk('local')->put($foreignNamespaced, 'Foreign database artifact');
        touch(Storage::disk('local')->path($foreignNamespaced), now()->subDays(2)->timestamp);
        $this->artisan('compliance:expire-evidence')->assertSuccessful();
        Storage::disk('local')->assertExists($foreign);
        Storage::disk('local')->assertExists($foreignNamespaced);
        $this->assertMatchesRegularExpression('~^compliance-evidence/ns-[a-f0-9]{64}/~', $item->latestRevision->artifact->stored_path);
    }

    public function test_review_safe_filename_keeps_validated_suffix_and_removes_bidi_formatting(): void
    {
        [$client,$owner,$module] = $this->workspace();
        $this->retention($client, $owner);
        $item = $this->upload($module, ['document' => UploadedFile::fake()->createWithContent(str_repeat('a', 196).'.exe.txt', 'Actual text record')]);
        $artifact = $item->latestRevision->artifact;
        $this->assertStringEndsWith('.txt', $artifact->original_name);
        $response = $this->get('/portal/modules/'.$module->id.'/evidence/'.$item->id.'/revisions/'.$item->latest_revision_id.'/download')->assertOk();
        $this->assertStringContainsString('.txt', $response->headers->get('Content-Disposition'));
        $other = $this->upload($module, ['document' => UploadedFile::fake()->createWithContent("report\u{202e}txt.exe.txt", 'Actual text record')]);
        $this->assertStringNotContainsString("\u{202e}", $other->latestRevision->artifact->original_name);
    }

    private function officeFile(string $extension, bool $valid = true, array $metadata = []): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'evidence-office-');
        try {
            $zip = new \ZipArchive;
            $zip->open($path, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
            if ($valid) {
                $main = $extension === 'docx' ? 'word/document.xml' : 'xl/workbook.xml';
                $type = $extension === 'docx' ? 'application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml' : 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml';
                $zip->addFromString('[Content_Types].xml', '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Override PartName="/'.$main.'" ContentType="'.$type.'"/></Types>');
                $zip->addFromString('_rels/.rels', '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="'.$main.'"/></Relationships>');
                $zip->addFromString($main, '<document>Synthetic office content</document>');
            } else {
                $zip->addFromString('payload.txt', 'Ordinary archive, not an Office package.');
            }
            foreach ($metadata as $name => $body) {
                $zip->deleteName($name);
                $zip->addFromString($name, $body);
            }
            $zip->close();

            return UploadedFile::fake()->createWithContent('report.'.$extension, file_get_contents($path));
        } finally {
            @unlink($path);
        }
    }

    public function test_review_office_packages_require_correct_document_specific_members(): void
    {
        [$client,$owner,$module] = $this->workspace();
        $this->retention($client, $owner);
        $entry = $this->control($module);
        foreach (['docx', 'xlsx'] as $extension) {
            $this->post('/portal/modules/'.$module->id.'/evidence', $this->evidenceData($module, ['control_links' => [$this->controlLink($entry)], 'document' => $this->officeFile($extension, false)]))->assertSessionHasErrors('document');
            $this->upload($module, ['document' => $this->officeFile($extension)]);
        }
    }

    public function test_office_metadata_rejects_empty_unsafe_and_oversized_xml_without_ingestion(): void
    {
        [$client,$owner,$module] = $this->workspace();
        $this->retention($client, $owner);
        $entry = $this->control($module);
        foreach (['', '<!DOCTYPE Types [<!ENTITY external SYSTEM "file:///must-not-read">]><Types>&external;</Types>', str_repeat(' ', 262145)] as $body) {
            $file = $this->officeFile('docx', true, ['[Content_Types].xml' => $body]);
            $this->post('/portal/modules/'.$module->id.'/evidence', $this->evidenceData($module, ['control_links' => [$this->controlLink($entry)], 'document' => $file]))->assertSessionHasErrors('document');
        }
        $this->assertDatabaseCount('evidence_items', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    private function preparedControl(ClientModule $module, $owner, array $extra = []): SoaEntry
    {
        $entry = $this->control($module);
        $workspace = SoaWorkspace::findOrFail($entry->workspace_id);
        app(SoaWorkflow::class)->save($workspace, $entry, $owner, [...$this->base($module), 'version' => $entry->version, 'applicability' => 'include', 'justification' => 'Required within reviewed scope.', 'basis' => 'Business and operating risk.', 'scope' => 'Consulting', 'owner_user_id' => $owner->id, 'implementation_state' => 'planned', 'implementation_description' => 'Planned operating arrangement.', 'evidence_requirements' => 'Dated operating records.', ...$extra]);

        return $entry->fresh();
    }

    public function test_review_control_transitive_risk_changes_invalidate_evidence(): void
    {
        [$client,$owner,$module] = $this->workspace();
        $this->retention($client, $owner);
        $this->method($module, $owner->id);
        $asset = $this->asset($module, $owner->id);
        $risk = $this->risk($module, $owner->id, $asset);
        $entry = $this->preparedControl($module, $owner, ['risk_ids' => [$risk->id]]);
        $item = $this->upload($module);
        $this->approveEvidence($module, $item);
        $this->patch('/portal/modules/'.$module->id.'/registers/risks/'.$risk->id, [...$this->base($module), ...$risk->latestRevision->data['fields'], 'version' => $risk->fresh()->version, 'title' => 'Reassessed risk'])->assertRedirect();
        $this->approve($module, $risk);
        $this->assertSame($entry->version, $entry->fresh()->version);
        $this->assertFalse(app(EvidenceWorkflow::class)->current($module, $item->fresh()->approvedRevision));
    }

    public function test_review_inactive_control_owner_invalidates_linked_evidence(): void
    {
        [$client,$owner,$module] = $this->workspace();
        $this->retention($client, $owner);
        $controlOwner = $client->clientUsers()->create(['name' => 'Control owner', 'email' => 'control-owner@example.test', 'password' => 'Synthetic-password123', 'role' => 'member', 'is_active' => true]);
        $this->preparedControl($module, $owner, ['owner_user_id' => $controlOwner->id]);
        $item = $this->upload($module);
        $this->approveEvidence($module, $item);
        $controlOwner->update(['is_active' => false]);
        $this->assertFalse(app(EvidenceWorkflow::class)->current($module, $item->fresh()->approvedRevision));
    }

    public function test_review_stale_retention_consent_rejects_new_file_but_allows_exact_artifact_reuse(): void
    {
        [$client,$owner,$module] = $this->workspace();
        $this->retention($client, $owner);
        $item = $this->upload($module);
        $entry = $this->control($module);
        $url = '/portal/modules/'.$module->id.'/evidence';
        $data = $this->evidenceData($module, ['control_links' => [$this->controlLink($entry)], 'document' => UploadedFile::fake()->createWithContent('new.txt', 'Replacement file')]);
        DB::table('evidence_policies')->where('client_id', $client->id)->update(['retention_days' => 1, 'reason' => 'New documented policy']);
        $this->post($url, $data)->assertStatus(409);
        $this->get($url.'/'.$item->id)->assertOk()->assertSee('New files: 1 days')->assertSee('New documented policy');
        unset($data['document']);
        $this->patch($url.'/'.$item->id, [...$data, 'version' => $item->fresh()->version])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame(90, $item->fresh()->latestRevision->artifact->retention_days);
    }

    public function test_review_stale_hold_release_cannot_remove_a_later_hold(): void
    {
        [$client,$owner,$module] = $this->workspace();
        $this->retention($client, $owner);
        $item = $this->upload($module);
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin, 'web');
        $url = '/admin/clients/'.$client->id.'/evidence/'.$item->id.'/hold';
        $this->post($url, ['on_hold' => 1, 'hold_version' => 0, 'reason' => 'Initial hold'])->assertRedirect();
        $release = ['on_hold' => 0, 'hold_version' => (int) $item->fresh()->hold_version, 'reason' => 'Release this hold'];
        $this->post($url, $release)->assertRedirect();
        $this->post($url, ['on_hold' => 1, 'hold_version' => (int) $item->fresh()->hold_version, 'reason' => 'A newly imposed hold'])->assertRedirect();
        $this->post($url, $release)->assertStatus(409);
        $this->assertTrue($item->fresh()->on_hold);
    }

    public function test_review_return_and_withdrawal_do_not_require_false_file_review_attestations(): void
    {
        [$client,$owner,$module] = $this->workspace();
        $this->retention($client, $owner);
        $item = $this->upload($module);
        $url = '/portal/modules/'.$module->id.'/evidence/'.$item->id;
        $this->post($url.'/submit', $this->exact($item))->assertRedirect();
        Storage::disk('local')->delete($item->latestRevision->artifact->stored_path);
        $this->get($url)->assertOk()->assertSee('I am returning this saved revision')->assertDontSee('I reviewed the exact file');
        $this->post($url.'/return', $this->exact($item))->assertSessionHasNoErrors()->assertRedirect();
        $other = $this->upload($module);
        $this->approveEvidence($module, $other);
        config(['documents.require_malware_scan' => true]);
        $this->get('/portal/modules/'.$module->id.'/evidence/'.$other->id)->assertOk()->assertSee('I withdraw this release')->assertDontSee('I reviewed the exact file');
        $this->post('/portal/modules/'.$module->id.'/evidence/'.$other->id.'/withdraw', $this->exact($other))->assertRedirect();
    }
}
