<?php

namespace Database\Factories;

use App\Models\Follow;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Follow>
 */
class FollowFactory extends Factory
{
    protected $model = Follow::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'follower_id' => User::factory(),
            'following_id' => User::factory(),
            'created_at' => now(),
        ];
    }

    public function by(User|int $user): static
    {
        return $this->state(fn () => [
            'follower_id' => $user instanceof User ? $user->id : $user,
        ]);
    }

    public function to(User|int $user): static
    {
        return $this->state(fn () => [
            'following_id' => $user instanceof User ? $user->id : $user,
        ]);
    }
}
