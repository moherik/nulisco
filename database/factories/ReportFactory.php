<?php

namespace Database\Factories;

use App\Enums\ReportReason;
use App\Enums\ReportStatus;
use App\Models\Post;
use App\Models\Report;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Report>
 */
class ReportFactory extends Factory
{
    protected $model = Report::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'reporter_id' => User::factory(),
            'reportable_type' => Post::class,
            'reportable_id' => Post::factory(),
            'reason' => ReportReason::Spam,
            'details' => null,
            'status' => ReportStatus::Pending,
            'resolved_by_id' => null,
            'resolved_at' => null,
        ];
    }

    public function by(User|int $user): static
    {
        return $this->state(fn () => [
            'reporter_id' => $user instanceof User ? $user->id : $user,
        ]);
    }

    public function forPost(Post|int $post): static
    {
        return $this->state(fn () => [
            'reportable_type' => Post::class,
            'reportable_id' => $post instanceof Post ? $post->id : $post,
        ]);
    }

    public function forUser(User|int $user): static
    {
        return $this->state(fn () => [
            'reportable_type' => User::class,
            'reportable_id' => $user instanceof User ? $user->id : $user,
        ]);
    }

    public function resolved(?User $admin = null): static
    {
        return $this->state(fn () => [
            'status' => ReportStatus::Resolved,
            'resolved_by_id' => $admin?->id,
            'resolved_at' => now(),
        ]);
    }

    public function dismissed(?User $admin = null): static
    {
        return $this->state(fn () => [
            'status' => ReportStatus::Dismissed,
            'resolved_by_id' => $admin?->id,
            'resolved_at' => now(),
        ]);
    }
}
