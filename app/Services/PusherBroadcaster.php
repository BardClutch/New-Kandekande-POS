<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PusherBroadcaster
{
    public const CHANNEL_DAPUR = 'private-kandakande-dapur';

    public static function isConfigured(): bool
    {
        return !empty(config('services.pusher.app_id'))
            && !empty(config('services.pusher.key'))
            && !empty(config('services.pusher.secret'))
            && !empty(config('services.pusher.cluster'));
    }

    /**
     * Ambil konfigurasi publik yang aman dikirim ke browser (tanpa secret/app_id).
     */
    public static function clientConfig(): array
    {
        return [
            'enabled' => self::isConfigured(),
            'key' => (string) config('services.pusher.key', ''),
            'cluster' => (string) config('services.pusher.cluster', 'ap1'),
            'channel' => self::CHANNEL_DAPUR,
        ];
    }

    /**
     * Buat token otorisasi HMAC-SHA256 untuk Private Channel Pusher.
     */
    public static function authorizePrivateChannel(string $socketId, string $channelName): ?array
    {
        if (!self::isConfigured()) {
            return null;
        }

        $key = (string) config('services.pusher.key');
        $secret = (string) config('services.pusher.secret');
        $signature = hash_hmac('sha256', $socketId . ':' . $channelName, $secret);

        return [
            'auth' => $key . ':' . $signature,
        ];
    }

    /**
     * Kirim event real-time ke Pusher Channels melalui HTTP REST API resmi.
     */
    public static function trigger(string $channel, string $event, array $payload): bool
    {
        if (!self::isConfigured()) {
            return false;
        }

        try {
            $appId = (string) config('services.pusher.app_id');
            $key = (string) config('services.pusher.key');
            $secret = (string) config('services.pusher.secret');
            $cluster = (string) config('services.pusher.cluster', 'ap1');

            $body = json_encode([
                'name' => $event,
                'channels' => [$channel],
                'data' => json_encode($payload, JSON_UNESCAPED_UNICODE),
            ], JSON_UNESCAPED_UNICODE);

            if ($body === false) {
                return false;
            }

            $path = "/apps/{$appId}/events";
            $params = [
                'auth_key' => $key,
                'auth_timestamp' => (string) time(),
                'auth_version' => '1.0',
                'body_md5' => md5($body),
            ];
            ksort($params);

            $queryString = http_build_query($params, '', '&', PHP_QUERY_RFC3986);
            $stringToSign = "POST\n{$path}\n{$queryString}";
            $signature = hash_hmac('sha256', $stringToSign, $secret);

            $url = "https://api-{$cluster}.pusher.com{$path}?{$queryString}&auth_signature={$signature}";

            $response = Http::timeout(3)
                ->withBody($body, 'application/json')
                ->post($url);

            if (!$response->successful()) {
                Log::warning('Pusher broadcast gagal', [
                    'status' => $response->status(),
                    'event' => $event,
                ]);
                return false;
            }

            return true;
        } catch (\Throwable $e) {
            Log::warning('Pusher broadcast error: ' . $e->getMessage());
            return false;
        }
    }
}
