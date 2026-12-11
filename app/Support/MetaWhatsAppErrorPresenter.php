<?php

namespace App\Support;

/**
 * Ubah error Graph/WhatsApp Meta jadi pesan yang bisa dibaca di Omnichannel.
 */
class MetaWhatsAppErrorPresenter
{
    /**
     * @return array{
     *   code: int|null,
     *   category: string,
     *   title: string,
     *   message: string,
     *   action: string|null,
     *   raw: string|null
     * }
     */
    public static function fromExceptionMessage(string $exceptionMessage): array
    {
        $raw = trim($exceptionMessage);
        $json = self::extractJsonObject($raw);
        if ($json !== null) {
            return self::fromGraphErrorPayload($json, $raw);
        }

        $lower = mb_strtolower($raw);
        if (str_contains($lower, 'credentials are not configured') || str_contains($lower, 'access_token')) {
            return self::explain(190, 'Token WhatsApp belum dikonfigurasi', null, $raw);
        }

        return self::explain(null, null, $raw !== '' ? $raw : null, $raw);
    }

    /**
     * @param  list<array<string, mixed>>|array<string, mixed>  $errors
     * @return array{
     *   code: int|null,
     *   category: string,
     *   title: string,
     *   message: string,
     *   action: string|null,
     *   raw: string|null
     * }
     */
    public static function fromDeliveryErrors(array $errors): array
    {
        $first = $errors;
        if (array_is_list($errors)) {
            $first = $errors[0] ?? [];
        }

        if (! is_array($first) || $first === []) {
            return self::explain(null, 'Pesan gagal terkirim', null, null);
        }

        return self::fromGraphErrorPayload(['error' => $first], json_encode($first, JSON_UNESCAPED_UNICODE) ?: null);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{
     *   code: int|null,
     *   category: string,
     *   title: string,
     *   message: string,
     *   action: string|null,
     *   raw: string|null
     * }
     */
    public static function fromGraphErrorPayload(array $payload, ?string $raw = null): array
    {
        $error = is_array($payload['error'] ?? null) ? $payload['error'] : $payload;

        $code = isset($error['code']) ? (int) $error['code'] : null;
        $subcode = isset($error['error_subcode']) ? (int) $error['error_subcode'] : null;
        $title = isset($error['title']) ? trim((string) $error['title']) : null;
        $message = isset($error['message']) ? trim((string) $error['message']) : null;
        $details = null;
        if (is_array($error['error_data'] ?? null)) {
            $details = isset($error['error_data']['details'])
                ? trim((string) $error['error_data']['details'])
                : null;
        }

        return self::explain($code, $title ?: $message, $details ?: $message, $raw, $subcode);
    }

    /**
     * @return array{
     *   code: int|null,
     *   category: string,
     *   title: string,
     *   message: string,
     *   action: string|null,
     *   raw: string|null
     * }
     */
    public static function explain(
        ?int $code,
        ?string $title,
        ?string $details,
        ?string $raw = null,
        ?int $subcode = null
    ): array {
        $mapped = match (true) {
            in_array($code, [190, 102, 463], true) || $subcode === 467 => [
                'category' => 'token',
                'title' => 'Token WhatsApp API sudah tidak valid / expired',
                'message' => 'Balasan gagal karena access token Meta sudah logout atau kedaluwarsa. Generate ulang System User token app YMSoft ERP, update META_WHATSAPP_ACCESS_TOKEN di server, lalu jalankan php artisan config:clear.',
                'action' => 'Perbarui token di Meta Business → System Users, lalu update .env server.',
            ],
            $code === 131042 => [
                'category' => 'billing',
                'title' => 'Billing WhatsApp Business belum beres',
                'message' => 'Pesan sudah diterima Meta tapi gagal dikirim ke pelanggan karena masalah pembayaran / eligibility akun WA (error 131042). Cek metode bayar & invoice di Meta Billing Hub / WhatsApp Manager.',
                'action' => 'Buka business.facebook.com/billing_hub dan selesaikan pembayaran WABA Justus Steakhouse.',
            ],
            $code === 131047 => [
                'category' => 'window',
                'title' => 'Jendela balas 24 jam sudah habis',
                'message' => 'Pelanggan belum chat dalam 24 jam terakhir, jadi pesan bebas tidak boleh dikirim. Gunakan template resmi WhatsApp (HSM) atau tunggu pelanggan membalas dulu.',
                'action' => 'Kirim via template resmi / broadcast, atau minta pelanggan chat ulang.',
            ],
            $code === 131026 => [
                'category' => 'undeliverable',
                'title' => 'Nomor tidak bisa menerima WhatsApp',
                'message' => 'Meta menolak pengiriman ke nomor ini (undeliverable). Cek apakah nomor aktif WhatsApp dan formatnya benar.',
                'action' => null,
            ],
            in_array($code, [130429, 80007, 4], true) || $code === 131048 => [
                'category' => 'rate',
                'title' => 'Limit pengiriman WhatsApp',
                'message' => 'Pengiriman ditahan karena rate limit / kualitas pesan. Tunggu beberapa saat lalu coba lagi.',
                'action' => null,
            ],
            in_array($code, [10, 200, 3], true) => [
                'category' => 'permission',
                'title' => 'Izin WhatsApp API kurang',
                'message' => 'Token tidak punya permission yang cukup (mis. whatsapp_business_messaging / whatsapp_business_management). Generate ulang token dengan izin yang benar.',
                'action' => 'Centang whatsapp_business_messaging + whatsapp_business_management saat Buat token.',
            ],
            default => null,
        };

        if ($mapped === null) {
            $fallbackTitle = $title && $title !== ''
                ? $title
                : 'Gagal kirim WhatsApp';
            $fallbackMessage = $details && $details !== ''
                ? $details
                : ($title && $title !== '' ? $title : 'Terjadi error dari Meta WhatsApp API.');
            if ($code !== null) {
                $fallbackMessage .= ' (kode '.$code.')';
            }

            $mapped = [
                'category' => 'unknown',
                'title' => $fallbackTitle,
                'message' => $fallbackMessage,
                'action' => null,
            ];
        }

        return [
            'code' => $code,
            'category' => $mapped['category'],
            'title' => $mapped['title'],
            'message' => $mapped['message'],
            'action' => $mapped['action'],
            'raw' => $raw,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private static function extractJsonObject(string $raw): ?array
    {
        $start = strpos($raw, '{');
        if ($start === false) {
            return null;
        }

        $json = substr($raw, $start);
        $decoded = json_decode($json, true);

        return is_array($decoded) ? $decoded : null;
    }
}
