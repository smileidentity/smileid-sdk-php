<?php

declare(strict_types=1);

namespace SmileIdentity\Generated\Models;

/**
 * What the ID authority returned for the ID (EnhancedKycResult.id_fields). A
 * field is null when the authority does not return it.
 */
final class EnhancedKycIdFields
{
    public function __construct(
        public readonly ?string $firstName = null,
        public readonly ?string $otherNames = null,
        public readonly ?string $lastName = null,
        public readonly ?string $fullName = null,
        public readonly ?string $idNumber = null,
        public readonly ?string $dateOfBirth = null,
        public readonly ?string $gender = null,
        public readonly ?string $issuanceDate = null,
        public readonly ?bool $isDeceased = null,
        public readonly ?string $expirationDate = null,
        public readonly ?string $photoUrl = null,
        public readonly ?string $phoneNumber = null,
        public readonly ?string $phoneNumber2 = null,
        public readonly ?string $documentLink = null,
        public readonly ?string $addressUnparsed = null,
        public readonly ?string $secondaryIdNumber = null,
        public readonly ?string $nationality = null,
        public readonly ?string $countryOfBirth = null,
        public readonly ?string $placeOfBirth = null,
        public readonly ?string $placeOfIssuance = null,
        public readonly ?string $occupation = null,
        public readonly ?string $email = null,
        public readonly ?string $title = null,
        public readonly ?string $dateOfDeath = null,
        public readonly ?string $idStatus = null,
        public readonly ?string $regionOfOrigin = null,
        public readonly ?string $localAreaOfOrigin = null,
        public readonly ?string $maritalStatus = null,
        public readonly ?EnhancedKycAddress $address = null,
    ) {
    }

    /**
     * @param array<string, mixed> $data the decoded id_fields object
     */
    public static function fromArray(array $data): self
    {
        return new self(
            firstName: isset($data['first_name']) ? (string) $data['first_name'] : null,
            otherNames: isset($data['other_names']) ? (string) $data['other_names'] : null,
            lastName: isset($data['last_name']) ? (string) $data['last_name'] : null,
            fullName: isset($data['full_name']) ? (string) $data['full_name'] : null,
            idNumber: isset($data['id_number']) ? (string) $data['id_number'] : null,
            dateOfBirth: isset($data['date_of_birth']) ? (string) $data['date_of_birth'] : null,
            gender: isset($data['gender']) ? (string) $data['gender'] : null,
            issuanceDate: isset($data['issuance_date']) ? (string) $data['issuance_date'] : null,
            isDeceased: isset($data['is_deceased']) ? (bool) $data['is_deceased'] : null,
            expirationDate: isset($data['expiration_date']) ? (string) $data['expiration_date'] : null,
            photoUrl: isset($data['photo_url']) ? (string) $data['photo_url'] : null,
            phoneNumber: isset($data['phone_number']) ? (string) $data['phone_number'] : null,
            phoneNumber2: isset($data['phone_number_2']) ? (string) $data['phone_number_2'] : null,
            documentLink: isset($data['document_link']) ? (string) $data['document_link'] : null,
            addressUnparsed: isset($data['address_unparsed']) ? (string) $data['address_unparsed'] : null,
            secondaryIdNumber: isset($data['secondary_id_number']) ? (string) $data['secondary_id_number'] : null,
            nationality: isset($data['nationality']) ? (string) $data['nationality'] : null,
            countryOfBirth: isset($data['country_of_birth']) ? (string) $data['country_of_birth'] : null,
            placeOfBirth: isset($data['place_of_birth']) ? (string) $data['place_of_birth'] : null,
            placeOfIssuance: isset($data['place_of_issuance']) ? (string) $data['place_of_issuance'] : null,
            occupation: isset($data['occupation']) ? (string) $data['occupation'] : null,
            email: isset($data['email']) ? (string) $data['email'] : null,
            title: isset($data['title']) ? (string) $data['title'] : null,
            dateOfDeath: isset($data['date_of_death']) ? (string) $data['date_of_death'] : null,
            idStatus: isset($data['id_status']) ? (string) $data['id_status'] : null,
            regionOfOrigin: isset($data['region_of_origin']) ? (string) $data['region_of_origin'] : null,
            localAreaOfOrigin: isset($data['local_area_of_origin']) ? (string) $data['local_area_of_origin'] : null,
            maritalStatus: isset($data['marital_status']) ? (string) $data['marital_status'] : null,
            address: isset($data['address']) && is_array($data['address'])
                ? EnhancedKycAddress::fromArray($data['address'])
                : null,
        );
    }
}
