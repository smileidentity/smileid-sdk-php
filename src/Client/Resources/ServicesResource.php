<?php

declare(strict_types=1);

namespace SmileIdentity\Client\Resources;

use SmileIdentity\Client\Transport;
use SmileIdentity\Generated\Models\BankCodesResponse;
use SmileIdentity\Errors\ValidationError;
use SmileIdentity\Generated\Models\IdStatusResponse;
use SmileIdentity\Generated\Models\RateLimitResetResponse;
use SmileIdentity\Generated\Models\SupportedDocumentsResponse;
use SmileIdentity\Generated\Models\SupportedIdTypesResponse;
use SmileIdentity\Generated\Operations\Operations;

/**
 * services.bankCodes / supportedIdTypes / supportedDocuments (no auth) and
 * services.idStatus (token required).
 */
final class ServicesResource
{
    public function __construct(
        private readonly Transport $transport,
    ) {
    }

    public function bankCodes(?string $country = null): BankCodesResponse
    {
        return BankCodesResponse::fromArray(Operations::bankCodes($this->transport, $country));
    }

    public function supportedIdTypes(?string $country = null): SupportedIdTypesResponse
    {
        return SupportedIdTypesResponse::fromArray(Operations::supportedIdTypes($this->transport, $country));
    }

    public function supportedDocuments(
        ?string $continent = null,
        ?string $countryCode = null,
        ?string $locale = null,
    ): SupportedDocumentsResponse {
        return SupportedDocumentsResponse::fromArray(
            Operations::supportedDocuments($this->transport, $continent, $countryCode, $locale),
        );
    }

    /**
     * @param string|null $sandboxStatus sandbox only: fakes the provider's
     *     state, one of online (the default), interruption, offline or no_data
     *     (a 400 error). Production ignores it but rejects any other value.
     */
    public function idStatus(string $country, string $idType, ?string $sandboxStatus = null): IdStatusResponse
    {
        return IdStatusResponse::fromArray(Operations::idStatus($this->transport, $country, $idType, $sandboxStatus));
    }

    /**
     * Clear the rate limit block on one ID number. Succeeds whether or not
     * the number was blocked. Resets your own account's count only.
     */
    public function resetIdNumberRateLimit(string $country, string $idType, string $idNumber): RateLimitResetResponse
    {
        foreach (['country' => $country, 'idType' => $idType, 'idNumber' => $idNumber] as $name => $value) {
            if (trim($value) === '') {
                throw new ValidationError($name . ' is required.');
            }
        }

        return RateLimitResetResponse::fromArray(
            Operations::resetIdNumberRateLimit($this->transport, $country, $idType, $idNumber),
        );
    }
}
