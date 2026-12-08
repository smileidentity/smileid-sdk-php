<?php

declare(strict_types=1);

namespace SmileIdentity\Client;

use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Psr7\MultipartStream;
use Psr\Http\Message\ResponseInterface;
use SmileIdentity\Errors\ConnectionError;
use SmileIdentity\Errors\ErrorFactory;
use SmileIdentity\Errors\UnexpectedResponseError;
use SmileIdentity\Errors\ValidationError;
use SmileIdentity\Helpers\JobId;
use SmileIdentity\Helpers\Multipart;
use SmileIdentity\Version;

/**
 * The single layer that touches HTTP (§2.2). Attaches auth + telemetry,
 * serializes the body (§5.3), sends, retries idempotent ops (§2.6), and turns
 * failures into typed errors (§7).
 */
final class Transport
{
    private const RETRYABLE_STATUSES = [408, 429, 500, 502, 503, 504];

    /** @var \Closure(float): void */
    private readonly \Closure $sleeper;

    private bool $useEnrolledImage = false;

    private bool $allowNewEnroll = false;

    public function __construct(
        private readonly Config $config,
        private readonly ClientInterface $httpClient,
        ?\Closure $sleeper = null,
    ) {
        $this->sleeper = $sleeper ?? static function (float $seconds): void {
            if ($seconds > 0) {
                usleep((int) ($seconds * 1_000_000));
            }
        };
    }

    /**
     * A transport whose tokens carry the use_enrolled_image grant, authorising a
     * captureless Biometric KYC or a Document Verification against the
     * enrolled selfie; the grant is never sent in the job body.
     */
    public function withEnrolledImageGrant(): self
    {
        $granted = clone $this;
        $granted->useEnrolledImage = true;

        return $granted;
    }

    /**
     * A transport whose tokens carry the allow_new_enroll grant, letting a
     * passing job replace the enrolled user's selfie. The API reads it only
     * from the token request and discards it on the job itself. It needs the
     * job's user_id and cannot be combined with use_enrolled_image.
     */
    public function withAllowNewEnrollGrant(): self
    {
        $granted = clone $this;
        $granted->allowNewEnroll = true;

        return $granted;
    }

    /**
     * Send a request and return the decoded JSON body.
     *
     * @param list<int> $nonErrorStatuses HTTP statuses to return instead of raising
     *     (e.g. 404 on the status endpoint, which carries a JobStatus body)
     *
     * @return array<string, mixed>
     */
    public function send(ApiRequest $request, array $nonErrorStatuses = []): array
    {
        return $this->sendWithHeaders($request, $nonErrorStatuses)[0];
    }

    /**
     * Like {@see send()}, but also returns the response headers, with
     * lowercased names, so a caller can read headers such as SmileID-Job-ID.
     *
     * @param list<int> $nonErrorStatuses HTTP statuses to return instead of raising
     *
     * @return array{0: array<string, mixed>, 1: array<string, string>} the decoded
     *     body and the response headers
     */
    public function sendWithHeaders(ApiRequest $request, array $nonErrorStatuses = []): array
    {
        $token = $request->authenticated ? $this->mintToken($request) : null;
        $attempt = 0;

        while (true) {
            [$headers, $body] = $this->prepare($request, $token);

            try {
                $response = $this->dispatch($request, $headers, $body);
            } catch (ConnectException $e) {
                if ($request->idempotent && $attempt < $this->config->maxRetries) {
                    ++$attempt;
                    ($this->sleeper)($this->backoffSeconds($attempt, null));
                    continue;
                }
                throw new ConnectionError($e->getMessage(), previous: $e);
            } catch (GuzzleException $e) {
                throw new ConnectionError($e->getMessage(), previous: $e);
            }

            $status = $response->getStatusCode();
            $raw = (string) $response->getBody();

            if (($status >= 200 && $status < 300) || in_array($status, $nonErrorStatuses, true)) {
                return [self::decodeSuccess($status, $raw, $response), self::lowercaseHeaders($response)];
            }

            if ($request->idempotent
                && $attempt < $this->config->maxRetries
                && in_array($status, self::RETRYABLE_STATUSES, true)
            ) {
                ++$attempt;
                ($this->sleeper)($this->backoffSeconds($attempt, $response));
                continue;
            }

            throw ErrorFactory::fromResponse(
                $status,
                $raw,
                $response->getReasonPhrase(),
                self::lowercaseHeaders($response),
            );
        }
    }

