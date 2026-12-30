<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Every top-level post becomes an article: it gets an excerpt, an optional
     * category and a cover image, while the old "post"/"article" type column
     * is removed. Replies keep their short-text shape (no title, slug, etc).
     */
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->string('excerpt', 300)->nullable()->after('body');
            $table->foreignId('category_id')->nullable()->after('excerpt')
                ->constrained('categories')->nullOnDelete();
            $table->string('cover_path')->nullable()->after('visibility');
            $table->string('cover_thumb_path')->nullable()->after('cover_path');
        });

        $this->backfillArticles();

        if (Schema::hasColumn('posts', 'type')) {
            Schema::table('posts', function (Blueprint $table) {
                $table->dropColumn('type');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasColumn('posts', 'type')) {
            Schema::table('posts', function (Blueprint $table) {
                $table->string('type', 10)->default('post')->after('quoted_post_id');
            });
        }

        Schema::table('posts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('category_id');
            $table->dropColumn(['excerpt', 'cover_path', 'cover_thumb_path']);
        });
    }

    /**
     * Turn existing top-level posts into articles.
     */
    protected function backfillArticles(): void
    {
        $excerptChars = 180;

        $posts = DB::table('posts')
            ->whereNull('parent_id')
            ->orderBy('id')
            ->get();

        foreach ($posts as $post) {
            $body = (string) $post->body;

            $title = is_string($post->title) && trim($post->title) !== ''
                ? $post->title
                : $this->deriveTitle($body);

            $slug = is_string($post->slug) && $post->slug !== ''
                ? $post->slug
                : $this->uniqueSlug($title, (int) $post->id);

            $plain = html_entity_decode(
                strip_tags((string) Str::markdown($body, [
                    'html_input' => 'strip',
                    'allow_unsafe_links' => false,
                ])),
                ENT_QUOTES | ENT_HTML5,
                'UTF-8',
            );

            $excerpt = Str::limit(trim(preg_replace('/\s+/u', ' ', $plain) ?? ''), $excerptChars);

            DB::table('posts')->where('id', $post->id)->update([
                'title' => $title,
                'slug' => $slug,
                'excerpt' => $excerpt !== '' ? $excerpt : null,
                'rendered_html' => Str::markdown($body, [
                    'html_input' => 'strip',
                    'allow_unsafe_links' => false,
                ]),
            ]);
        }
    }

    protected function deriveTitle(string $body): string
    {
        $firstLine = trim(strtok($body, "\n") ?: '');
        $plain = html_entity_decode(strip_tags((string) Str::markdown($firstLine)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $plain = trim(preg_replace('/\s+/u', ' ', $plain) ?? '');
        $plain = ltrim($plain, "#>*- \t");

        $title = Str::limit($plain, 80, '');

        return $title !== '' ? $title : 'Artikel '.now()->format('Y-m-d');
    }

    protected function uniqueSlug(string $source, int $ignoreId): string
    {
        $base = Str::slug(Str::limit($source, 80, ''));

        if ($base === '') {
            $base = 'artikel';
        }

        $slug = $base;
        $suffix = 2;

        while (DB::table('posts')->where('slug', $slug)->where('id', '!=', $ignoreId)->exists()) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }
};
