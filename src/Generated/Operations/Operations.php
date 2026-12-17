<?php

declare(strict_types=1);

namespace SmileIdentity\Generated\Operations;

use SmileIdentity\Client\ApiRequest;
use SmileIdentity\Client\Transport;
use SmileIdentity\Consent;
use SmileIdentity\Helpers\BinaryInput;
use SmileIdentity\Helpers\Multipart;

/**
 * Thin per-operation functions (§3). Each maps typed params to their wire
 * destinations, builds an {@see ApiRequest}, and sends it through the transport.
 *
 * This is the layer a generator would own later; it holds no auth or retry
 * logic (that lives in the hand-written client/ tree) and never renames a
 * wire field.
 *
 * @phpstan-type ScalarMap array<string, bool|int|float|string>
 * @phpstan-type EntryArgs array{
 *     country?: ?string, id_type?: ?string, id_number?: ?string,
 *     bank_code?: ?string, operator?: ?string, comparison_image_type?: ?string,
 *     user_id_body?: ?string,
 *     sandbox_result?: int|float|null, callback_url?: ?string,
 *     user_details: array<string, mixed>, consent: Consent,
 *     partner_params?: ?array<string, mixed>, metadata?: ?array<int, mixed>,
 *     device_details?: ?array<int, array{name: string, value: string}>,
 *     selfie_image?: mixed, document?: mixed, document_back?: mixed,
 *     comparison_image?: mixed, liveness_images?: ?array<int, mixed>
 * }
 */
final class Operations
{
    /**
     * @param EntryArgs $args
     *
     * @return array<string, mixed>
     */
    public static function enhancedKyc(Transport $transport, array $args, ?string $userIdHeader): array
    {
        return $transport->send(self::enhancedKycRequest($args, $userIdHeader, false));
    }

    /**
     * POST /v3/enhanced_kyc/sync, returning the result and the response
     * headers (which carry SmileID-Job-ID). Never retried.
     *
     * @param EntryArgs $args
     *
     * @return array{0: array<string, mixed>, 1: array<string, string>}
     */
    public static function enhancedKycSync(Transport $transport, array $args, ?string $userIdHeader): array
    {
        return $transport->sendWithHeaders(self::enhancedKycRequest($args, $userIdHeader, true));
    }

    /**
     * @param EntryArgs $args
     */
    private static function enhancedKycRequest(array $args, ?string $userIdHeader, bool $sync): ApiRequest
    {
        $parts = self::scalarParts($args, ['country', 'id_type', 'id_number', 'bank_code', 'operator', 'callback_url']);
        $parts = array_merge($parts, self::optionalScalarParts(['user_id' => $userIdHeader]));
        $parts = array_merge($parts, self::jsonParts($args));

        return new ApiRequest(
            method: 'POST',
            path: $sync ? '/v3/enhanced_kyc/sync' : '/v3/enhanced_kyc',
            product: 'enhanced_kyc',
            authenticated: true,
            idempotent: false,
            multipart: $parts,
            bodyKind: ApiRequest::BODY_MULTIPART,
        );
    }

    /**
     * POST /v3/basic_kyc and POST /v3/basic_kyc/sync (Basic KYC). The sync
     * variant returns the result in the response and is never retried.
     *
     * @param EntryArgs $args
     *
     * @return array<string, mixed>
     */
    public static function basicKyc(Transport $transport, array $args, bool $sync): array
    {
        return $transport->send(self::basicKycRequest($args, $sync));
    }

    /**
     * POST /v3/basic_kyc/sync, returning the result and the response headers
     * (which carry SmileID-Job-ID). Never retried.
     *
     * @param EntryArgs $args
     *
     * @return array{0: array<string, mixed>, 1: array<string, string>}
     */
    public static function basicKycSync(Transport $transport, array $args): array
    {
        return $transport->sendWithHeaders(self::basicKycRequest($args, true));
    }

