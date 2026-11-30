<?php

namespace App\Support;

class LaporanRichText
{
    /**
     * Render teks isian manual (Bab II & Bab III) dengan dukungan format ringan mirip MS Word:
     * - Indentasi Tab (\t) pada awal baris (baris pertama masuk sedikit).
     * - Bullet point (• atau - ) dan penomoran (1., 2., a., b., a), dst.) dengan hanging indent rapi.
     * - Format inline **tebal** dan *miring*.
     *
     * Seluruh input di-escape terlebih dahulu melalui e() agar 100% aman dari XSS.
     */
    public static function render(?string $text): string
    {
        if ($text === null || trim($text) === '') {
            return '';
        }

        $normalized = str_replace(["\r\n", "\r"], "\n", $text);
        $lines = explode("\n", $normalized);
        $htmlParts = [];

        foreach ($lines as $rawLine) {
            if (trim($rawLine) === '') {
                $htmlParts[] = '<div class="rt-blank">&nbsp;</div>';
                continue;
            }

            // Hitung jumlah indentasi awal (tab atau kelipatan 4 spasi)
            $indentLevel = 0;
            $rest = $rawLine;
            while (true) {
                if (str_starts_with($rest, "\t")) {
                    $indentLevel++;
                    $rest = substr($rest, 1);
                } elseif (str_starts_with($rest, '    ')) {
                    $indentLevel++;
                    $rest = substr($rest, 4);
                } else {
                    break;
                }
            }

            // Deteksi item daftar: bullet (• / - ) atau penomoran (1. / a. / a))
            $isListItem = false;
            $marker = '';
            $body = $rest;

            if (preg_match('/^(•|-)\s+(.*)$/u', $rest, $m) === 1) {
                $isListItem = true;
                $marker = '•';
                $body = $m[2];
            } elseif (preg_match('/^([0-9]{1,3}[\.\)]|[a-zA-Z][\.\)])\s+(.*)$/u', $rest, $m) === 1) {
                $isListItem = true;
                $marker = $m[1];
                $body = $m[2];
            }

            $formattedBody = self::formatInline($body);

            if ($isListItem) {
                $padPx = 20 + ($indentLevel * 22);
                $htmlParts[] = '<div class="rt-list-item" style="padding-left: ' . $padPx . 'px; text-indent: -20px;">'
                    . '<span class="rt-marker">' . e($marker) . '</span> '
                    . $formattedBody
                    . '</div>';
            } else {
                $tabSpans = $indentLevel > 0 ? str_repeat('<span class="rt-tab"></span>', $indentLevel) : '';
                $htmlParts[] = '<div class="rt-line">' . $tabSpans . $formattedBody . '</div>';
            }
        }

        return implode('', $htmlParts);
    }

    /**
     * Escape HTML terlebih dahulu, lalu ubah penanda **tebal** dan *miring* yang aman.
     */
    protected static function formatInline(string $line): string
    {
        $escaped = e($line);
        // **bold**
        $escaped = (string) preg_replace('/\*\*(.+?)\*\*/u', '<strong>$1</strong>', $escaped);
        // *italic* (tidak menimpa **bold** yang sudah diganti)
        $escaped = (string) preg_replace('/(?<!\*)\*(?!\*)(.+?)(?<!\*)\*(?!\*)/u', '<em>$1</em>', $escaped);

        return $escaped;
    }
}
