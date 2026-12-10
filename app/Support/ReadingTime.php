<?php

namespace App\Support;

class ReadingTime
{
    public static function calculate(?string $content): int
    {
        if (! $content) {
            return 1;
        }

        $text = strip_tags($content);
        $words = str_word_count($text);

        return max(1, (int) ceil($words / 200));
    }
}