    /**
     * @param EntryArgs $args
     */
    private static function basicKycRequest(array $args, bool $sync): ApiRequest
    {
        $parts = self::scalarParts($args, ['country', 'id_type', 'id_number', 'bank_code', 'operator', 'callback_url']);
        $parts = array_merge($parts, self::jsonParts($args));

        return new ApiRequest(
            method: 'POST',
            path: $sync ? '/v3/basic_kyc/sync' : '/v3/basic_kyc',
            product: 'basic_kyc',
            authenticated: true,
            idempotent: false,
            multipart: $parts,
            bodyKind: ApiRequest::BODY_MULTIPART,
        );
    }

    /**
     * POST /v3/phone (Phone Number Verification). user_id is an optional BODY
     * field here, not the User-ID header.
     *
     * @param array<string, mixed> $userDetails
     * @param array<string, mixed>|null $partnerParams
     * @param array<int, mixed>|null $metadata
     * @param list<array{name: string, value: string}>|null $deviceDetails
     *
     * @return array<string, mixed>
     */
    public static function phoneVerification(
        Transport $transport,
        string $country,
        string $phoneNumber,
        ?string $operator,
        ?string $idNumber,
        ?string $userId,
        array $userDetails,
        Consent $consent,
        ?string $callbackUrl,
        ?array $partnerParams,
        ?array $metadata,
        ?array $deviceDetails = null,
    ): array {
        $parts = self::optionalScalarParts([
            'country' => $country,
            'phone_number' => $phoneNumber,
            'operator' => $operator,
            'id_number' => $idNumber,
            'user_id' => $userId,
            'callback_url' => $callbackUrl,
        ]);
        $parts = array_merge($parts, self::jsonParts([
            'user_details' => $userDetails,
            'consent' => $consent,
            'partner_params' => $partnerParams,
            'metadata' => $metadata,
            'device_details' => $deviceDetails,
        ]));

        return $transport->send(new ApiRequest(
            method: 'POST',
            path: '/v3/phone',
            product: 'phone_number_verification',
            authenticated: true,
            idempotent: false,
            multipart: $parts,
            bodyKind: ApiRequest::BODY_MULTIPART,
        ));
    }

    /**
     * POST /v3/address (Address Verification). user_id is an optional BODY
     * field here, not the User-ID header.
     *
     * @param array<string, mixed> $userDetails
     * @param array<string, mixed>|null $partnerParams
     * @param array<int, mixed>|null $metadata
     * @param list<array{name: string, value: string}>|null $deviceDetails
     *
     * @return array<string, mixed>
     */
    public static function addressVerification(
        Transport $transport,
        string $address,
        string $country,
        ?string $idNumber,
        ?string $utilityNumber,
        ?string $utilityProvider,
        ?string $utilityType,
        ?string $userId,
        array $userDetails,
        Consent $consent,
        ?string $callbackUrl,
        ?array $partnerParams,
        ?array $metadata,
        ?array $deviceDetails = null,
    ): array {
        $parts = self::optionalScalarParts([
            'address' => $address,
            'country' => $country,
            'id_number' => $idNumber,
            'utility_number' => $utilityNumber,
            'utility_provider' => $utilityProvider,
            'utility_type' => $utilityType,
            'user_id' => $userId,
            'callback_url' => $callbackUrl,
        ]);
        $parts = array_merge($parts, self::jsonParts([
            'user_details' => $userDetails,
            'consent' => $consent,
            'partner_params' => $partnerParams,
            'metadata' => $metadata,
            'device_details' => $deviceDetails,
        ]));

        return $transport->send(new ApiRequest(
            method: 'POST',
            path: '/v3/address',
            product: 'address_verification',
            authenticated: true,
            idempotent: false,
            multipart: $parts,
            bodyKind: ApiRequest::BODY_MULTIPART,
        ));
    }

