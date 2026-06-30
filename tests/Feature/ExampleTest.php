<?php

namespace Tests\Feature;

use App\Models\Enquiry;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
            ->assertSee('ISO Consulting Services')
            ->assertSee('Ready to discuss your compliance project?');
    }

    public function test_public_contact_form_creates_enquiry(): void
    {
        $this->seed();

        $response = $this->post('/enquiries', [
            'name' => 'Taylor Reed',
            'email' => 'taylor@example.com',
            'company' => 'Example Group',
            'service' => 'ISO 9001',
            'message' => 'We need help preparing for certification.',
            'source_page' => 'contact-us',
        ]);

        $response->assertSessionHasNoErrors()->assertRedirect();

        $this->assertDatabaseHas('enquiries', [
            'email' => 'taylor@example.com',
            'company' => 'Example Group',
            'status' => 'new',
        ]);

        $this->assertSame(1, Enquiry::where('email', 'taylor@example.com')->first()->activities()->count());
    }

    public function test_admin_can_sign_in_with_seeded_account(): void
    {
        $this->seed();

        $response = $this->post('/admin/login', [
            'email' => 'admin@isoprosolutions.com',
            'password' => 'password1234',
        ]);

        $response->assertRedirect('/admin');
        $this->assertAuthenticated();
    }
}
