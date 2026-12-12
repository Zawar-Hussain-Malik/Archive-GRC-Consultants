<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\ClientUser;
use App\Models\Enquiry;
use App\Models\Page;
use App\Models\SiteSetting;
use App\Models\User;
use Database\Seeders\ClientPortalDemoSeeder;
use Database\Seeders\WebsiteDemoContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SeederSafetyTest extends TestCase
{
    use RefreshDatabase;

    public function test_reseeding_preserves_edited_pages_custom_pages_and_staff_credentials(): void
    {
        $this->seed();
        $admin = User::where('email', env('ADMIN_EMAIL'))->firstOrFail();
        $admin->update(['name' => 'Updated administrator', 'password' => 'Changed-password-123!']);
        $passwordHash = $admin->fresh()->password;
        $home = Page::where('slug', 'home')->firstOrFail();
        $home->update(['sections' => [['id' => 'custom-hero', 'type' => 'hero', 'title' => 'Our edited company message']]]);
        $service = Page::where('slug', 'services/gap-assessment')->firstOrFail();
        $service->update(['title' => 'Edited service page', 'status' => 'draft']);
        $custom = Page::create(['title' => 'Privacy', 'slug' => 'privacy', 'status' => 'draft', 'template' => 'standard', 'sections' => []]);
        $homeSections = $home->sections;

        $this->seed();

        $this->assertSame($passwordHash, $admin->fresh()->password);
        $this->assertTrue(Hash::check('Changed-password-123!', $admin->fresh()->password));
        $this->assertSame('Updated administrator', $admin->fresh()->name);
        $this->assertSame($homeSections, $home->fresh()->sections);
        $this->assertDatabaseHas('pages', ['id' => $service->id, 'title' => 'Edited service page', 'status' => 'draft']);
        $this->assertNotNull($custom->fresh());
    }

    public function test_demo_reseeding_preserves_client_changes_and_request_history(): void
    {
        config(['seeding.demo_data' => true]);
        $this->seed();
        $client = Client::where('reference', 'CLI-2026-0205')->firstOrFail();
        $client->update(['company' => 'Edited client organisation', 'notes' => 'Keep these notes']);
        $enquiry = Enquiry::where('reference', 'REQ-2026-1008')->firstOrFail();
        $enquiry->update(['status' => 'qualified']);
        $activity = $enquiry->activities()->create(['type' => 'note', 'author' => 'Consultant', 'body' => 'Keep the delivery history']);

        $this->seed();

        $this->assertSame('Edited client organisation', $client->fresh()->company);
        $this->assertSame('Keep these notes', $client->fresh()->notes);
        $this->assertSame('qualified', $enquiry->fresh()->status);
        $this->assertNotNull($activity->fresh());
        $this->assertSame(2, $enquiry->activities()->count());
    }

    public function test_normal_seeding_can_initialize_the_current_site_without_demo_clients(): void
    {
        config(['seeding.demo_data' => false]);
        $this->seed();

        $this->assertDatabaseCount('clients', 0);
        $this->assertDatabaseCount('enquiries', 0);
        $this->get('/')->assertOk()->assertSee('Achieve GRC Consultants')->assertSee('Helping organisations turn compliance obligations into practical systems.');
        $this->assertSame('Achieve GRC Consultants', data_get(SiteSetting::firstOrFail()->content, 'brand.name'));
    }

    public function test_reseeding_does_not_recreate_archived_pages_clients_or_requests(): void
    {
        config(['seeding.demo_data' => true]);
        $this->seed();
        $page = Page::where('slug', 'about-us')->firstOrFail();
        $client = Client::where('reference', 'CLI-2026-0205')->firstOrFail();
        $request = Enquiry::where('reference', 'REQ-2026-1008')->firstOrFail();
        $page->delete();
        $client->delete();
        $request->delete();

        $this->seed();

        $this->assertSoftDeleted($page);
        $this->assertSoftDeleted($client);
        $this->assertSoftDeleted($request);
        $this->assertSame(1, Page::withTrashed()->where('slug', 'about-us')->count());
        $this->assertSame(1, Client::withTrashed()->where('reference', 'CLI-2026-0205')->count());
        $this->assertSame(1, Enquiry::withTrashed()->where('reference', 'REQ-2026-1008')->count());
    }

    public function test_explicit_demo_seeders_preserve_portal_passwords_and_edited_content(): void
    {
        $this->seed();
        $this->seed(ClientPortalDemoSeeder::class);
        $this->seed(WebsiteDemoContentSeeder::class);
        $user = ClientUser::firstOrFail();
        $user->update(['password' => 'A-new-client-password!123', 'is_active' => false]);
        $hash = $user->fresh()->password;
        $page = Page::where('slug', 'website-ui-demo')->firstOrFail();
        $page->update(['title' => 'Preserve this demo edit']);

        $this->seed(ClientPortalDemoSeeder::class);
        $this->seed(WebsiteDemoContentSeeder::class);

        $this->assertSame($hash, $user->fresh()->password);
        $this->assertFalse($user->fresh()->is_active);
        $this->assertSame('Preserve this demo edit', $page->fresh()->title);
    }
}
