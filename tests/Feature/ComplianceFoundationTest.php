<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\ClientUser;
use App\Models\Enquiry;
use App\Models\Framework;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ComplianceFoundationTest extends TestCase
{
    use RefreshDatabase;

    private function client(string $name = 'Foundation Client'): Client
    {
        return Client::create(['company' => $name, 'contact_name' => 'Owner', 'email' => str($name)->slug().'@example.test', 'status' => 'active']);
    }

    private function user(Client $client, string $role = 'account_owner'): ClientUser
    {
        return $client->clientUsers()->create(['name' => 'Test '.str($role)->headline(), 'email' => $role.'-'.$client->id.'-'.($client->clientUsers()->count() + 1).'@example.test', 'password' => 'Test-password!123', 'role' => $role, 'is_active' => true]);
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin', 'is_active' => true]);
    }

    private function grant(Client $client): int
    {
        $this->actingAs($this->admin(), 'web')->post('/admin/clients/'.$client->id.'/modules', ['module_code' => 'iso27001'])->assertSessionHasNoErrors()->assertRedirect();

        return DB::table('client_modules')->where('client_id', $client->id)->value('id');
    }

    private function profile(int $version = 0): array
    {
        return ['version' => $version, 'legal_name' => 'Foundation Services Ltd', 'trading_name' => 'Foundation Services', 'industry' => 'Consulting', 'website' => 'https://example.test', 'country' => 'Australia', 'company_size' => '11-50', 'services' => "Consulting\nManaged services", 'sites' => "Sydney office\nRemote workers", 'departments' => 'Operations', 'processes' => 'Client delivery', 'systems' => 'Cloud identity', 'suppliers' => 'Cloud supplier', 'business_objectives' => 'Reliable delivery', 'people' => [['name' => 'Amina Khan', 'title' => 'Managing director', 'department' => 'Management', 'reports_to' => 'Board']]];
    }

    private function approveProfile(ClientUser $owner): int
    {
        $this->actingAs($owner, 'client')->patch('/portal/company', $this->profile())->assertSessionHasNoErrors()->assertRedirect();
        $this->post('/portal/company/approve', ['version' => 1, 'confirm' => '1'])->assertSessionHasNoErrors()->assertRedirect();

        return DB::table('company_profile_revisions')->where('client_id', $owner->client_id)->value('id');
    }

    private function context(int $version = 0): array
    {
        return ['version' => $version, 'scope_statement' => 'Information security for our consulting and managed services.', 'boundaries' => 'Sydney office and approved remote work.', 'services' => 'Consulting and managed services', 'sites' => 'Sydney office and remote workers', 'information_types' => 'Client records and employee information', 'dependencies' => 'Cloud identity and hosting suppliers', 'interested_parties' => 'Customers, employees and suppliers', 'obligations' => 'Contractual confidentiality; further obligations under review', 'internal_issues' => 'Small delivery team', 'external_issues' => 'Supplier availability', 'objectives' => 'Maintain reliable and secure client services', 'management_name' => 'Amina Khan', 'management_title' => 'Managing director', 'security_responsibility' => 'Operations lead', 'climate_relevance' => 'relevant', 'climate_rationale' => 'Weather-related power and supplier disruption may affect delivery.'];
    }

    public function test_admin_grants_an_idempotent_module_independent_of_marketing_publication(): void
    {
        $client = $this->client();
        $id = $this->grant($client);
        $this->post('/admin/clients/'.$client->id.'/modules', ['module_code' => 'iso27001'])->assertRedirect();
        $this->assertDatabaseCount('client_modules', 1);
        $this->assertDatabaseHas('client_modules', ['id' => $id, 'access_status' => 'granted', 'onboarding_status' => 'not_started']);
        Framework::where('slug', 'iso-27001')->update(['is_published' => false]);
        $this->actingAs($this->user($client), 'client')->get('/portal/modules/'.$id)->assertOk()->assertSee('ISO 27001');
        $this->assertDatabaseHas('compliance_events', ['client_id' => $client->id, 'action' => 'module_granted']);
    }

    public function test_consultants_and_client_users_cannot_grant_modules(): void
    {
        $client = $this->client();
        $editor = User::factory()->create(['role' => 'editor', 'is_active' => true]);
        DB::table('client_staff_assignments')->insert(['client_id' => $client->id, 'user_id' => $editor->id, 'created_at' => now(), 'updated_at' => now()]);
        $this->actingAs($editor, 'web')->post('/admin/clients/'.$client->id.'/modules', ['module_code' => 'iso27001'])->assertForbidden();
        $this->actingAs($this->user($client), 'client')->post('/portal/modules', ['module_code' => 'iso27001', 'access_status' => 'granted'])->assertRedirect();
        $this->assertDatabaseHas('client_modules', ['client_id' => $client->id, 'access_status' => 'requested']);
    }

    public function test_company_drafts_require_owner_approval_and_preserve_revision_history(): void
    {
        $client = $this->client();
        $owner = $this->user($client);
        $revision = $this->approveProfile($owner);
        $this->assertSame('Foundation Services', $client->fresh()->company);
        $this->patch('/portal/company', [...$this->profile(2), 'legal_name' => 'A new draft legal name'])->assertRedirect();
        $this->assertDatabaseHas('company_profile_revisions', ['id' => $revision, 'number' => 1]);
        $this->assertStringContainsString('Foundation Services Ltd', DB::table('company_profile_revisions')->where('id', $revision)->value('data'));
        $this->assertSame('Foundation Services Ltd', $client->fresh()->legal_name);
        $this->patch('/portal/company', $this->profile(1))->assertStatus(409);
        $this->actingAs($this->user($client, 'member'), 'client')->post('/portal/company/approve', ['version' => 3, 'confirm' => '1'])->assertForbidden();
        $this->actingAs($this->user($client, 'viewer'), 'client')->patch('/portal/company', $this->profile(3))->assertForbidden();
    }

    public function test_company_input_cannot_change_operational_status_owner_or_tenant(): void
    {
        $client = $this->client();
        $other = $this->client('Other Client');
        $owner = $this->user($client);
        $this->actingAs($owner, 'client')->patch('/portal/company', [...$this->profile(), 'client_id' => $other->id, 'status' => 'archived', 'owner' => 'Forged'])->assertRedirect();
        $this->post('/portal/company/approve', ['version' => 1, 'confirm' => '1'])->assertRedirect();
        $this->assertSame('active', $client->fresh()->status);
        $this->assertNotSame('Forged', $client->fresh()->owner);
        $this->assertSame('Other Client', $other->fresh()->company);
        $this->assertDatabaseHas('company_profiles', ['client_id' => $client->id]);
        $this->assertDatabaseMissing('company_profiles', ['client_id' => $other->id]);
    }

    public function test_company_approval_rejects_incomplete_information(): void
    {
        $owner = $this->user($this->client());
        $this->actingAs($owner, 'client')->patch('/portal/company', ['version' => 0, 'legal_name' => 'Partial company'])->assertRedirect();
        $this->post('/portal/company/approve', ['version' => 1, 'confirm' => '1'])->assertSessionHasErrors(['services', 'sites', 'people']);
        $this->assertDatabaseCount('company_profile_revisions', 0);
    }

    public function test_owner_can_complete_manual_iso_activation_with_an_immutable_baseline(): void
    {
        $client = $this->client();
        $owner = $this->user($client);
        $id = $this->grant($client);
        $profile = $this->approveProfile($owner);
        $this->patch('/portal/modules/'.$id.'/activation', $this->context())->assertSessionHasNoErrors()->assertRedirect();
        $this->post('/portal/modules/'.$id.'/submit', ['version' => 1, 'company_profile_revision_id' => DB::table('company_profiles')->where('client_id', $client->id)->value('current_revision_id'), 'confirm' => '1'])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseHas('client_modules', ['id' => $id, 'onboarding_status' => 'in_review']);
        $this->post('/portal/modules/'.$id.'/approve', ['version' => 2, 'confirm' => '1'])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseHas('client_modules', ['id' => $id, 'onboarding_status' => 'active']);
        $this->assertDatabaseHas('module_activations', ['client_module_id' => $id, 'company_profile_revision_id' => $profile, 'approved_by_client_user_id' => $owner->id]);
        $this->post('/portal/modules/'.$id.'/approve', ['version' => 2, 'confirm' => '1'])->assertStatus(409);
        $this->assertDatabaseCount('module_activations', 1);
        $this->get('/portal/modules/'.$id)->assertOk()->assertSee('Declared activation baseline')->assertDontSee('Certified');
    }

    public function test_activation_requires_an_approved_company_and_complete_context(): void
    {
        $client = $this->client();
        $id = $this->grant($client);
        $this->actingAs($this->user($client), 'client')->patch('/portal/modules/'.$id.'/activation', ['version' => 0, 'scope_statement' => 'Partial scope'])->assertRedirect();
        $this->post('/portal/modules/'.$id.'/submit', ['version' => 1, 'company_profile_revision_id' => DB::table('company_profiles')->where('client_id', $client->id)->value('current_revision_id'), 'confirm' => '1'])->assertSessionHasErrors();
        $this->assertDatabaseCount('module_activations', 0);
    }

    public function test_delegated_manager_can_prepare_but_only_approver_can_activate(): void
    {
        $client = $this->client();
        $id = $this->grant($client);
        $owner = $this->user($client);
        $manager = $this->user($client, 'member');
        $approver = $this->user($client, 'member');
        $this->approveProfile($owner);
        foreach ([[$manager, 'manager'], [$approver, 'approver']] as [$user, $role]) {
            $this->post('/portal/modules/'.$id.'/members', ['client_user_id' => $user->id, 'role' => $role])->assertSessionHasNoErrors()->assertRedirect();
        }
        $this->actingAs($manager, 'client')->patch('/portal/modules/'.$id.'/activation', $this->context())->assertRedirect();
        $this->post('/portal/modules/'.$id.'/submit', ['version' => 1, 'company_profile_revision_id' => DB::table('company_profiles')->where('client_id', $client->id)->value('current_revision_id'), 'confirm' => '1'])->assertRedirect();
        $this->post('/portal/modules/'.$id.'/approve', ['version' => 2, 'confirm' => '1'])->assertForbidden();
        $this->actingAs($approver, 'client')->post('/portal/modules/'.$id.'/approve', ['version' => 2, 'confirm' => '1'])->assertRedirect();
        $this->assertDatabaseHas('module_activations', ['client_module_id' => $id, 'approved_by_client_user_id' => $approver->id]);
    }

    public function test_new_company_approval_invalidates_a_pending_module_submission(): void
    {
        $client = $this->client();
        $id = $this->grant($client);
        $owner = $this->user($client);
        $this->approveProfile($owner);
        $this->patch('/portal/modules/'.$id.'/activation', $this->context())->assertRedirect();
        $this->post('/portal/modules/'.$id.'/submit', ['version' => 1, 'company_profile_revision_id' => DB::table('company_profiles')->where('client_id', $client->id)->value('current_revision_id'), 'confirm' => '1'])->assertRedirect();
        $this->patch('/portal/company', [...$this->profile(2), 'legal_name' => 'Changed approved business'])->assertRedirect();
        $this->post('/portal/company/approve', ['version' => 3, 'confirm' => '1'])->assertRedirect();
        $this->post('/portal/modules/'.$id.'/approve', ['version' => 2, 'confirm' => '1'])->assertStatus(409);
        $this->assertDatabaseCount('module_activations', 0);
    }

    public function test_cross_tenant_ids_and_viewer_role_escalation_are_rejected(): void
    {
        $client = $this->client();
        $other = $this->client('Other Organisation');
        $id = $this->grant($client);
        $owner = $this->user($client);
        $outsider = $this->user($other);
        $viewer = $this->user($client, 'viewer');
        $this->actingAs($owner, 'client')->post('/portal/modules/'.$id.'/members', ['client_user_id' => $outsider->id, 'role' => 'manager'])->assertSessionHasErrors('client_user_id');
        $this->post('/portal/modules/'.$id.'/members', ['client_user_id' => $viewer->id, 'role' => 'approver'])->assertSessionHasErrors('client_user_id');
        $this->actingAs($outsider, 'client')->get('/portal/modules/'.$id)->assertNotFound();
        $this->patch('/portal/modules/'.$id.'/activation', $this->context())->assertNotFound();
        $this->post('/portal/modules/'.$id.'/approve', ['version' => 0, 'confirm' => '1'])->assertNotFound();
        $this->actingAs($viewer, 'client')->get('/portal/modules/'.$id)->assertOk();
        $this->patch('/portal/modules/'.$id.'/activation', $this->context())->assertForbidden();
    }

    public function test_suspension_blocks_writes_and_security_block_hides_the_workspace(): void
    {
        $client = $this->client();
        $id = $this->grant($client);
        $owner = $this->user($client);
        $admin = $this->admin();
        $this->actingAs($admin, 'web')->patch('/admin/clients/'.$client->id.'/modules/'.$id, ['version' => 0, 'access_status' => 'suspended', 'reason' => 'Account review'])->assertRedirect();
        $this->actingAs($owner, 'client')->get('/portal/modules/'.$id)->assertOk()->assertSee('Read-only');
        $this->patch('/portal/modules/'.$id.'/activation', $this->context())->assertForbidden();
        $this->actingAs($admin, 'web')->patch('/admin/clients/'.$client->id.'/modules/'.$id, ['version' => 1, 'access_status' => 'blocked', 'reason' => 'Security review'])->assertRedirect();
        $this->actingAs($owner, 'client')->get('/portal/modules/'.$id)->assertNotFound();
    }

    public function test_staff_assignments_scope_existing_client_engagement_and_exports(): void
    {
        $own = $this->client('Assigned Business');
        $other = $this->client('Private Other Business');
        $editor = User::factory()->create(['role' => 'editor', 'is_active' => true]);
        $engagement = $other->engagements()->create(['title' => 'Private engagement', 'status' => 'in_progress']);
        $this->actingAs($editor, 'web')->get('/admin/clients/'.$other->id)->assertNotFound();
        $this->get('/admin/engagements/'.$engagement->id)->assertNotFound();
        $this->get('/admin/clients')->assertOk()->assertDontSee('Private Other Business');
        $this->actingAs($this->admin(), 'web')->post('/admin/clients/'.$own->id.'/staff', ['user_id' => $editor->id])->assertRedirect();
        $this->actingAs($editor, 'web')->get('/admin/clients/'.$own->id)->assertOk();
        $this->get('/admin/clients')->assertSee('Assigned Business')->assertDontSee('Private Other Business');
        $csv = $this->get('/admin/clients/export')->assertOk()->streamedContent();
        $this->assertStringContainsString('Assigned Business', $csv);
        $this->assertStringNotContainsString('Private Other Business', $csv);
    }

    public function test_aggregate_reports_and_activity_hide_unassigned_client_details(): void
    {
        $client = $this->client('Confidential Organisation');
        $client->activities()->create(['type' => 'note', 'subject' => 'SECRET client history', 'body' => 'SECRET client history', 'author' => 'Consultant', 'occurred_at' => now()]);
        $engagement = $client->engagements()->create(['title' => 'SECRET delivery programme', 'status' => 'in_progress']);
        $engagement->milestones()->create(['title' => 'SECRET overdue milestone', 'status' => 'not_started', 'due_at' => now()->subDays(3), 'client_visible' => true]);
        $editor = User::factory()->create(['role' => 'editor', 'is_active' => true]);
        $this->actingAs($editor, 'web')->get('/admin')->assertOk()->assertDontSee('SECRET client history');
        $this->get('/admin/reports')->assertOk()->assertDontSee('SECRET overdue milestone');
    }

    public function test_admin_access_state_changes_reject_missing_and_stale_versions(): void
    {
        $client = $this->client();
        $id = $this->grant($client);
        $this->patch('/admin/clients/'.$client->id.'/modules/'.$id, ['access_status' => 'suspended', 'reason' => 'Review'])->assertSessionHasErrors('version');
        $this->patch('/admin/clients/'.$client->id.'/modules/'.$id, ['version' => 0, 'access_status' => 'suspended', 'reason' => 'Review'])->assertRedirect();
        $this->patch('/admin/clients/'.$client->id.'/modules/'.$id, ['version' => 0, 'access_status' => 'granted', 'reason' => 'Stale form'])->assertStatus(409);
        $this->assertDatabaseHas('client_modules', ['id' => $id, 'access_status' => 'suspended']);
    }

    public function test_existing_document_downloads_follow_consultant_assignments(): void
    {
        Storage::fake('local');
        $client = $this->client();
        $engagement = $client->engagements()->create(['title' => 'Private evidence', 'status' => 'in_progress']);
        $deliverable = $engagement->deliverables()->create(['title' => 'Restricted policy', 'category' => 'policy', 'status' => 'received', 'client_visible' => false]);
        Storage::disk('local')->put('scoped-evidence.txt', 'Private client evidence');
        $version = $deliverable->versions()->create(['version_number' => 1, 'original_name' => 'policy.txt', 'stored_path' => 'scoped-evidence.txt', 'disk' => 'local', 'mime_type' => 'text/plain', 'extension' => 'txt', 'size_bytes' => 23, 'sha256' => hash('sha256', 'Private client evidence'), 'scan_status' => 'passed', 'is_current' => true]);
        $editor = User::factory()->create(['role' => 'editor', 'is_active' => true]);
        $this->actingAs($editor, 'web')->get('/admin/documents/'.$version->id.'/download')->assertNotFound();
        $this->get('/admin/documents/'.$version->id.'/preview')->assertNotFound();
        $this->actingAs($this->admin(), 'web')->post('/admin/clients/'.$client->id.'/staff', ['user_id' => $editor->id])->assertRedirect();
        $this->actingAs($editor, 'web')->get('/admin/documents/'.$version->id.'/download')->assertOk();
        $this->get('/admin/documents/'.$version->id.'/preview')->assertOk();
        $this->actingAs($this->admin(), 'web')->delete('/admin/clients/'.$client->id.'/staff/'.$editor->id)->assertRedirect();
        $this->actingAs($editor, 'web')->get('/admin/documents/'.$version->id.'/download')->assertNotFound();
    }

    public function test_consultant_created_clients_are_assigned_and_unlinked_leads_remain_accessible(): void
    {
        $this->seed();
        $editor = User::factory()->create(['role' => 'editor', 'is_active' => true]);
        $this->actingAs($editor, 'web')->post('/admin/clients', ['company' => 'New Assigned Client', 'contact_name' => 'New Contact', 'email' => 'new-contact@example.test', 'status' => 'active'])->assertSessionHasNoErrors()->assertRedirect();
        $id = DB::table('clients')->where('company', 'New Assigned Client')->value('id');
        $this->assertDatabaseHas('client_staff_assignments', ['client_id' => $id, 'user_id' => $editor->id]);
        $this->get('/admin/clients/'.$id)->assertOk();
        $lead = Enquiry::create(['name' => 'Public lead', 'email' => 'public-lead@example.test', 'company' => 'New Lead Company', 'framework' => 'ISO 9001', 'message' => 'Help with our system.', 'source' => 'Website', 'status' => 'new', 'priority' => 'medium']);
        $this->get('/admin/requests/'.$lead->id)->assertOk();
        $this->post('/admin/requests/'.$lead->id.'/convert')->assertRedirect();
        $clientId = DB::table('enquiries')->where('id', $lead->id)->value('client_id');
        $this->assertDatabaseHas('client_staff_assignments', ['client_id' => $clientId, 'user_id' => $editor->id]);
        $this->get('/admin/clients/'.$clientId)->assertOk();
    }

    public function test_a_new_activation_draft_preserves_the_previous_approved_snapshot(): void
    {
        $client = $this->client();
        $id = $this->grant($client);
        $owner = $this->user($client);
        $this->approveProfile($owner);
        $this->patch('/portal/modules/'.$id.'/activation', $this->context())->assertRedirect();
        $this->post('/portal/modules/'.$id.'/submit', ['version' => 1, 'company_profile_revision_id' => DB::table('company_profiles')->where('client_id', $client->id)->value('current_revision_id'), 'confirm' => '1'])->assertRedirect();
        $this->post('/portal/modules/'.$id.'/approve', ['version' => 2, 'confirm' => '1'])->assertRedirect();
        $baseline = DB::table('module_activations')->where('client_module_id', $id)->first();
        $this->patch('/portal/modules/'.$id.'/activation', [...$this->context(3), 'scope_statement' => 'A proposed expanded scope for a second office.'])->assertRedirect();
        $this->assertSame($baseline->context, DB::table('module_activations')->where('id', $baseline->id)->value('context'));
        $this->assertDatabaseHas('client_modules', ['id' => $id, 'current_activation_id' => $baseline->id, 'onboarding_status' => 'draft']);
        $this->post('/portal/modules/'.$id.'/submit', ['version' => 4, 'company_profile_revision_id' => DB::table('company_profiles')->where('client_id', $client->id)->value('current_revision_id'), 'confirm' => '1'])->assertRedirect();
        $this->patch('/portal/modules/'.$id.'/activation', $this->context(5))->assertStatus(409);
        $this->post('/portal/modules/'.$id.'/return', ['version' => 5, 'reason' => 'Clarify the new location boundary.'])->assertRedirect();
        $this->patch('/portal/modules/'.$id.'/activation', [...$this->context(6), 'scope_statement' => 'A clarified scope for both reviewed office locations.'])->assertRedirect();
        $this->post('/portal/modules/'.$id.'/submit', ['version' => 7, 'company_profile_revision_id' => DB::table('company_profiles')->where('client_id', $client->id)->value('current_revision_id'), 'confirm' => '1'])->assertRedirect();
        $this->post('/portal/modules/'.$id.'/approve', ['version' => 8, 'confirm' => '1'])->assertRedirect();
        $this->assertDatabaseCount('module_activations', 2);
        $this->assertSame($baseline->context, DB::table('module_activations')->where('id', $baseline->id)->value('context'));
    }

    public function test_inactive_accounts_and_deleted_organisations_cannot_continue_activation(): void
    {
        $client = $this->client();
        $id = $this->grant($client);
        $owner = $this->user($client);
        $owner->update(['is_active' => false]);
        $this->actingAs($owner, 'client')->patch('/portal/modules/'.$id.'/activation', $this->context())->assertRedirect('/portal/login');
        $owner->update(['is_active' => true]);
        $client->delete();
        $this->actingAs($owner, 'client')->get('/portal/modules')->assertRedirect('/portal/login');
    }

    public function test_request_updates_cannot_link_an_unassigned_or_deleted_client(): void
    {
        $assigned = $this->client('Assigned Intake');
        $private = $this->client('Unassigned Intake');
        $editor = User::factory()->create(['role' => 'editor', 'is_active' => true]);
        DB::table('client_staff_assignments')->insert(['client_id' => $assigned->id, 'user_id' => $editor->id, 'created_at' => now(), 'updated_at' => now()]);
        $enquiry = Enquiry::create(['client_id' => $assigned->id, 'name' => 'Intake Contact', 'email' => 'intake@example.test', 'company' => 'Assigned Intake', 'message' => 'Review this request.', 'source' => 'Website', 'status' => 'new', 'priority' => 'medium']);
        $this->actingAs($editor, 'web')->patch('/admin/requests/'.$enquiry->id, ['client_id' => $private->id, 'framework' => 'ISO 9001', 'status' => 'new', 'priority' => 'medium'])->assertSessionHasErrors('client_id');
        $this->assertDatabaseHas('enquiries', ['id' => $enquiry->id, 'client_id' => $assigned->id]);
        $this->patch('/admin/requests/'.$enquiry->id, ['client_id' => $assigned->id, 'framework' => 'ISO 9001', 'status' => 'new', 'priority' => 'medium'])->assertSessionHasNoErrors()->assertRedirect();
        $this->actingAs($this->admin(), 'web');
        $private->delete();
        $this->patch('/admin/requests/'.$enquiry->id, ['client_id' => $private->id, 'framework' => 'ISO 9001', 'status' => 'new', 'priority' => 'medium'])->assertSessionHasErrors('client_id');
    }

    public function test_submission_cannot_silently_use_a_company_revision_not_reviewed_in_the_form(): void
    {
        $client = $this->client();
        $id = $this->grant($client);
        $owner = $this->user($client);
        $reviewed = $this->approveProfile($owner);
        $this->patch('/portal/modules/'.$id.'/activation', $this->context())->assertRedirect();
        $this->patch('/portal/company', [...$this->profile(2), 'legal_name' => 'A different approved legal entity name'])->assertRedirect();
        $this->post('/portal/company/approve', ['version' => 3, 'confirm' => '1'])->assertRedirect();
        $this->post('/portal/modules/'.$id.'/submit', ['version' => 1, 'company_profile_revision_id' => $reviewed, 'confirm' => '1'])->assertStatus(409);
        $this->assertDatabaseHas('client_modules', ['id' => $id, 'onboarding_status' => 'draft', 'submitted_profile_revision_id' => null]);
        $this->post('/portal/modules/'.$id.'/submit', ['version' => 1, 'confirm' => '1'])->assertSessionHasErrors('company_profile_revision_id');
    }

    public function test_foreign_and_nonexistent_member_removals_do_not_create_false_audits(): void
    {
        $client = $this->client();
        $id = $this->grant($client);
        $other = $this->client('Foreign Membership');
        $outsider = $this->user($other);
        $owner = $this->user($client);
        $before = DB::table('compliance_events')->count();
        $this->actingAs($owner, 'client')->delete('/portal/modules/'.$id.'/members/'.$outsider->id)->assertNotFound();
        $this->delete('/portal/modules/'.$id.'/members/not-a-user')->assertNotFound();
        $this->assertSame($before, DB::table('compliance_events')->count());
        $this->actingAs($this->admin(), 'web')->delete('/admin/clients/'.$client->id.'/modules/'.$id.'/members/'.$outsider->id)->assertNotFound();
        $this->assertSame($before, DB::table('compliance_events')->count());
    }

    public function test_company_validation_recovery_preserves_the_submitted_version_and_hides_approval(): void
    {
        $client = $this->client();
        $owner = $this->user($client);
        $this->actingAs($owner, 'client')->patch('/portal/company', $this->profile())->assertRedirect();
        $this->patch('/portal/company', [...$this->profile(1), 'legal_name' => 'Another saved company draft'])->assertRedirect();
        $this->from('/portal/company')->patch('/portal/company', [...$this->profile(1), 'website' => 'not-a-valid-url', 'legal_name' => 'Rejected old tab input'])->assertSessionHasErrors('website');
        $this->get('/portal/company')->assertOk()->assertSee('name="version" value="1"', false)->assertSee('Rejected old tab input')->assertDontSee('Approve company baseline');
        $this->patch('/portal/company', [...$this->profile(1), 'legal_name' => 'Rejected old tab input'])->assertStatus(409);
        $this->assertStringContainsString('Another saved company draft', DB::table('company_profiles')->where('client_id', $client->id)->value('draft'));
    }

    public function test_activation_validation_recovery_cannot_overwrite_a_concurrent_draft(): void
    {
        $client = $this->client();
        $id = $this->grant($client);
        $owner = $this->user($client);
        $this->approveProfile($owner);
        $this->patch('/portal/modules/'.$id.'/activation', $this->context())->assertRedirect();
        $this->patch('/portal/modules/'.$id.'/activation', [...$this->context(1), 'scope_statement' => 'A newer saved scope from another browser tab.'])->assertRedirect();
        $this->from('/portal/modules/'.$id)->patch('/portal/modules/'.$id.'/activation', [...$this->context(1), 'scope_statement' => str_repeat('x', 5001)])->assertSessionHasErrors('scope_statement');
        $this->get('/portal/modules/'.$id)->assertOk()->assertSee('name="version" value="1"', false)->assertDontSee('Submit for approval');
        $this->patch('/portal/modules/'.$id.'/activation', $this->context(1))->assertStatus(409);
        $this->assertStringContainsString('A newer saved scope', DB::table('client_modules')->where('id', $id)->value('draft'));
    }

    public function test_removing_an_unassigned_consultant_does_not_record_a_false_removal(): void
    {
        $client = $this->client();
        $editor = User::factory()->create(['role' => 'editor', 'is_active' => true]);
        $this->actingAs($this->admin(), 'web')->delete('/admin/clients/'.$client->id.'/staff/'.$editor->id)->assertNotFound();
        $this->assertDatabaseMissing('compliance_events', ['client_id' => $client->id, 'action' => 'staff_unassigned']);
    }
}