    /**
     * Build the final headers and serialized body for one attempt.
     *
     * @return array{0: array<string, string>, 1: ?string}
     */
    private function prepare(ApiRequest $request, ?string $token): array
    {
        $headers = $this->telemetryHeaders();

        if ($token !== null) {
            $headers['SmileID-Token'] = $token;
        }
        if ($request->needsPartnerIdHeader) {
            $headers['SmileID-Partner-ID'] = $this->config->partnerId;
        }
        if ($request->userIdHeader !== null && $request->userIdHeader !== '') {
            $headers['User-ID'] = $request->userIdHeader;
        }

        if ($request->idempotencyKey !== null) {
            $headers['SmileID-Idempotency-Key'] = $request->idempotencyKey;
        }

        $body = null;
        if ($request->bodyKind === ApiRequest::BODY_MULTIPART) {
            $stream = new MultipartStream(self::rewindResources($request->multipart));
            $headers['Content-Type'] = 'multipart/form-data; boundary=' . $stream->getBoundary();
            $body = (string) $stream;
        }

        return [$headers, $body];
    }

    /**
     * @param array<string, string> $headers
     */
    private function dispatch(ApiRequest $request, array $headers, ?string $body): ResponseInterface
    {
        $options = [
            'headers' => $headers,
            'http_errors' => false,
            'timeout' => $this->config->timeout,
        ];
        if ($request->query !== []) {
            $options['query'] = $request->query;
        }
        if ($body !== null) {
            $options['body'] = $body;
        }

        return $this->httpClient->request($request->method, $this->config->baseUrl . $request->path, $options);
    }

    /**
     * Mint a JWT from POST /v3/token bound to this one request's user, product
     * and grants (idempotent, retryable, no token). Tokens are never shared
     * between requests: a grant (use_enrolled_image: a captureless job;
     * allow_new_enroll: replacing an enrolled selfie) authorises something for
     * one user and must not reach any other call.
     */
    private function mintToken(ApiRequest $request): string
    {
        $product = $request->product;
        $granted = array_keys(array_filter([
            'use_enrolled_image' => $this->useEnrolledImage,
            'allow_new_enroll' => $this->allowNewEnroll,
        ]));
        if (count($granted) > 1) {
            throw new ValidationError('use_enrolled_image and allow_new_enroll cannot both be true.');
        }
        $userId = $product !== null || $granted !== [] ? self::jobUserId($request) : null;
        if ($granted !== [] && $userId === null) {
            throw new ValidationError('user_id is required when ' . $granted[0] . ' is true.');
        }

        $parts = [];
        if ($userId !== null) {
            $parts[] = Multipart::scalar('user_id', $userId);
        }
        if ($product !== null) {
            $parts[] = Multipart::scalar('product', $product);
        }
        if ($this->useEnrolledImage) {
            $parts[] = Multipart::scalar('use_enrolled_image', true);
        }
        if ($this->allowNewEnroll) {
            $parts[] = Multipart::scalar('allow_new_enroll', true);
        }

        // The token endpoint documents lowercase header names; send verbatim.
        $attempt = 0;
        while (true) {
            $headers = array_merge($this->telemetryHeaders(), [
                'smileid-partner-id' => $this->config->partnerId,
                'smileid-api-key' => $this->config->apiKey,
            ]);
            $options = [
                'http_errors' => false,
                'timeout' => $this->config->timeout,
            ];
            if ($parts !== []) {
                $stream = new MultipartStream($parts);
                $headers['Content-Type'] = 'multipart/form-data; boundary=' . $stream->getBoundary();
                $options['body'] = (string) $stream;
            }
            $options['headers'] = $headers;

            try {
                $response = $this->httpClient->request('POST', $this->config->baseUrl . '/v3/token', $options);
            } catch (ConnectException $e) {
                if ($attempt < $this->config->maxRetries) {
                    ++$attempt;
                    ($this->sleeper)($this->backoffSeconds($attempt, null));
                    continue;
                }
                throw new ConnectionError($e->getMessage(), previous: $e);
            } catch (GuzzleException $e) {
                throw new ConnectionError($e->getMessage(), previous: $e);
            }

            $status = $response->getStatusCode();
            $raw = (string) $response->getBody();

            if ($status >= 200 && $status < 300) {
                $data = self::decodeSuccess($status, $raw, $response);
                $token = $data['token'] ?? null;
                if (!is_string($token) || $token === '') {
                    throw new UnexpectedResponseError('Token endpoint returned no token.', statusCode: $status, rawBody: $raw);
                }

                return $token;
            }

            if ($attempt < $this->config->maxRetries && in_array($status, self::RETRYABLE_STATUSES, true)) {
                ++$attempt;
                ($this->sleeper)($this->backoffSeconds($attempt, $response));
                continue;
            }

            throw ErrorFactory::fromResponse($status, $raw, $response->getReasonPhrase(), self::lowercaseHeaders($response));
        }
    }

