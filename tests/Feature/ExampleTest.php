<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\ClientUser;
use App\Models\ConversationThread;
use App\Models\Engagement;
use App\Models\EngagementDeliverable;
use App\Models\Enquiry;
use App\Models\Framework;
use App\Models\Page;
use App\Models\Service;
use App\Models\SiteSetting;
use App\Models\User;
use App\Notifications\ClientPortalInvitationNotification;
use App\Notifications\ClientPortalUpdateNotification;
use App\Notifications\NewPublicEnquiryNotification;
use App\Services\PortalNotificationService;
use Database\Seeders\WebsiteDemoContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_renders_seeded_blade_content(): void
    {
        $this->seed();
        $page = Page::where('slug', 'home')->firstOrFail();
        $sections = $page->sections;
        $sections[0]['title'] = 'A company introduction managed by the administrator';
        $page->update(['sections' => $sections]);
        $this->get('/')->assertOk()->assertSee('A company introduction managed by the administrator');
    }

    public function test_nested_page_slug_renders_from_pages_table(): void
    {
        Page::create([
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
            ->assertSee('ISO 9001 support')
            ->assertSee('Quality management system support.');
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
        foreach (Service::published()->get() as $service) {
            $this->get('/services')->assertOk()->assertSee($service->title);
            $this->get($service->publicPath())->assertOk()->assertSee($service->title);
        }
    }

    public function test_service_pages_explain_deliverables_and_process(): void
    {
        $this->seed();
        $this->get('/services')->assertOk()->assertSee('data-service-explorer', false)->assertSee('Plan')->assertSee('Do')->assertSee('Check')->assertSee('Act');
        $this->get('/services/gap-assessment')->assertOk()->assertSee('What you get from this service')->assertSee('Current-state review')->assertSee('A clear path from start to useful output');
        $this->get('/services/ongoing-maintenance')->assertOk()->assertSee('Maintenance calendar')->assertSee('Evidence health checks');
    }

    public function test_services_overview_renders_editable_service_sections(): void
    {
        $this->seed();
        $page = Page::where('slug', 'services')->firstOrFail();
        $sections = collect($page->sections)->map(function (array $section): array {
            if (($section['type'] ?? '') === 'cardGrid') {
                $section['title'] = 'Choose your practical service';
            }

            return $section;
        })->all();
        $page->update(['sections' => $sections]);
        $this->get('/services')->assertOk()->assertSee('Choose your practical service')->assertSee('/services/implementation-support', false)->assertSee('/services/internal-audit', false);
    }

    public function test_services_overview_renders_editable_pdca_descriptions(): void
    {
        $this->seed();
        $page = Page::where('slug', 'services')->firstOrFail();
        $sections = collect($page->sections)->map(function (array $section): array {
            if (($section['type'] ?? '') === 'processTimeline') {
                $section['steps'][0]['description'] = 'Understand our customer obligations first';
            }

            return $section;
        })->all();
        $page->update(['sections' => $sections]);
        $this->get('/services')->assertOk()->assertSee('Understand our customer obligations first')->assertSee('data-pdca-studio', false);
    }

    public function test_frameworks_page_renders_catalogue_filters_and_detail_links(): void
    {
        $this->seed();
        $this->get('/frameworks')->assertOk()->assertSee('data-framework-directory', false)->assertSee('ISO 9001')->assertSee('NDIS Practice Standards')->assertSee('/frameworks/iso-9001', false);
    }

    public function test_about_page_renders_editable_values_and_story(): void
    {
        $this->seed();
        $page = Page::where('slug', 'about-us')->firstOrFail();
        $sections = collect($page->sections)->map(function (array $section): array {
            if (($section['id'] ?? '') === 'about-story') {
                $section['title'] = 'Our administrator-managed company story';
            }
            if (($section['id'] ?? '') === 'about-values') {
                $section['features'][0]['title'] = 'Practical advice tailored to you';
            }

            return $section;
        })->all();
        $page->update(['sections' => $sections]);
        $this->get('/about-us')->assertOk()->assertSee('Our administrator-managed company story')->assertSee('Practical advice tailored to you');
    }

    public function test_retired_case_studies_are_inaccessible_without_deleting_their_records(): void
    {
        $this->seed();
        $this->get('/case-studies')->assertNotFound();
        $this->get('/case-studies/fabrication-iso-9001-tender-readiness')->assertNotFound();
        $this->assertDatabaseHas('pages', ['slug' => 'case-studies/fabrication-iso-9001-tender-readiness']);
    }

    public function test_certification_service_renders_readiness_pathway(): void
    {
        $this->seed();

        $this->get('/services/certification-audit-support')
            ->assertOk()
            ->assertSee('What you get from this service')
            ->assertSee('Readiness check')
            ->assertSee('Evidence pack structure')
            ->assertSee('Audit response support')
            ->assertSee('Confirm audit requirements')
            ->assertSee('Prepare evidence')
            ->assertSee('Brief process owners')
            ->assertSee('Respond to findings');
    }

    public function test_homepage_keeps_introductory_gateways_and_the_official_pdca_cycle(): void
    {
        $this->seed();
        $this->get('/')->assertOk()->assertSee('href="/services"', false)->assertSee('href="/frameworks"', false)->assertSee('Plan')->assertSee('Do')->assertSee('Check')->assertSee('Act')->assertDontSee('data-security-ecosystem', false);
    }

    public function test_homepage_renders_editable_hero(): void
    {
        $this->seed();
        $page = Page::where('slug', 'home')->firstOrFail();
        $sections = $page->sections;
        $sections[0]['buttons'] = [['label' => 'Discuss your next audit', 'href' => '/contact-us', 'variant' => 'primary'], ['label' => 'Explore our team', 'href' => '/about-us', 'variant' => 'ghost']];
        $page->update(['sections' => $sections]);
        $this->get('/')->assertOk()->assertSee('Discuss your next audit')->assertSee('Explore our team')->assertSee('href="/about-us"', false);
    }

    public function test_homepage_renders_the_current_global_footer_without_legacy_visuals(): void
    {
        $this->seed();
        $settings = SiteSetting::firstOrFail();
        $content = $settings->content;
        $content['footer']['summary'] = 'Our updated global company summary';
        $settings->update(['content' => $content]);
        $this->get('/')->assertOk()->assertSee('Our updated global company summary')->assertSee('Achieve GRC Consultants')->assertDontSee('data-footer-network', false);
    }

    public function test_homepage_renders_editable_pdca_descriptions(): void
    {
        $this->seed();
        $page = Page::where('slug', 'home')->firstOrFail();
        $sections = collect($page->sections)->map(function (array $section): array {
            if (($section['type'] ?? '') === 'processTimeline') {
                $section['steps'][0]['description'] = 'Plan around your organisations obligations';
            }

            return $section;
        })->all();
        $page->update(['sections' => $sections]);
        $this->get('/')->assertOk()->assertSee('Plan around your organisations obligations')->assertSee('Plan')->assertSee('Act');
    }

    public function test_all_retired_case_study_detail_routes_are_blocked(): void
    {
        $this->seed();
        foreach (['/case-studies', '/case-studies/fabrication-iso-9001-tender-readiness', '/case-studies/logistics-iso-45001-gap-plan', '/case-studies/aged-care-quality-standards-maintenance'] as $path) {
            $this->get($path)->assertNotFound();
        }
    }

    public function test_retired_insights_and_old_blog_route_are_unavailable(): void
    {
        $this->seed();
        $this->get('/insights')->assertNotFound();
        $this->get('/news-and-blogs')->assertNotFound();
    }

    public function test_site_navigation_uses_the_five_approved_pages(): void
    {
        $this->seed();
        $this->get('/')->assertOk()->assertSee('href="/frameworks"', false)->assertSee('href="/services"', false)->assertSee('href="/about-us"', false)->assertSee('href="/contact-us"', false)->assertDontSee('href="/case-studies"', false)->assertDontSee('href="/insights"', false);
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
            'title' => 'ISO 9001 tender readiness review',
            'scope' => 'Review quality system evidence across the tender scope.',
            'status' => 'in_progress',
            'consultant_owner' => 'Zawar Hussain',
            'commercial_reference' => 'PROP-2026-014',
            'progress_percentage' => 35,
            'notes' => 'Initial gap review is underway.',
            'next_action' => 'Complete the evidence interview with process owners.',
            'next_action_at' => '2026-07-08',
            'started_at' => '2026-07-02',
            'target_date' => '2026-07-12',
        ])->assertRedirect(route('admin.clients.show', $client));

        $engagement = Engagement::where('client_id', $client->id)->firstOrFail();

        $this->assertDatabaseHas('engagements', [
            'id' => $engagement->id,
            'client_id' => $client->id,
            'framework' => 'ISO 9001',
            'service' => 'Gap Assessment',
            'title' => 'ISO 9001 tender readiness review',
            'status' => 'in_progress',
            'progress_percentage' => 35,
        ]);

        $this->patch(route('admin.engagements.update', $engagement), [
            'framework' => 'ISO 9001',
            'service' => 'Gap Assessment',
            'title' => 'ISO 9001 tender readiness review',
            'scope' => 'Review quality system evidence across the tender scope.',
            'status' => 'completed',
            'consultant_owner' => 'Zawar Hussain',
            'commercial_reference' => 'PROP-2026-014',
            'progress_percentage' => 100,
            'notes' => 'Gap assessment completed.',
            'started_at' => '2026-07-02',
            'target_date' => '2026-07-12',
            'completed_at' => '2026-07-12',
        ])->assertRedirect(route('admin.clients.show', $client));

        $this->get(route('admin.clients.show', $client))
            ->assertOk()
            ->assertSee('Service portfolio')
            ->assertSee('ISO 9001 tender readiness review')
            ->assertSee('PROP-2026-014')
            ->assertSee('100%')
            ->assertSee('Completed');

        $this->assertDatabaseHas('client_activities', [
            'client_id' => $client->id,
            'engagement_id' => $engagement->id,
            'type' => 'engagement_updated',
        ]);
    }

    public function test_admin_manages_structured_client_profile_contacts_and_activity(): void
    {
        $this->seed();
        $client = Client::firstOrFail();

        $this->post('/admin/login', [
            'email' => env('ADMIN_EMAIL'),
            'password' => env('ADMIN_PASSWORD'),
        ]);

        $this->patch(route('admin.clients.update', $client), [
            'company' => $client->company,
            'legal_name' => 'Northstar Logistics Pty Ltd',
            'contact_name' => $client->contact_name,
            'email' => $client->email,
            'phone' => $client->phone,
            'industry' => $client->industry,
            'company_size' => '51-200',
            'location' => $client->location,
            'address_line_1' => '18 Harbour Road',
            'city' => 'Melbourne',
            'state_region' => 'VIC',
            'postal_code' => '3000',
            'country' => 'Australia',
            'status' => 'active',
            'account_tier' => 'strategic',
            'owner' => $client->owner,
            'source' => $client->source,
            'standards' => 'ISO 45001, ISO 9001',
            'tags' => 'Growth account, Multi-site',
            'relationship_summary' => 'Strategic multi-site client preparing an integrated management system.',
            'notes' => $client->notes,
        ])->assertRedirect(route('admin.clients.show', $client));

        $this->post(route('admin.clients.contacts.store', $client), [
            'name' => 'Alex Morgan',
            'title' => 'Operations Director',
            'department' => 'Operations',
            'email' => 'alex@example.com',
            'phone' => '+61 400 555 010',
            'notes' => 'Executive sponsor for the implementation.',
        ])->assertRedirect(route('admin.clients.show', $client).'#contacts');

        $this->post(route('admin.clients.activity.store', $client), [
            'subject' => 'Quarterly review agreed',
            'body' => 'The client agreed to a quarterly service and evidence review cadence.',
            'occurred_at' => '2026-07-20',
        ])->assertRedirect(route('admin.clients.show', $client).'#activity');

        $this->get(route('admin.clients.show', $client))
            ->assertOk()
            ->assertSee('Northstar Logistics Pty Ltd')
            ->assertSee('Strategic')
            ->assertSee('Strategic multi-site client')
            ->assertSee('Alex Morgan')
            ->assertSee('Quarterly review agreed');

        $this->assertDatabaseHas('client_activities', [
            'client_id' => $client->id,
            'type' => 'note',
            'subject' => 'Quarterly review agreed',
        ]);
    }

    public function test_client_directory_filters_by_service_and_shows_portfolio_metrics(): void
    {
        $this->seed();
        $client = Client::firstOrFail();
        $otherClient = Client::whereKeyNot($client->id)->firstOrFail();

        Engagement::create([
            'client_id' => $client->id,
            'framework' => 'ISO 45001',
            'service' => 'Internal Audit',
            'status' => 'in_progress',
            'progress_percentage' => 60,
        ]);

        $this->post('/admin/login', [
            'email' => env('ADMIN_EMAIL'),
            'password' => env('ADMIN_PASSWORD'),
        ]);

        $this->get(route('admin.clients.index', ['service' => 'Internal Audit']))
            ->assertOk()
            ->assertSee('Open services')
            ->assertSee('60% average progress')
            ->assertSee($client->reference)
            ->assertDontSee($otherClient->reference);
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

    public function test_legacy_interactive_content_remains_editable_in_the_general_page_editor(): void
    {
        $this->seed();
        $page = Page::where('slug', 'home')->firstOrFail();
        $sections = collect($page->sections)->map(function (array $section): array {
            if (($section['id'] ?? '') === 'home-security-ecosystem') {
                $section['note'] = 'Editable ecosystem note';
                $section['labels']['center'] = 'Editable organisation';
                $section['items'][0]['title'] = 'Editable governance capability';
            }

            return $section;
        })->all();
        $page->update(['sections' => $sections]);

        $page->update(['slug' => 'custom-interactive-page']);
        $this->assertSame('Editable ecosystem note', collect($page->fresh()->sections)->firstWhere('id', 'home-security-ecosystem')['note']);

        $this->post('/admin/login', [
            'email' => env('ADMIN_EMAIL'),
            'password' => env('ADMIN_PASSWORD'),
        ]);

        $this->get(route('admin.pages.edit', $page))
            ->assertOk()
            ->assertSee('Interactive items')
            ->assertSee('Interface labels')
            ->assertSee('Editable governance capability');

        $this->patch(route('admin.pages.update', $page), [
            'title' => $page->title,
            'slug' => 'home',
            'status' => 'published',
            'template' => $page->template,
            'seo_meta_title' => $page->seo['metaTitle'] ?? $page->title,
            'seo_meta_description' => $page->seo['metaDescription'] ?? '',
            'sections' => [[
                'type' => 'securityEcosystem',
                'sort_order' => 0,
                'isVisible' => '1',
                'background_color' => 'white',
                'id' => 'home-security-ecosystem',
                'title' => 'Editable ecosystem',
                'note' => 'Saved through structured admin fields',
                'labels' => ['center' => 'Admin-managed organisation'],
                'items' => [[
                    'id' => 'governance',
                    'title' => 'Admin-managed governance',
                    'description' => 'Saved without editing JSON.',
                ]],
            ]],
        ])->assertRedirect(route('admin.pages.edit', $page));

        $page->refresh();
        $this->assertSame('Saved through structured admin fields', $page->sections[0]['note']);
        $this->assertSame('Admin-managed organisation', $page->sections[0]['labels']['center']);
        $this->assertSame('Admin-managed governance', $page->sections[0]['items'][0]['title']);
    }

    public function test_framework_and_service_navigation_always_uses_the_canonical_catalogue(): void
    {
        $this->seed();
        $this->post('/admin/login', [
            'email' => env('ADMIN_EMAIL'),
            'password' => env('ADMIN_PASSWORD'),
        ]);

        $content = SiteSetting::defaults();
        $content['header']['home_href'] = '/custom-home';
        $content['navigation']['framework_items'] = [
            ['label' => 'Custom framework mapping', 'href' => '/custom-framework'],
        ];

        $this->patch(route('admin.site-settings.update'), ['content' => $content])
            ->assertRedirect(route('admin.site-settings.edit'));

        $this->get('/')
            ->assertOk()
            ->assertSee('href="/custom-home"', false)
            ->assertDontSee('Custom framework mapping')
            ->assertDontSee('href="/custom-framework"', false)
            ->assertSee('href="/frameworks"', false)
            ->assertSee('href="/services"', false);
        $this->get('/frameworks')->assertOk()->assertSee('ISO/IEC 27001')->assertSee('href="/frameworks/iso-27001"', false);
        $this->get('/services')->assertOk()->assertSee('href="/services/gap-assessment"', false);
    }

    public function test_admin_service_update_propagates_to_every_public_catalogue_surface(): void
    {
        $this->seed();
        $admin = User::where('role', 'admin')->firstOrFail();
        $service = Service::where('slug', 'gap-assessment')->firstOrFail();
        $framework = Framework::where('slug', 'iso-27001')->firstOrFail();

        $this->actingAs($admin)->patch(route('admin.services.update', $service), [
            'title' => 'Unified Gap Review',
            'slug' => 'gap-assessment',
            'short_title' => 'Know the gaps',
            'sentence' => 'We need one clear baseline',
            'meta' => 'When the current state needs evidence',
            'description' => 'One canonical description shared across every website surface.',
            'outputs' => "Evidence baseline\nPrioritised action plan",
            'framework_ids' => [$framework->id],
            'order' => 1,
            'is_published' => '1',
        ])->assertRedirect(route('admin.services.edit', $service));

        foreach (['/services', '/services/gap-assessment'] as $path) {
            $this->get($path)
                ->assertOk()
                ->assertSee('Unified Gap Review')
                ->assertSee('One canonical description shared across every website surface.');
        }
    }

    public function test_admin_framework_update_propagates_to_overview_and_detail(): void
    {
        $this->seed();
        $admin = User::where('role', 'admin')->firstOrFail();
        $framework = Framework::where('slug', 'iso-27001')->firstOrFail();
        $serviceIds = Service::pluck('id')->all();

        $this->actingAs($admin)->patch(route('admin.frameworks.update', $framework), [
            'title' => 'ISO/IEC 27001 Unified',
            'slug' => 'iso-27001',
            'short_title' => 'ISO 27001 Unified',
            'meta' => 'Unified information security',
            'description' => 'One canonical framework description.',
            'purpose' => 'One canonical framework purpose.',
            'category_label' => 'Information Security',
            'categories' => "information-security\nprivacy",
            'outputs' => "ISMS scope\nRisk treatment",
            'service_ids' => $serviceIds,
            'order' => 1,
            'is_published' => '1',
        ])->assertRedirect(route('admin.frameworks.edit', $framework));

        foreach (['/frameworks', '/frameworks/iso-27001'] as $path) {
            $this->get($path)
                ->assertOk()
                ->assertSee('ISO/IEC 27001 Unified');
        }

        $this->get('/frameworks')->assertSee('One canonical framework description.');
        $this->get('/frameworks/iso-27001')->assertSee('One canonical framework description.');
    }

    public function test_new_catalogue_records_feed_overviews_details_and_enquiry_validation(): void
    {
        $this->seed();
        $admin = User::where('role', 'admin')->firstOrFail();

        $this->actingAs($admin)->post(route('admin.services.store'), [
            'title' => 'Readiness Workshop',
            'slug' => 'readiness-workshop',
            'short_title' => 'Plan readiness',
            'sentence' => 'We need a clear starting workshop',
            'meta' => 'When stakeholders need alignment',
            'description' => 'A facilitated workshop that turns obligations into an agreed readiness plan.',
            'outputs' => "Agreed scope\nReadiness plan",
            'order' => 50,
            'is_published' => '1',
        ])->assertRedirect();

        $service = Service::where('slug', 'readiness-workshop')->firstOrFail();

        $this->actingAs($admin)->post(route('admin.frameworks.store'), [
            'title' => 'ISO 42001',
            'slug' => 'iso-42001',
            'short_title' => 'ISO 42001',
            'meta' => 'AI management systems',
            'description' => 'A structured management system for responsible artificial intelligence.',
            'purpose' => 'Govern AI risks, responsibilities, controls, and evidence.',
            'category_label' => 'Artificial Intelligence',
            'categories' => 'artificial-intelligence',
            'outputs' => "AI governance scope\nRisk treatment plan",
            'service_ids' => [$service->id],
            'order' => 50,
            'is_published' => '1',
        ])->assertRedirect();

        $this->get('/services')->assertOk()->assertSee('Readiness Workshop')->assertSee('href="/services/readiness-workshop"', false);
        $this->get('/frameworks')->assertOk()->assertSee('ISO 42001')->assertSee('href="/frameworks/iso-42001"', false);
        $this->get('/services/readiness-workshop')->assertOk()->assertSee('Readiness Workshop');
        $this->get('/frameworks/iso-42001')->assertOk()->assertSee('ISO 42001');

        $this->get('/contact-us')
            ->assertOk()
            ->assertSee('<option value="ISO 42001"', false)
            ->assertSee('name="service" value="Readiness Workshop"', false);

        $this->post(route('site.enquiries.store'), [
            'name' => 'Dynamic Catalogue Lead',
            'email' => 'lead@dynamic-catalogue.test',
            'company' => 'Dynamic Catalogue Co',
            'framework' => 'ISO 42001',
            'service' => 'Readiness Workshop',
            'message' => 'Please help us plan the new programme.',
        ])->assertRedirect();

        $this->assertDatabaseHas('enquiries', [
            'email' => 'lead@dynamic-catalogue.test',
            'framework' => 'ISO 42001',
            'service' => 'Readiness Workshop',
        ]);

        $framework = Framework::where('slug', 'iso-42001')->firstOrFail();
        $this->actingAs($admin)->patch(route('admin.services.update', $service), [
            'title' => 'Readiness Workshop',
            'slug' => 'readiness-workshop',
            'short_title' => 'Plan readiness',
            'sentence' => 'We need a clear starting workshop',
            'meta' => 'When stakeholders need alignment',
            'description' => 'A facilitated workshop that turns obligations into an agreed readiness plan.',
            'outputs' => "Agreed scope\nReadiness plan",
            'framework_ids' => [$framework->id],
            'order' => 50,
        ])->assertRedirect();

        $this->get('/')
            ->assertOk()
            ->assertDontSee('Readiness Workshop');

        $this->get('/contact-us')
            ->assertOk()
            ->assertDontSee('name="service" value="Readiness Workshop"', false);

        $this->post(route('site.enquiries.store'), [
            'name' => 'Hidden Catalogue Lead',
            'email' => 'hidden@dynamic-catalogue.test',
            'service' => 'Readiness Workshop',
            'message' => 'This hidden option must no longer be accepted.',
        ])->assertSessionHasErrors('service');
    }

    public function test_focused_landing_editor_updates_copy_without_replacing_layout_or_catalogue(): void
    {
        $this->seed();
        $admin = User::where('role', 'admin')->firstOrFail();
        $page = Page::where('slug', 'home')->firstOrFail();
        $originalSectionIds = collect($page->sections)->pluck('id')->all();
        $securityItems = collect($page->sections)->firstWhere('id', 'home-security-ecosystem')['items'];

        $this->actingAs($admin)->get(route('admin.landing.edit'))
            ->assertOk()
            ->assertSee('Landing page')
            ->assertSee('Services are managed in the published catalogue');

        $this->actingAs($admin)->patch(route('admin.landing.update'), [
            'seo_meta_title' => 'Practical GRC support',
            'seo_meta_description' => 'A focused landing page managed through safe content fields.',
            'hero' => [
                'eyebrow' => 'Clear systems. Strong evidence.',
                'title' => 'A cleaner path to audit readiness',
                'subtitle' => 'Build a system your team can operate, maintain, and explain.',
                'note' => 'Senior advice without compliance theatre.',
                'primary_label' => 'Plan a consultation',
                'primary_href' => '/contact-us',
                'secondary_label' => 'Explore services',
                'secondary_href' => '/services',
            ],
            'trust' => [
                'title' => 'Practical support for',
                'items' => "Management systems\nEvidence-led assurance\nLong-term capability",
            ],
            'metrics' => [
                ['value' => '01', 'label' => 'Understand the current state'],
                ['value' => '02', 'label' => 'Build practical controls'],
            ],
            'services' => [
                'eyebrow' => 'Ways we can help',
                'title' => 'Choose the support that fits your stage',
                'intro' => 'Every card below is controlled by the service catalogue.',
            ],
            'why' => [
                'eyebrow' => 'Why Achieve GRC',
                'title' => 'Useful systems, not document clutter',
                'body' => 'Keep ownership, evidence, and decisions visible.',
                'linkLabel' => 'How we work',
                'href' => '/about-us',
            ],
            'standards' => [
                'eyebrow' => 'Standards supported',
                'title' => 'One catalogue, always current',
                'intro' => 'Published standards appear here automatically.',
            ],
            'process' => [
                'eyebrow' => 'Our approach',
                'title' => 'A visible delivery pathway',
                'intro' => 'The designed process stays consistent while this introduction can evolve.',
            ],
            'results' => [
                'eyebrow' => 'Typical result',
                'title' => 'From uncertainty to accountable action',
                'body' => 'A clear programme connects requirements, owners, controls, and evidence.',
                'quote' => 'We can see what matters and what happens next.',
                'linkLabel' => 'Read case studies',
                'href' => '/case-studies',
            ],
            'contact' => [
                'eyebrow' => 'Start a conversation',
                'title' => 'Ready to make the next step clear?',
                'body' => 'Tell us the framework, current state, and target date.',
                'submitLabel' => 'Speak with a consultant',
            ],
        ])->assertRedirect(route('admin.landing.edit'));

        $page->refresh();
        $this->assertSame($originalSectionIds, collect($page->sections)->pluck('id')->all());
        $this->assertSame($securityItems, collect($page->sections)->firstWhere('id', 'home-security-ecosystem')['items']);
        $this->assertSame('Practical GRC support', $page->seo['metaTitle']);

        $this->get('/')
            ->assertOk()
            ->assertSee('A cleaner path to audit readiness')
            ->assertSee('Choose the support that fits your stage')
            ->assertSee('One catalogue, always current')
            ->assertSee('Every card below is controlled by the service catalogue.')
            ->assertSee('Published standards appear here automatically.')
            ->assertSee('Plan')
            ->assertSee('Do')
            ->assertSee('Check')
            ->assertSee('Act')
            ->assertSee('Speak with a consultant');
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
            'title' => 'About Achieve GRC Consultants',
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

    public function test_admin_updates_global_brand_navigation_and_footer_content(): void
    {
        $this->seed();

        $this->post('/admin/login', [
            'email' => env('ADMIN_EMAIL'),
            'password' => env('ADMIN_PASSWORD'),
        ]);

        $content = SiteSetting::defaults();
        $content['brand']['name'] = 'Achieve GRC Advisory';
        $content['brand']['short_name'] = 'Achieve GRC';
        $content['header']['cta_label'] = 'Plan a consultation';
        $content['footer']['summary'] = 'A newly editable global website summary.';

        $this->patch(route('admin.site-settings.update'), ['content' => $content])
            ->assertRedirect(route('admin.site-settings.edit'));

        $this->get(route('admin.site-settings.edit'))
            ->assertOk()
            ->assertSee('Global website settings')
            ->assertSee('Achieve GRC Advisory');

        $this->get('/')
            ->assertOk()
            ->assertSee('Achieve GRC Advisory')
            ->assertSee('Plan a consultation')
            ->assertSee('A newly editable global website summary.');
    }

    public function test_website_demo_content_page_renders_populated_sections(): void
    {
        $this->seed(WebsiteDemoContentSeeder::class);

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

    public function test_admin_provisions_client_portal_with_one_time_credentials_and_audit_history(): void
    {
        Notification::fake();
        config(['mail.default' => 'smtp']);
        $this->seed();

        $this->post('/admin/login', [
            'email' => env('ADMIN_EMAIL'),
            'password' => env('ADMIN_PASSWORD'),
        ]);

        $client = Client::create([
            'company' => 'Secure Portal Client',
            'contact_name' => 'Amina Farooq',
            'email' => 'amina@secure-portal.test',
            'status' => 'active',
        ]);

        $response = $this->post(route('admin.clients.portal-users.store', $client), [
            'name' => 'Amina Farooq',
            'email' => 'amina.portal@secure-portal.test',
            'role' => 'account_owner',
            'send_invitation' => '1',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('portal_credentials');

        $credentials = $response->getSession()->get('portal_credentials');
        $clientUser = ClientUser::where('email', 'amina.portal@secure-portal.test')->firstOrFail();

        $this->assertTrue(Hash::check($credentials['password'], $clientUser->password));
        $this->assertSame('account_owner', $clientUser->role);
        $this->assertNotNull($clientUser->invited_at);
        $this->assertDatabaseHas('client_access_events', ['client_user_id' => $clientUser->id, 'type' => 'access_created']);
        $this->assertDatabaseHas('client_access_events', ['client_user_id' => $clientUser->id, 'type' => 'invitation_sent']);

        Notification::assertSentOnDemand(
            ClientPortalInvitationNotification::class,
            fn (ClientPortalInvitationNotification $notification, array $channels, object $notifiable): bool => $channels === ['mail']
                && $notifiable->routes['mail'] === 'amina.portal@secure-portal.test',
        );

        $this->get(route('admin.clients.show', $client))
            ->assertOk()
            ->assertSee('One-time credential reveal')
            ->assertSee($credentials['password']);

        $this->get(route('admin.clients.show', $client))
            ->assertOk()
            ->assertDontSee($credentials['password']);
    }

    public function test_admin_rotates_and_deactivates_scoped_client_portal_access(): void
    {
        $this->seed();

        $this->post('/admin/login', [
            'email' => env('ADMIN_EMAIL'),
            'password' => env('ADMIN_PASSWORD'),
        ]);

        $client = Client::create([
            'company' => 'Rotation Client',
            'contact_name' => 'Tariq Shah',
            'email' => 'tariq@rotation.test',
            'status' => 'active',
        ]);
        $otherClient = Client::create([
            'company' => 'Other Client',
            'contact_name' => 'Other User',
            'email' => 'other@rotation.test',
            'status' => 'active',
        ]);
        $clientUser = $client->clientUsers()->create([
            'name' => 'Tariq Shah',
            'email' => 'tariq.portal@rotation.test',
            'role' => 'member',
            'password' => 'OriginalPassword!2026',
            'is_active' => true,
        ]);
        $originalHash = $clientUser->password;

        $response = $this->post(route('admin.clients.portal-users.rotate', [$client, $clientUser]));
        $response->assertSessionHas('portal_credentials');
        $credentials = $response->getSession()->get('portal_credentials');

        $this->assertNotSame($originalHash, $clientUser->fresh()->password);
        $this->assertTrue(Hash::check($credentials['password'], $clientUser->fresh()->password));

        $this->post(route('admin.clients.portal-users.toggle', [$client, $clientUser]))->assertRedirect();
        $this->assertFalse($clientUser->fresh()->is_active);
        $this->assertDatabaseHas('client_access_events', ['client_user_id' => $clientUser->id, 'type' => 'access_deactivated']);

        $this->post(route('admin.clients.portal-users.toggle', [$otherClient, $clientUser]))->assertNotFound();
    }

    public function test_inactive_and_read_only_client_users_are_enforced_server_side(): void
    {
        $client = Client::create([
            'company' => 'Restricted Client',
            'contact_name' => 'Read Only',
            'email' => 'readonly@restricted.test',
            'status' => 'active',
        ]);
        $clientUser = $client->clientUsers()->create([
            'name' => 'Read Only',
            'email' => 'readonly.portal@restricted.test',
            'role' => 'viewer',
            'password' => 'ReadOnlyPassword!2026',
            'is_active' => true,
        ]);

        $this->actingAs($clientUser, 'client');
        $this->get(route('portal.request.create'))->assertForbidden();

        $clientUser->update(['is_active' => false]);
        $this->get(route('portal.dashboard'))
            ->assertRedirect(route('portal.login'))
            ->assertSessionHasErrors('email');
    }

    public function test_client_user_can_replace_a_temporary_password(): void
    {
        $client = Client::create([
            'company' => 'Password Client',
            'contact_name' => 'Sara Malik',
            'email' => 'sara@password.test',
            'status' => 'active',
        ]);
        $clientUser = $client->clientUsers()->create([
            'name' => 'Sara Malik',
            'email' => 'sara.portal@password.test',
            'role' => 'account_owner',
            'password' => 'TemporaryPassword!2026',
            'is_active' => true,
            'must_change_password' => true,
        ]);

        $this->actingAs($clientUser, 'client');
        $this->patch(route('portal.security.password'), [
            'current_password' => 'TemporaryPassword!2026',
            'password' => 'PrivateClientPassword!2026',
            'password_confirmation' => 'PrivateClientPassword!2026',
        ])->assertRedirect(route('portal.dashboard'));

        $clientUser->refresh();
        $this->assertFalse($clientUser->must_change_password);
        $this->assertTrue(Hash::check('PrivateClientPassword!2026', $clientUser->password));
        $this->assertDatabaseHas('client_access_events', ['client_user_id' => $clientUser->id, 'type' => 'password_changed']);
    }

    public function test_admin_manages_milestones_deliverables_and_calculated_progress(): void
    {
        $this->seed();
        $this->post('/admin/login', [
            'email' => env('ADMIN_EMAIL'),
            'password' => env('ADMIN_PASSWORD'),
        ]);

        $client = Client::create([
            'company' => 'Delivery Workspace Client',
            'contact_name' => 'Lina Ahmed',
            'email' => 'lina@delivery.test',
            'status' => 'active',
        ]);
        $engagement = $client->engagements()->create([
            'title' => 'ISO 9001 implementation',
            'status' => 'in_progress',
            'current_stage' => 'development',
            'progress_percentage' => 10,
            'client_summary' => 'The quality system structure is now agreed.',
            'client_next_action' => 'Review the draft policy set.',
        ]);

        $this->post(route('admin.engagements.milestones.store', $engagement), [
            'title' => 'System design approved',
            'status' => 'completed',
            'due_at' => now()->addWeek()->toDateString(),
            'sort_order' => 1,
            'client_visible' => '1',
        ])->assertRedirect();

        $this->assertSame(100, $engagement->fresh()->progress_percentage);

        $this->post(route('admin.engagements.deliverables.store', $engagement), [
            'title' => 'Quality Management Policy',
            'category' => 'policy',
            'status' => 'requested',
            'sort_order' => 1,
            'client_visible' => '1',
        ])->assertRedirect();

        $this->assertSame(63, $engagement->fresh()->progress_percentage);
        $deliverable = EngagementDeliverable::where('engagement_id', $engagement->id)->firstOrFail();

        $this->patch(route('admin.engagements.deliverables.update', [$engagement, $deliverable]), [
            'title' => 'Quality Management Policy',
            'category' => 'policy',
            'status' => 'complete',
            'sort_order' => 1,
            'client_visible' => '1',
        ])->assertRedirect();

        $this->assertSame(100, $engagement->fresh()->progress_percentage);
        $this->get(route('admin.engagements.show', $engagement))
            ->assertOk()
            ->assertSee('Delivery milestones')
            ->assertSee('System design approved')
            ->assertSee('Quality Management Policy')
            ->assertSee('Client-facing update');
    }

    public function test_client_engagement_workspace_is_scoped_and_hides_internal_delivery_records(): void
    {
        $client = Client::create([
            'company' => 'Visible Delivery Client',
            'contact_name' => 'Maya Khan',
            'email' => 'maya@visible-delivery.test',
            'status' => 'active',
        ]);
        $otherClient = Client::create([
            'company' => 'Other Delivery Client',
            'contact_name' => 'Other Person',
            'email' => 'other@visible-delivery.test',
            'status' => 'active',
        ]);
        $clientUser = $client->clientUsers()->create([
            'name' => 'Maya Khan',
            'email' => 'maya.portal@visible-delivery.test',
            'role' => 'member',
            'password' => 'VisiblePassword!2026',
            'is_active' => true,
        ]);
        $engagement = $client->engagements()->create([
            'title' => 'Safety management system',
            'status' => 'in_progress',
            'current_stage' => 'client_review',
            'progress_percentage' => 70,
            'client_summary' => 'Draft records are ready for your review.',
            'client_next_action' => 'Confirm the site consultation dates.',
            'notes' => 'Internal concern that must not appear in the client portal.',
        ]);
        $otherEngagement = $otherClient->engagements()->create([
            'title' => 'Private other-client service',
            'status' => 'in_progress',
            'current_stage' => 'planning',
            'progress_percentage' => 20,
        ]);
        $engagement->milestones()->create(['title' => 'Visible milestone', 'status' => 'in_progress', 'client_visible' => true]);
        $engagement->milestones()->create(['title' => 'Internal milestone', 'status' => 'blocked', 'client_visible' => false]);
        $engagement->deliverables()->create(['title' => 'Visible register', 'category' => 'register', 'status' => 'client_review', 'client_visible' => true]);
        $engagement->deliverables()->create(['title' => 'Internal evidence note', 'category' => 'evidence', 'status' => 'planned', 'client_visible' => false]);

        $this->actingAs($clientUser, 'client');
        $this->get(route('portal.engagements.show', $engagement))
            ->assertOk()
            ->assertSee('Draft records are ready for your review.')
            ->assertSee('Confirm the site consultation dates.')
            ->assertSee('Visible milestone')
            ->assertSee('Visible register')
            ->assertDontSee('Internal milestone')
            ->assertDontSee('Internal evidence note')
            ->assertDontSee('Internal concern');

        $this->get(route('portal.engagements.show', $otherEngagement))->assertNotFound();
    }

    public function test_completed_engagements_are_locked_until_explicitly_reopened(): void
    {
        $this->seed();
        $this->post('/admin/login', [
            'email' => env('ADMIN_EMAIL'),
            'password' => env('ADMIN_PASSWORD'),
        ]);

        $client = Client::create([
            'company' => 'Closure Control Client',
            'contact_name' => 'Noah Aziz',
            'email' => 'noah@closure.test',
            'status' => 'active',
        ]);
        $engagement = $client->engagements()->create([
            'title' => 'Completed compliance review',
            'status' => 'in_progress',
            'current_stage' => 'approval',
            'progress_percentage' => 90,
        ]);

        $this->post(route('admin.engagements.close', $engagement))
            ->assertRedirect(route('admin.engagements.show', $engagement));

        $engagement->refresh();
        $this->assertSame('completed', $engagement->status);
        $this->assertSame(100, $engagement->progress_percentage);
        $this->assertNotNull($engagement->closed_at);

        $this->patch(route('admin.engagements.update', $engagement), [
            'status' => 'in_progress',
            'progress_percentage' => 50,
        ])->assertStatus(423);
        $this->post(route('admin.engagements.milestones.store', $engagement), [
            'title' => 'Should not be created',
            'status' => 'not_started',
        ])->assertStatus(423);

        $this->get(route('admin.engagements.show', $engagement))
            ->assertOk()
            ->assertSee('Completed service — read-only');

        $this->post(route('admin.engagements.reopen', $engagement))
            ->assertRedirect(route('admin.engagements.show', $engagement));
        $this->assertSame('in_progress', $engagement->fresh()->status);

        $this->post(route('admin.engagements.milestones.store', $engagement), [
            'title' => 'Reopened delivery step',
            'status' => 'in_progress',
            'client_visible' => '1',
        ])->assertRedirect();
        $this->assertDatabaseHas('engagement_milestones', ['engagement_id' => $engagement->id, 'title' => 'Reopened delivery step']);
    }

    public function test_client_and_admin_exchange_scoped_conversation_with_notification(): void
    {
        $this->seed();
        $client = Client::create([
            'company' => 'Conversation Client',
            'contact_name' => 'Ibrahim Noor',
            'email' => 'ibrahim@conversation.test',
            'status' => 'active',
        ]);
        $otherClient = Client::create([
            'company' => 'Other Conversation Client',
            'contact_name' => 'Other Contact',
            'email' => 'other@conversation.test',
            'status' => 'active',
        ]);
        $clientUser = $client->clientUsers()->create([
            'name' => 'Ibrahim Noor',
            'email' => 'ibrahim.portal@conversation.test',
            'role' => 'member',
            'password' => 'ConversationPassword!2026',
            'is_active' => true,
        ]);
        $engagement = $client->engagements()->create([
            'title' => 'ISO 27001 readiness',
            'status' => 'in_progress',
            'current_stage' => 'client_review',
            'progress_percentage' => 70,
        ]);
        $otherEngagement = $otherClient->engagements()->create([
            'title' => 'Other private engagement',
            'status' => 'in_progress',
            'current_stage' => 'planning',
            'progress_percentage' => 20,
        ]);

        $this->actingAs($clientUser, 'client');
        $this->post(route('portal.conversations.store'), [
            'subject' => 'Question about evidence review',
            'engagement_id' => $engagement->id,
            'priority' => 'high',
            'body' => 'Can you confirm which evidence records should be reviewed first?',
        ])->assertRedirect();

        $thread = ConversationThread::where('client_id', $client->id)->firstOrFail();
        $this->assertSame('awaiting_consultant', $thread->status);
        $this->assertDatabaseHas('conversation_messages', ['conversation_thread_id' => $thread->id, 'sender_type' => 'client']);

        $this->post(route('portal.conversations.store'), [
            'subject' => 'Invalid cross-client query',
            'engagement_id' => $otherEngagement->id,
            'priority' => 'normal',
            'body' => 'This must be rejected.',
        ])->assertNotFound();

        $this->post(route('portal.logout'));
        $this->actingAs(User::firstOrFail(), 'web');
        $this->get(route('admin.conversations.show', $thread))
            ->assertOk()
            ->assertSee('Question about evidence review');
        $this->post(route('admin.conversations.reply', $thread), [
            'body' => 'Please begin with the risk register and management review evidence.',
        ])->assertRedirect();

        $this->assertDatabaseHas('portal_notifications', [
            'client_user_id' => $clientUser->id,
            'type' => 'conversation_reply',
        ]);

        $this->post(route('logout'));
        $this->actingAs($clientUser, 'client');
        $this->get(route('portal.notifications.index'))
            ->assertOk()
            ->assertSee('New reply: Question about evidence review');
        $this->get(route('portal.conversations.show', $thread))
            ->assertOk()
            ->assertSee('Please begin with the risk register');
        $this->assertDatabaseMissing('conversation_messages', [
            'conversation_thread_id' => $thread->id,
            'sender_type' => 'admin',
            'read_by_client_at' => null,
        ]);
    }

    public function test_read_only_client_cannot_create_or_reply_to_conversations(): void
    {
        $client = Client::create([
            'company' => 'Read Only Conversation Client',
            'contact_name' => 'Viewer User',
            'email' => 'viewer@conversation.test',
            'status' => 'active',
        ]);
        $viewer = $client->clientUsers()->create([
            'name' => 'Viewer User',
            'email' => 'viewer.portal@conversation.test',
            'role' => 'viewer',
            'password' => 'ViewerPassword!2026',
            'is_active' => true,
        ]);
        $thread = $client->conversationThreads()->create([
            'created_by_client_user_id' => $viewer->id,
            'subject' => 'Existing conversation',
            'status' => 'open',
            'priority' => 'normal',
        ]);

        $this->actingAs($viewer, 'client');
        $this->get(route('portal.conversations.create'))->assertForbidden();
        $this->post(route('portal.conversations.reply', $thread), ['body' => 'Forbidden reply'])->assertForbidden();
    }

    public function test_client_updates_profile_preferences_and_receives_delivery_status_notifications(): void
    {
        $this->seed();
        $client = Client::create([
            'company' => 'Notification Client',
            'contact_name' => 'Fatima Ali',
            'email' => 'fatima@notification.test',
            'status' => 'active',
        ]);
        $clientUser = $client->clientUsers()->create([
            'name' => 'Fatima Ali',
            'email' => 'fatima.portal@notification.test',
            'role' => 'account_owner',
            'password' => 'NotificationPassword!2026',
            'is_active' => true,
        ]);
        $engagement = $client->engagements()->create([
            'title' => 'Policy review programme',
            'status' => 'in_progress',
            'current_stage' => 'review',
            'progress_percentage' => 60,
        ]);
        $deliverable = $engagement->deliverables()->create([
            'title' => 'Information Security Policy',
            'category' => 'policy',
            'status' => 'in_review',
            'client_visible' => true,
        ]);

        $this->actingAs($clientUser, 'client');
        $this->patch(route('portal.profile.update'), [
            'name' => 'Fatima Zahra Ali',
            'title' => 'Compliance Manager',
            'email' => 'fatima.portal@notification.test',
            'phone' => '+92 300 1234567',
            'timezone' => 'Asia/Karachi',
            'portal_updates' => '1',
        ])->assertRedirect();

        $clientUser->refresh();
        $this->assertSame('Fatima Zahra Ali', $clientUser->name);
        $this->assertSame('Compliance Manager', $clientUser->title);
        $this->assertTrue($clientUser->notification_preferences['portal_updates']);

        $this->post(route('portal.logout'));
        $this->actingAs(User::firstOrFail(), 'web');
        $this->patch(route('admin.engagements.deliverables.update', [$engagement, $deliverable]), [
            'title' => 'Information Security Policy',
            'category' => 'policy',
            'status' => 'approved',
            'client_visible' => '1',
        ])->assertRedirect();

        $this->assertDatabaseHas('portal_notifications', [
            'client_user_id' => $clientUser->id,
            'type' => 'deliverable_status',
            'title' => 'Information Security Policy — Approved',
        ]);
    }

    public function test_admin_uploads_versioned_private_documents_and_client_access_is_audited(): void
    {
        Storage::fake('local');
        $this->seed();
        $client = Client::create([
            'company' => 'Document Library Client',
            'contact_name' => 'Hassan Raza',
            'email' => 'hassan@documents.test',
            'status' => 'active',
        ]);
        $clientUser = $client->clientUsers()->create([
            'name' => 'Hassan Raza',
            'email' => 'hassan.portal@documents.test',
            'role' => 'member',
            'password' => 'DocumentPassword!2026',
            'is_active' => true,
        ]);
        $engagement = $client->engagements()->create([
            'title' => 'ISO 9001 document programme',
            'status' => 'in_progress',
            'current_stage' => 'development',
            'progress_percentage' => 50,
        ]);
        $deliverable = $engagement->deliverables()->create([
            'title' => 'Quality Management Policy',
            'category' => 'policy',
            'status' => 'client_review',
            'owner' => 'Lead Consultant',
            'client_visible' => true,
        ]);

        $this->actingAs(User::firstOrFail(), 'web');
        $this->post(route('admin.engagements.deliverables.documents.store', [$engagement, $deliverable]), [
            'document' => UploadedFile::fake()->create('quality-policy-v1.pdf', 120, 'application/pdf'),
            'release_notes' => 'Initial policy draft for client review.',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $firstVersion = $deliverable->versions()->firstOrFail();
        $this->assertSame(1, $firstVersion->version_number);
        $this->assertTrue($firstVersion->is_current);
        $this->assertSame('unavailable', $firstVersion->scan_status);
        Storage::disk('local')->assertExists($firstVersion->stored_path);
        $this->assertDatabaseHas('document_access_logs', ['document_version_id' => $firstVersion->id, 'action' => 'upload']);
        $this->assertDatabaseHas('portal_notifications', ['client_user_id' => $clientUser->id, 'type' => 'document_uploaded']);

        $this->post(route('admin.engagements.deliverables.documents.store', [$engagement, $deliverable]), [
            'document' => UploadedFile::fake()->create('quality-policy-v2.pdf', 140, 'application/pdf'),
            'release_notes' => 'Updated responsibilities and approval section.',
        ])->assertRedirect();

        $versions = $deliverable->versions()->reorder()->orderBy('version_number')->get();
        $this->assertCount(2, $versions);
        $this->assertFalse($versions[0]->is_current);
        $this->assertTrue($versions[1]->is_current);
        Storage::disk('local')->assertExists($versions[0]->stored_path);
        Storage::disk('local')->assertExists($versions[1]->stored_path);

        $this->post(route('logout'));
        $this->actingAs($clientUser, 'client');
        $this->get(route('portal.engagements.show', $engagement))
            ->assertOk()
            ->assertSee('quality-policy-v2.pdf')
            ->assertSee('Previous versions');
        $this->get(route('portal.documents.preview', $versions[1]))->assertOk();
        $this->get(route('portal.documents.download', $versions[1]))->assertOk();
        $this->assertDatabaseHas('document_access_logs', ['document_version_id' => $versions[1]->id, 'client_user_id' => $clientUser->id, 'action' => 'preview']);
        $this->assertDatabaseHas('document_access_logs', ['document_version_id' => $versions[1]->id, 'client_user_id' => $clientUser->id, 'action' => 'download']);
    }

    public function test_internal_and_cross_client_documents_are_not_exposed(): void
    {
        Storage::fake('local');
        $this->seed();
        $ownerClient = Client::create([
            'company' => 'Private Document Owner',
            'contact_name' => 'Owner Contact',
            'email' => 'owner@private-docs.test',
            'status' => 'active',
        ]);
        $otherClient = Client::create([
            'company' => 'Other Portal Client',
            'contact_name' => 'Other Contact',
            'email' => 'other@private-docs.test',
            'status' => 'active',
        ]);
        $otherUser = $otherClient->clientUsers()->create([
            'name' => 'Other Contact',
            'email' => 'other.portal@private-docs.test',
            'role' => 'member',
            'password' => 'OtherDocumentPassword!2026',
            'is_active' => true,
        ]);
        $engagement = $ownerClient->engagements()->create([
            'title' => 'Private evidence review',
            'status' => 'in_progress',
            'current_stage' => 'review',
            'progress_percentage' => 70,
        ]);
        $deliverable = $engagement->deliverables()->create([
            'title' => 'Internal Audit Notes',
            'category' => 'record',
            'status' => 'in_review',
            'client_visible' => false,
        ]);

        $this->actingAs(User::firstOrFail(), 'web');
        $this->post(route('admin.engagements.deliverables.documents.store', [$engagement, $deliverable]), [
            'document' => UploadedFile::fake()->create('internal-notes.pdf', 20, 'application/pdf'),
        ])->assertSessionHasNoErrors()->assertRedirect();
        $version = $deliverable->versions()->firstOrFail();

        $this->post(route('logout'));
        $this->actingAs($otherUser, 'client');
        $this->get(route('portal.documents.preview', $version))->assertNotFound();
        $this->get(route('portal.documents.download', $version))->assertNotFound();
    }

    public function test_malware_signature_is_quarantined_and_cannot_replace_current_version(): void
    {
        Storage::fake('local');
        $this->seed();
        $client = Client::create([
            'company' => 'Secure Upload Client',
            'contact_name' => 'Security Owner',
            'email' => 'security@upload.test',
            'status' => 'active',
        ]);
        $engagement = $client->engagements()->create([
            'title' => 'Secure evidence collection',
            'status' => 'in_progress',
            'current_stage' => 'development',
            'progress_percentage' => 40,
        ]);
        $deliverable = $engagement->deliverables()->create([
            'title' => 'Evidence Register',
            'category' => 'register',
            'status' => 'received',
            'client_visible' => true,
        ]);

        $this->actingAs(User::firstOrFail(), 'web');
        $this->post(route('admin.engagements.deliverables.documents.store', [$engagement, $deliverable]), [
            'document' => UploadedFile::fake()->create('safe-register.txt', 2, 'text/plain'),
        ])->assertSessionHasNoErrors()->assertRedirect();
        $safeVersion = $deliverable->versions()->firstOrFail();

        $response = $this->post(route('admin.engagements.deliverables.documents.store', [$engagement, $deliverable]), [
            'document' => UploadedFile::fake()->createWithContent('eicar-test.txt', 'EICAR-STANDARD-ANTIVIRUS-TEST-FILE'),
        ]);
        $response->assertSessionHasErrors('document');

        $quarantined = $deliverable->versions()->where('version_number', 2)->firstOrFail();
        $this->assertSame('failed', $quarantined->scan_status);
        $this->assertFalse($quarantined->is_current);
        $this->assertTrue($safeVersion->fresh()->is_current);
        $this->get(route('admin.documents.download', $quarantined))->assertStatus(423);
    }

    public function test_phase_seven_roles_enforce_administration_boundaries(): void
    {
        $this->seed();
        $consultant = User::create([
            'name' => 'Delivery Consultant',
            'email' => 'consultant@achieve.test',
            'password' => 'ConsultantPassword!2026',
            'role' => 'editor',
            'is_active' => true,
        ]);

        $this->actingAs($consultant);
        $this->get(route('admin.reports.index'))->assertOk()->assertSee('Portfolio intelligence');
        $this->get(route('admin.pages.index'))->assertForbidden();
        $this->get(route('admin.team.index'))->assertForbidden();
        $this->get(route('admin.governance.audit'))->assertForbidden();
    }

    public function test_phase_seven_records_successful_admin_mutations(): void
    {
        $this->seed();
        $admin = User::where('role', 'admin')->firstOrFail();

        $this->actingAs($admin)->post(route('admin.team.store'), [
            'name' => 'New Consultant',
            'email' => 'new.consultant@achieve.test',
            'role' => 'editor',
        ])->assertRedirect();

        $this->assertDatabaseHas('users', ['email' => 'new.consultant@achieve.test', 'role' => 'editor']);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'route_name' => 'admin.team.store',
            'method' => 'POST',
        ]);
    }

    public function test_missing_audit_storage_does_not_block_admin_work(): void
    {
        $this->seed();
        $admin = User::where('role', 'admin')->firstOrFail();
        Schema::drop('audit_logs');

        $this->actingAs($admin)->post(route('admin.team.store'), [
            'name' => 'Resilient Consultant',
            'email' => 'resilient.consultant@achieve.test',
            'role' => 'editor',
        ])->assertRedirect();

        $this->assertDatabaseHas('users', ['email' => 'resilient.consultant@achieve.test']);
        $this->get(route('admin.governance.audit'))
            ->assertOk()
            ->assertSee('Audit storage is not available');
    }

    public function test_portal_creation_survives_missing_optional_history_tables(): void
    {
        $this->seed();
        $admin = User::where('role', 'admin')->firstOrFail();
        $client = Client::create([
            'company' => 'Resilient Portal Client',
            'contact_name' => 'Portal Owner',
            'email' => 'owner@resilient-portal.test',
            'status' => 'active',
        ]);

        Schema::drop('client_access_events');
        Schema::drop('client_activities');
        Schema::drop('email_delivery_logs');

        $response = $this->actingAs($admin)->post(route('admin.clients.portal-users.store', $client), [
            'name' => 'Portal Owner',
            'email' => 'portal@resilient-portal.test',
            'role' => 'account_owner',
            'send_invitation' => '0',
        ]);

        $response->assertRedirect()->assertSessionHas('portal_credentials');
        $this->assertDatabaseHas('client_users', [
            'client_id' => $client->id,
            'email' => 'portal@resilient-portal.test',
        ]);
    }

    public function test_local_mail_capture_is_reported_as_logged_not_sent(): void
    {
        Notification::fake();
        config(['mail.default' => 'log']);
        $this->seed();
        $admin = User::where('role', 'admin')->firstOrFail();
        $client = Client::create([
            'company' => 'Local Mail Client',
            'contact_name' => 'Local Recipient',
            'email' => 'recipient@local-mail.test',
            'status' => 'active',
        ]);

        $this->actingAs($admin)->post(route('admin.clients.portal-users.store', $client), [
            'name' => 'Local Recipient',
            'email' => 'portal@local-mail.test',
            'role' => 'account_owner',
            'send_invitation' => '1',
        ])->assertRedirect()->assertSessionHas('portal_credentials');

        $clientUser = ClientUser::where('email', 'portal@local-mail.test')->firstOrFail();
        $this->assertNull($clientUser->invited_at);
        $this->assertDatabaseHas('email_delivery_logs', [
            'recipient' => $clientUser->email,
            'status' => 'logged',
        ]);
        $this->assertDatabaseHas('client_access_events', [
            'client_user_id' => $clientUser->id,
            'type' => 'invitation_logged',
        ]);
        $this->get(route('admin.governance.email'))
            ->assertOk()
            ->assertSee('SMTP delivery is not configured')
            ->assertSee('Logged locally');
    }

    public function test_phase_seven_security_headers_are_applied(): void
    {
        $this->seed();

        $this->get(route('site.home'))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_phase_seven_tracks_opted_in_client_email_updates(): void
    {
        Notification::fake();
        config(['mail.default' => 'smtp']);
        $client = Client::create([
            'company' => 'Email Preference Client',
            'contact_name' => 'Portal Owner',
            'email' => 'owner@email-preference.test',
            'status' => 'active',
        ]);
        $clientUser = $client->clientUsers()->create([
            'name' => 'Portal Owner',
            'email' => 'portal@email-preference.test',
            'password' => 'EmailPreferencePassword!2026',
            'role' => 'account_owner',
            'is_active' => true,
            'notification_preferences' => ['portal_updates' => false, 'email_updates' => true],
        ]);

        app(PortalNotificationService::class)->notifyClient($client, 'service_update', 'Service updated', 'Your service moved forward.', route('portal.dashboard'));

        Notification::assertSentTo($clientUser, ClientPortalUpdateNotification::class);
        $this->assertDatabaseCount('portal_notifications', 0);
        $this->assertDatabaseHas('email_delivery_logs', ['recipient' => $clientUser->email, 'status' => 'sent']);
    }
}
