<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $parents = DB::table('posts')
            ->whereNull('deleted_at')
            ->pluck('parent_id', 'id')
            ->all();

        $counts = [];

        foreach ($parents as $id => $parentId) {
            $visited = [$id => true];
            $current = $parentId;

            while ($current !== null && isset($parents[$current]) && ! isset($visited[$current])) {
                $counts[$current] = ($counts[$current] ?? 0) + 1;
                $visited[$current] = true;
                $current = $parents[$current];
            }
        }

        foreach (array_keys($parents) as $id) {
            DB::table('posts')
                ->where('id', $id)
                ->update(['replies_count' => $counts[$id] ?? 0]);
        }
    }

    public function down(): void
    {
        //
    }
};