    /**
     * POST /v3/smile_links. Smile Links tokens carry no product claim.
     *
     * @param list<array<string, mixed>> $idTypes
     * @param array<string, mixed>|null $partnerParams
     *
     * @return array<string, mixed>
     */
    public static function createSmileLink(
        Transport $transport,
        array $idTypes,
        string $name,
        string $noticePrivacyPolicyUrl,
        bool $isSingleUse,
        ?string $companyName,
        ?string $callbackUrl,
        ?string $description,
        ?string $expiresAt,
        ?string $logoUrl,
        ?string $redirectUrl,
        ?string $themeColor,
        ?array $partnerParams,
        ?string $userId,
    ): array {
        $parts = [Multipart::json('id_types', $idTypes)];
        $parts = array_merge($parts, self::optionalScalarParts([
            'name' => $name,
            'company_name' => $companyName,
            'notice_privacy_policy_url' => $noticePrivacyPolicyUrl,
            'is_single_use' => $isSingleUse,
            'callback_url' => $callbackUrl,
            'description' => $description,
            'expires_at' => $expiresAt,
            'logo_url' => $logoUrl,
            'redirect_url' => $redirectUrl,
            'theme_color' => $themeColor,
            'user_id' => $userId,
        ]));
        if ($partnerParams !== null) {
            $parts[] = Multipart::json('partner_params', $partnerParams);
        }

        return $transport->send(new ApiRequest(
            method: 'POST',
            path: '/v3/smile_links',
            authenticated: true,
            idempotent: false,
            multipart: $parts,
            bodyKind: ApiRequest::BODY_MULTIPART,
        ));
    }

    /**
     * @return array<string, mixed>
     */
    public static function listSmileLinks(Transport $transport, ?int $limit, ?int $page, ?bool $singleUse): array
    {
        $query = [];
        if ($limit !== null) {
            $query['limit'] = $limit;
        }
        if ($page !== null) {
            $query['page'] = $page;
        }
        if ($singleUse !== null) {
            $query['single_use'] = $singleUse ? 'true' : 'false';
        }

        return $transport->send(new ApiRequest(
            method: 'GET',
            path: '/v3/smile_links',
            authenticated: true,
            idempotent: true,
            query: $query,
        ));
    }

    /**
     * @return array<string, mixed>
     */
    public static function getSmileLink(Transport $transport, string $refId): array
    {
        return $transport->send(new ApiRequest(
            method: 'GET',
            path: '/v3/smile_links/' . rawurlencode($refId),
            authenticated: true,
            idempotent: true,
        ));
    }

    /**
     * @param list<array<string, mixed>>|null $idTypes
     *
     * @return array<string, mixed>
     */
    public static function updateSmileLink(Transport $transport, string $refId, ?array $idTypes, ?bool $isDisabled): array
    {
        $parts = [];
        if ($idTypes !== null) {
            $parts[] = Multipart::json('id_types', $idTypes);
        }
        if ($isDisabled !== null) {
            $parts[] = Multipart::scalar('is_disabled', $isDisabled);
        }

        return $transport->send(new ApiRequest(
            method: 'PUT',
            path: '/v3/smile_links/' . rawurlencode($refId),
            authenticated: true,
            idempotent: true,
            multipart: $parts,
            bodyKind: ApiRequest::BODY_MULTIPART,
        ));
    }

    /**
     * @param EntryArgs $args
     *
     * @return array<string, mixed>
     */
    public static function documentVerification(Transport $transport, array $args, ?string $userIdHeader, bool $enhanced): array
    {
        $parts = self::scalarParts($args, ['country', 'id_type', 'callback_url']);
        $parts = array_merge($parts, self::optionalScalarParts(['user_id' => $userIdHeader]));
        $parts = array_merge($parts, self::binaryParts($args, ['selfie_image', 'document', 'document_back']));
        $parts = array_merge($parts, self::livenessParts($args));
        $parts = array_merge($parts, self::jsonParts($args));

        return $transport->send(new ApiRequest(
            method: 'POST',
            path: $enhanced ? '/v3/enhanced_document_verification' : '/v3/document_verification',
            product: $enhanced ? 'enhanced_document_verification' : 'document_verification',
            authenticated: true,
            idempotent: false,
            multipart: $parts,
            bodyKind: ApiRequest::BODY_MULTIPART,
        ));
    }

