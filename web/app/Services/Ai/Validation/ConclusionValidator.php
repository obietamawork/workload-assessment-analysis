<?php

namespace App\Services\Ai\Validation;

/**
 * Memeriksa jawaban kesimpulan: ringkasan tanpa angka (angka milik program),
 * dan prioritas hanya berisi kode dari fakta, tanpa duplikat, dalam batas jumlah.
 */
final class ConclusionValidator
{
    /**
     * @param  array<mixed>  $json
     * @param  list<string>  $allowedCodes
     * @return list<string>
     */
    public function validate(array $json, array $allowedCodes, int $maxPriorities): array
    {
        $errors = [];
        $summary = $json['summary'] ?? null;

        if (! Text::lengthBetween($summary, 50, 1200)) {
            $errors[] = 'summary harus 50–1200 karakter.';
        } elseif (preg_match('/\d/u', $summary)) {
            $errors[] = 'summary tidak boleh berisi angka atau digit; angka ditampilkan oleh program.';
        }

        $priorities = $json['priorities'] ?? null;
        if (! is_array($priorities) || ! array_is_list($priorities) || $priorities === []) {
            $errors[] = 'priorities harus berisi minimal satu prioritas.';

            return $errors;
        }

        if (count($priorities) > $maxPriorities) {
            $errors[] = "priorities maksimal {$maxPriorities} item.";
        }

        $allowed = array_flip($allowedCodes);
        $seen = [];

        foreach ($priorities as $index => $priority) {
            $code = is_array($priority) ? ($priority['code'] ?? null) : null;
            $label = 'Prioritas ke-'.($index + 1);

            if (! is_string($code) || ! isset($allowed[$code])) {
                $errors[] = "{$label}: code tidak ada di daftar fakta: ".Text::preview($code).'.';
            } elseif (isset($seen[$code])) {
                $errors[] = "{$label}: code {$code} sudah dipakai di prioritas lain.";
            } else {
                $seen[$code] = true;
            }

            if (! Text::lengthBetween(is_array($priority) ? ($priority['reason'] ?? null) : null, 10, 300)) {
                $errors[] = "{$label}: reason harus 10–300 karakter.";
            }
        }

        return $errors;
    }
}
