<?php

namespace App\Services;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

class NoteContentService
{
    public const MAX_BYTES = 102400; // 100 KB

    private HtmlSanitizer $sanitizer;

    public function __construct()
    {
        // Allowlist ketat hanya untuk tag & atribut yang dihasilkan editor Tiptap
        $config = (new HtmlSanitizerConfig())
            ->allowElement('h1')
            ->allowElement('h2')
            ->allowElement('h3')
            ->allowElement('p')
            ->allowElement('br')
            ->allowElement('strong')
            ->allowElement('em')
            ->allowElement('u')
            ->allowElement('ul', ['data-type'])
            ->allowElement('ol')
            ->allowElement('li', ['data-type', 'data-checked'])
            ->allowElement('label')
            ->allowElement('input', ['type', 'checked'])
            ->allowElement('div')
            ->allowElement('span');

        $this->sanitizer = new HtmlSanitizer($config);
    }

    public function exceedsLimit(string $rawHtml): bool
    {
        return strlen($rawHtml) > self::MAX_BYTES;
    }

    /**
     * Membersihkan HTML berbahaya, mengekstrak teks polos, serta menghitung kata & karakter.
     */
    public function process(string $rawHtml): array
    {
        $cleanHtml = $this->sanitizer->sanitize($rawHtml);

        // Sisipkan spasi antar blok agar kata di paragraf berbeda tidak menempel saat strip_tags
        $spaced = preg_replace('/<\/(p|h1|h2|h3|li|div|br)\s*>/i', '$0 ', $cleanHtml);
        $plain = html_entity_decode(strip_tags((string) $spaced), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $plain = trim((string) preg_replace('/\s+/u', ' ', $plain));

        $words = $plain === '' ? [] : preg_split('/\s+/u', $plain, -1, PREG_SPLIT_NO_EMPTY);

        return [
            'content_html' => $cleanHtml,
            'content_text' => $plain,
            'word_count'   => count($words),
            'char_count'   => mb_strlen($plain),
        ];
    }
}