    /**
     * @param EntryArgs $args
     *
     * @return array<string, mixed>
     */
    public static function residencyDocumentVerification(Transport $transport, array $args, ?string $userIdHeader): array
    {
        $parts = self::scalarParts($args, ['country', 'id_type', 'callback_url']);
        $parts = array_merge($parts, self::optionalScalarParts(['user_id' => $userIdHeader]));
        $parts = array_merge($parts, self::binaryParts($args, ['selfie_image', 'document', 'document_back', 'visa']));
        $parts = array_merge($parts, self::livenessParts($args));
        $parts = array_merge($parts, self::jsonParts($args));

        return $transport->send(new ApiRequest(
            method: 'POST',
            path: '/v3/residency_document_verification',
            product: 'residency_document_verification',
            authenticated: true,
            idempotent: false,
            multipart: $parts,
            bodyKind: ApiRequest::BODY_MULTIPART,
        ));
    }

    /**
     * @param EntryArgs $args
     *
     * @return array<string, mixed>
     */
    public static function biometricKyc(Transport $transport, array $args, ?string $userIdHeader): array
    {
        $parts = self::scalarParts($args, ['country', 'id_type', 'id_number', 'sandbox_result', 'callback_url']);
        $parts = array_merge($parts, self::optionalScalarParts(['user_id' => $userIdHeader]));
        $parts = array_merge($parts, self::binaryParts($args, ['selfie_image']));
        $parts = array_merge($parts, self::livenessParts($args));
        $parts = array_merge($parts, self::jsonParts($args));

        return $transport->send(new ApiRequest(
            method: 'POST',
            path: '/v3/biometric_kyc',
            product: 'biometric_kyc',
            authenticated: true,
            idempotent: false,
            multipart: $parts,
            bodyKind: ApiRequest::BODY_MULTIPART,
        ));
    }

    /**
     * @param EntryArgs $args
     *
     * @return array<string, mixed>
     */
    public static function registration(Transport $transport, array $args, ?string $userIdHeader): array
    {
        $parts = self::scalarParts($args, ['sandbox_result', 'callback_url']);
        $parts = array_merge($parts, self::optionalScalarParts(['user_id' => $userIdHeader]));
        $parts = array_merge($parts, self::binaryParts($args, ['selfie_image']));
        $parts = array_merge($parts, self::livenessParts($args));
        $parts = array_merge($parts, self::jsonParts($args));

        return $transport->send(new ApiRequest(
            method: 'POST',
            path: '/v3/registration',
            product: 'smart_selfie_registration',
            authenticated: true,
            idempotent: false,
            multipart: $parts,
            bodyKind: ApiRequest::BODY_MULTIPART,
        ));
    }

    /**
     * @param EntryArgs $args
     *
     * @return array<string, mixed>
     */
    public static function authentication(Transport $transport, array $args): array
    {
        // user_id is a required BODY field here, not the User-ID header.
        $parts = self::scalarParts($args, ['user_id_body', 'sandbox_result', 'callback_url']);
        $parts = array_merge($parts, self::binaryParts($args, ['selfie_image']));
        $parts = array_merge($parts, self::livenessParts($args));
        $parts = array_merge($parts, self::jsonParts($args));

        return $transport->send(new ApiRequest(
            method: 'POST',
            path: '/v3/authentication',
            product: 'smart_selfie_authentication',
            authenticated: true,
            idempotent: false,
            multipart: $parts,
            bodyKind: ApiRequest::BODY_MULTIPART,
        ));
    }

    /**
     * @param EntryArgs $args
     *
     * @return array<string, mixed>
     */
    public static function compare(Transport $transport, array $args): array
    {
        // user_id is an optional BODY field here.
        $parts = self::scalarParts($args, ['comparison_image_type', 'user_id_body', 'sandbox_result', 'callback_url']);
        $parts = array_merge($parts, self::binaryParts($args, ['selfie_image', 'comparison_image']));
        $parts = array_merge($parts, self::livenessParts($args));
        $parts = array_merge($parts, self::jsonParts($args));

        return $transport->send(new ApiRequest(
            method: 'POST',
            path: '/v3/compare',
            product: 'smart_selfie_compare',
            authenticated: true,
            idempotent: false,
            multipart: $parts,
            bodyKind: ApiRequest::BODY_MULTIPART,
        ));
    }

