<?php

namespace Tests\Unit;

use App\Enums\PostType;
use App\Services\Posts\ContentParser;
use Tests\TestCase;

class ContentParserTest extends TestCase
{
    protected ContentParser $parser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->parser = new ContentParser;
    }

    public function test_short_posts_escape_html_and_convert_newlines(): void
    {
        $html = $this->parser->render("<script>alert('x')</script>\nBaris dua", PostType::Post);

        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
        $this->assertStringContainsString('<br>', $html);
        $this->assertStringStartsWith('<p>', $html);
    }

    public function test_short_posts_linkify_hashtags_and_mentions(): void
    {
        $html = $this->parser->render('Halo @budi_24, baca #belajar_laravel!', PostType::Post);

        $this->assertStringContainsString('<a href="/tags/belajar-laravel"', $html);
        $this->assertStringContainsString('data-tag="belajar-laravel"', $html);
        $this->assertStringContainsString('<a href="/@budi_24"', $html);
        $this->assertStringContainsString('data-mention="budi_24"', $html);
    }

    public function test_mentions_require_at_least_three_characters(): void
    {
        $html = $this->parser->render('Hai @ab dan @abc', PostType::Post);

        $this->assertStringNotContainsString('href="/@ab"', $html);
        $this->assertStringContainsString('href="/@abc"', $html);
    }

    public function test_article_markdown_strips_raw_html(): void
    {
        $html = $this->parser->render("## Halo\n\n<script>alert('x')</script>\n\n**tebal**", PostType::Article);

        $this->assertStringContainsString('<h2>Halo</h2>', $html);
        $this->assertStringContainsString('<strong>tebal</strong>', $html);
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringNotContainsString('alert(', $html);
    }

    public function test_article_links_are_not_mangled_by_linkify(): void
    {
        $html = $this->parser->render('[Tautan](https://example.com/@orang) dan #tag', PostType::Article);

        $this->assertStringContainsString('href="https://example.com/@orang"', $html);
        $this->assertStringNotContainsString('data-mention', $html);
        $this->assertStringContainsString('data-tag="tag"', $html);
    }

    public function test_hashtags_inside_code_fences_are_ignored(): void
    {
        $body = "Contoh kode:\n```php\n// #bukan_tag\necho '@bukan_mention';\n```\nSelesai #asli";

        $this->assertSame(['asli'], $this->parser->extractTags($body));
        $this->assertSame([], $this->parser->extractMentions($body));
    }

    public function test_hashtags_inside_inline_code_are_ignored(): void
    {
        $body = 'Lihat `#bukan_tag` dan `@bukan_mention` lalu #asli';

        $this->assertSame(['asli'], $this->parser->extractTags($body));
        $this->assertSame([], $this->parser->extractMentions($body));
    }

    public function test_extracted_tags_and_mentions_are_unique_and_lowercased(): void
    {
        $body = 'Halo @Budi dan @budi, #Laravel #laravel #PHP_8';

        $this->assertSame(['laravel', 'php_8'], $this->parser->extractTags($body));
        $this->assertSame(['budi'], $this->parser->extractMentions($body));
    }

    public function test_hashtags_must_contain_sluggable_characters(): void
    {
        $this->assertSame([], $this->parser->extractTags('Tanda # saja dan #___'));
        $this->assertSame('belajar-laravel', $this->parser->tagSlug('Belajar Laravel'));
    }
}
