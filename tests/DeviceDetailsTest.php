<?php

declare(strict_types=1);

namespace SmileIdentity\Tests;

use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use SmileIdentity\Client;
use SmileIdentity\Consent;
use SmileIdentity\Tests\Support\MockClient;
use SmileIdentity\Tests\Support\MultipartParser;

/** `device_details` is sent as a JSON part on every entry endpoint, and device_signals is read from results. */
final class DeviceDetailsTest extends TestCase
{
    private const JPEG = "\xFF\xD8\xFF\xE0fake-jpeg-bytes";
    private const DEVICE_JSON = '[{"name":"ip","value":"102.89.1.10"}]';

    /** @var list<array{name: string, value: string}> */
    private const DEVICE = [['name' => 'ip', 'value' => '102.89.1.10']];

    private static function consent(): Consent
    {
        return Consent::granted(
            grantedAt: '2026-03-06T12:00:00.000Z',
            noticeLanguage: 'EN',
            noticePrivacyPolicyUrl: 'https://example.com/privacy',
        );
    }

    /** @return array<string, mixed> */
    private static function user(): array
    {
        return ['given_names' => 'Amina', 'last_name' => 'Clearwater', 'email' => 'amina@example.com'];
    }

    /** @return iterable<string, array{0: string, 1: callable(Client): mixed}> */
    public static function calls(): iterable
    {
        $d = self::DEVICE;
        $images = array_fill(0, 7, self::JPEG);

        yield 'enhanced kyc' => ['/v3/enhanced_kyc', fn (Client $c) => $c->enhancedKyc->verify('NG', 'NIN', '1', self::user(), self::consent(), deviceDetails: $d)];
        yield 'enhanced kyc sync' => ['/v3/enhanced_kyc/sync', fn (Client $c) => $c->enhancedKyc->verifySync('NG', 'NIN', '1', self::user(), self::consent(), deviceDetails: $d)];
        yield 'basic kyc' => ['/v3/basic_kyc', fn (Client $c) => $c->basicKyc->verify('NG', 'BVN', '1', self::user(), self::consent(), deviceDetails: $d)];
        yield 'basic kyc sync' => ['/v3/basic_kyc/sync', fn (Client $c) => $c->basicKyc->verifySync('NG', 'BVN', '1', self::user(), self::consent(), deviceDetails: $d)];
        yield 'phone' => ['/v3/phone', fn (Client $c) => $c->phone->verify('NG', '+2348012345678', self::user(), self::consent(), deviceDetails: $d)];
        yield 'address' => ['/v3/address', fn (Client $c) => $c->address->verify('12 Test Road', 'ZA', self::user(), self::consent(), idNumber: '1', deviceDetails: $d)];
        yield 'aml' => ['/v3/aml', fn (Client $c) => $c->aml->oneTime(['NG'], 'Amina C', self::user(), self::consent(), deviceDetails: $d)];
        yield 'aml sync' => ['/v3/aml/sync', fn (Client $c) => $c->aml->oneTimeSync(['NG'], 'Amina C', self::user(), self::consent(), deviceDetails: $d)];
        yield 'aml monitoring' => ['/v3/aml/monitoring', fn (Client $c) => $c->aml->monitoring(['NG'], self::user(), self::consent(), fullName: 'Amina C', deviceDetails: $d)];
        yield 'biometric kyc' => ['/v3/biometric_kyc', fn (Client $c) => $c->biometricKyc->verify(self::consent(), 'NG', 'BVN', '1', self::user(), self::JPEG, $images, deviceDetails: $d)];
        yield 'registration' => ['/v3/registration', fn (Client $c) => $c->biometric->enroll(self::JPEG, $images, self::consent(), self::user(), deviceDetails: $d)];
        yield 'authentication' => ['/v3/authentication', fn (Client $c) => $c->biometric->authenticate('user_1', self::consent(), self::user(), self::JPEG, $images, deviceDetails: $d)];
        yield 'compare' => ['/v3/compare', fn (Client $c) => $c->biometric->compare(self::JPEG, self::JPEG, 'selfie', self::consent(), self::user(), deviceDetails: $d)];
        yield 'document verification' => ['/v3/document_verification', fn (Client $c) => $c->documents->verify(self::JPEG, $images, self::JPEG, self::consent(), 'NG', self::user(), deviceDetails: $d)];
        yield 'enhanced document verification' => ['/v3/enhanced_document_verification', fn (Client $c) => $c->documents->verifyEnhanced(self::JPEG, $images, self::JPEG, self::consent(), 'NG', 'NIN', self::user(), deviceDetails: $d)];
        yield 'residency document verification' => ['/v3/residency_document_verification', fn (Client $c) => $c->documents->verifyResidency(self::JPEG, $images, self::JPEG, self::JPEG, self::consent(), 'NG', self::user(), deviceDetails: $d)];
    }