    /**
     * @return array<string, mixed>
     */
    public static function statusRetrieve(Transport $transport, string $jobId): array
    {
        return $transport->send(
            new ApiRequest(
                method: 'GET',
                path: '/v3/status/' . rawurlencode($jobId),
                authenticated: true,
                idempotent: true,
            ),
            nonErrorStatuses: [404],
        );
    }

    /**
     * @return array<string, mixed>
     */
    public static function replay(Transport $transport, string $jobId, ?string $callbackUrl): array
    {
        // Multipart with one callback_url part when overriding; otherwise no
        // body at all (any content type other than multipart gets a 415).
        $hasOverride = $callbackUrl !== null && $callbackUrl !== '';

        return $transport->send(new ApiRequest(
            method: 'POST',
            path: '/v3/replay/' . rawurlencode($jobId),
            authenticated: true,
            idempotent: false,
            multipart: $hasOverride ? [Multipart::scalar('callback_url', $callbackUrl)] : [],
            bodyKind: $hasOverride ? ApiRequest::BODY_MULTIPART : ApiRequest::BODY_NONE,
        ));
    }

    /**
     * @return array<string, mixed>
     */
    public static function reportFraud(
        Transport $transport,
        string $userId,
        bool $isFraud,
        string $reportedBy,
        ?string $reason,
        ?string $notes,
    ): array {
        $parts = [Multipart::scalar('is_fraud', $isFraud), Multipart::scalar('reported_by', $reportedBy)];
        if ($reason !== null) {
            $parts[] = Multipart::scalar('reason', $reason);
        }
        if ($notes !== null) {
            $parts[] = Multipart::scalar('notes', $notes);
        }

        return $transport->send(new ApiRequest(
            method: 'POST',
            path: '/v3/users/' . rawurlencode($userId) . '/report_fraud',
            authenticated: true,
            idempotent: false,
            multipart: $parts,
            bodyKind: ApiRequest::BODY_MULTIPART,
        ));
    }

    /**
     * @return array<string, mixed>
     */
    public static function bankCodes(Transport $transport, ?string $country): array
    {
        return $transport->send(new ApiRequest(
            method: 'GET',
            path: '/v3/services/bank_codes',
            authenticated: false,
            idempotent: true,
            query: $country !== null ? ['country' => $country] : [],
        ));
    }

    /**
     * @return array<string, mixed>
     */
    public static function supportedIdTypes(Transport $transport, ?string $country): array
    {
        return $transport->send(new ApiRequest(
            method: 'GET',
            path: '/v3/services/supported_id_types',
            authenticated: false,
            idempotent: true,
            query: $country !== null ? ['country' => $country] : [],
        ));
    }

    /**
     * @return array<string, mixed>
     */
    public static function supportedDocuments(
        Transport $transport,
        ?string $continent,
        ?string $countryCode,
        ?string $locale,
    ): array {
        $query = [];
        if ($continent !== null) {
            $query['continent'] = $continent;
        }
        if ($countryCode !== null) {
            $query['country_code'] = $countryCode;
        }
        if ($locale !== null) {
            $query['locale'] = $locale;
        }

        return $transport->send(new ApiRequest(
            method: 'GET',
            path: '/v3/services/supported_documents',
            authenticated: false,
            idempotent: true,
            query: $query,
        ));
    }

    /**
     * @return array<string, mixed>
     */
    public static function idStatus(Transport $transport, string $country, string $idType, ?string $sandboxStatus = null): array
    {
        $query = ['country' => $country, 'id_type' => $idType];
        if ($sandboxStatus !== null) {
            $query['sandbox_status'] = $sandboxStatus;
        }

        return $transport->send(new ApiRequest(
            method: 'GET',
            path: '/v3/services/id_status',
            authenticated: true,
            idempotent: true,
            query: $query,
        ));
    }

