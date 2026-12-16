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
 * documents.verify → POST /v3/document_verification
 * documents.verifyEnhanced → POST /v3/enhanced_document_verification
 * documents.verifyResidency → POST /v3/residency_document_verification
 *
 * All require the SmileID-Partner-ID header. The selfie and liveness images
 * may be null: the spec makes them optional, and the API requires them unless
 * the job's token grants use_enrolled_image.
 *
 * With `useEnrolledImage: true` the document is compared against `userId`'s
 * enrolled selfie. The grant is bound into this job's token, which names
 * `userId`; the selfie image is not sent, and liveness images, when given,
 * are checked against the enrolled selfie.
 */
final class DocumentsResource
{
    public function __construct(
        private readonly Transport $transport,
        private readonly Config $config,
    ) {
    }

    /**
     * @param BinaryInput|string|resource|null $selfieImage null leaves it out; the API requires it unless the token grants use_enrolled_image
     * @param array<int, BinaryInput|string|resource>|null $livenessImages 6–8 images; null leaves them out; the API requires them unless the token grants use_enrolled_image
     * @param BinaryInput|string|resource $document
     * @param array<string, mixed> $userDetails
     * @param BinaryInput|string|resource|null $documentBack
     * @param array<string, mixed>|null $partnerParams
     * @param array<int, mixed>|null $metadata
     * @param list<array{name: string, value: string}>|null $deviceDetails the end user's device details, as your server saw them; Smile ID reads only the `ip` entry. Send either this or `metadata`, not both
     * @param bool $useEnrolledImage only a literal true grants; requires userId
     */
    public function verify(
        mixed $selfieImage,
        ?array $livenessImages,
        mixed $document,
        Consent $consent,
        string $country,
        array $userDetails,
        ?string $idType = null,
        mixed $documentBack = null,
        ?string $callbackUrl = null,
        ?array $partnerParams = null,
        ?array $metadata = null,
        ?string $userId = null,
        mixed $useEnrolledImage = false,
        ?array $deviceDetails = null,
    ): AcceptedResponse {
        return $this->submit(
            enhanced: false,
            selfieImage: $selfieImage,
            livenessImages: $livenessImages,
            document: $document,
            consent: $consent,
            country: $country,
            userDetails: $userDetails,
            idType: $idType,
            documentBack: $documentBack,
            callbackUrl: $callbackUrl,
            partnerParams: $partnerParams,
            metadata: $metadata,
            deviceDetails: $deviceDetails,
            userId: $userId,
            useEnrolledImage: $useEnrolledImage,
        );
    }

    /**
     * @param BinaryInput|string|resource|null $selfieImage null leaves it out; the API requires it unless the token grants use_enrolled_image
     * @param array<int, BinaryInput|string|resource>|null $livenessImages 6–8 images; null leaves them out; the API requires them unless the token grants use_enrolled_image
     * @param BinaryInput|string|resource $document
     * @param array<string, mixed> $userDetails
     * @param BinaryInput|string|resource|null $documentBack
     * @param array<string, mixed>|null $partnerParams
     * @param array<int, mixed>|null $metadata
     * @param list<array{name: string, value: string}>|null $deviceDetails the end user's device details, as your server saw them; Smile ID reads only the `ip` entry. Send either this or `metadata`, not both
     * @param bool $useEnrolledImage only a literal true grants; requires userId
     */
    public function verifyEnhanced(
        mixed $selfieImage,
        ?array $livenessImages,
        mixed $document,
        Consent $consent,
        string $country,
        string $idType,
        array $userDetails,
        mixed $documentBack = null,
        ?string $callbackUrl = null,
        ?array $partnerParams = null,
        ?array $metadata = null,
        ?string $userId = null,
        mixed $useEnrolledImage = false,
        ?array $deviceDetails = null,
    ): AcceptedResponse {
        return $this->submit(
            enhanced: true,
            selfieImage: $selfieImage,
            livenessImages: $livenessImages,
            document: $document,
            consent: $consent,
            country: $country,
            userDetails: $userDetails,
            idType: $idType,
            documentBack: $documentBack,
            callbackUrl: $callbackUrl,
            partnerParams: $partnerParams,
            metadata: $metadata,
            deviceDetails: $deviceDetails,
            userId: $userId,
            useEnrolledImage: $useEnrolledImage,
        );
    }

