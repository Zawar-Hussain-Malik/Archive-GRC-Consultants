<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\ClientUser;
use App\Models\Engagement;
use App\Models\Enquiry;
use App\Models\Page;
use App\Notifications\NewPublicEnquiryNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_renders_seeded_blade_content(): void
    {
        $this->seed();

        $response = $this->get('/');

        $response
            ->assertOk()
            ->assertSee('Compliance work mapped like a living system.')
            ->assertSee('Four starting points. One connected pathway.');
    }

    public function test_nested_page_slug_renders_from_pages_table(): void
    {
        \App\Models\Page::create([
            'title' => 'ISO 9001',
            'slug' => 'frameworks/iso-9001',
            'template' => 'standard',
            'status' => 'published',
            'seo' => [],
            'sections' => [
                [
                    'id' => 'iso-9001-content',
                    'type' => 'richText',
                    'isVisible' => true,
                    'title' => 'ISO 9001 support',
                    'html' => '<p>Quality management system support.</p>',
                ],
            ],
            'published_at' => now(),
        ]);

        $response = $this->get('/frameworks/iso-9001');

        $response
            ->assertOk()
            ->assertSee('Standards shown as connected systems, not acronyms.')
            ->assertSee('ISO 9001');
    }

    public function test_seeded_framework_pages_render(): void
    {
        $this->seed();

        foreach ([
            '/frameworks/iso-9001' => 'ISO 9001',
            '/frameworks/iso-14001' => 'ISO 14001',
            '/frameworks/iso-45001' => 'ISO 45001',
            '/frameworks/ndis-practice-standards' => 'NDIS Practice Standards',
            '/frameworks/aged-care-quality-standards' => 'Aged Care Quality Standards',
        ] as $path => $heading) {
            $this->get($path)
                ->assertOk()
                ->assertSee($heading);
        }
    }

    public function test_seeded_service_pages_render_with_overview_timeline(): void
    {
        $this->seed();

        $this->get('/services')
            ->assertOk()
            ->assertSee('A route, not a pile of service cards.')
            ->assertSee('Gap Assessment')
            ->assertSee('Risk Documentation')
            ->assertSee('Implementation Support')
            ->assertSee('Internal Audit')
            ->assertSee('Certification Audit Support')
            ->assertSee('Ongoing Maintenance');

        foreach ([
            '/services/gap-assessment' => 'Gap Assessment',
            '/services/risk-documentation' => 'Risk Documentation',
            '/services/implementation-support' => 'Implementation Support',
            '/services/internal-audit' => 'Internal Audit',
            '/services/certification-audit-support' => 'Certification Audit Support',
            '/services/ongoing-maintenance' => 'Ongoing Maintenance',
        ] as $path => $heading) {
            $this->get($path)
                ->assertOk()
                ->assertSee($heading);
        }
    }

    public function test_service_pages_explain_deliverables_and_process(): void
    {
        $this->seed();

        $this->get('/services')
            ->assertOk()
            ->assertSee('Start with your current sentence.')
            ->assertSee('A route, not a pile of service cards.');

        $this->get('/services/gap-assessment')
            ->assertOk()
            ->assertSee('What you get from this service')
            ->assertSee('Current-state review')
            ->assertSee('A clear path from start to useful output');

        $this->get('/services/ongoing-maintenance')
            ->assertOk()
            ->assertSee('Maintenance calendar')
            ->assertSee('Evidence health checks');
    }

    public function test_services_overview_renders_accessible_connected_service_diagram(): void
    {
        $this->seed();

        $this->get('/services')
            ->assertOk()
            ->assertSee('Connected GRC consulting services')
            ->assertSee('GRC Consulting')
            ->assertSee('ISO 27001 Consulting')
            ->assertSee('Risk Management')
            ->assertSee('Compliance Audits')
            ->assertSee('Policy Development')
            ->assertSee('Business Continuity')
            ->assertSee('Third-Party Risk Management')
            ->assertSee('/services/implementation-support', false)
            ->assertSee('/services/risk-documentation', false)
            ->assertSee('/services/internal-audit', false)
            ->assertSee('#service-business-continuity', false)
            ->assertSee('#service-risk-third-party', false);
    }

    public function test_services_overview_renders_governance_lifecycle(): void
    {
        $this->seed();

        $this->get('/services')
            ->assertOk()
            ->assertSee('Continuous governance lifecycle')
            ->assertSee('Governance lifecycle stages')
            ->assertSee('Policy Development')
            ->assertSee('Control Implementation')
            ->assertSee('Monitoring')
            ->assertSee('Internal Audit')
            ->assertSee('Management Review')
            ->assertSee('Corrective Actions')
            ->assertSee('Continuous Improvement')
            ->assertSee('/services/ongoing-maintenance', false);
    }

    public function test_frameworks_page_renders_compliance_coverage_explorer(): void
    {
        $this->seed();

        $this->get('/frameworks')
            ->assertOk()
            ->assertSee('Framework and consulting service relationships')
            ->assertSee('Compliance coverage explorer')
            ->assertSee('ISO 9001')
            ->assertSee('NDIS Practice Standards')
            ->assertSee('Gap Assessment')
            ->assertSee('Certification Support')
            ->assertSee('/services/certification-audit-support', false);
    }

    public function test_about_page_renders_security_maturity_model(): void
    {
        $this->seed();

        $this->get('/about-us')
            ->assertOk()
            ->assertSee('Security maturity model')
            ->assertSee('Initial')
            ->assertSee('Repeatable')
            ->assertSee('Defined')
            ->assertSee('Managed')
            ->assertSee('Optimized')
            ->assertSee('/services/ongoing-maintenance', false);
    }

    public function test_case_studies_page_renders_industry_transformation_explorer(): void
    {
        $this->seed();

        $this->get('/case-studies')
            ->assertOk()
            ->assertSee('Industry transformation explorer')
            ->assertSee('Manufacturing')
            ->assertSee('Transport &amp; Logistics', false)
            ->assertSee('Aged Care')
            ->assertSee('Before consulting support')
            ->assertSee('After consulting support')
            ->assertSee('/case-studies/fabrication-iso-9001-tender-readiness', false);
    }

    public function test_certification_service_renders_readiness_pathway(): void
    {
        $this->seed();

        $this->get('/services/certification-audit-support')
            ->assertOk()
            ->assertSee('Certification readiness pathway')
            ->assertSee('Scope Definition')
            ->assertSee('Gap Assessment')
            ->assertSee('Risk Assessment')
            ->assertSee('Policy &amp; Control Implementation', false)
            ->assertSee('Evidence Collection')
            ->assertSee('Internal Audit')
            ->assertSee('Management Review')
            ->assertSee('Certification &amp; Improvement', false);
    }

    public function test_homepage_renders_accessible_compliance_constellation(): void
    {
        $this->seed();

        $this->get('/')
            ->assertOk()
            ->assertSee('Compliance standards connected to Governance, Risk and Compliance')
            ->assertSee('Governance, Risk &amp; Compliance', false)
            ->assertSee('ISO/IEC 27001')
            ->assertSee('ISO 22301')
            ->assertSee('NIST Cybersecurity Framework')
            ->assertSee('Essential Eight')
            ->assertSee('NDIS Practice Standards')
            ->assertSee('Aged Care Quality Standards')
            ->assertSee('Filter standards by category')
            ->assertSee('/services/implementation-support', false)
            ->assertSee('#service-business-continuity', false)
            ->assertSee('/services/risk-documentation', false)
            ->assertSee('/frameworks/iso-9001', false)
            ->assertSee('/frameworks/iso-14001', false)
            ->assertSee('/frameworks/iso-45001', false)
            ->assertSee('/frameworks/ndis-practice-standards', false)
            ->assertSee('/frameworks/aged-care-quality-standards', false);
    }

    public function test_homepage_renders_interactive_security_ecosystem(): void
    {
        $this->seed();

        $this->get('/')
            ->assertOk()
            ->assertSee('Security ecosystem around your organisation')
            ->assertSee('Connected security capabilities')
            ->assertSee('Governance')
            ->assertSee('Risk Management')
            ->assertSee('Compliance')
            ->assertSee('Information Security')
            ->assertSee('Understand the risk')
            ->assertSee('Build the system')
            ->assertSee('Prove it works');
    }

    public function test_homepage_renders_verified_outcomes_and_minimal_footer_network(): void
    {
        $this->seed();

        $this->get('/')
            ->assertOk()
            ->assertSee('data-outcome-metric', false)
            ->assertSee('8')
            ->assertSee('core GRC service areas')
            ->assertSee('9')
            ->assertSee('supported frameworks')
            ->assertSee('4')
            ->assertSee('clear consulting stages')
            ->assertSee('data-footer-network', false)
            ->assertSee('footer-network', false);
    }

    public function test_homepage_renders_accessible_consulting_journey(): void
    {
        $this->seed();

        $this->get('/')
            ->assertOk()
            ->assertSee('Consulting journey from discovery to assurance')
            ->assertSee('Consulting journey stages')
            ->assertSee('Discover')
            ->assertSee('Assess')
            ->assertSee('Implement')
            ->assertSee('Assure')
            ->assertSee('An agreed scope, decision context and practical starting point.')
            ->assertSee('Clear assurance evidence and fewer surprises during external review.')
            ->assertSee('Selected consulting stage details')
            ->assertSee('Discuss your compliance journey')
            ->assertSee('/contact-us', false);
    }

    public function test_seeded_case_study_pages_render_with_case_study_template(): void
    {
        $this->seed();

        $this->get('/case-studies')
            ->assertOk()
            ->assertSee('Recent project patterns')
            ->assertSee('Fabrication business prepares ISO 9001 evidence for a tender')
            ->assertSee('Logistics operator maps ISO 45001 gaps across two depots')
            ->assertSee('Aged care provider refreshes quality review evidence');

        foreach ([
            '/case-studies/fabrication-iso-9001-tender-readiness' => 'ISO 9001 case study',
            '/case-studies/logistics-iso-45001-gap-plan' => 'ISO 45001 case study',
            '/case-studies/aged-care-quality-standards-maintenance' => 'Aged Care Quality Standards case study',
        ] as $path => $eyebrow) {
            $this->get($path)
                ->assertOk()
                ->assertSee($eyebrow);
        }

        $this->assertDatabaseHas('pages', [
            'slug' => 'case-studies/fabrication-iso-9001-tender-readiness',
            'template' => 'case-study',
        ]);
    }

    public function test_insights_replaces_news_and_blog_page(): void
    {
        $this->seed();

        $this->get('/insights')
            ->assertOk()
            ->assertSee('Latest notes')
            ->assertSee('Read before your next audit conversation');

        $this->get('/news-and-blogs')->assertNotFound();
    }

    public function test_site_navigation_links_to_frameworks_services_and_insights(): void
    {
        $this->seed();

        $this->get('/')
            ->assertOk()
            ->assertSee('/frameworks/iso-9001', false)
            ->assertSee('/frameworks/ndis-practice-standards', false)
            ->assertSee('/services/gap-assessment', false)
            ->assertSee('/services/certification-audit-support', false)
            ->assertSee('/case-studies', false)
            ->assertSee('/insights', false);
    }

    public function test_public_contact_form_creates_enquiry(): void
    {
        Notification::fake();
        $this->seed();

        $response = $this->post('/enquiries', [
            'name' => 'Taylor Reed',
            'email' => 'taylor@example.com',
            'company' => 'Example Group',
            'framework' => 'ISO 9001',
            'company_size' => '11-50',
            'current_compliance_state' => 'has_system_needs_review',
            'need_driver' => 'tender_requirement',
            'message' => 'We need help preparing for certification.',
            'source_page' => 'contact-us',
        ]);

        $response->assertSessionHasNoErrors()->assertRedirect();

        $this->assertDatabaseHas('enquiries', [
            'email' => 'taylor@example.com',
            'company' => 'Example Group',
            'framework' => 'ISO 9001',
            'service' => null,
            'company_size' => '11-50',
            'current_compliance_state' => 'has_system_needs_review',
            'need_driver' => 'tender_requirement',
            'status' => 'new',
        ]);

        $this->assertSame(1, Enquiry::where('email', 'taylor@example.com')->first()->activities()->count());
    }

    public function test_public_contact_form_rejects_unknown_service(): void
    {
        Notification::fake();
        $this->seed();

        $response = $this->post('/enquiries', [
            'name' => 'Taylor Reed',
            'email' => 'taylor@example.com',
            'company' => 'Example Group',
            'service' => 'Custom free text',
            'message' => 'We need help preparing for certification.',
            'source_page' => 'contact-us',
        ]);

        $response->assertSessionHasErrors('service');
    }

    public function test_public_contact_form_requires_framework_or_service(): void
    {
        Notification::fake();
        $this->seed();

        $response = $this->post('/enquiries', [
            'name' => 'Taylor Reed',
            'email' => 'taylor@example.com',
            'company' => 'Example Group',
            'message' => 'We need help preparing for certification.',
            'source_page' => 'contact-us',
        ]);

        $response->assertSessionHasErrors(['framework', 'service']);
    }

    public function test_public_contact_form_notifies_admin_on_new_enquiry(): void
    {
        Notification::fake();
        $this->seed();

        $this->post('/enquiries', [
            'name' => 'Morgan Bell',
            'email' => 'morgan@example.com',
            'company' => 'Example Advisory',
            'framework' => 'ISO 14001',
            'company_size' => '51-200',
            'current_compliance_state' => 'no_system',
            'need_driver' => 'internal_initiative',
            'message' => 'We need help preparing an environmental management system.',
            'source_page' => 'contact-us',
        ])->assertSessionHasNoErrors();

        Notification::assertSentOnDemand(
            NewPublicEnquiryNotification::class,
            fn (NewPublicEnquiryNotification $notification, array $channels, object $notifiable): bool => $channels === ['mail']
                && $notifiable->routes['mail'] === env('ADMIN_EMAIL'),
        );
    }

    public function test_public_enquiry_fields_are_visible_in_admin_detail(): void
    {
        Notification::fake();
        $this->seed();

        $this->post('/enquiries', [
            'name' => 'Codex Step Eight',
            'email' => 'codex.step8@example.com',
            'phone' => '+61 400 000 800',
            'company' => 'Step Eight Verification Pty Ltd',
            'framework' => 'ISO 9001',
            'company_size' => '11-50',
            'current_compliance_state' => 'has_system_needs_review',
            'need_driver' => 'tender_requirement',
            'message' => 'Verification enquiry submitted during the content architecture update.',
            'source_page' => 'contact-us',
        ])->assertSessionHasNoErrors();

        $this->post('/admin/login', [
            'email' => env('ADMIN_EMAIL'),
            'password' => env('ADMIN_PASSWORD'),
        ])->assertRedirect('/admin');

        $enquiry = Enquiry::where('email', 'codex.step8@example.com')->firstOrFail();

        $this->get(route('admin.requests.show', $enquiry))
            ->assertOk()
            ->assertSee('Step Eight Verification Pty Ltd')
            ->assertSee('ISO 9001')
            ->assertSee('11-50 people')
            ->assertSee('Has system, needs review')
            ->assertSee('Tender requirement');
    }

    public function test_admin_can_sign_in_with_seeded_account(): void
    {
        $this->seed();

        $response = $this->post('/admin/login', [
            'email' => env('ADMIN_EMAIL'),
            'password' => env('ADMIN_PASSWORD'),
        ]);

        $response->assertRedirect('/admin');
        $this->assertAuthenticated();
    }

    public function test_client_user_can_sign_in_with_separate_guard(): void
    {
        $this->seed();
        $client = Client::firstOrFail();
        $clientUser = ClientUser::create([
            'client_id' => $client->id,
            'name' => 'Client Portal User',
            'email' => 'client.portal@example.com',
            'password' => 'client-password',
            'is_active' => true,
        ]);

        $this->get('/portal/login')
            ->assertOk()
            ->assertSee('Sign in to your portal');

        $response = $this->post('/portal/login', [
            'email' => 'client.portal@example.com',
            'password' => 'client-password',
        ]);

        $response->assertRedirect('/portal/dashboard');
        $this->assertAuthenticatedAs($clientUser, 'client');
        $this->assertGuest('web');
    }

    public function test_inactive_client_user_cannot_sign_in(): void
    {
        $this->seed();
        $client = Client::firstOrFail();
        ClientUser::create([
            'client_id' => $client->id,
            'name' => 'Inactive Client Portal User',
            'email' => 'inactive.client@example.com',
            'password' => 'client-password',
            'is_active' => false,
        ]);

        $this->post('/portal/login', [
            'email' => 'inactive.client@example.com',
            'password' => 'client-password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest('client');
    }

    public function test_admin_creates_and_updates_client_engagement(): void
    {
        $this->seed();
        $client = Client::firstOrFail();

        $this->post('/admin/login', [
            'email' => env('ADMIN_EMAIL'),
            'password' => env('ADMIN_PASSWORD'),
        ]);

        $this->get(route('admin.clients.engagements.create', $client))
            ->assertOk()
            ->assertSee('Add engagement')
            ->assertSee('Progress percentage');

        $this->post(route('admin.clients.engagements.store', $client), [
            'framework' => 'ISO 9001',
            'service' => 'Gap Assessment',
            'status' => 'in_progress',
            'progress_percentage' => 35,
            'notes' => 'Initial gap review is underway.',
            'started_at' => '2026-07-02',
        ])->assertRedirect(route('admin.clients.show', $client));

        $engagement = Engagement::where('client_id', $client->id)->firstOrFail();

        $this->assertDatabaseHas('engagements', [
            'id' => $engagement->id,
            'client_id' => $client->id,
            'framework' => 'ISO 9001',
            'service' => 'Gap Assessment',
            'status' => 'in_progress',
            'progress_percentage' => 35,
        ]);

        $this->patch(route('admin.engagements.update', $engagement), [
            'framework' => 'ISO 9001',
            'service' => 'Gap Assessment',
            'status' => 'completed',
            'progress_percentage' => 100,
            'notes' => 'Gap assessment completed.',
            'started_at' => '2026-07-02',
            'completed_at' => '2026-07-12',
        ])->assertRedirect(route('admin.clients.show', $client));

        $this->get(route('admin.clients.show', $client))
            ->assertOk()
            ->assertSee('Engagements')
            ->assertSee('ISO 9001 / Gap Assessment')
            ->assertSee('100%')
            ->assertSee('Completed');
    }

    public function test_client_portal_dashboard_and_history_only_show_own_engagements(): void
    {
        $this->seed();
        $client = Client::firstOrFail();
        $otherClient = Client::whereKeyNot($client->id)->firstOrFail();
        $clientUser = ClientUser::create([
            'client_id' => $client->id,
            'name' => 'Client Portal User',
            'email' => 'portal.scope@example.com',
            'password' => 'client-password',
            'is_active' => true,
        ]);

        Engagement::create([
            'client_id' => $client->id,
            'framework' => 'ISO 9001',
            'service' => 'Implementation Support',
            'status' => 'in_progress',
            'progress_percentage' => 60,
            'notes' => 'Visible engagement.',
        ]);

        Engagement::create([
            'client_id' => $otherClient->id,
            'framework' => 'ISO 45001',
            'service' => 'Internal Audit',
            'status' => 'in_progress',
            'progress_percentage' => 20,
            'notes' => 'Hidden engagement.',
        ]);

        $this->actingAs($clientUser, 'client');

        $this->get(route('portal.dashboard'))
            ->assertOk()
            ->assertSee($client->company)
            ->assertSee('ISO 9001 / Implementation Support')
            ->assertSee('60%')
            ->assertDontSee('ISO 45001 / Internal Audit')
            ->assertDontSee('Hidden engagement');

        $this->get(route('portal.history'))
            ->assertOk()
            ->assertSee('Visible engagement')
            ->assertDontSee('Hidden engagement');
    }

    public function test_client_portal_request_creates_linked_portal_enquiry(): void
    {
        $this->seed();
        $client = Client::firstOrFail();
        $clientUser = ClientUser::create([
            'client_id' => $client->id,
            'name' => 'Portal Request User',
            'email' => 'portal.request@example.com',
            'password' => 'client-password',
            'is_active' => true,
        ]);

        $this->actingAs($clientUser, 'client');

        $this->get(route('portal.request.create'))
            ->assertOk()
            ->assertSee('New request')
            ->assertSee('Framework')
            ->assertSee('Service');

        $this->post(route('portal.request.store'), [
            'framework' => 'ISO 14001',
            'service' => 'Internal Audit',
            'company_size' => '51-200',
            'current_compliance_state' => 'certified_needs_maintenance',
            'need_driver' => 'client_requirement',
            'message' => 'Please schedule a maintenance audit.',
        ])->assertRedirect(route('portal.dashboard'));

        $this->assertDatabaseHas('enquiries', [
            'name' => 'Portal Request User',
            'email' => 'portal.request@example.com',
            'company' => $client->company,
            'framework' => 'ISO 14001',
            'service' => 'Internal Audit',
            'source' => 'portal',
            'source_page' => 'client-portal',
            'client_id' => $client->id,
            'client_user_id' => $clientUser->id,
            'company_size' => '51-200',
            'current_compliance_state' => 'certified_needs_maintenance',
            'need_driver' => 'client_requirement',
        ]);
    }

    public function test_client_portal_request_requires_framework_or_service(): void
    {
        $this->seed();
        $clientUser = ClientUser::create([
            'client_id' => Client::firstOrFail()->id,
            'name' => 'Portal Request User',
            'email' => 'portal.validation@example.com',
            'password' => 'client-password',
            'is_active' => true,
        ]);

        $this->actingAs($clientUser, 'client');

        $this->post(route('portal.request.store'), [
            'message' => 'Please help us with this request.',
        ])->assertSessionHasErrors(['framework', 'service']);
    }

    public function test_admin_request_list_filters_portal_sourced_requests(): void
    {
        $this->seed();
        $client = Client::firstOrFail();
        $clientUser = ClientUser::create([
            'client_id' => $client->id,
            'name' => 'Portal Request User',
            'email' => 'portal.filter@example.com',
            'password' => 'client-password',
            'is_active' => true,
        ]);

        Enquiry::create([
            'name' => 'Website Lead',
            'email' => 'website.lead@example.com',
            'company' => 'Website Company',
            'framework' => 'ISO 9001',
            'message' => 'Website request.',
            'source' => 'Website',
            'status' => 'new',
            'priority' => 'medium',
            'tags' => [],
        ]);

        Enquiry::create([
            'name' => 'Portal Lead',
            'email' => 'portal.lead@example.com',
            'company' => $client->company,
            'framework' => 'ISO 14001',
            'message' => 'Portal request.',
            'source' => 'portal',
            'status' => 'new',
            'priority' => 'medium',
            'client_id' => $client->id,
            'client_user_id' => $clientUser->id,
            'tags' => [],
        ]);

        $this->post('/admin/login', [
            'email' => env('ADMIN_EMAIL'),
            'password' => env('ADMIN_PASSWORD'),
        ]);

        $this->get(route('admin.requests.index', ['source' => 'portal']))
            ->assertOk()
            ->assertSee('Client portal')
            ->assertSee('Portal Lead')
            ->assertDontSee('Website Lead');
    }

    public function test_admin_soft_deletes_request_from_list(): void
    {
        $this->seed();
        $enquiry = Enquiry::firstOrFail();

        $this->post('/admin/login', [
            'email' => env('ADMIN_EMAIL'),
            'password' => env('ADMIN_PASSWORD'),
        ]);

        $this->delete(route('admin.requests.destroy', $enquiry))
            ->assertRedirect(route('admin.requests.index'));

        $this->assertSoftDeleted('enquiries', ['id' => $enquiry->id]);
        $this->get(route('admin.requests.index', ['search' => $enquiry->reference]))
            ->assertOk()
            ->assertSee('No matching requests.');
    }

    public function test_admin_soft_deletes_client_from_list(): void
    {
        $this->seed();
        $client = Client::firstOrFail();

        $this->post('/admin/login', [
            'email' => env('ADMIN_EMAIL'),
            'password' => env('ADMIN_PASSWORD'),
        ]);

        $this->delete(route('admin.clients.destroy', $client))
            ->assertRedirect(route('admin.clients.index'));

        $this->assertSoftDeleted('clients', ['id' => $client->id]);
        $this->get(route('admin.clients.index', ['search' => $client->reference]))
            ->assertOk()
            ->assertSee('No matching clients.');
    }

    public function test_admin_marks_and_filters_case_study_candidate_clients(): void
    {
        $this->seed();
        $client = Client::firstOrFail();
        $otherClient = Client::whereKeyNot($client->id)->firstOrFail();

        $this->post('/admin/login', [
            'email' => env('ADMIN_EMAIL'),
            'password' => env('ADMIN_PASSWORD'),
        ]);

        $this->patch(route('admin.clients.update', $client), [
            'company' => $client->company,
            'contact_name' => $client->contact_name,
            'email' => $client->email,
            'phone' => $client->phone,
            'website' => $client->website,
            'industry' => $client->industry,
            'location' => $client->location,
            'status' => $client->status,
            'owner' => $client->owner,
            'source' => $client->source,
            'case_study_candidate' => '1',
            'standards' => implode(', ', $client->standards ?? []),
            'tags' => implode(', ', $client->tags ?? []),
            'notes' => $client->notes,
            'last_contact_at' => optional($client->last_contact_at)->format('Y-m-d'),
            'next_review_at' => optional($client->next_review_at)->format('Y-m-d'),
        ])->assertRedirect(route('admin.clients.show', $client));

        $this->assertDatabaseHas('clients', [
            'id' => $client->id,
            'case_study_candidate' => true,
        ]);

        $this->get(route('admin.clients.index', ['case_study_candidate' => '1']))
            ->assertOk()
            ->assertSee($client->reference)
            ->assertDontSee($otherClient->reference);
    }

    public function test_requests_csv_export_respects_filters(): void
    {
        $this->seed();

        $this->post('/admin/login', [
            'email' => env('ADMIN_EMAIL'),
            'password' => env('ADMIN_PASSWORD'),
        ]);

        $response = $this->get(route('admin.requests.export', ['framework' => 'ISO 9001']));
        $content = $response->streamedContent();

        $response->assertOk();
        $this->assertStringContainsString('Framework,Service', $content);
        $this->assertStringContainsString('REQ-2026-1007', $content);
        $this->assertStringNotContainsString('REQ-2026-1008', $content);
    }

    public function test_request_list_filters_framework_separately_from_service(): void
    {
        $this->seed();

        $this->post('/admin/login', [
            'email' => env('ADMIN_EMAIL'),
            'password' => env('ADMIN_PASSWORD'),
        ]);

        $this->get(route('admin.requests.index', ['framework' => 'ISO 9001']))
            ->assertOk()
            ->assertSee('REQ-2026-1007')
            ->assertDontSee('REQ-2026-1008');
    }

    public function test_dashboard_displays_framework_and_service_separately(): void
    {
        $this->seed();

        $this->post('/admin/login', [
            'email' => env('ADMIN_EMAIL'),
            'password' => env('ADMIN_PASSWORD'),
        ]);

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('<th>Framework</th>', false)
            ->assertSee('<th>Service</th>', false)
            ->assertSee('ISO 9001')
            ->assertSee('Not specified');
    }

    public function test_clients_csv_export_respects_filters(): void
    {
        $this->seed();
        $client = Client::firstOrFail();
        $otherClient = Client::whereKeyNot($client->id)->firstOrFail();
        $client->forceFill(['case_study_candidate' => true])->save();

        $this->post('/admin/login', [
            'email' => env('ADMIN_EMAIL'),
            'password' => env('ADMIN_PASSWORD'),
        ]);

        $response = $this->get(route('admin.clients.export', ['case_study_candidate' => '1']));
        $content = $response->streamedContent();

        $response->assertOk();
        $this->assertStringContainsString($client->reference, $content);
        $this->assertStringNotContainsString($otherClient->reference, $content);
    }

    public function test_request_forms_do_not_show_assignee_field(): void
    {
        $this->seed();
        $enquiry = Enquiry::firstOrFail();

        $this->post('/admin/login', [
            'email' => env('ADMIN_EMAIL'),
            'password' => env('ADMIN_PASSWORD'),
        ]);

        $this->get(route('admin.requests.create'))
            ->assertOk()
            ->assertDontSee('Assigned to');

        $this->get(route('admin.requests.show', $enquiry))
            ->assertOk()
            ->assertDontSee('Assigned to');
    }

    public function test_admin_soft_deletes_page_from_list(): void
    {
        $this->seed();
        $page = Page::where('slug', 'insights')->firstOrFail();

        $this->post('/admin/login', [
            'email' => env('ADMIN_EMAIL'),
            'password' => env('ADMIN_PASSWORD'),
        ]);

        $this->delete(route('admin.pages.destroy', $page))
            ->assertRedirect(route('admin.pages.index'));

        $this->assertSoftDeleted('pages', ['id' => $page->id]);
        $this->get(route('admin.pages.index'))
            ->assertOk()
            ->assertDontSee('Insights');
        $this->get('/insights')->assertNotFound();
    }

    public function test_page_editor_uses_fields_instead_of_json_textareas(): void
    {
        $this->seed();
        $page = Page::where('slug', 'about-us')->firstOrFail();

        $this->post('/admin/login', [
            'email' => env('ADMIN_EMAIL'),
            'password' => env('ADMIN_PASSWORD'),
        ]);

        $this->get(route('admin.pages.edit', $page))
            ->assertOk()
            ->assertSee('SEO title')
            ->assertSee('Page sections')
            ->assertSee('Rich text content')
            ->assertDontSee('SEO JSON')
            ->assertDontSee('Sections JSON');
    }

    public function test_admin_updates_page_seo_and_sections_with_editable_fields(): void
    {
        $this->seed();
        $page = Page::where('slug', 'about-us')->firstOrFail();

        $this->post('/admin/login', [
            'email' => env('ADMIN_EMAIL'),
            'password' => env('ADMIN_PASSWORD'),
        ]);

        $this->patch(route('admin.pages.update', $page), [
            'title' => 'About ISO Pro Solutions',
            'slug' => 'about-us',
            'status' => 'published',
            'template' => 'standard',
            'seo_meta_title' => 'Updated about SEO title',
            'seo_meta_description' => 'Updated about SEO description.',
            'sections' => [
                [
                    'type' => 'richText',
                    'sort_order' => 1,
                    'isVisible' => '1',
                    'background_color' => 'white',
                    'id' => 'editable-about',
                    'title' => 'Editable About Content',
                    'html' => '<p>Updated through admin fields.</p>',
                ],
            ],
        ])->assertRedirect(route('admin.pages.edit', $page));

        $page->refresh();

        $this->assertSame('Updated about SEO title', $page->seo['metaTitle']);
        $this->assertSame('Updated about SEO description.', $page->seo['metaDescription']);
        $this->assertSame('richText', $page->sections[0]['type']);
        $this->assertSame('Editable About Content', $page->sections[0]['title']);

        $this->get('/about-us')
            ->assertOk()
            ->assertSee('Editable About Content')
            ->assertSee('Updated through admin fields.', false);
    }

    public function test_website_demo_content_page_renders_populated_sections(): void
    {
        $this->seed(\Database\Seeders\WebsiteDemoContentSeeder::class);

        $this->get('/website-ui-demo')
            ->assertOk()
            ->assertSee('A fully populated compliance website page')
            ->assertSee('Example service cards')
            ->assertSee('Example delivery process')
            ->assertSee('Demo contact form section');
    }

    public function test_seeded_admin_rejects_old_public_password(): void
    {
        $this->seed();

        $response = $this->post('/admin/login', [
            'email' => env('ADMIN_EMAIL'),
            'password' => 'password1234',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }
}
