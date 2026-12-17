<?php

declare(strict_types=1);

namespace SmileIdentity\Generated\Models;

/**
 * The address split into parts (EnhancedKycIdFields.address). Each part is null
 * when the authority returns only the unparsed address.
 */
final class EnhancedKycAddress
{
    public function __construct(
        public readonly ?string $addressLine1 = null,
        public readonly ?string $addressLine2 = null,
        public readonly ?string $locality = null,
        public readonly ?string $subAdminArea = null,
        public readonly ?string $mainAdminArea = null,
        public readonly ?string $postalCode = null,
        public readonly ?string $country = null,
    ) {
    }

    /**
     * @param array<string, mixed> $data the decoded address object
     */
    public static function fromArray(array $data): self
    {
        return new self(
            addressLine1: isset($data['address_line_1']) ? (string) $data['address_line_1'] : null,
            addressLine2: isset($data['address_line_2']) ? (string) $data['address_line_2'] : null,
            locality: isset($data['locality']) ? (string) $data['locality'] : null,
            subAdminArea: isset($data['sub_admin_area']) ? (string) $data['sub_admin_area'] : null,
            mainAdminArea: isset($data['main_admin_area']) ? (string) $data['main_admin_area'] : null,
            postalCode: isset($data['postal_code']) ? (string) $data['postal_code'] : null,
            country: isset($data['country']) ? (string) $data['country'] : null,
        );
    }
}
