<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class OneSignalService
{
    private const API_URL = 'https://api.onesignal.com/notifications';

    public function sendToUser(int|string $userId, string $title, string $message, string $url): void
    {
        $appId = config('services.onesignal.app_id');
        $restApiKey = config('services.onesignal.rest_api_key');

        if (! filled($appId) || ! filled($restApiKey)) {
            throw new RuntimeException('Konfigurasi OneSignal belum lengkap.');
        }

        Http::withHeaders([
            'Authorization' => "Key {$restApiKey}",
        ])
            ->acceptJson()
            ->connectTimeout(3)
            ->timeout(10)
            ->post(self::API_URL, [
                'app_id' => $appId,
                'include_aliases' => [
                    'external_id' => [(string) $userId],
                ],
                'target_channel' => 'push',
                'headings' => [
                    'id' => $title,
                ],
                'contents' => [
                    'id' => $message,
                ],
                'url' => $url,
            ])
            ->throw();
    }
}
