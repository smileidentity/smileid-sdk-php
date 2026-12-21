<?php

declare(strict_types=1);

namespace SmileIdentity\Tests;

use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;
use SmileIdentity\Client;
use SmileIdentity\Client\ApiRequest;
use SmileIdentity\Client\Config;
use SmileIdentity\Client\Transport;
use SmileIdentity\Consent;
use SmileIdentity\Errors\APIError;
use SmileIdentity\Errors\AuthenticationError;
use SmileIdentity\Errors\SmileIDError;
use SmileIdentity\Errors\UnexpectedResponseError;
use SmileIdentity\Errors\ValidationError;
use SmileIdentity\Tests\Support\MockClient;
use SmileIdentity\Tests\Support\MultipartParser;

/**
 * Token lifecycle: every authenticated request mints its own token; a job's
 * token is bound to its product, user and grant, any other call's to nothing;
 * a failed mint never sends the job; a 401 is not retried; no token on the
 * unauthenticated services calls; lowercase headers on /v3/token.
 */
final class TokenLifecycleTest extends TestCase
{
    private const FAKE_JPEG = "\xFF\xD8\xFF\xE0fake-jpeg-bytes";
    private const STATUS_BODY = '{"status":"clear","job_id":"job_1","user_id":"user_1","message":"Job completed"}';

    private static function consent(): Consent
    {
        return Consent::granted('2026-03-06T12:00:00.000Z', 'EN', 'https://example.com/privacy');
    }

    /**
     * @return array<string, mixed>
     */
    private static function userDetails(): array
    {
        return ['given_names' => 'John', 'last_name' => 'Doe', 'email' => 'john@example.com'];
    }

    /**
     * @return array<int, string>
     */
    private static function livenessImages(): array
    {
        return array_fill(0, 7, self::FAKE_JPEG);
    }

    private static function enhancedKyc(Client $client, ?string $userId = null): mixed
    {
        return $client->enhancedKyc->verify(
            country: 'NG',
            idType: 'NIN',
            idNumber: '12345678901',
            userDetails: self::userDetails(),
            consent: self::consent(),
            userId: $userId,
        );
    }

    private static function biometricKyc(Client $client, mixed $useEnrolledImage): mixed
    {
        return $client->biometricKyc->verify(
            consent: self::consent(),
            country: 'NG',
            idType: 'NIN',
            idNumber: '12345678901',
            userDetails: self::userDetails(),
            useEnrolledImage: $useEnrolledImage,
            userId: 'user-1',
        );
    }

    /**
     * @return array<string, string>
     */
    private function claims(RequestInterface $tokenRequest): array
    {
        if ((string) $tokenRequest->getBody() === '') {
            return [];
        }

        $claims = [];
        foreach (MultipartParser::parse($tokenRequest) as $part) {
            $claims[(string) $part['name']] = $part['body'];
        }

        return $claims;
    }

    public function testTokenEndpointUsesLowercaseHeadersAndNoBody(): void
    {
        $mock = new MockClient([
            MockClient::tokenResponse(),
            new Response(200, [], self::STATUS_BODY),
        ]);

        $mock->client->verifications->retrieve('job_01h8x9y2z3a4b5c6d7e8f9g0h1');

        $tokenRequest = $mock->request(0);
        self::assertSame('POST', $tokenRequest->getMethod());
        self::assertSame('https://testapi.smileidentity.com/v3/token', (string) $tokenRequest->getUri());
        // Exact documented lowercase header names, sent verbatim.
        self::assertSame('1234', $tokenRequest->getHeaderLine('smileid-partner-id'));
        self::assertSame('test-api-key', $tokenRequest->getHeaderLine('smileid-api-key'));
        // No token on the token call itself, and no body when no claims are bound.
        self::assertFalse($tokenRequest->hasHeader('SmileID-Token'));
        self::assertSame('', (string) $tokenRequest->getBody());
        // Telemetry rides every request, including token.
        self::assertSame('php', $tokenRequest->getHeaderLine('SmileID-Source-SDK'));
    }

