<?php

namespace App\Services;

use HTMLPurifier;
use HTMLPurifier_Config;

/**
 * Sanitasi HTML dari rich text editor (CKEditor) sebelum disimpan atau
 * ditampilkan. Mencegah stored XSS karena konten HTML dirender mentah
 * oleh frontend (dangerouslySetInnerHTML).
 */
class HtmlSanitizer
{
    private ?HTMLPurifier $purifier = null;

    public function clean(?string $html): ?string
    {
        if ($html === null || trim($html) === '') {
            return $html;
        }

        return $this->purifier()->purify($html);
    }

    private function purifier(): HTMLPurifier
    {
        if ($this->purifier !== null) {
            return $this->purifier;
        }

        $config = HTMLPurifier_Config::createDefault();
        $config->set('Core.Encoding', 'UTF-8');

        $cacheDir = storage_path('framework/cache/purifier');
        if (! is_dir($cacheDir)) {
            @mkdir($cacheDir, 0777, true);
        }
        $config->set('Cache.SerializerPath', $cacheDir);

        // Tag yang dihasilkan CKEditor dan aman untuk ditampilkan.
        $config->set('HTML.Allowed', implode(',', [
            'p[style]', 'br', 'span[style]', 'div[style]',
            'strong', 'b', 'em', 'i', 'u', 's', 'sub', 'sup',
            'blockquote', 'h1[style]', 'h2[style]', 'h3[style]', 'h4[style]', 'h5[style]', 'h6[style]',
            'ul', 'ol', 'li[style]',
            'a[href|title|target|rel]',
            'img[src|alt|title|width|height]',
            'table', 'thead', 'tbody', 'tfoot', 'tr', 'th[colspan|rowspan|style]', 'td[colspan|rowspan|style]',
            'pre', 'code', 'hr',
        ]));

        $config->set('URI.AllowedSchemes', ['http' => true, 'https' => true, 'mailto' => true]);
        $config->set('Attr.AllowedFrameTargets', ['_blank']);
        $config->set('AutoFormat.RemoveEmpty', false);

        return $this->purifier = new HTMLPurifier($config);
    }
}
