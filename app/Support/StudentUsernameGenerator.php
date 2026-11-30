<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Str;

class StudentUsernameGenerator
{
    public function generate(string $name, ?int $ignoreUserId = null): string
    {
        $normalizedName = Str::lower(Str::transliterate($name));
        $normalizedName = preg_replace('/[^a-z0-9]+/', ' ', $normalizedName) ?? '';
        $words = array_values(array_filter(explode(' ', trim($normalizedName))));

        $baseUsername = count($words) > 1
            ? $words[0].'.'.substr($words[count($words) - 1], 0, 1)
            : ($words[0] ?? 'siswa');
        $baseUsername = substr($baseUsername, 0, 50);

        $username = $baseUsername;
        $suffix = 2;

        while (User::query()
            ->where('username', $username)
            ->when($ignoreUserId !== null, fn ($query) => $query->where('id', '!=', $ignoreUserId))
            ->exists()) {
            $suffixText = (string) $suffix++;
            $username = substr($baseUsername, 0, 50 - strlen($suffixText)).$suffixText;
        }

        return $username;
    }
}
