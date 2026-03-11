<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PostAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_cannot_edit_other_users_post(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        $post = Post::query()->create([
            'user_id' => $owner->id,
            'title' => 'Owner Post',
            'slug' => 'owner-post',
            'excerpt' => 'Excerpt',
            'content' => 'Body content',
            'status' => Post::STATUS_DRAFT,
        ]);

        $response = $this->actingAs($otherUser)->get(route('posts.edit', $post));

        $response->assertForbidden();
    }

    public function test_admin_can_edit_other_users_post(): void
    {
        $owner = User::factory()->create();
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $post = Post::query()->create([
            'user_id' => $owner->id,
            'title' => 'Owner Post',
            'slug' => 'owner-post',
            'excerpt' => 'Excerpt',
            'content' => 'Body content',
            'status' => Post::STATUS_DRAFT,
        ]);

        $response = $this->actingAs($admin)->get(route('posts.edit', $post));

        $response->assertOk();
    }
}
