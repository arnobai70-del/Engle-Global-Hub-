<?php

namespace Tests\Feature;

use App\Models\ForumCategory;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class FormLimitsTest extends TestCase
{
    use RefreshDatabase;

    public function test_tries_on_one_form_do_not_block_another_form(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $customer = User::factory()->create();
        $customer->assignRole('customer');
        $forum = ForumCategory::query()->create(['name' => 'Questions', 'slug' => 'questions', 'visibility' => 'public', 'is_active' => true, 'requires_approval' => true]);
        $this->actingAs($customer);

        for ($i = 0; $i < 3; $i++) {
            $this->post(route('reviews.store'), [])->assertSessionHasErrors('body');
        }

        $topic = ['title' => 'How long does it take?', 'body' => 'How long does the student pass usually take?'];
        $this->post(route('forums.threads.store', $forum->slug), $topic)->assertRedirect(route('forums.category', $forum->slug));
        $this->assertDatabaseHas('forum_threads', ['title' => 'How long does it take?']);

        // The form's own limit (3 in 10 minutes) still holds.
        $this->post(route('forums.threads.store', $forum->slug), []);
        $this->post(route('forums.threads.store', $forum->slug), []);
        $this->post(route('forums.threads.store', $forum->slug), $topic)->assertTooManyRequests();
    }
}
