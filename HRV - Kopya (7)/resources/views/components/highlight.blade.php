@props(['text' => '', 'term' => ''])

@php
    $text = (string) $text;
    $term = trim((string) $term);

    if ($term === '' || $text === '') {
        $out = e($text);
    } else {
        $out = preg_replace(
            '/(' . preg_quote(e($term), '/') . ')/iu',
            '<mark class="p-0 bg-warning-subtle">$1</mark>',
            e($text)
        ) ?? e($text);
    }
@endphp

{!! $out !!}