    /**
     * POST /v3/services/id_number_rate_limit_reset. The token carries no
     * product claim.
     *
     * @return array<string, mixed>
     */
    public static function resetIdNumberRateLimit(
        Transport $transport,
        string $country,
        string $idType,
        string $idNumber,
    ): array {
        return $transport->send(new ApiRequest(
            method: 'POST',
            path: '/v3/services/id_number_rate_limit_reset',
            authenticated: true,
            idempotent: false,
            multipart: [
                Multipart::scalar('country', $country),
                Multipart::scalar('id_type', $idType),
                Multipart::scalar('id_number', $idNumber),
            ],
            bodyKind: ApiRequest::BODY_MULTIPART,
        ));
    }

    /**
     * POST /v3/aml and POST /v3/aml/sync (One-Time AML). The sync variant may
     * carry an idempotency key, which also makes the call safe to retry.
     *
     * @param list<string> $countries
     * @param list<string>|null $aliases
     * @param array<string, mixed> $userDetails
     * @param array<string, mixed>|null $partnerParams
     * @param array<int, mixed>|null $metadata
     * @param list<array{name: string, value: string}>|null $deviceDetails
     *
     * @return array<string, mixed>
     */
    public static function oneTimeAml(
        Transport $transport,
        bool $sync,
        array $countries,
        string $fullName,
        ?string $birthYear,
        ?bool $strictMatch,
        ?array $aliases,
        ?bool $searchExistingUser,
        ?string $userId,
        array $userDetails,
        Consent $consent,
        ?string $callbackUrl,
        ?array $partnerParams,
        ?array $metadata,
        ?string $idempotencyKey,
        ?array $deviceDetails = null,
    ): array {
        return $transport->send(self::oneTimeAmlRequest(
            $sync,
            $countries,
            $fullName,
            $birthYear,
            $strictMatch,
            $aliases,
            $searchExistingUser,
            $userId,
            $userDetails,
            $consent,
            $callbackUrl,
            $partnerParams,
            $metadata,
            $idempotencyKey,
            $deviceDetails,
        ));
    }

    /**
     * POST /v3/aml/sync, returning the result and the response headers (which
     * carry SmileID-Job-ID). Retried only with an idempotency key.
     *
     * @param list<string> $countries
     * @param list<string>|null $aliases
     * @param array<string, mixed> $userDetails
     * @param array<string, mixed>|null $partnerParams
     * @param array<int, mixed>|null $metadata
     * @param list<array{name: string, value: string}>|null $deviceDetails
     *
     * @return array{0: array<string, mixed>, 1: array<string, string>}
     */
    public static function oneTimeAmlSync(
        Transport $transport,
        array $countries,
        string $fullName,
        ?string $birthYear,
        ?bool $strictMatch,
        ?array $aliases,
        ?bool $searchExistingUser,
        ?string $userId,
        array $userDetails,
        Consent $consent,
        ?string $callbackUrl,
        ?array $partnerParams,
        ?array $metadata,
        ?string $idempotencyKey,
        ?array $deviceDetails = null,
    ): array {
        return $transport->sendWithHeaders(self::oneTimeAmlRequest(
            true,
            $countries,
            $fullName,
            $birthYear,
            $strictMatch,
            $aliases,
            $searchExistingUser,
            $userId,
            $userDetails,
            $consent,
            $callbackUrl,
            $partnerParams,
            $metadata,
            $idempotencyKey,
            $deviceDetails,
        ));
    }

