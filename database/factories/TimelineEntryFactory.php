<?php

namespace Database\Factories;

use App\Enums\TimelineEntryType;
use App\Models\Post;
use App\Models\TimelineEntry;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TimelineEntry>
 */
class TimelineEntryFactory extends Factory
{
    protected $model = TimelineEntry::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'actor_id' => User::factory(),
            'post_id' => Post::factory(),
            'type' => TimelineEntryType::Post,
            'created_at' => now(),
        ];
    }

    public function repost(): static
    {
        return $this->state(fn () => [
            'type' => TimelineEntryType::Repost,
        ]);
    }
}
