<?php

declare(strict_types=1);

namespace SmileIdentity\Generated\Models;

/** HTTP 200 response from POST /v3/services/id_number_rate_limit_reset. */
final class RateLimitResetResponse
{
    public function __construct(
        public readonly string $message,
        public readonly string $status,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            message: isset($data['message']) ? (string) $data['message'] : '',
            status: isset($data['status']) ? (string) $data['status'] : '',
        );
    }
}
