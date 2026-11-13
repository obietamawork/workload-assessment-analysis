<?php

namespace App\Services\Ai\Validation;

/**
 * Memeriksa jawaban grouping: setiap aktivitas masuk tepat satu grup,
 * tidak ada kode asing, dan kode grup unik berformat snake_case.
 */
final class GroupingValidator
{
    private const GROUP_CODE = '/^[a-z][a-z0-9_]{1,49}$/';

    /**
     * @param  array<mixed>  $json
     * @param  list<string>  $expectedCodes
     * @return list<string>
     */
    public function validate(array $json, array $expectedCodes): array
    {
        $groups = $json['groups'] ?? null;
        if (! is_array($groups) || ! array_is_list($groups) || $groups === []) {
            return ['Field "groups" harus berupa daftar grup yang tidak kosong.'];
        }

        $errors = [];
        $expected = array_flip($expectedCodes);
        $groupCodes = [];
        $placed = [];

        foreach ($groups as $index => $group) {
            $label = 'Grup ke-'.($index + 1);

            if (! is_array($group)) {
                $errors[] = "{$label} bukan objek.";

                continue;
            }

            $code = $group['code'] ?? null;
            if (! is_string($code) || ! preg_match(self::GROUP_CODE, $code)) {
                $errors[] = "{$label}: code harus snake_case bahasa Inggris (huruf kecil, angka, garis bawah; 2–50 karakter), bukan \"".Text::preview($code).'".';
            } elseif (isset($groupCodes[$code])) {
                $errors[] = "Kode grup {$code} dipakai lebih dari sekali.";
            } else {
                $groupCodes[$code] = true;
            }

            if (! Text::lengthBetween($group['name'] ?? null, 3, 80)) {
                $errors[] = "{$label}: name harus 3–80 karakter.";
            }

            if (! Text::lengthBetween($group['description'] ?? null, 5, 300)) {
                $errors[] = "{$label}: description harus 5–300 karakter.";
            }

            $members = $group['activity_codes'] ?? null;
            if (! is_array($members) || $members === []) {
                $errors[] = "{$label}: activity_codes tidak boleh kosong.";

                continue;
            }

            foreach ($members as $member) {
                if (! is_string($member) || ! isset($expected[$member])) {
                    $errors[] = 'Kode aktivitas tidak dikenal: '.Text::preview($member).'.';
                } elseif (isset($placed[$member])) {
                    $errors[] = "Aktivitas {$member} masuk lebih dari satu grup.";
                } else {
                    $placed[$member] = true;
                }
            }
        }

        foreach ($expectedCodes as $code) {
            if (! isset($placed[$code])) {
                $errors[] = "Aktivitas {$code} belum masuk grup mana pun.";
            }
        }

        return $errors;
    }
}
