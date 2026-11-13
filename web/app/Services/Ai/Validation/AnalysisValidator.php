<?php

namespace App\Services\Ai\Validation;

use App\Enums\AutomationLevel;

/**
 * Memeriksa jawaban analisis satu grup: setiap anggota dinilai tepat sekali,
 * level hanya high/medium/low, dan alasan serta rekomendasinya masuk akal panjangnya.
 */
final class AnalysisValidator
{
    /**
     * @param  array<mixed>  $json
     * @param  list<string>  $memberCodes
     * @return list<string>
     */
    public function validate(array $json, array $memberCodes): array
    {
        $assessments = $json['assessments'] ?? null;
        if (! is_array($assessments) || ! array_is_list($assessments) || $assessments === []) {
            return ['Field "assessments" harus berupa daftar penilaian yang tidak kosong.'];
        }

        $errors = [];
        $members = array_flip($memberCodes);
        $seen = [];

        foreach ($assessments as $index => $item) {
            $code = is_array($item) ? ($item['activity_code'] ?? null) : null;
            $label = is_string($code) ? "Aktivitas {$code}" : 'Penilaian ke-'.($index + 1);

            if (! is_string($code) || ! isset($members[$code])) {
                $errors[] = 'Kode aktivitas tidak dikenal atau bukan anggota grup: '.Text::preview($code).'.';

                continue;
            }

            if (isset($seen[$code])) {
                $errors[] = "{$label} dinilai lebih dari sekali.";

                continue;
            }
            $seen[$code] = true;

            if (! is_string($item['automation_level'] ?? null) || AutomationLevel::tryFrom($item['automation_level']) === null) {
                $errors[] = "{$label}: automation_level hanya boleh high, medium, atau low.";
            }

            if (! Text::lengthBetween($item['reason'] ?? null, 10, 300)) {
                $errors[] = "{$label}: reason harus 10–300 karakter.";
            }

            if (! Text::lengthBetween($item['recommendation'] ?? null, 10, 300)) {
                $errors[] = "{$label}: recommendation harus 10–300 karakter.";
            }
        }

        foreach ($memberCodes as $code) {
            if (! isset($seen[$code])) {
                $errors[] = "Aktivitas {$code} belum dinilai.";
            }
        }

        return $errors;
    }
}