    /** @param callable(Client): mixed $call */
    #[\PHPUnit\Framework\Attributes\DataProvider('calls')]
    public function testDeviceDetailsIsSentAsAJsonPart(string $path, callable $call): void
    {
        $body = str_ends_with($path, '/sync')
            ? new Response(200, [], '{"status":"clear","message":"ok"}')
            : MockClient::acceptedResponse('accepted');
        $mock = new MockClient([MockClient::tokenResponse(), $body]);

        $call($mock->client);

        $request = $mock->request(1);
        self::assertSame('https://testapi.smileidentity.com' . $path, (string) $request->getUri());
        $parts = MultipartParser::parse($request);
        $device = MultipartParser::named($parts, 'device_details');
        self::assertCount(1, $device);
        self::assertSame('application/json', $device[0]['contentType']);
        self::assertSame(self::DEVICE_JSON, $device[0]['body']);
        self::assertCount(0, MultipartParser::named($parts, 'metadata'));
    }

    public function testDeviceDetailsIsOmittedWhenNotGiven(): void
    {
        $mock = new MockClient([MockClient::tokenResponse(), MockClient::acceptedResponse('accepted')]);

        $mock->client->phone->verify('NG', '+2348012345678', self::user(), self::consent());

        self::assertCount(0, MultipartParser::named(MultipartParser::parse($mock->request(1)), 'device_details'));
    }

    public function testEnhancedKycResultReadsDeviceSignals(): void
    {
        $signals = [
            'device_details' => [
                'ip' => '102.89.1.10',
                'ip_information' => ['city' => 'Lagos', 'country' => 'NG', 'ip_timezone' => 'Africa/Lagos', 'isp' => 'X', 'latitude' => '6.5', 'longitude' => '3.3', 'region' => 'Lagos'],
            ],
        ];
        $mock = new MockClient([MockClient::tokenResponse(), new Response(200, [], (string) json_encode(['status' => 'clear', 'message' => 'ok', 'device_signals' => $signals]))]);
        $result = $mock->client->enhancedKyc->verifySync('NG', 'NIN', '1', self::user(), self::consent(), deviceDetails: self::DEVICE);
        self::assertSame($signals, $result->deviceSignals);

        $none = new MockClient([MockClient::tokenResponse(), new Response(200, [], '{"status":"clear","device_signals":null}')]);
        self::assertNull($none->client->enhancedKyc->verifySync('NG', 'NIN', '1', self::user(), self::consent())->deviceSignals);
    }

    public function testBasicKycAndAmlResultsReadDeviceDetailsFromDeviceSignals(): void
    {
        $signals = ['device_details' => ['ip' => '2001:db8::1', 'ip_information' => null]];
        $body = (string) json_encode(['status' => 'clear', 'message' => 'ok', 'device_signals' => $signals]);

        $basic = new MockClient([MockClient::tokenResponse(), new Response(200, [], $body)]);
        $result = $basic->client->basicKyc->verifySync('NG', 'BVN', '1', self::user(), self::consent(), deviceDetails: self::DEVICE);
        self::assertSame($signals, $result->deviceSignals);

        $aml = new MockClient([MockClient::tokenResponse(), new Response(200, [], $body)]);
        $result = $aml->client->aml->oneTimeSync(['NG'], 'Amina C', self::user(), self::consent(), deviceDetails: self::DEVICE);
        self::assertSame($signals, $result->deviceSignals);
    }
}