    public function testEachJobMintsItsOwnToken(): void
    {
        $mock = new MockClient([
            MockClient::tokenResponse(),
            new Response(200, [], '{"status":"processing","job_id":"job_1","user_id":"user_1","message":"..."}'),
            MockClient::tokenResponse(),
            new Response(200, [], self::STATUS_BODY),
        ]);

        $mock->client->verifications->retrieve('job_1');
        $mock->client->verifications->retrieve('job_1');

        self::assertCount(4, $mock->history);
        self::assertSame('/v3/token', $mock->request(0)->getUri()->getPath());
        self::assertSame('/v3/status/job_1', $mock->request(1)->getUri()->getPath());
        self::assertSame('/v3/token', $mock->request(2)->getUri()->getPath());
        self::assertSame('/v3/status/job_1', $mock->request(3)->getUri()->getPath());
    }

    /**
     * @return array<string, array{0: string, 1: \Closure(Client): mixed}>
     */
    public static function jobOperations(): array
    {
        $jpeg = self::FAKE_JPEG;
        $liveness = self::livenessImages();
        $consent = self::consent();
        $details = self::userDetails();

        return [
            'enhanced_kyc' => ['enhanced_kyc', fn (Client $c) => self::enhancedKyc($c, 'user-1')],
            'document_verification' => ['document_verification', fn (Client $c) => $c->documents->verify(
                selfieImage: $jpeg,
                livenessImages: $liveness,
                document: $jpeg,
                consent: $consent,
                country: 'NG',
                userDetails: $details,
                userId: 'user-1',
            )],
            'enhanced_document_verification' => ['enhanced_document_verification', fn (Client $c) => $c->documents->verifyEnhanced(
                selfieImage: $jpeg,
                livenessImages: $liveness,
                document: $jpeg,
                consent: $consent,
                country: 'NG',
                userDetails: $details,
                idType: 'PASSPORT',
                userId: 'user-1',
            )],
            'residency_document_verification' => ['residency_document_verification', fn (Client $c) => $c->documents->verifyResidency(
                selfieImage: $jpeg,
                livenessImages: $liveness,
                document: $jpeg,
                visa: $jpeg,
                consent: $consent,
                country: 'NG',
                userDetails: $details,
                userId: 'user-1',
            )],
            'biometric_kyc' => ['biometric_kyc', fn (Client $c) => $c->biometricKyc->verify(
                consent: $consent,
                country: 'NG',
                idType: 'NIN',
                idNumber: '12345678901',
                userDetails: $details,
                selfieImage: $jpeg,
                livenessImages: $liveness,
                userId: 'user-1',
            )],
            'smart_selfie_registration' => ['smart_selfie_registration', fn (Client $c) => $c->biometric->enroll(
                selfieImage: $jpeg,
                livenessImages: $liveness,
                consent: $consent,
                userDetails: $details,
                userId: 'user-1',
            )],
            'smart_selfie_authentication' => ['smart_selfie_authentication', fn (Client $c) => $c->biometric->authenticate(
                userId: 'user-1',
                consent: $consent,
                userDetails: $details,
                selfieImage: $jpeg,
                livenessImages: $liveness,
            )],
            'smart_selfie_compare' => ['smart_selfie_compare', fn (Client $c) => $c->biometric->compare(
                selfieImage: $jpeg,
                comparisonImage: $jpeg,
                comparisonImageType: 'id_card',
                consent: $consent,
                userDetails: $details,
                userId: 'user-1',
            )],
        ];
    }

    /**
     * @return array<string, array{0: string, 1: \Closure(Client): mixed}>
     */
    public static function unboundOperations(): array
    {
        return [
            'status' => ['status', fn (Client $c) => $c->verifications->retrieve('job_1')],
            'replay' => ['replay', fn (Client $c) => $c->verifications->replay('job_1')],
            'report_fraud' => ['report_fraud', fn (Client $c) => $c->users->flagFraud(
                'user-1',
                reason: 'MULE_ACCOUNT',
                reportedBy: 'risk@partner.example',
            )],
            'id_status' => ['id_status', fn (Client $c) => $c->services->idStatus('NG', 'NIN')],
            'id_number_rate_limit_reset' => ['id_number_rate_limit_reset', fn (Client $c) => $c->services->resetIdNumberRateLimit('NG', 'BVN', '00000000000')],
        ];
    }

