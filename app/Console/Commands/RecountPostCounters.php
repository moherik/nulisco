<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class RecountPostCounters extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'posts:recount
                            {--dry-run : Laporkan selisih tanpa mengubah data}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Hitung ulang counter pengguna, postingan, dan tag dari tabel relasi';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');

        $this->components->info($dryRun
            ? 'Memeriksa selisih counter (dry-run, tidak ada data yang diubah).'
            : 'Menghitung ulang counter dari tabel relasi...');

        $changes = DB::transaction(fn (): array => [
            'users.posts_count' => $this->syncCount('users', 'posts_count', $this->expectedUserPostCounts(), $dryRun),
            'users.followers_count' => $this->syncCount('users', 'followers_count', $this->expectedFollowCounts('following_id'), $dryRun),
            'users.following_count' => $this->syncCount('users', 'following_count', $this->expectedFollowCounts('follower_id'), $dryRun),
            'posts.replies_count' => $this->syncCount('posts', 'replies_count', $this->expectedReplyCounts(), $dryRun),
            'posts.likes_count' => $this->syncCount('posts', 'likes_count', $this->expectedPostRelationCounts('likes'), $dryRun),
            'posts.bookmarks_count' => $this->syncCount('posts', 'bookmarks_count', $this->expectedPostRelationCounts('bookmarks'), $dryRun),
            'posts.reposts_count' => $this->syncCount('posts', 'reposts_count', $this->expectedPostRelationCounts('reposts'), $dryRun),
            'posts.quotes_count' => $this->syncCount('posts', 'quotes_count', $this->expectedQuoteCounts(), $dryRun),
            'tags.posts_count' => $this->syncCount('tags', 'posts_count', $this->expectedTagPostCounts(), $dryRun),
        ]);

        $rows = [];

        foreach ($changes as $counter => $count) {
            if ($count > 0) {
                $rows[] = [$counter, $count];
            }
        }

        if ($rows === []) {
            $this->components->info('Semua counter sudah konsisten.');

            return self::SUCCESS;
        }

        $this->table(['Counter', $dryRun ? 'Selisih' : 'Diperbaiki'], $rows);

        $total = array_sum($changes);

        $this->components->info($dryRun
            ? "Ditemukan {$total} counter yang tidak konsisten."
            : "{$total} counter berhasil diperbaiki.");

        return self::SUCCESS;
    }

    /**
     * Update the given column on each row to the expected value.
     *
     * @param  array<int, int>  $expected  Expected count keyed by row id (absent = 0).
     */
    protected function syncCount(string $table, string $column, array $expected, bool $dryRun): int
    {
        $changes = 0;

        DB::table($table)
            ->select(['id', $column])
            ->orderBy('id')
            ->chunkById(500, function ($rows) use ($table, $column, $expected, $dryRun, &$changes): void {
                foreach ($rows as $row) {
                    $id = (int) $row->id;
                    $target = (int) ($expected[$id] ?? 0);

                    if ((int) $row->{$column} === $target) {
                        continue;
                    }

                    $changes++;

                    if (! $dryRun) {
                        DB::table($table)->where('id', $id)->update([$column => $target]);
                    }
                }
            });

        return $changes;
    }

    /**
     * @return array<int, int>
     */
    protected function expectedUserPostCounts(): array
    {
        return DB::table('posts')
            ->whereNull('deleted_at')
            ->where(function ($query): void {
                $query->whereNotNull('parent_id')
                    ->orWhere('status', 'published');
            })
            ->groupBy('user_id')
            ->selectRaw('user_id as id, COUNT(*) as total')
            ->pluck('total', 'id')
            ->map(fn ($total): int => (int) $total)
            ->all();
    }

    /**
     * @return array<int, int>
     */
    protected function expectedFollowCounts(string $column): array
    {
        return DB::table('follows')
            ->whereNotNull($column)
            ->groupBy($column)
            ->selectRaw("{$column} as id, COUNT(*) as total")
            ->pluck('total', 'id')
            ->map(fn ($total): int => (int) $total)
            ->all();
    }

    /**
     * Total active descendants of each post (matches how the observer counts replies).
     *
     * @return array<int, int>
     */
    protected function expectedReplyCounts(): array
    {
        $parents = DB::table('posts')
            ->whereNull('deleted_at')
            ->pluck('parent_id', 'id')
            ->all();

        $counts = [];

        foreach ($parents as $id => $parentId) {
            $visited = [(int) $id => true];
            $current = $parentId !== null ? (int) $parentId : null;

            while ($current !== null && array_key_exists($current, $parents) && ! isset($visited[$current])) {
                $counts[$current] = ($counts[$current] ?? 0) + 1;
                $visited[$current] = true;

                $next = $parents[$current];
                $current = $next !== null ? (int) $next : null;
            }
        }

        return $counts;
    }

    /**
     * @return array<int, int>
     */
    protected function expectedPostRelationCounts(string $table): array
    {
        return DB::table($table)
            ->groupBy('post_id')
            ->selectRaw('post_id as id, COUNT(*) as total')
            ->pluck('total', 'id')
            ->map(fn ($total): int => (int) $total)
            ->all();
    }

    /**
     * @return array<int, int>
     */
    protected function expectedQuoteCounts(): array
    {
        return DB::table('posts')
            ->whereNull('deleted_at')
            ->whereNotNull('quoted_post_id')
            ->where(function ($query): void {
                $query->whereNotNull('parent_id')
                    ->orWhere('status', 'published');
            })
            ->groupBy('quoted_post_id')
            ->selectRaw('quoted_post_id as id, COUNT(*) as total')
            ->pluck('total', 'id')
            ->map(fn ($total): int => (int) $total)
            ->all();
    }

    /**
     * @return array<int, int>
     */
    protected function expectedTagPostCounts(): array
    {
        return DB::table('post_tag')
            ->join('posts', 'posts.id', '=', 'post_tag.post_id')
            ->whereNull('posts.deleted_at')
            ->where('posts.status', 'published')
            ->groupBy('post_tag.tag_id')
            ->selectRaw('post_tag.tag_id as id, COUNT(*) as total')
            ->pluck('total', 'id')
            ->map(fn ($total): int => (int) $total)
            ->all();
    }
}
