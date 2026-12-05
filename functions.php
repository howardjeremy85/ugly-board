<?php
/*
Filename: functions.php
Last Modified: 12/03/26

UglyBoard
Copyright (C) 2026 UglyBoard

This program is free software: you can redistribute it and/or modify
it under the terms of the GNU General Public License as published by
the Free Software Foundation, either version 3 of the License, or
(at your option) any later version.
*/


function makeLinksClickable($text, $maxLength = 40) {

    // Match URLs before escaping the text
    $pattern = '~\b(?:https?://|www\.)[^\s<>"\']+~i';

    $parts = preg_split(
        '~(\b(?:https?://|www\.)[^\s<>"\']+)~i',
        $text,
        -1,
        PREG_SPLIT_DELIM_CAPTURE
    );

    if ($parts === false) {
        return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    }

    $result = '';

    foreach ($parts as $index => $part) {

        if ($index % 2 === 0) {
            // Ordinary text
            $result .= htmlspecialchars($part, ENT_QUOTES, 'UTF-8');
            continue;
        }

        // URL text
        $cleanUrl = rtrim($part, '.,!?;:');
        $punctuation = substr($part, strlen($cleanUrl));

        $href = stripos($cleanUrl, 'www.') === 0
            ? 'https://' . $cleanUrl
            : $cleanUrl;

        $displayText = mb_strimwidth(
            $cleanUrl, 0, $maxLength, '...', 'UTF-8'
        );

        $result .= '<a href="' .
            htmlspecialchars($href, ENT_QUOTES, 'UTF-8') .
            '" target="_blank" rel="noopener noreferrer">' .
            htmlspecialchars($displayText, ENT_QUOTES, 'UTF-8') .
            '</a>';

        $result .= htmlspecialchars(
            $punctuation, ENT_QUOTES, 'UTF-8'
        );
    }

    return $result;
}
