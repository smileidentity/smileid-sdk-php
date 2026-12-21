<?php

declare(strict_types=1);

namespace SmileIdentity\Client\Resources;

use SmileIdentity\Client\Config;
use SmileIdentity\Client\Transport;
use SmileIdentity\Consent;
use SmileIdentity\Errors\ValidationError;
use SmileIdentity\Generated\Models\AcceptedResponse;
use SmileIdentity\Generated\Operations\Operations;
use SmileIdentity\Helpers\BinaryInput;
use SmileIdentity\Helpers\Url;
use SmileIdentity\Helpers\UserDetails;

/**
 * biometric.enroll → POST /v3/registration
 * biometric.authenticate → POST /v3/authentication (user_id in body)
 * biometric.compare → POST /v3/compare (user_id optional in body)
 */
final class BiometricResource
{
    public function __construct(
        private readonly Transport $transport,
        private readonly Config $config,
    ) {
    }

    /**
     * user_id goes in the body. With `allowNewEnroll: true` a passing job
     * replaces the enrolled user's selfie; it needs `userId` and is bound into
     * this job's token, never sent in the body.
     *
     * @param BinaryInput|string|resource $selfieImage
     * @param array<int, BinaryInput|string|resource> $livenessImages 6–8 images
     * @param array<string, mixed> $userDetails
     * @param bool|null $allowNewEnroll only a literal true grants; requires userId
     * @param array<string, mixed>|null $partnerParams
     * @param array<int, mixed>|null $metadata
     * @param list<array{name: string, value: string}>|null $deviceDetails the end user's device details, as your server saw them; Smile ID reads only the `ip` entry. Send either this or `metadata`, not both
     */
    public function enroll(
        mixed $selfieImage,
        array $livenessImages,
        Consent $consent,
        array $userDetails,
        mixed $allowNewEnroll = null,
        ?string $callbackUrl = null,
        int|float|null $sandboxResult = null,
        ?array $partnerParams = null,
        ?array $metadata = null,
        ?string $userId = null,
        ?array $deviceDetails = null,
    ): AcceptedResponse {
        UserDetails::validate($userDetails);
        Url::requireHttpsCallback($callbackUrl);

        self::requireUserIdForAllowNewEnroll($allowNewEnroll, $userId);

        $data = Operations::registration($allowNewEnroll === true ? $this->transport->withAllowNewEnrollGrant() : $this->transport, [
            'sandbox_result' => $sandboxResult,
            'callback_url' => $callbackUrl ?? $this->config->defaultCallbackUrl,
            'selfie_image' => $selfieImage,
            'liveness_images' => $livenessImages,
            'user_details' => $userDetails,
            'consent' => $consent,
            'partner_params' => $partnerParams,
            'metadata' => $metadata,
            'device_details' => $deviceDetails,
        ], $userId);

        return AcceptedResponse::fromArray($data);
    }

    /**
     * @param array<string, mixed> $userDetails
     * @param BinaryInput|string|resource|null $selfieImage required; null raises ValidationError
     * @param array<int, BinaryInput|string|resource> $livenessImages 6–8 images
     * @param array<string, mixed>|null $partnerParams
     * @param array<int, mixed>|null $metadata
     * @param list<array{name: string, value: string}>|null $deviceDetails the end user's device details, as your server saw them; Smile ID reads only the `ip` entry. Send either this or `metadata`, not both
     */
    public function authenticate(
        string $userId,
        Consent $consent,
        array $userDetails,
        mixed $selfieImage,
        array $livenessImages,
        ?string $callbackUrl = null,
        int|float|null $sandboxResult = null,
        ?array $partnerParams = null,
        ?array $metadata = null,
        ?array $deviceDetails = null,
    ): AcceptedResponse {
        UserDetails::validate($userDetails);
        Url::requireHttpsCallback($callbackUrl);

        if ($selfieImage === null || $livenessImages === []) {
            throw new ValidationError('selfie_image and liveness_images are required.');
        }

        $data = Operations::authentication($this->transport, [
            'user_id_body' => $userId,
            'sandbox_result' => $sandboxResult,
            'callback_url' => $callbackUrl ?? $this->config->defaultCallbackUrl,
            'selfie_image' => $selfieImage,
            'liveness_images' => $livenessImages,
            'user_details' => $userDetails,
            'consent' => $consent,
            'partner_params' => $partnerParams,
            'metadata' => $metadata,
            'device_details' => $deviceDetails,
        ]);

        return AcceptedResponse::fromArray($data);
    }

    /**
     * @param BinaryInput|string|resource $selfieImage
     * @param BinaryInput|string|resource $comparisonImage
     * @param array<string, mixed> $userDetails
     * @param array<int, BinaryInput|string|resource>|null $livenessImages 6–8 images
     * @param bool|null $allowNewEnroll only a literal true grants; requires userId
     * @param array<string, mixed>|null $partnerParams
     * @param array<int, mixed>|null $metadata
     * @param list<array{name: string, value: string}>|null $deviceDetails the end user's device details, as your server saw them; Smile ID reads only the `ip` entry. Send either this or `metadata`, not both
     */
    public function compare(
        mixed $selfieImage,
        mixed $comparisonImage,
        string $comparisonImageType,
        Consent $consent,
        array $userDetails,
        ?array $livenessImages = null,
        mixed $allowNewEnroll = null,
        ?string $userId = null,
        ?string $callbackUrl = null,
        int|float|null $sandboxResult = null,
        ?array $partnerParams = null,
        ?array $metadata = null,
        ?array $deviceDetails = null,
    ): AcceptedResponse {
        UserDetails::validate($userDetails);
        Url::requireHttpsCallback($callbackUrl);

        // comparison_image_type is passed through verbatim: the server owns
        // that 400 (fleet decision).
        self::requireUserIdForAllowNewEnroll($allowNewEnroll, $userId);

        $data = Operations::compare($allowNewEnroll === true ? $this->transport->withAllowNewEnrollGrant() : $this->transport, [
            'comparison_image_type' => $comparisonImageType,
            'user_id_body' => $userId,
            'sandbox_result' => $sandboxResult,
            'callback_url' => $callbackUrl ?? $this->config->defaultCallbackUrl,
            'selfie_image' => $selfieImage,
            'comparison_image' => $comparisonImage,
            'liveness_images' => $livenessImages,
            'user_details' => $userDetails,
            'consent' => $consent,
            'partner_params' => $partnerParams,
            'metadata' => $metadata,
            'device_details' => $deviceDetails,
        ]);

        return AcceptedResponse::fromArray($data);
    }

    /**
     * allow_new_enroll is a token grant bound to one user, so it needs user_id.
     * Checked before the images are read into the request body. The parameter
     * is `mixed`, not `?bool`, because a caller without strict_types would have
     * a value such as `'false'` coerced to true, granting the replacement.
     *
     * @phpstan-assert bool|null $allowNewEnroll
     */
    private static function requireUserIdForAllowNewEnroll(mixed $allowNewEnroll, ?string $userId): void
    {
        if ($allowNewEnroll !== null && !is_bool($allowNewEnroll)) {
            throw new ValidationError('allow_new_enroll must be true or false.');
        }
        if ($allowNewEnroll === true && ($userId === null || trim($userId) === '')) {
            throw new ValidationError('user_id is required when allow_new_enroll is true.');
        }
    }
}
