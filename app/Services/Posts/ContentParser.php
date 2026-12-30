<?php

namespace App\Services\Posts;

use Illuminate\Support\Str;

class ContentParser
{
    /**
     * Matches hashtags such as #belajar or #kode_keren.
     */
    public const TAG_PATTERN = '/#([\p{L}\p{N}_]{1,60})/u';

    /**
     * Matches mentions such as @budi_24 (3-20 chars, not part of a longer word).
     */
    public const MENTION_PATTERN = '/(?<![\p{L}\p{N}_@])@([A-Za-z0-9_]{3,20})(?![A-Za-z0-9_])/';

    /**
     * Render a body into safe HTML with linked hashtags/mentions.
     *
     * Articles (default) are rendered as Markdown; replies use the short
     * text path that escapes HTML and keeps line breaks.
     */
    public function render(string $body, bool $short = false): string
    {
        if ($short) {
            return $this->linkify($this->renderShortPost($body));
        }

        $html = Str::markdown($body, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);

        $html = $this->applyImageDirectives($html);
        $html = $this->applyTextAlignment($html);

        return $this->linkify($this->wrapImages($html));
    }

    /**
     * Build a plain-text excerpt from a Markdown body.
     */
    public function excerpt(string $body, ?int $limit = null): string
    {
        $body = $this->stripEditorDirectives($body);

        $html = Str::markdown($body, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);

        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = trim(preg_replace('/\s+/u', ' ', $text) ?? '');

        return Str::limit($text, $limit ?? (int) config('nulisco.posts.excerpt_chars', 180));
    }