    /**
     * Residency document verification: a passport plus the visa endorsed in it.
     * The API accepts only id_type PASSPORT, which is the default.
     *
     * @param BinaryInput|string|resource|null $selfieImage null leaves it out; the API requires it unless the token grants use_enrolled_image
     * @param array<int, BinaryInput|string|resource>|null $livenessImages 6–8 images; null leaves them out; the API requires them unless the token grants use_enrolled_image
     * @param BinaryInput|string|resource $document
     * @param BinaryInput|string|resource $visa
     * @param array<string, mixed> $userDetails
     * @param BinaryInput|string|resource|null $documentBack
     * @param array<string, mixed>|null $partnerParams
     * @param array<int, mixed>|null $metadata
     * @param list<array{name: string, value: string}>|null $deviceDetails the end user's device details, as your server saw them; Smile ID reads only the `ip` entry. Send either this or `metadata`, not both
     * @param bool $useEnrolledImage only a literal true grants; requires userId
     */
    public function verifyResidency(
        mixed $selfieImage,
        ?array $livenessImages,
        mixed $document,
        mixed $visa,
        Consent $consent,
        string $country,
        array $userDetails,
        string $idType = 'PASSPORT',
        mixed $documentBack = null,
        ?string $callbackUrl = null,
        ?array $partnerParams = null,
        ?array $metadata = null,
        ?string $userId = null,
        mixed $useEnrolledImage = false,
        ?array $deviceDetails = null,
    ): AcceptedResponse {
        if ($idType !== 'PASSPORT') {
            throw new ValidationError('idType must be PASSPORT for residency document verification.');
        }
        $transport = $this->transportFor($useEnrolledImage, $userId);
        UserDetails::validate($userDetails);
        Url::requireHttpsCallback($callbackUrl);

        $data = Operations::residencyDocumentVerification($transport, [
            'country' => $country,
            'id_type' => $idType,
            'callback_url' => $callbackUrl ?? $this->config->defaultCallbackUrl,
            'selfie_image' => $useEnrolledImage ? null : $selfieImage,
            'document' => $document,
            'document_back' => $documentBack,
            'visa' => $visa,
            'user_id_body' => $userId,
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
     * @param BinaryInput|string|resource|null $selfieImage
     * @param array<int, BinaryInput|string|resource>|null $livenessImages
     * @param BinaryInput|string|resource $document
     * @param array<string, mixed> $userDetails
     * @param BinaryInput|string|resource|null $documentBack
     * @param array<string, mixed>|null $partnerParams
     * @param array<int, mixed>|null $metadata
     * @param list<array{name: string, value: string}>|null $deviceDetails the end user's device details, as your server saw them; Smile ID reads only the `ip` entry. Send either this or `metadata`, not both
     */
    private function submit(
        bool $enhanced,
        mixed $selfieImage,
        ?array $livenessImages,
        mixed $document,
        Consent $consent,
        string $country,
        array $userDetails,
        ?string $idType,
        mixed $documentBack,
        ?string $callbackUrl,
        ?array $partnerParams,
        ?array $metadata,
        ?string $userId,
        mixed $useEnrolledImage,
        ?array $deviceDetails,
    ): AcceptedResponse {
        $transport = $this->transportFor($useEnrolledImage, $userId);
        UserDetails::validate($userDetails);
        Url::requireHttpsCallback($callbackUrl);

        $data = Operations::documentVerification($transport, [
            'country' => $country,
            'id_type' => $idType,
            'callback_url' => $callbackUrl ?? $this->config->defaultCallbackUrl,
            'selfie_image' => $useEnrolledImage ? null : $selfieImage,
            'document' => $document,
            'document_back' => $documentBack,
            'liveness_images' => $livenessImages,
            'user_details' => $userDetails,
            'consent' => $consent,
            'partner_params' => $partnerParams,
            'metadata' => $metadata,
            'device_details' => $deviceDetails,
        ], $userId, $enhanced);

        return AcceptedResponse::fromArray($data);
    }

    /**
     * The transport for this job: with the use_enrolled_image grant bound into
     * its token when asked, which needs the user the grant is for.
     *
     * @phpstan-assert bool $useEnrolledImage
     */
    private function transportFor(mixed $useEnrolledImage, ?string $userId): Transport
    {
        if (!is_bool($useEnrolledImage)) {
            throw new ValidationError('use_enrolled_image must be a bool.');
        }
        if (!$useEnrolledImage) {
            return $this->transport;
        }
        if ($userId === null || $userId === '') {
            throw new ValidationError('user_id is required when use_enrolled_image is true.');
        }

        return $this->transport->withEnrolledImageGrant();
    }
}