    /**
     * @param \Closure(Client): mixed $call
     */
    #[DataProvider('jobOperations')]
    public function testJobTokenBindsItsUserAndProduct(string $product, \Closure $call): void
    {
        $mock = new MockClient([MockClient::tokenResponse(), MockClient::acceptedResponse()]);

        $call($mock->client);

        self::assertSame(['user_id' => 'user-1', 'product' => $product], $this->claims($mock->request(0)));
    }

    /**
     * @param \Closure(Client): mixed $call
     */
    #[DataProvider('unboundOperations')]
    public function testNonJobTokenBindsNothing(string $name, \Closure $call): void
    {
        $mock = new MockClient([MockClient::tokenResponse(), new Response(200, [], '{"status":"ok"}')]);

        $call($mock->client);

        self::assertSame('/v3/token', $mock->request(0)->getUri()->getPath());
        self::assertSame('', (string) $mock->request(0)->getBody());
    }

    /**
     * @return array<string, array{0: string, 1: \Closure(Client): mixed}>
     */
    public static function amlOperations(): array
    {
        $consent = Consent::granted(
            grantedAt: '2026-03-06T12:00:00.000Z',
            noticeLanguage: 'EN',
            noticePrivacyPolicyUrl: 'https://example.com/privacy',
        );
        $details = ['given_names' => 'John', 'last_name' => 'Doe', 'email' => 'john@example.com'];

        return [
            'one_time_aml' => ['one_time_aml', fn (Client $c) => $c->aml->oneTime(
                countries: ['NG'],
                fullName: 'John Doe',
                userDetails: $details,
                consent: $consent,
                callbackUrl: 'https://example.com/callback',
            )],
            'one_time_aml sync' => ['one_time_aml', fn (Client $c) => $c->aml->oneTimeSync(
                countries: ['NG'],
                fullName: 'John Doe',
                userDetails: $details,
                consent: $consent,
                callbackUrl: 'https://example.com/callback',
            )],
            'aml monitoring' => ['aml', fn (Client $c) => $c->aml->monitoring(
                countries: ['NG'],
                userDetails: $details,
                consent: $consent,
                fullName: 'John Doe',
                callbackUrl: 'https://example.com/callback',
            )],
            'aml monitoring news' => ['aml', fn (Client $c) => $c->aml->monitoringNews(
                'job_1',
                'ref_001',
                'financial_crime',
            )],
        ];
    }

    /**
     * @param \Closure(Client): mixed $call
     */
    #[DataProvider('amlOperations')]
    public function testAmlTokenBindsItsProduct(string $product, \Closure $call): void
    {
        $mock = new MockClient([MockClient::tokenResponse(), new Response(202, [], '{"status":"accepted","message":"ok","job_id":"j","user_id":"u","created_at":"2026-03-10T12:00:00.000Z"}')]);

        $call($mock->client);

        self::assertSame(['product' => $product], $this->claims($mock->request(0)));
    }

    public function testJobWithoutAUserBindsOnlyTheProduct(): void
    {
        $mock = new MockClient([MockClient::tokenResponse(), MockClient::acceptedResponse()]);

        self::enhancedKyc($mock->client);

        self::assertSame(['product' => 'enhanced_kyc'], $this->claims($mock->request(0)));
    }

    public function testEachJobSendsTheTokenMintedForIt(): void
    {
        $mock = new MockClient([
            MockClient::tokenResponse(token: 'token-1'),
            MockClient::acceptedResponse(),
            MockClient::tokenResponse(token: 'token-2'),
            MockClient::acceptedResponse(),
        ]);

        foreach ([1, 2] as $_) {
            self::enhancedKyc($mock->client);
        }

        self::assertSame('token-1', $mock->request(1)->getHeaderLine('SmileID-Token'));
        self::assertSame('token-2', $mock->request(3)->getHeaderLine('SmileID-Token'));
    }

