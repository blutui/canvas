<?php

namespace Blutui\Canvas\Extension\Canvas;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

final class StringExtension extends AbstractExtension
{
    public function getFilters()
    {
        return [
            new TwigFilter('reading_time', [$this, 'estimatedReadingTime']),
        ];
    }

    public function estimatedReadingTime(string $text, $words_per_minute = 250, $raw = false)
    {
        $clean_text = strip_tags($text);
        $word_count = str_word_count($clean_text);
        $minutes = floor($word_count / $words_per_minute);
        $seconds = floor($word_count % $words_per_minute / ($words_per_minute / 60));
        $time = [
            'minutes' => $minutes,
            'seconds' => $seconds,
        ];

        return $raw
            ? $time
            : $minutes . ' minute' . (1 == $minutes ? '' : 's') . ', ' . $seconds . ' second' . (1 == $seconds ? '' : 's');
    }
}
