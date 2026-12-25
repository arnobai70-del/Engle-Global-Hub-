<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminHomepageStyleTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_admin_shows_sections_that_save_separately(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $user = User::factory()->create();
        $user->assignRole('super-admin');

        $response = $this->actingAs($user)->get(route('admin.homepage.index'));

        $response
            ->assertOk()
            ->assertSeeText('Company and contact')
            ->assertSeeText('Additional footer links')
            ->assertSee('name="_form" value="seo"', false)
            ->assertSee('css/egh-sg-admin.css', false);
    }
}
