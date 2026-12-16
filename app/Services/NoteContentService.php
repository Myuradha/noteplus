<?php

namespace App\Services;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

class NoteContentService
{
    private const MAX_PAYLOAD_BYTES = 102400; // 100 KB

    private HtmlSanitizer $sanitizer;

    public function __construct()
    {
        $config = (new HtmlSanitizerConfig)
            ->withMaxInputLength(self::MAX_PAYLOAD_BYTES)
            ->allowSafeElements()
            ->allowRelativeLinks()
            ->allowRelativeMedias()
            ->forceHttpsUrls()
            ->allowElement('ul', ['data-type'])
            ->allowElement('li', ['data-type', 'data-checked'])
            ->allowElement('label')
            ->allowElement('input', ['type', 'checked'])
            ->allowElement('div')
            ->allowElement('span')
            ->allowElement('u')
            ->allowElement('s')
            ->allowAttribute('class', ['p', 'h1', 'h2', 'h3', 'ul', 'ol', 'li', 'pre', 'code', 'blockquote']);

        $this->sanitizer = new HtmlSanitizer($config);
    }

    public function isPayloadTooLarge(?string $rawHtml): bool
    {
        return strlen((string) $rawHtml) > self::MAX_PAYLOAD_BYTES;
    }

    public function process(?string $rawHtml): array
    {
        $safeHtml = $this->sanitizer->sanitize((string) $rawHtml);

        $plainText = html_entity_decode(strip_tags($safeHtml), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $normalizedText = trim(preg_replace('/\s+/u', ' ', $plainText) ?? '');

        $wordCount = $normalizedText === ''
            ? 0
            : count(preg_split('/\s+/u', $normalizedText, -1, PREG_SPLIT_NO_EMPTY));

        $charCount = mb_strlen($normalizedText, 'UTF-8');

        return [
            'content_html' => $safeHtml,
            'content_text' => $normalizedText,
            'word_count' => $wordCount,
            'char_count' => $charCount,
        ];
    }
}
