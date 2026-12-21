<?php

declare(strict_types=1);

namespace SmileIdentity\Generated\Models;

use SmileIdentity\Helpers\ResponseHeader;

/**
 * HTTP 200 response from POST /v3/enhanced_kyc/sync: the verification result,
 * identical to the payload the async Enhanced KYC callback delivers. The
 * documented fields are typed; the whole body is also kept in $data.
 */
final class EnhancedKycResult
{
    /**
     * @param array<string, mixed> $data the whole response body, including
     *     fields not typed here
     * @param string|null $jobId the Smile job id, from the SmileID-Job-ID
     *     response header, or the body's job_id when the header is absent
     * @param string|null $userId from the User-ID response header, or the
     *     body's user_id when the header is absent
     * @param string|null $responseSignature the Response-Signature header, for
     *     your own webhook signature check
     * @param string|null $responseTimestamp the Response-Timestamp header the
     *     signature was computed against
     * @param string|null $createdAt when the verification started
     * @param string|null $completedAt when it reached its outcome
     * @param string|null $product always enhanced_kyc
     * @param array<string, mixed>|null $partnerParams the request's
     *     partner_params, echoed back
     * @param EnhancedKycIdFields|null $idFields what the ID authority
     *     returned; null on block and error outcomes
     * @param array<string, mixed>|null $userProvidedInfo the identity details
     *     submitted with the request, echoed back
     * @param array<string, mixed>|null $consent the ISO 27560 consent record
     * @param array<string, mixed>|null $antifraud fraud risk score and
     *     triggered indicator groups; null when none was scored
     * @param array<string, mixed>|null $deviceSignals device signals for the
     *     job; `device_details` holds the IP address sent with the request and
     *     where it was, and is null when the request sent none
     */
    public function __construct(
        public readonly string $status,
        public readonly string $message,
        public readonly ?string $reason,
        public readonly ?string $jobId,
        public readonly ?string $userId,
        public readonly ?string $kycReceipt,
        public readonly array $data,
        public readonly ?string $responseSignature = null,
        public readonly ?string $responseTimestamp = null,
        public readonly ?string $createdAt = null,
        public readonly ?string $completedAt = null,
        public readonly ?string $product = null,
        public readonly ?array $partnerParams = null,
        public readonly ?EnhancedKycIdFields $idFields = null,
        public readonly ?array $userProvidedInfo = null,
        public readonly ?array $consent = null,
        public readonly ?array $antifraud = null,
        public readonly ?array $deviceSignals = null,
    ) {
    }

    /**
     * @param array<string, mixed> $data the decoded response body
     * @param array<string, string> $headers the response headers; names are
     *     matched case-insensitively and blank values count as absent
     */
    public static function fromArray(array $data, array $headers = []): self
    {
        return new self(
            status: (string) ($data['status'] ?? ''),
            message: (string) ($data['message'] ?? ''),
            reason: isset($data['reason']) ? (string) $data['reason'] : null,
            jobId: ResponseHeader::get($headers, 'SmileID-Job-ID')
                ?? (isset($data['job_id']) ? (string) $data['job_id'] : null),
            userId: ResponseHeader::get($headers, 'User-ID')
                ?? (isset($data['user_id']) ? (string) $data['user_id'] : null),
            kycReceipt: isset($data['kyc_receipt']) ? (string) $data['kyc_receipt'] : null,
            data: $data,
            responseSignature: ResponseHeader::get($headers, 'Response-Signature'),
            responseTimestamp: ResponseHeader::get($headers, 'Response-Timestamp'),
            createdAt: isset($data['created_at']) ? (string) $data['created_at'] : null,
            completedAt: isset($data['completed_at']) ? (string) $data['completed_at'] : null,
            product: isset($data['product']) ? (string) $data['product'] : null,
            partnerParams: self::object($data['partner_params'] ?? null),
            idFields: isset($data['id_fields']) && is_array($data['id_fields'])
                ? EnhancedKycIdFields::fromArray($data['id_fields'])
                : null,
            userProvidedInfo: self::object($data['user_provided_info'] ?? null),
            consent: self::object($data['consent'] ?? null),
            antifraud: self::object($data['antifraud'] ?? null),
            deviceSignals: self::object($data['device_signals'] ?? null),
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    private static function object(mixed $value): ?array
    {
        /** @var array<string, mixed>|null */
        return is_array($value) ? $value : null;
    }
}
