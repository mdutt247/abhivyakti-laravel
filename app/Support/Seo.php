<?php

namespace App\Support;

use Illuminate\Support\Str;

class Seo
{
    public const DESCRIPTION_MAX_LENGTH = 160;

    public static function description(?string $value): string
    {
        $plainText = Str::squish(strip_tags(html_entity_decode(
            (string) $value,
            ENT_QUOTES | ENT_HTML5,
            'UTF-8',
        )));

        return Str::limit($plainText, self::DESCRIPTION_MAX_LENGTH, '');
    }
}
