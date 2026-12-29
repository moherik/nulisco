<?php

namespace App\Services\Posts;

use App\Enums\PostType;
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
     * Render a post body into safe HTML with linked hashtags/mentions.
     */
    public function render(string $body, PostType $type): string
    {
        $html = $type === PostType::Article
            ? Str::markdown($body, [
                'html_input' => 'strip',
                'allow_unsafe_links' => false,
            ])
            : $this->renderShortPost($body);

        return $this->linkify($html);
    }

    /**
     * Extract unique hashtag names (lowercased) from a body.
     *
     * @return list<string>
     */
    public function extractTags(string $body): array
    {
        preg_match_all(self::TAG_PATTERN, $this->stripCode($body), $matches);

        return collect($matches[1])
            ->map(fn (string $tag): string => Str::lower($tag))
            ->filter(fn (string $tag): bool => Str::slug($tag) !== '')
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Extract unique mentioned usernames (lowercased) from a body.
     *
     * @return list<string>
     */
    public function extractMentions(string $body): array
    {
        preg_match_all(self::MENTION_PATTERN, $this->stripCode($body), $matches);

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

    protected function renderShortPost(string $body): string
    {
        $escaped = e($body);

        $escaped = preg_replace('/\r\n|\r|\n/', '<br>', $escaped) ?? $escaped;

        return '<p>'.$escaped.'</p>';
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
