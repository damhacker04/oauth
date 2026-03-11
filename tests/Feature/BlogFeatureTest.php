<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BlogFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_blog_page_is_accessible(): void
    {
        $response = $this->get(route('blog.index'));

        $response->assertOk();
    }

    public function test_published_post_can_be_opened_publicly(): void
    {
        $user = User::factory()->create();

        $post = Post::query()->create([
            'user_id' => $user->id,
            'title' => 'Public Post',
            'slug' => 'public-post',
            'excerpt' => 'Excerpt',
            'content' => 'Body content',
            'status' => Post::STATUS_PUBLISHED,
            'published_at' => now(),
        ]);

        $response = $this->get(route('blog.show', $post->slug));

        $response->assertOk()->assertSee('Public Post');
    }

    public function test_draft_post_is_not_accessible_publicly(): void
    {
        $user = User::factory()->create();

        $post = Post::query()->create([
            'user_id' => $user->id,
            'title' => 'Draft Post',
            'slug' => 'draft-post',
            'excerpt' => 'Excerpt',
            'content' => 'Body content',
            'status' => Post::STATUS_DRAFT,
        ]);

        $response = $this->get(route('blog.show', $post->slug));

        $response->assertNotFound();
    }

    public function test_authenticated_user_comment_is_pending_by_default(): void
    {
        $user = User::factory()->create();
        $post = Post::query()->create([
            'user_id' => $user->id,
            'title' => 'Commented Post',
            'slug' => 'commented-post',
            'excerpt' => 'Excerpt',
            'content' => 'Body content',
            'status' => Post::STATUS_PUBLISHED,
            'published_at' => now(),
        ]);

        $response = $this->actingAs($user)->post(route('comments.store', $post), [
            'content' => 'Nice article!',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('comments', [
            'post_id' => $post->id,
            'user_id' => $user->id,
            'content' => 'Nice article!',
            'status' => Comment::STATUS_PENDING,
        ]);
    }
}
