<?php

namespace App\Support\Content;

use Illuminate\Support\Str;

final class MarkdownRenderer
{
    public static function toHtml(?string $markdown): string
    {
        if (! $markdown) {
            return '';
        }

        return Str::markdown($markdown, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);
    }
}
