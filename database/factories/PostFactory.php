<?php

namespace Database\Factories;

use App\Enums\PostStatus;
use App\Enums\PostType;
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
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'parent_id' => null,
            'root_id' => null,
            'quoted_post_id' => null,
            'type' => PostType::Post,
            'title' => null,
            'slug' => null,
            'body' => rtrim(fake()->sentence(12), '.').'.',
            'rendered_html' => null,
            'visibility' => PostVisibility::Public,
            'status' => PostStatus::Published,
            'edited_at' => null,
        ];
    }

    public function article(?string $title = null): static
    {
        return $this->state(function () use ($title) {
            $title ??= fake()->sentence(4);

            return [
                'type' => PostType::Article,
                'title' => rtrim($title, '.'),
                'slug' => Str::slug($title).'-'.Str::lower(Str::random(6)),
                'body' => fake()->paragraphs(3, true),
            ];
        });
    }

    public function reply(Post $parent): static
    {
        return $this->state(fn () => [
            'user_id' => User::factory(),
            'parent_id' => $parent->id,
            'root_id' => $parent->root_id ?? $parent->id,
            'type' => PostType::Post,
            'title' => null,
            'slug' => null,
        ]);
    }

    public function hidden(): static
    {
        return $this->state(fn () => [
            'status' => PostStatus::Hidden,
        ]);
    }

    public function followersOnly(): static
    {
        return $this->state(fn () => [
            'visibility' => PostVisibility::Followers,
        ]);
    }
}
