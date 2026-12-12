<?php

namespace Tests\Feature;

use App\Models\Framework;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicSiteRedesignTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_public_site_has_only_the_five_requested_navigation_pages(): void
    {
        $this->seed();

        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('href="/"', false)
            ->assertSee('href="/frameworks"', false)
            ->assertSee('href="/services"', false)
            ->assertSee('href="/about-us"', false)
            ->assertSee('href="/contact-us"', false)
            ->assertDontSee('Case Studies')
            ->assertDontSee('Insights');

        foreach (['/frameworks', '/services', '/about-us', '/contact-us'] as $path) {
            $this->get($path)->assertOk();
        }

        $this->get('/case-studies')->assertNotFound();
        $this->get('/insights')->assertNotFound();
    }

    public function test_frameworks_and_services_are_rendered_from_the_admin_catalogues(): void
    {
        $this->seed();

        $service = Service::published()->orderBy('order')->firstOrFail();
        $framework = Framework::published()->orderBy('order')->firstOrFail();

        $this->get('/services')
            ->assertOk()
            ->assertSee($service->title)
            ->assertSee($service->description)
            ->assertSee('/services/'.$service->slug, false);

        $this->get('/frameworks')
            ->assertOk()
            ->assertSee($framework->title)
            ->assertSee($framework->description)
            ->assertSee('/frameworks/'.$framework->slug, false);
    }

    public function test_the_homepage_uses_the_official_pdca_cycle_and_introductory_gateways(): void
    {
        $this->seed();

        $this->get('/')
            ->assertOk()
            ->assertSee('Services')
            ->assertSee('Frameworks')
            ->assertSee('Plan')
            ->assertSee('Do')
            ->assertSee('Check')
            ->assertSee('Act')
            ->assertDontSee('Map')
            ->assertDontSee('Embed');
    }

    public function test_the_contact_page_exposes_the_guided_enquiry_flow(): void
    {
        $this->seed();

        $this->get('/contact-us')
            ->assertOk()
            ->assertSee('Your needs')
            ->assertSee('Your details')
            ->assertSee('What can we help with?')
            ->assertSee('What happens next')
            ->assertSee('data-enquiry-builder', false);
    }
}