    /**
     * @param list<string> $countries
     * @param list<string>|null $aliases
     * @param array<string, mixed> $userDetails
     * @param array<string, mixed>|null $partnerParams
     * @param array<int, mixed>|null $metadata
     * @param list<array{name: string, value: string}>|null $deviceDetails
     */
    private static function oneTimeAmlRequest(
        bool $sync,
        array $countries,
        string $fullName,
        ?string $birthYear,
        ?bool $strictMatch,
        ?array $aliases,
        ?bool $searchExistingUser,
        ?string $userId,
        array $userDetails,
        Consent $consent,
        ?string $callbackUrl,
        ?array $partnerParams,
        ?array $metadata,
        ?string $idempotencyKey,
        ?array $deviceDetails = null,
    ): ApiRequest {
        $parts = self::amlParts(
            $countries,
            $fullName,
            $birthYear,
            $strictMatch,
            $aliases,
            $searchExistingUser,
            $userId,
            $userDetails,
            $consent,
            $callbackUrl,
            $partnerParams,
            $metadata,
            $deviceDetails,
        );

        return new ApiRequest(
            method: 'POST',
            path: $sync ? '/v3/aml/sync' : '/v3/aml',
            authenticated: true,
            idempotent: $sync && $idempotencyKey !== null,
            product: 'one_time_aml',
            multipart: $parts,
            bodyKind: ApiRequest::BODY_MULTIPART,
            idempotencyKey: $idempotencyKey,
        );
    }

    /**
     * @param list<string> $countries
     * @param list<string>|null $aliases
     * @param array<string, mixed> $userDetails
     * @param array<string, mixed>|null $partnerParams
     * @param array<int, mixed>|null $metadata
     * @param list<array{name: string, value: string}>|null $deviceDetails
     *
     * @return array<string, mixed>
     */
    public static function amlMonitoring(
        Transport $transport,
        array $countries,
        ?string $fullName,
        ?string $birthYear,
        ?bool $strictMatch,
        ?array $aliases,
        ?bool $searchExistingUser,
        ?string $userId,
        array $userDetails,
        Consent $consent,
        ?string $callbackUrl,
        ?array $partnerParams,
        ?array $metadata,
        ?array $deviceDetails = null,
    ): array {
        $parts = self::amlParts(
            $countries,
            $fullName,
            $birthYear,
            $strictMatch,
            $aliases,
            $searchExistingUser,
            $userId,
            $userDetails,
            $consent,
            $callbackUrl,
            $partnerParams,
            $metadata,
            $deviceDetails,
        );

        return $transport->send(new ApiRequest(
            method: 'POST',
            path: '/v3/aml/monitoring',
            authenticated: true,
            idempotent: false,
            product: 'aml',
            multipart: $parts,
            bodyKind: ApiRequest::BODY_MULTIPART,
        ));
    }

    /**
     * @return array<string, mixed>
     */
    public static function amlMonitoringNews(
        Transport $transport,
        string $jobId,
        string $reference,
        string $newsCategory,
        ?int $page,
        ?int $limit,
    ): array {
        $query = ['news_category' => $newsCategory];
        if ($page !== null) {
            $query['page'] = $page;
        }
        if ($limit !== null) {
            $query['limit'] = $limit;
        }

        return $transport->send(new ApiRequest(
            method: 'GET',
            path: '/v3/aml/monitoring/' . rawurlencode($jobId) . '/news/' . rawurlencode($reference),
            authenticated: true,
            idempotent: true,
            product: 'aml',
            query: $query,
        ));
    }

    /**
     * Shared multipart body of the One-Time AML and AML Monitoring requests.
     * Array fields are JSON parts, as multipart has no array encoding.
     *
     * @param list<string> $countries
     * @param list<string>|null $aliases
     * @param array<string, mixed> $userDetails
     * @param array<string, mixed>|null $partnerParams
     * @param array<int, mixed>|null $metadata
     * @param list<array{name: string, value: string}>|null $deviceDetails
     *
     * @return list<array<string, mixed>>
     */
    private static function amlParts(
        array $countries,
        ?string $fullName,
        ?string $birthYear,
        ?bool $strictMatch,
        ?array $aliases,
        ?bool $searchExistingUser,
        ?string $userId,
        array $userDetails,
        Consent $consent,
        ?string $callbackUrl,
        ?array $partnerParams,
        ?array $metadata,
        ?array $deviceDetails = null,
    ): array {
        $parts = [Multipart::json('countries', $countries)];
        $scalars = [
            'full_name' => $fullName,
            'birth_year' => $birthYear,
            'strict_match' => $strictMatch,
            'search_existing_user' => $searchExistingUser,
            'user_id' => $userId,
            'callback_url' => $callbackUrl,
        ];
        foreach ($scalars as $name => $value) {
            if ($value !== null) {
                $parts[] = Multipart::scalar($name, $value);
            }
        }
        if ($aliases !== null) {
            $parts[] = Multipart::json('aliases', $aliases);
        }

        return array_merge($parts, self::jsonParts([
            'user_details' => $userDetails,
            'consent' => $consent,
            'partner_params' => $partnerParams,
            'metadata' => $metadata,
            'device_details' => $deviceDetails,
        ]));
    }

