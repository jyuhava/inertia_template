<?php

namespace App\Casts;

use App\Services\HtmlSanitizer;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;

/**
 * Cast HTML rich text: disanitasi saat ditulis DAN saat dibaca, sehingga
 * data lama yang mungkin sudah terlanjur kotor juga aman ditampilkan.
 */
class SanitizedHtml implements CastsAttributes
{
    public function get($model, string $key, $value, array $attributes): ?string
    {
        return $value === null ? null : app(HtmlSanitizer::class)->clean((string) $value);
    }

    public function set($model, string $key, $value, array $attributes): ?string
    {
        return $value === null ? null : app(HtmlSanitizer::class)->clean((string) $value);
    }
}
