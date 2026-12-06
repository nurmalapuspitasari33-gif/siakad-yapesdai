<?php

namespace App\Support;

class TemporaryPasswordGenerator
{
    private const CHARACTERS = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789';

    private const LENGTH = 8;

    public function generate(): string
    {
        do {
            $password = '';

            for ($index = 0; $index < self::LENGTH; $index++) {
                $password .= self::CHARACTERS[random_int(0, strlen(self::CHARACTERS) - 1)];
            }
        } while (preg_match('/[A-Za-z]/', $password) !== 1 || preg_match('/[0-9]/', $password) !== 1);

        return $password;
    }
}
