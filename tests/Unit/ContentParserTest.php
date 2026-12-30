<?php

namespace Tests\Unit;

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
        $html = $this->parser->render("<script>alert('x')</script>\nBaris dua", short: true);

        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
        $this->assertStringContainsString('<br>', $html);
        $this->assertStringStartsWith('<p>', $html);
    }

    public function test_short_posts_linkify_hashtags_and_mentions(): void
    {
        $html = $this->parser->render('Halo @budi_24, baca #belajar_laravel!', short: true);

        $this->assertStringContainsString('<a href="/tags/belajar-laravel"', $html);
        $this->assertStringContainsString('data-tag="belajar-laravel"', $html);
        $this->assertStringContainsString('<a href="/@budi_24"', $html);
        $this->assertStringContainsString('data-mention="budi_24"', $html);
    }

    public function test_mentions_require_at_least_three_characters(): void
    {
        $html = $this->parser->render('Hai @ab dan @abc', short: true);

        $this->assertStringNotContainsString('href="/@ab"', $html);
        $this->assertStringContainsString('href="/@abc"', $html);
    }

    public function test_article_markdown_strips_raw_html(): void
    {
        $html = $this->parser->render("## Halo\n\n<script>alert('x')</script>\n\n**tebal**");

        $this->assertStringContainsString('<h2>Halo</h2>', $html);
        $this->assertStringContainsString('<strong>tebal</strong>', $html);
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringNotContainsString('alert(', $html);
    }

    public function test_article_links_are_not_mangled_by_linkify(): void
    {
        $html = $this->parser->render('[Tautan](https://example.com/@orang) dan #tag');

        $this->assertStringContainsString('href="https://example.com/@orang"', $html);
        $this->assertStringNotContainsString('data-mention', $html);
        $this->assertStringContainsString('data-tag="tag"', $html);
    }

    public function test_excerpt_is_plain_text_from_markdown(): void
    {
        $excerpt = $this->parser->excerpt("## Judul\n\nIsi **tebal** dan [tautan](https://example.com).");

        $this->assertStringNotContainsString('#', $excerpt);
        $this->assertStringNotContainsString('**', $excerpt);
        $this->assertStringNotContainsString('<', $excerpt);
        $this->assertStringContainsString('Judul', $excerpt);
        $this->assertStringContainsString('Isi tebal dan tautan.', $excerpt);
    }

    public function test_extract_image_sources_returns_unique_body_images(): void
    {
        $body = "![Satu](/storage/a.webp \"Keterangan\")\n\n```\n![Kode](/storage/kode.webp)\n```\n\n![Dua](https://example.com/b.png){width=200 align=center}\n\n![Satu](/storage/a.webp)";

        $this->assertSame(
            ['/storage/a.webp', 'https://example.com/b.png'],
            $this->parser->extractImageSources($body),
        );
    }

    public function test_excerpt_is_limited(): void
    {
        $excerpt = $this->parser->excerpt(str_repeat('kata ', 100), 50);

        $this->assertLessThanOrEqual(53, mb_strlen($excerpt));
        $this->assertStringEndsWith('...', $excerpt);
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

    public function test_markdown_escaped_tags_and_mentions_are_still_extracted(): void
    {
        $body = "## Bagian Pertama\n\n**teks tebal @erik\\_maulana** dan #tag\\_keren";

        $this->assertSame(['tag_keren'], $this->parser->extractTags($body));
        $this->assertSame(['erik_maulana'], $this->parser->extractMentions($body));
    }

    public function test_inline_image_keeps_src_and_alt_without_caption(): void
    {
        $html = $this->parser->render('![Peta lokasi](/storage/posts/inline/peta.webp)');

        $this->assertStringContainsString('<img', $html);
        $this->assertStringContainsString('src="/storage/posts/inline/peta.webp"', $html);
        $this->assertStringContainsString('alt="Peta lokasi"', $html);
        $this->assertStringContainsString('data-align="center"', $html);
        $this->assertStringNotContainsString('<figure', $html);
    }

    public function test_inline_image_with_title_becomes_a_figure_with_caption(): void
    {
        $html = $this->parser->render('![Peta lokasi](/storage/posts/inline/peta.webp "Peta lokasi desa")');

        $this->assertStringContainsString('<figure class="post-figure" data-align="center">', $html);
        $this->assertStringContainsString('<figcaption>Peta lokasi desa</figcaption>', $html);
        $this->assertStringContainsString('alt="Peta lokasi"', $html);
        $this->assertStringNotContainsString('title="Peta lokasi desa"', $html);
        $this->assertStringEndsWith('</figure>', trim($html));
    }

    public function test_excerpt_ignores_inline_images_and_captions(): void
    {
        $excerpt = $this->parser->excerpt("Pembuka.\n\n![Peta](/storage/posts/inline/peta.webp \"Keterangan gambar\")\n\nPenutup.");

        $this->assertStringNotContainsString('Peta', $excerpt);
        $this->assertStringNotContainsString('Keterangan', $excerpt);
        $this->assertStringContainsString('Pembuka.', $excerpt);
        $this->assertStringContainsString('Penutup.', $excerpt);
    }

    public function test_image_directive_applies_size_and_alignment(): void
    {
        $html = $this->parser->render('![Peta lokasi](/storage/posts/inline/peta.webp){width=480 height=320 align=center}');

        $this->assertStringContainsString('src="/storage/posts/inline/peta.webp"', $html);
        $this->assertStringContainsString('width="480"', $html);
        $this->assertStringContainsString('height="320"', $html);
        $this->assertStringContainsString('data-align="center"', $html);
        $this->assertStringNotContainsString('{width=480', $html);
    }

    public function test_image_directive_with_caption_becomes_aligned_figure(): void
    {
        $html = $this->parser->render('![Peta lokasi](/storage/posts/inline/peta.webp "Peta lokasi desa"){width=360 align=right}');

        $this->assertStringContainsString('<figure class="post-figure" data-align="right">', $html);
        $this->assertStringContainsString('<figcaption>Peta lokasi desa</figcaption>', $html);
        $this->assertStringContainsString('width="360"', $html);
        $this->assertStringNotContainsString('{width=360', $html);
    }

    public function test_image_alignment_defaults_to_center_and_keeps_explicit_left(): void
    {
        $centered = $this->parser->render('![Peta](/storage/posts/inline/peta.webp)');
        $left = $this->parser->render('![Peta](/storage/posts/inline/peta.webp){align=left}');

        $this->assertStringContainsString('data-align="center"', $centered);
        $this->assertStringContainsString('data-align="left"', $left);
    }

    public function test_text_alignment_directive_applies_inline_style(): void
    {
        $body = "Paragraf tengah {align=center}\n\n## Judul rata kanan {align=right}\n\nParagraf biasa";

        $html = $this->parser->render($body);

        $this->assertStringContainsString('<p style="text-align: center">Paragraf tengah</p>', $html);
        $this->assertStringContainsString('<h2 style="text-align: right">Judul rata kanan</h2>', $html);
        $this->assertStringContainsString('<p>Paragraf biasa</p>', $html);
        $this->assertStringNotContainsString('{align=', $html);
    }

    public function test_list_item_alignment_directive_applies_inline_style(): void
    {
        $html = $this->parser->render("- Butir tengah {align=center}\n- Butir biasa");

        $this->assertStringContainsString('<li style="text-align: center">Butir tengah</li>', $html);
        $this->assertStringContainsString('<li>Butir biasa</li>', $html);
        $this->assertStringNotContainsString('{align=', $html);
    }

    public function test_excerpt_strips_alignment_and_image_directives(): void
    {
        $excerpt = $this->parser->excerpt("Paragraf tengah {align=center}\n\n![Peta](/storage/posts/inline/peta.webp \"Keterangan\"){width=480 align=center}");

        $this->assertStringNotContainsString('{', $excerpt);
        $this->assertStringNotContainsString('align=', $excerpt);
        $this->assertStringNotContainsString('width=', $excerpt);
        $this->assertStringContainsString('Paragraf tengah', $excerpt);
    }
}
