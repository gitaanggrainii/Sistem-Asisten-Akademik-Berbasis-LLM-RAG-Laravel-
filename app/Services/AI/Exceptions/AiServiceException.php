<?php

namespace App\Services\AI\Exceptions;

use RuntimeException;
use Throwable;

/**
 * Semua kegagalan saat berkomunikasi dengan layanan AI dibungkus ke exception ini,
 * sehingga controller cukup menangkap satu tipe dan menampilkan pesan yang ramah.
 */
class AiServiceException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly ?int $status = null,
        public readonly ?string $errorCode = null,
        public readonly array $context = [],
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, $status ?? 0, $previous);
    }

    public static function connection(string $endpoint, Throwable $previous): self
    {
        return new self(
            "Tidak dapat terhubung ke layanan AI ({$endpoint}). Pastikan server FastAPI berjalan dan AI_BASE_URL benar.",
            errorCode: 'connection_failed',
            context: ['endpoint' => $endpoint],
            previous: $previous,
        );
    }

    public static function fromResponse(string $endpoint, int $status, ?array $body): self
    {
        $detail = $body['error']['message'] ?? $body['detail'] ?? $body['message'] ?? null;
        $detail = is_string($detail) ? $detail : null;

        $message = match (true) {
            $status === 401, $status === 403 => 'Layanan AI menolak permintaan (API key tidak valid).',
            $status === 404 => 'Resource tidak ditemukan di layanan AI.',
            $status === 409 => $detail ?? 'Permintaan bentrok dengan proses yang sedang berjalan di layanan AI.',
            $status === 422 => 'Data yang dikirim ke layanan AI tidak valid'.($detail ? ": {$detail}" : '.'),
            $status === 429 => 'Layanan AI sedang sibuk (rate limit). Coba lagi sebentar lagi.',
            $status >= 500 => 'Layanan AI mengalami kesalahan internal'.($detail ? ": {$detail}" : '.'),
            default => $detail ?? "Layanan AI mengembalikan status {$status}.",
        };

        return new self(
            $message,
            status: $status,
            errorCode: $body['error']['code'] ?? null,
            context: ['endpoint' => $endpoint, 'body' => $body],
        );
    }

    public static function invalidResponse(string $endpoint, string $reason): self
    {
        return new self(
            "Respons layanan AI tidak sesuai kontrak ({$endpoint}): {$reason}",
            errorCode: 'invalid_response',
            context: ['endpoint' => $endpoint],
        );
    }
}
