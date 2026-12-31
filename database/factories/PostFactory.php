<?php

namespace Database\Factories;

use App\Enums\PostStatus;
use App\Enums\PostVisibility;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Post>
 */
class PostFactory extends Factory
{
    protected $model = Post::class;

    /**
     * Define the model's default state.
     *
     * A top-level post is always an article.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = rtrim(fake()->sentence(4), '.');
        $body = fake()->paragraphs(3, true);
        $slug = Str::slug($title);

        return [
            'user_id' => User::factory(),
            'parent_id' => null,
            'root_id' => null,
            'quoted_post_id' => null,
            'category_id' => null,
            'title' => $title,
            'slug' => ($slug !== '' ? $slug : 'artikel').'-'.Str::lower(Str::random(6)),
            'excerpt' => Str::limit(trim(preg_replace('/\s+/', ' ', $body) ?? ''), 180),
            'body' => $body,
            'rendered_html' => null,
            'cover_path' => null,
            'cover_thumb_path' => null,
            'cover_image' => null,
            'visibility' => PostVisibility::Public,
            'status' => PostStatus::Published,
            'edited_at' => null,
        ];
    }

    public function reply(Post $parent): static
    {
        return $this->state(fn () => [
            'user_id' => User::factory(),
            'parent_id' => $parent->id,
            'root_id' => $parent->root_id ?? $parent->id,
            'title' => null,
            'slug' => null,
            'excerpt' => null,
            'body' => rtrim(fake()->sentence(12), '.').'.',
        ]);
    }

    public function hidden(): static
    {
        return $this->state(fn () => [
            'status' => PostStatus::Hidden,
        ]);
    }

    public function draft(): static
    {
        return $this->state(fn () => [
            'status' => PostStatus::Draft,
            'slug' => null,
            'published_at' => null,
        ]);
    }

    public function pending(): static
    {
        return $this->state(fn () => [
            'status' => PostStatus::Pending,
            'published_at' => null,
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn () => [
            'status' => PostStatus::Rejected,
            'published_at' => null,
        ]);
    }

    public function followersOnly(): static
    {
        return $this->state(fn () => [
            'visibility' => PostVisibility::Followers,
        ]);
    }
}