    /**
     * Extract unique hashtag names (lowercased) from a body.
     *
     * @return list<string>
     */
    public function extractTags(string $body): array
    {
        preg_match_all(self::TAG_PATTERN, $this->plainText($body), $matches);

        return collect($matches[1])
            ->map(fn (string $tag): string => Str::lower($tag))
            ->filter(fn (string $tag): bool => Str::slug($tag) !== '')
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Extract inline image sources (in document order) from a Markdown body.
     *
     * @return list<string>
     */
    public function extractImageSources(string $body): array
    {
        $body = $this->stripCode($body);

        if (preg_match_all(
            '/!\[(?:\\.|[^\]\\\\])*\]\(\s*<?([^\s)>]+)>?(?:\s+(?:"(?:\\.|[^"\\\\])*"|\'(?:\\.|[^\'\\\\])*\'))?\s*\)/',
            $body,
            $matches,
        ) === 0) {
            return [];
        }

        return array_values(array_unique(array_filter(
            array_map(static fn (string $source): string => trim($source), $matches[1]),
            static fn (string $source): bool => $source !== '',
        )));
    }

    /**
     * Extract unique mentioned usernames (lowercased) from a body.
     *
     * @return list<string>
     */
    public function extractMentions(string $body): array
    {
        preg_match_all(self::MENTION_PATTERN, $this->plainText($body), $matches);

        return collect($matches[1])
            ->map(fn (string $username): string => Str::lower($username))
            ->unique()
            ->values()
            ->all();
    }

    public function tagSlug(string $tag): string
    {
        return Str::slug($tag);
    }

    /**
     * Apply `{width=... height=... align=...}` directives that follow Markdown
     * images to the rendered `<img>` tag.
     */
    protected function applyImageDirectives(string $html): string
    {
        $html = preg_replace_callback(
            '#(<img\b[^>]*>)\s*\{([^{}]*)\}#i',
            function (array $matches): string {
                $attributes = $this->parseImageDirectives($matches[2]);

                if ($attributes === []) {
                    return $matches[0];
                }

                return $this->withImageAttributes($matches[1], $attributes);
            },
            $html,
        ) ?? $html;

        return $this->ensureDefaultImageAlignment($html);
    }

    /**
     * Images are centered by default unless an align directive overrides it.
     */
    protected function ensureDefaultImageAlignment(string $html): string
    {
        return preg_replace_callback(
            '#<img\b[^>]*>#i',
            function (array $matches): string {
                $image = $matches[0];

                if (preg_match('/\sdata-align\s*=/i', $image) === 1) {
                    return $image;
                }

                $extra = ' data-align="center"';

                if (str_ends_with($image, '/>')) {
                    return substr($image, 0, -2).$extra.' />';
                }

                return substr($image, 0, -1).$extra.'>';
            },
            $html,
        ) ?? $html;
    }

    /**
     * Parse image directive values into a validated attribute map.
     *
     * @return array{width?: int, height?: int, align?: string}
     */
    protected function parseImageDirectives(string $raw): array
    {
        $attributes = [];

        foreach (preg_split('/\s+/', trim($raw)) ?: [] as $part) {
            $segments = explode('=', $part, 2);

            if (count($segments) !== 2) {
                continue;
            }

            [$key, $value] = $segments;

            if (($key === 'width' || $key === 'height') && ctype_digit($value)) {
                $size = (int) $value;

                if ($size > 0 && $size <= 5000) {
                    $attributes[$key] = $size;
                }

                continue;
            }

            if ($key === 'align' && in_array($value, ['left', 'center', 'right'], true)) {
                $attributes['align'] = $value;
            }
        }

        return $attributes;
    }

    /**
     * Inject validated directive attributes into an `<img>` tag.
     *
     * @param  array{width?: int, height?: int, align?: string}  $attributes
     */
    protected function withImageAttributes(string $image, array $attributes): string
    {
        $extra = '';

        if (isset($attributes['width'])) {
            $extra .= ' width="'.$attributes['width'].'"';
        }

        if (isset($attributes['height'])) {
            $extra .= ' height="'.$attributes['height'].'"';
        }

        if (isset($attributes['align'])) {
            $extra .= ' data-align="'.$attributes['align'].'"';
        }

        if (str_ends_with($image, '/>')) {
            return substr($image, 0, -2).$extra.' />';
        }

        return substr($image, 0, -1).$extra.'>';
    }

    /**
     * Turn a trailing `{align=...}` marker on a paragraph, heading, or tight
     * list item into an inline `text-align` style.
     */
    protected function applyTextAlignment(string $html): string
    {
        $html = preg_replace_callback(
            '#<(p|h[1-6])\b([^>]*)>(.*?)</\1>#is',
            fn (array $matches): string => $this->applyAlignmentDirective(
                $matches[1],
                $matches[2],
                $matches[3],
                $matches[0],
            ),
            $html,
        ) ?? $html;

        return preg_replace_callback(
            '#<li\b([^>]*)>((?:(?!<li\b).)*?)</li>#is',
            fn (array $matches): string => $this->applyAlignmentDirective(
                'li',
                $matches[1],
                $matches[2],
                $matches[0],
            ),
            $html,
        ) ?? $html;
    }

    /**
     * Build a tag with an inline alignment style when a directive is present.
     */
    protected function applyAlignmentDirective(
        string $tag,
        string $attributes,
        string $inner,
        string $original,
    ): string {
        $alignment = null;
        $count = 0;
        $cleaned = preg_replace_callback(
            '/\s*\{align=(left|center|right|justify)\}\s*$/i',
            function (array $directive) use (&$alignment): string {
                $alignment = strtolower($directive[1]);

                return '';
            },
            $inner,
            1,
            $count,
        ) ?? $inner;

        if ($count === 0 || $alignment === null) {
            return $original;
        }

        return sprintf(
            '<%s%s style="text-align: %s">%s</%s>',
            $tag,
            rtrim($attributes),
            $alignment,
            $cleaned,
            $tag,
        );
    }

    /**
     * Remove editor directives from Markdown before extracting plain text.
     */
    protected function stripEditorDirectives(string $body): string
    {
        return preg_replace(
            '/\{(?:\s*(?:align=(?:left|center|right|justify)|(?:width|height)=\d+))+\s*\}/i',
            '',
            $body,
        ) ?? $body;
    }

    /**
     * Wrap Markdown images that carry a title into a figure with a caption.
     */
    protected function wrapImages(string $html): string
    {
        $html = preg_replace_callback(
            '#<p>\s*(<img\b[^>]*>)\s*</p>#i',
            fn (array $matches): string => $this->figureFor($matches[1], $matches[0]),
            $html,
        ) ?? $html;

        return preg_replace_callback(
            '/<img\b[^>]*>/i',
            fn (array $matches): string => $this->figureFor($matches[0], $matches[0]),
            $html,
        ) ?? $html;
    }

    /**
     * Build a figure element for an image that has a title (caption).
     */
    protected function figureFor(string $image, string $original): string
    {
        if (! preg_match('/\stitle="([^"]*)"/i', $image, $titleMatch)) {
            return $original;
        }

        $caption = trim($titleMatch[1]);
        $cleanImage = preg_replace('/\s+title="[^"]*"/i', '', $image, 1) ?? $image;

        if ($caption === '') {
            return $cleanImage;
        }

        $align = preg_match('/\sdata-align="(left|center|right)"/i', $cleanImage, $alignMatch)
            ? ' data-align="'.strtolower($alignMatch[1]).'"'
            : '';

        return '<figure class="post-figure"'.$align.'>'.$cleanImage.'<figcaption>'.$caption.'</figcaption></figure>';
    }

    protected function renderShortPost(string $body): string
    {
        $escaped = e($body);

        $escaped = preg_replace('/\r\n|\r|\n/', '<br>', $escaped) ?? $escaped;

        return '<p>'.$escaped.'</p>';
    }

    /**
     * Strip code blocks and markdown backslash escapes so tags and mentions
     * written by the WYSIWYG editor (e.g. "@erik\\_maulana") still match.
     */
    protected function plainText(string $body): string
    {
        $body = $this->stripCode($body);

        return preg_replace('/\\\\([\\\\`*_{}\[\]()#+.!~-])/', '$1', $body) ?? $body;
    }

    /**
     * Remove markdown code blocks and inline code before parsing tags/mentions.
     */
    protected function stripCode(string $body): string
    {
        $body = preg_replace('/```.*?```/s', ' ', $body) ?? $body;

        return preg_replace('/`[^`]*`/', ' ', $body) ?? $body;
    }

    /**
     * Turn hashtags and mentions into links outside of code blocks and existing links.
     */
    protected function linkify(string $html): string
    {
        $parts = preg_split('/(<[^>]+>)/', $html, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [$html];
        $depth = 0;
        $output = '';

        foreach ($parts as $part) {
            if ($part === '') {
                continue;
            }

            if ($part[0] === '<') {
                if (preg_match('/^<\/?(code|pre|a)\b/i', $part)) {
                    $depth = max(0, $depth + (str_starts_with($part, '</') ? -1 : 1));
                }

                $output .= $part;

                continue;
            }

            $output .= $depth > 0 ? $part : $this->linkifyText($part);
        }

        return $output;
    }

    protected function linkifyText(string $text): string
    {
        $text = preg_replace_callback(
            self::TAG_PATTERN,
            function (array $matches): string {
                $name = $matches[1];
                $slug = Str::slug($name);

                if ($slug === '') {
                    return $matches[0];
                }

                return sprintf(
                    '<a href="/tags/%s" class="text-violet-600 hover:underline" data-tag="%s">#%s</a>',
                    e($slug),
                    e($slug),
                    e($name),
                );
            },
            $text,
        ) ?? $text;

        return preg_replace_callback(
            self::MENTION_PATTERN,
            function (array $matches): string {
                $username = Str::lower($matches[1]);

                return sprintf(
                    '<a href="/@%s" class="text-violet-600 hover:underline" data-mention="%s">@%s</a>',
                    rawurlencode($username),
                    e($username),
                    e($username),
                );
            },
            $text,
        ) ?? $text;
    }
}