    /**
     * @return array<string, array{0: Response, 1: class-string<\Throwable>}>
     */
    public static function failedMints(): array
    {
        return [
            '401' => [new Response(401, [], '{"status":"Unauthorized","message":"bad key"}'), AuthenticationError::class],
            '503' => [new Response(503, [], '{"status":"error","message":"busy"}'), APIError::class],
            'empty token' => [new Response(200, [], '{"token":""}'), UnexpectedResponseError::class],
        ];
    }

    /**
     * @param class-string<\Throwable> $error
     */
    #[DataProvider('failedMints')]
    public function testFailedMintNeverSendsTheJob(Response $response, string $error): void
    {
        $mock = new MockClient([$response, $response, $response, MockClient::acceptedResponse()]);

        try {
            self::enhancedKyc($mock->client);
            self::fail('Expected ' . $error);
        } catch (SmileIDError $e) {
            self::assertInstanceOf($error, $e);
        }

        foreach ($mock->history as $entry) {
            self::assertSame('/v3/token', $entry['request']->getUri()->getPath());
        }
    }

    public function testMintUsesTheConfiguredTimeout(): void
    {
        $mock = new MockClient([MockClient::tokenResponse(), MockClient::acceptedResponse()], ['timeout' => 7.0]);

        self::enhancedKyc($mock->client);

        self::assertEquals(7.0, $mock->history[0]['options']['timeout']);
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function badUserIds(): array
    {
        return ['empty' => [''], 'leading space' => [' user-1'], 'trailing space' => ['user-1 ']];
    }

    #[DataProvider('badUserIds')]
    public function testEmptyOrPaddedUserIdIsRejected(string $userId): void
    {
        $mock = new MockClient([]);

        try {
            self::enhancedKyc($mock->client, $userId);
            self::fail('Expected ValidationError');
        } catch (ValidationError $e) {
            self::assertStringContainsString('user_id', $e->getMessage());
        }

        self::assertCount(0, $mock->history);
    }

    #[DataProvider('badUserIds')]
    public function testEmptyOrPaddedBodyUserIdIsRejected(string $userId): void
    {
        $mock = new MockClient([]);

        try {
            $mock->client->biometric->authenticate(
                userId: $userId,
                consent: self::consent(),
                userDetails: self::userDetails(),
                selfieImage: self::FAKE_JPEG,
                livenessImages: self::livenessImages(),
            );
            self::fail('Expected ValidationError');
        } catch (ValidationError $e) {
            self::assertStringContainsString('user_id', $e->getMessage());
        }

        self::assertCount(0, $mock->history);
    }

    public function testUnauthorizedIsNotRetried(): void
    {
        $mock = new MockClient([
            MockClient::tokenResponse(),
            new Response(401, [], '{"status":"Unauthorized","message":"Token expired"}'),
        ]);

        try {
            $mock->client->verifications->retrieve('job_1');
            self::fail('Expected AuthenticationError');
        } catch (AuthenticationError $e) {
            self::assertSame(401, $e->statusCode);
            self::assertSame('Token expired', $e->getMessage());
        }

        self::assertCount(2, $mock->history);
    }

    public function testRetriesReuseTheRequestToken(): void
    {
        $mock = new MockClient([
            MockClient::tokenResponse(),
            new Response(503, [], '{"status":"error","message":"busy"}'),
            new Response(200, [], self::STATUS_BODY),
        ]);

        $mock->client->verifications->retrieve('job_1');

        self::assertCount(3, $mock->history);
        self::assertSame('/v3/token', $mock->request(0)->getUri()->getPath());
        self::assertSame('/v3/status/job_1', $mock->request(1)->getUri()->getPath());
        self::assertSame('/v3/status/job_1', $mock->request(2)->getUri()->getPath());
        self::assertSame(
            $mock->request(1)->getHeaderLine('SmileID-Token'),
            $mock->request(2)->getHeaderLine('SmileID-Token'),
        );
    }

    public function testEnrolledImageGrantIsBoundToTheJobToken(): void
    {
        $mock = new MockClient([MockClient::tokenResponse(), MockClient::acceptedResponse()]);

        $mock->client->biometricKyc->verify(
            consent: self::consent(),
            country: 'NG',
            idType: 'NIN',
            idNumber: '12345678901',
            userDetails: self::userDetails(),
            useEnrolledImage: true,
            userId: 'user-1',
        );

        self::assertSame(
            ['user_id' => 'user-1', 'product' => 'biometric_kyc', 'use_enrolled_image' => 'true'],
            $this->claims($mock->request(0)),
        );

        $jobParts = array_column(MultipartParser::parse($mock->request(1)), 'name');
        self::assertSame([], array_intersect($jobParts, ['use_enrolled_image', 'selfie_image', 'liveness_images']));
    }

    private static function enroll(Client $client, ?bool $allowNewEnroll, ?string $userId): mixed
    {
        return $client->biometric->enroll(
            selfieImage: "\xFF\xD8\xFF\xE0fake",
            livenessImages: array_fill(0, 6, "\xFF\xD8\xFF\xE0fake"),
            consent: self::consent(),
            userDetails: self::userDetails(),
            allowNewEnroll: $allowNewEnroll,
            userId: $userId,
        );
    }

    public function testAllowNewEnrollIsBoundToTheEnrollToken(): void
    {
        $mock = new MockClient([MockClient::tokenResponse(), MockClient::acceptedResponse()]);

        self::enroll($mock->client, true, 'user-1');

        self::assertSame(
            ['user_id' => 'user-1', 'product' => 'smart_selfie_registration', 'allow_new_enroll' => 'true'],
            $this->claims($mock->request(0)),
        );
        $jobParts = MultipartParser::parse($mock->request(1));
        self::assertCount(0, MultipartParser::named($jobParts, 'allow_new_enroll'));
        self::assertSame(['user-1'], array_column(MultipartParser::named($jobParts, 'user_id'), 'body'));
        self::assertFalse($mock->request(1)->hasHeader('User-ID'));
    }

    public function testAllowNewEnrollFalseSendsNoGrant(): void
    {
        $mock = new MockClient([MockClient::tokenResponse(), MockClient::acceptedResponse()]);

        self::enroll($mock->client, false, null);

        self::assertSame(['product' => 'smart_selfie_registration'], $this->claims($mock->request(0)));
        self::assertCount(0, MultipartParser::named(MultipartParser::parse($mock->request(1)), 'allow_new_enroll'));
    }

    public function testAllowNewEnrollIsBoundToTheCompareToken(): void
    {
        $mock = new MockClient([MockClient::tokenResponse(), MockClient::acceptedResponse()]);

        $mock->client->biometric->compare(
            selfieImage: "\xFF\xD8\xFF\xE0fake",
            comparisonImage: "\xFF\xD8\xFF\xE0fake",
            comparisonImageType: 'ID_PHOTO',
            consent: self::consent(),
            userDetails: self::userDetails(),
            allowNewEnroll: true,
            userId: 'user-1',
        );

        self::assertSame(
            ['user_id' => 'user-1', 'product' => 'smart_selfie_compare', 'allow_new_enroll' => 'true'],
            $this->claims($mock->request(0)),
        );
        self::assertCount(0, MultipartParser::named(MultipartParser::parse($mock->request(1)), 'allow_new_enroll'));
    }

    /**
     * @return array<string, array{?string}>
     */
    public static function missingUserIds(): array
    {
        return ['null' => [null], 'empty' => [''], 'blank' => ['  ']];
    }

    #[DataProvider('missingUserIds')]
    public function testAllowNewEnrollRequiresAUserBeforeAnyRequest(?string $userId): void
    {
        $mock = new MockClient([]);

        foreach ([
            fn () => self::enroll($mock->client, true, $userId),
            fn () => $mock->client->biometric->compare(
                selfieImage: 'x',
                comparisonImage: 'y',
                comparisonImageType: 'ID_PHOTO',
                consent: self::consent(),
                userDetails: self::userDetails(),
                allowNewEnroll: true,
                userId: $userId,
            ),
        ] as $call) {
            try {
                $call();
                self::fail('Expected ValidationError');
            } catch (ValidationError $e) {
                self::assertStringContainsString('user_id is required when allow_new_enroll is true', $e->getMessage());
            }
        }

        self::assertCount(0, $mock->history);
    }

    /**
     * @return array<string, array{mixed}>
     */
    public static function nonBooleanAllowNewEnrolls(): array
    {
        return ['string false' => ['false'], 'string true' => ['true'], 'one' => [1], 'zero' => [0]];
    }

    /**
     * A caller without strict_types would have these coerced by a `?bool`
     * parameter ('false' to true), so the SDK rejects them itself.
     */
    #[DataProvider('nonBooleanAllowNewEnrolls')]
    public function testAllowNewEnrollRejectsNonBooleansBeforeAnyRequest(mixed $allowNewEnroll): void
    {
        $mock = new MockClient([]);

        foreach ([
            fn () => $mock->client->biometric->enroll(
                selfieImage: 'x',
                livenessImages: array_fill(0, 6, 'x'),
                consent: self::consent(),
                userDetails: self::userDetails(),
                allowNewEnroll: $allowNewEnroll,
                userId: 'user-1',
            ),
            fn () => $mock->client->biometric->compare(
                selfieImage: 'x',
                comparisonImage: 'y',
                comparisonImageType: 'ID_PHOTO',
                consent: self::consent(),
                userDetails: self::userDetails(),
                allowNewEnroll: $allowNewEnroll,
                userId: 'user-1',
            ),
        ] as $call) {
            try {
                $call();
                self::fail('Expected ValidationError');
            } catch (ValidationError $e) {
                self::assertStringContainsString('allow_new_enroll must be true or false', $e->getMessage());
            }
        }

        self::assertCount(0, $mock->history);
    }

    public function testTransportRefusesBothGrantsOnOneToken(): void
    {
        $history = [];
        $stack = HandlerStack::create(new MockHandler([]));
        $stack->push(Middleware::history($history));
        $transport = new Transport(new Config('1234', 'test-api-key'), new GuzzleClient(['handler' => $stack]));
        $request = new ApiRequest(
            method: 'POST',
            path: '/v3/registration',
            authenticated: true,
            idempotent: false,
            userIdHeader: 'user-1',
            product: 'smart_selfie_registration',
        );

        try {
            $transport->withEnrolledImageGrant()->withAllowNewEnrollGrant()->send($request);
            self::fail('Expected ValidationError');
        } catch (ValidationError $e) {
            self::assertStringContainsString('cannot both be true', $e->getMessage());
        }

        self::assertCount(0, $history);
    }

    public function testTransportRefusesAllowNewEnrollWithoutAUser(): void
    {
        $history = [];
        $stack = HandlerStack::create(new MockHandler([]));
        $stack->push(Middleware::history($history));
        $transport = new Transport(new Config('1234', 'test-api-key'), new GuzzleClient(['handler' => $stack]));
        $request = new ApiRequest(
            method: 'POST',
            path: '/v3/registration',
            authenticated: true,
            idempotent: false,
            product: 'smart_selfie_registration',
        );

        try {
            $transport->withAllowNewEnrollGrant()->send($request);
            self::fail('Expected ValidationError');
        } catch (ValidationError $e) {
            self::assertStringContainsString('user_id is required when allow_new_enroll is true', $e->getMessage());
        }

        self::assertCount(0, $history);
    }

    public function testGrantDoesNotReachLaterRequests(): void
    {
        $mock = new MockClient([
            MockClient::tokenResponse(token: 'token-1'),
            MockClient::acceptedResponse(),
            MockClient::tokenResponse(token: 'token-2'),
            new Response(200, [], self::STATUS_BODY),
        ]);

        self::biometricKyc($mock->client, true);
        $mock->client->verifications->retrieve('job_1');

        self::assertCount(4, $mock->history);
        self::assertSame('token-1', $mock->request(1)->getHeaderLine('SmileID-Token'));
        self::assertSame('token-2', $mock->request(3)->getHeaderLine('SmileID-Token'));
        self::assertSame([], $this->claims($mock->request(2)));
    }

    public function testTransportRefusesAGrantWithoutAUser(): void
    {
        $history = [];
        $stack = HandlerStack::create(new MockHandler([]));
        $stack->push(Middleware::history($history));
        $transport = new Transport(new Config('1234', 'test-api-key'), new GuzzleClient(['handler' => $stack]));
        $request = new ApiRequest(
            method: 'POST',
            path: '/v3/biometric_kyc',
            authenticated: true,
            idempotent: false,
            product: 'biometric_kyc',
        );

        try {
            $transport->withEnrolledImageGrant()->send($request);
            self::fail('Expected ValidationError');
        } catch (ValidationError $e) {
            self::assertStringContainsString('user_id is required', $e->getMessage());
        }

        self::assertCount(0, $history);
    }

    /**
     * @return array<string, array{0: mixed}>
     */
    public static function nonBoolGrants(): array
    {
        return ['string true' => ['true'], 'string false' => ['false'], 'int' => [1], 'null' => [null]];
    }

    #[DataProvider('nonBoolGrants')]
    public function testGrantAcceptsOnlyABool(mixed $value): void
    {
        $mock = new MockClient([]);

        try {
            self::biometricKyc($mock->client, $value);
            self::fail('Expected ValidationError');
        } catch (ValidationError $e) {
            self::assertStringContainsString('use_enrolled_image must be a bool', $e->getMessage());
        }

        self::assertCount(0, $mock->history);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function documentMethods(): iterable
    {
        yield 'verify' => ['verify', 'document_verification'];
        yield 'verifyEnhanced' => ['verifyEnhanced', 'enhanced_document_verification'];
        yield 'verifyResidency' => ['verifyResidency', 'residency_document_verification'];
    }

    /**
     * @param array<string, mixed> $overrides
     */
    private static function document(Client $client, string $method, array $overrides): mixed
    {
        $args = array_merge([
            'selfieImage' => self::FAKE_JPEG,
            'livenessImages' => self::livenessImages(),
            'document' => self::FAKE_JPEG,
            'consent' => self::consent(),
            'country' => 'NG',
            'userDetails' => self::userDetails(),
        ], $overrides);
        if ($method === 'verifyEnhanced') {
            $args['idType'] = 'PASSPORT';
        }
        if ($method === 'verifyResidency') {
            $args['visa'] = self::FAKE_JPEG;
        }

        return $client->documents->{$method}(...$args);
    }

    #[DataProvider('documentMethods')]
    public function testDocumentEnrolledImageGrantIsBoundToTheJobToken(string $method, string $product): void
    {
        $mock = new MockClient([MockClient::tokenResponse(), MockClient::acceptedResponse()]);

        // A selfie passed with the grant is ignored by the API, so it is not sent;
        // liveness images still are, to be checked against the enrolled selfie.
        self::document($mock->client, $method, ['useEnrolledImage' => true, 'userId' => 'user-1']);

        self::assertSame(
            ['user_id' => 'user-1', 'product' => $product, 'use_enrolled_image' => 'true'],
            $this->claims($mock->request(0)),
        );

        $jobParts = MultipartParser::parse($mock->request(1));
        self::assertSame('/v3/' . $product, $mock->request(1)->getUri()->getPath());
        self::assertFalse($mock->request(1)->hasHeader('User-ID'));
        self::assertSame(['user-1'], array_column(MultipartParser::named($jobParts, 'user_id'), 'body'));
        self::assertCount(0, MultipartParser::named($jobParts, 'selfie_image'));
        self::assertCount(0, MultipartParser::named($jobParts, 'use_enrolled_image'));
        self::assertCount(7, MultipartParser::named($jobParts, 'liveness_images'));
        self::assertCount(1, MultipartParser::named($jobParts, 'document'));
    }

    #[DataProvider('documentMethods')]
    public function testDocumentEnrolledImageGrantWithoutImages(string $method, string $product): void
    {
        $mock = new MockClient([MockClient::tokenResponse(), MockClient::acceptedResponse()]);

        self::document($mock->client, $method, [
            'selfieImage' => null,
            'livenessImages' => null,
            'useEnrolledImage' => true,
            'userId' => 'user-1',
        ]);

        self::assertSame(
            ['user_id' => 'user-1', 'product' => $product, 'use_enrolled_image' => 'true'],
            $this->claims($mock->request(0)),
        );
        $jobParts = array_column(MultipartParser::parse($mock->request(1)), 'name');
        self::assertSame([], array_intersect($jobParts, ['use_enrolled_image', 'selfie_image', 'liveness_images']));
    }

    #[DataProvider('documentMethods')]
    public function testDocumentWithoutGrantSendsNoGrantAndKeepsTheSelfie(string $method, string $product): void
    {
        $mock = new MockClient([MockClient::tokenResponse(), MockClient::acceptedResponse()]);

        self::document($mock->client, $method, ['userId' => 'user-1']);

        self::assertSame(['user_id' => 'user-1', 'product' => $product], $this->claims($mock->request(0)));
        self::assertCount(1, MultipartParser::named(MultipartParser::parse($mock->request(1)), 'selfie_image'));
    }

    /**
     * @return iterable<string, array{string, ?string}>
     */
    public static function documentGrantsWithoutAUser(): iterable
    {
        foreach (self::documentMethods() as $label => [$method]) {
            yield "{$label} null" => [$method, null];
            yield "{$label} empty" => [$method, ''];
        }
    }

    #[DataProvider('documentGrantsWithoutAUser')]
    public function testDocumentEnrolledImageGrantRequiresUserId(string $method, ?string $userId): void
    {
        $mock = new MockClient([]);

        try {
            self::document($mock->client, $method, ['useEnrolledImage' => true, 'userId' => $userId]);
            self::fail('Expected ValidationError');
        } catch (ValidationError $e) {
            self::assertStringContainsString('user_id is required when use_enrolled_image is true', $e->getMessage());
        }

        self::assertCount(0, $mock->history);
    }

    /**
     * @return iterable<string, array{string, mixed}>
     */
    public static function documentNonBoolGrants(): iterable
    {
        foreach (self::documentMethods() as $label => [$method]) {
            foreach (self::nonBoolGrants() as $kind => [$value]) {
                yield "{$label} {$kind}" => [$method, $value];
            }
        }
    }

    #[DataProvider('documentNonBoolGrants')]
    public function testDocumentGrantAcceptsOnlyABool(string $method, mixed $value): void
    {
        $mock = new MockClient([]);

        try {
            self::document($mock->client, $method, ['useEnrolledImage' => $value, 'userId' => 'user-1']);
            self::fail('Expected ValidationError');
        } catch (ValidationError $e) {
            self::assertStringContainsString('use_enrolled_image must be a bool', $e->getMessage());
        }

        self::assertCount(0, $mock->history);
    }

    public function testUnauthenticatedServicesCallsNeverFetchToken(): void
    {
        $mock = new MockClient([
            new Response(200, [], '{"bank_codes":[]}'),
            new Response(200, [], '{"id_types":[]}'),
            new Response(200, [], '{"valid_documents":[]}'),
        ]);

        $mock->client->services->bankCodes();
        $mock->client->services->supportedIdTypes();
        $mock->client->services->supportedDocuments();

        self::assertCount(3, $mock->history);
        foreach ($mock->history as $entry) {
            self::assertFalse($entry['request']->hasHeader('SmileID-Token'));
            self::assertStringNotContainsString('/v3/token', (string) $entry['request']->getUri());
        }
    }
}