    /**
     * The user a job names, from its User-ID header or its user_id body part.
     * The API trims the header but not the token's user_id claim, so a padded id
     * would mint a token for a different user than the job names.
     */
    private static function jobUserId(ApiRequest $request): ?string
    {
        $userId = $request->userIdHeader;
        if ($userId === null) {
            foreach ($request->multipart as $part) {
                if (($part['name'] ?? null) === 'user_id') {
                    $userId = (string) $part['contents'];
                    break;
                }
            }
        }
        if ($userId !== null && ($userId === '' || $userId !== trim($userId))) {
            throw new ValidationError('user_id must not be empty or padded with whitespace.');
        }

        return $userId;
    }

    /**
     * @return array<string, string>
     */
    private function telemetryHeaders(): array
    {
        return [
            'SmileID-Source-SDK' => 'php',
            'SmileID-Source-SDK-Version' => Version::VERSION,
            'User-Agent' => sprintf('smileid-sdk-php/%s (php/%s)', Version::VERSION, PHP_VERSION),
        ];
    }

    private const MAX_RETRY_AFTER_SECONDS = 60.0;

    /**
     * Seconds to wait before retry number $attempt: Retry-After when the
     * response sends it (capped at 60 s), otherwise 0.5 s doubled for each
     * attempt plus up to 100 ms of jitter.
     */
    private function backoffSeconds(int $attempt, ?ResponseInterface $response): float
    {
        if ($response !== null) {
            $retryAfter = self::retryAfterSeconds($response->getHeaderLine('Retry-After'));
            if ($retryAfter !== null) {
                return min($retryAfter, self::MAX_RETRY_AFTER_SECONDS);
            }
        }

        $base = 0.5 * (2 ** ($attempt - 1));
        $jitter = (mt_rand(0, 100) / 1000);

        return $base + $jitter;
    }

    /**
     * Parse a Retry-After header value: either delta-seconds or an RFC 7231
     * HTTP-date. Returns null when absent or unparseable; never negative.
     */
    private static function retryAfterSeconds(string $value): ?float
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }

        if (is_numeric($value)) {
            return max(0.0, (float) $value);
        }

        // RFC 7231 IMF-fixdate; HTTP-dates are always GMT. The literal format
        // avoids DateTimeInterface::RFC7231, deprecated in PHP 8.5.
        $when = \DateTimeImmutable::createFromFormat('D, d M Y H:i:s \G\M\T', $value, new \DateTimeZone('UTC'));
        if ($when === false) {
            return null;
        }

        return max(0.0, (float) ($when->getTimestamp() - time()));
    }

    /**
     * Rewind any resource-backed multipart contents so retries re-read them.
     *
     * @param list<array<string, mixed>> $parts
     *
     * @return list<array<string, mixed>>
     */
    private static function rewindResources(array $parts): array
    {
        foreach ($parts as $part) {
            if (isset($part['contents']) && is_resource($part['contents'])) {
                @rewind($part['contents']);
            }
        }

        return $parts;
    }

    /**
     * Decode a success-path body, raising UnexpectedResponseError when it is
     * not a JSON object (fleet standard; e.g. an HTML gateway page).
     *
     * @return array<string, mixed>
     */
    private static function decodeSuccess(int $status, string $raw, ResponseInterface $response): array
    {
        $decoded = $raw === '' ? null : json_decode($raw, true);
        if (!is_array($decoded)) {
            $headers = self::lowercaseHeaders($response);

            throw new UnexpectedResponseError(
                'Expected a JSON object response body.',
                statusCode: $status,
                requestId: $headers['x-request-id'] ?? $headers['request-id'] ?? null,
                rawBody: $raw,
                jobId: JobId::fromHeaders($headers),
            );
        }

        return $decoded;
    }

    /**
     * @return array<string, string>
     */
    private static function lowercaseHeaders(ResponseInterface $response): array
    {
        $headers = [];
        foreach ($response->getHeaders() as $name => $values) {
            $headers[strtolower($name)] = implode(', ', $values);
        }

        return $headers;
    }
}
