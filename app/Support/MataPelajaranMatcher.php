<?php

namespace App\Support;

class MataPelajaranMatcher
{
    /**
     * @var array<string, string>
     */
    private const ALIASES = [
        'akl' => 'akuntansi dan keuangan lembaga',
        'ddakl' => 'dasar dasar akuntansi dan keuangan lembaga',
        'ddto' => 'dasar dasar teknik otomotif',
        'kka' => 'koding dan kecerdasan artificial',
        'artifisial' => 'artificial',
        'kik' => 'kreativitas inovasi dan kewirausahaan',
        'ipas' => 'projek ilmu pengetahuan alam dan sosial',
        'pipas' => 'projek ilmu pengetahuan alam dan sosial',
        'paibp' => 'pendidikan agama islam dan budi pekerti',
        'pjok' => 'pendidikan jasmani olahraga dan kesehatan',
        'layanan' => 'pelayanan',
    ];

    /**
     * @var array<string, string>
     */
    private const CURRICULUM_CODES = [
        'dasar dasar akuntansi dan keuangan lembaga' => 'KJ05.b',
        'dasar dasar teknik otomotif' => 'KJ05.a',
        'koding dan kecerdasan artificial' => 'KJ06.a',
        'kreativitas inovasi dan kewirausahaan' => 'KJ08',
        'pelayanan farmasi' => 'KJ06.d',
    ];

    public static function normalize(string $name): string
    {
        $withoutParentheticalText = preg_replace('/\s*\([^)]*\)/u', ' ', $name) ?? $name;
        $tokens = preg_split(
            '/[^\p{L}\p{N}]+/u',
            mb_strtolower($withoutParentheticalText),
            -1,
            PREG_SPLIT_NO_EMPTY,
        ) ?: [];
        $normalizedTokens = [];

        foreach ($tokens as $token) {
            if ($token === 'artifisial') {
                $normalizedTokens[] = 'artificial';

                continue;
            }

            if (! array_key_exists($token, self::ALIASES)) {
                $normalizedTokens[] = $token;

                continue;
            }

            $aliasTokens = explode(' ', self::ALIASES[$token]);
            $currentName = implode(' ', $normalizedTokens);
            $aliasName = self::ALIASES[$token];

            if ($token === 'ipas' || $token === 'pipas') {
                if ($currentName === 'projek') {
                    array_push($normalizedTokens, ...array_slice($aliasTokens, 1));

                    continue;
                }
            }

            if ($currentName === $aliasName || str_ends_with($currentName, ' '.$aliasName)) {
                continue;
            }

            array_push($normalizedTokens, ...$aliasTokens);
        }

        return implode(' ', $normalizedTokens);
    }

    public static function matches(string $firstName, string $secondName): bool
    {
        $firstKey = self::normalize($firstName);

        return $firstKey !== '' && $firstKey === self::normalize($secondName);
    }

    public static function isImportedCode(string $code): bool
    {
        return str_starts_with(mb_strtoupper(trim($code)), 'IMP-');
    }

    public static function curriculumCode(string $name): ?string
    {
        return self::CURRICULUM_CODES[self::normalize($name)] ?? null;
    }
}
