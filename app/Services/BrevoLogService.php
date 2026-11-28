<?php

namespace App\Services;

use App\Models\EmailSmtpSetting;
use Illuminate\Support\Facades\Http;

class BrevoLogService
{
    public function fetchEvents(array $filters = []): array
    {
        $key = EmailSmtpSetting::query()->where('context', 'notifications')->first()?->getBrevoApiKeyDecrypted();
        if (!$key) {
            return ['success' => false, 'data' => [], 'error' => 'Brevo API Key belum diatur.'];
        }

        $params = array_filter([
            'limit' => min((int) ($filters['limit'] ?? 50), 500),
            'offset' => (int) ($filters['offset'] ?? 0),
            'email' => $filters['recipient'] ?? null,
            'event' => $filters['event'] ?? null,
            'startDate' => $filters['begin'] ?? null,
            'endDate' => $filters['end'] ?? null,
        ], fn ($value) => $value !== null && $value !== '');

        try {
            $response = Http::withHeaders(['api-key' => $key, 'accept' => 'application/json'])
                ->timeout(15)
                ->get('https://api.brevo.com/v3/smtp/statistics/events', $params);

            if ($response->status() === 401) {
                return ['success' => false, 'data' => [], 'error' => 'Brevo menolak autentikasi (HTTP 401). API key yang tersimpan tidak diterima. Simpan ulang API key dari akun Brevo yang benar; pastikan memakai API key, bukan SMTP key.'];
            }

            if ($response->failed()) {
                $details = $response->json('message') ?? $response->json('code');
                $error = 'Brevo API menolak permintaan (HTTP '.$response->status().').';
                if (is_string($details) && $details !== '') {
                    $error .= ' '.$details;
                }

                return ['success' => false, 'data' => [], 'error' => $error];
            }

            $data = $response->json();
            $items = $data['events'] ?? $data ?? [];
            if (!is_array($items)) {
                $items = [];
            }

            return ['success' => true, 'data' => array_map(fn (array $event) => [
                'id' => $event['messageId'] ?? $event['uuid'] ?? null,
                'event' => $event['event'] ?? 'unknown',
                'datetime' => $event['date'] ?? null,
                'timestamp' => isset($event['date']) ? strtotime($event['date']) : 0,
                'recipient' => $event['email'] ?? null,
                'sender' => $event['from'] ?? null,
                'subject' => $event['subject'] ?? null,
                'reason' => $event['reason'] ?? null,
                'description' => $event['reason'] ?? $event['tag'] ?? null,
                '_context' => 'brevo',
            ], array_values(array_filter($items, 'is_array'))), 'error' => null];
        } catch (\Throwable $e) {
            report($e);
            return ['success' => false, 'data' => [], 'error' => 'Gagal menghubungi Brevo API.'];
        }
    }

    public function testConnection(): array
    {
        $result = $this->fetchEvents(['limit' => 1]);
        return ['success' => $result['success'], 'message' => $result['success'] ? 'Koneksi Brevo berhasil.' : $result['error']];
    }
}
