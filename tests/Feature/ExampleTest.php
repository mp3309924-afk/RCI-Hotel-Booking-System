<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }

    public function test_logout_redirects_to_the_customer_homepage(): void
    {
        $response = $this->withSession([
            'staff' => ['username' => 'admin', 'role' => 'admin'],
        ])->post('/logout');

        $response->assertRedirect(route('customer.home'))
            ->assertSessionMissing('staff');
    }

    public function test_admin_remains_logged_in_on_the_customer_homepage(): void
    {
        $this->withSession([
            'staff' => ['username' => 'admin', 'role' => 'admin'],
        ])->get(route('customer.home'))
            ->assertOk()
            ->assertSessionHas('staff.role', 'admin')
            ->assertSee(route('admin.dashboard'))
            ->assertSee(route('logout'));
    }

    public function test_receptionist_remains_logged_in_on_the_customer_homepage(): void
    {
        $this->withSession([
            'staff' => ['username' => 'receptionist', 'role' => 'receptionist'],
        ])->get(route('customer.home'))
            ->assertOk()
            ->assertSessionHas('staff.role', 'receptionist')
            ->assertSee(route('receptionist.dashboard'))
            ->assertSee(route('logout'));
    }
}
