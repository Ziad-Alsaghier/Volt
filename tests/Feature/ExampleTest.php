<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_root_redirects_to_admin_panel(): void
    {
        $response = $this->get('/');

        $response->assertRedirect('/admin');
    }

    public function test_volt_executive_dashboard_requires_authentication(): void
    {
        $this->get(route('volt.dashboard'))
            ->assertRedirect();
    }

    public function test_authenticated_staff_can_render_volt_executive_dashboard(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->withoutVite();

        $owner = User::query()->where('email', 'owner@voltgym.test')->firstOrFail();

        $response = $this->actingAs($owner)->get(route('volt.dashboard'));

        $response->assertOk()
            ->assertSee('Executive Command')
            ->assertSee('Real-Time Occupancy')
            ->assertSee('Tier Distribution')
            ->assertSee('Urgent Front Desk Attention');
    }
}