    /**
     * Plain text parts for the values that are not null, in the order given.
     *
     * @param array<string, bool|int|float|string|null> $values wire name => value
     *
     * @return list<array<string, mixed>>
     */
    private static function optionalScalarParts(array $values): array
    {
        $parts = [];
        foreach ($values as $name => $value) {
            if ($value !== null) {
                $parts[] = Multipart::scalar($name, $value);
            }
        }

        return $parts;
    }

    /**
     * Build plain text parts for the scalar fields present in $args.
     *
     * @param EntryArgs $args
     * @param list<string> $fields wire field names, mapped from the args keys
     *
     * @return list<array<string, mixed>>
     */
    private static function scalarParts(array $args, array $fields): array
    {
        $parts = [];
        foreach ($fields as $field) {
            // user_id lives under user_id_body in $args but is named user_id on the wire.
            $argKey = $field === 'user_id' ? 'user_id_body' : $field;
            $wireName = $field === 'user_id_body' ? 'user_id' : $field;
            $value = $args[$argKey] ?? null;
            if ($value === null) {
                continue;
            }
            /** @var bool|int|float|string $value */
            $parts[] = Multipart::scalar($wireName, $value);
        }

        return $parts;
    }

    /**
     * @param EntryArgs $args
     * @param list<string> $fields binary field names
     *
     * @return list<array<string, mixed>>
     */
    private static function binaryParts(array $args, array $fields): array
    {
        $parts = [];
        foreach ($fields as $field) {
            $value = $args[$field] ?? null;
            if ($value === null) {
                continue;
            }
            // document/document_back/visa may be image/jpeg or image/png; the rest are jpeg only.
            $allowPng = $field === 'document' || $field === 'document_back' || $field === 'visa';
            $parts[] = BinaryInput::coerce($value)->toMultipartPart($field, $field . '.jpg', 'image/jpeg', $allowPng);
        }

        return $parts;
    }

    /**
     * Repeated liveness_images parts — one per image, same field name.
     *
     * @param EntryArgs $args
     *
     * @return list<array<string, mixed>>
     */
    private static function livenessParts(array $args): array
    {
        $images = $args['liveness_images'] ?? null;
        if (!is_array($images)) {
            return [];
        }

        $parts = [];
        $index = 0;
        foreach ($images as $image) {
            ++$index;
            $parts[] = BinaryInput::coerce($image)->toMultipartPart(
                'liveness_images',
                "liveness_{$index}.jpg",
                'image/jpeg',
            );
        }

        return $parts;
    }

    /**
     * JSON object/array parts: user_details, consent, partner_params, metadata, device_details.
     *
     * @param EntryArgs $args
     *
     * @return list<array<string, mixed>>
     */
    private static function jsonParts(array $args): array
    {
        $parts = [
            Multipart::json('user_details', $args['user_details']),
            Multipart::json('consent', $args['consent']->toArray()),
        ];

        if (isset($args['partner_params'])) {
            $parts[] = Multipart::json('partner_params', $args['partner_params']);
        }
        if (isset($args['metadata'])) {
            $parts[] = Multipart::json('metadata', $args['metadata']);
        }
        if (isset($args['device_details'])) {
            $parts[] = Multipart::json('device_details', $args['device_details']);
        }

        return $parts;
    }
}
