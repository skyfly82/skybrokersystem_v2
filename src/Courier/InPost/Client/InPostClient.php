<?php

namespace App\Courier\InPost\Client;

use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Component\HttpClient\Exception\ClientException;
use App\Courier\InPost\Exception\InPostApiException;

class InPostClient
{
    private const TEST_URL = 'https://sandbox-api-shipx-pl.easypack24.net';
    private const PROD_URL = 'https://api-shipx-pl.easypack24.net';

    private HttpClientInterface $httpClient;
    private string $mode;
    private ?string $accessToken = null;
    private ?\DateTime $tokenExpiresAt = null;

    public function __construct(HttpClientInterface $httpClient, string $mode = 'test')
    {
        $this->httpClient = $httpClient;
        $this->mode = $mode;
    }

    private function getBaseUrl(): string
    {
        return $this->mode === 'test' ? self::TEST_URL : self::PROD_URL;
    }


    /**
     * Uzyskanie tokenu dostępu
     * @throws InPostApiException
     */
    private function getAccessToken(): string
    {
        if ($this->accessToken === null || $this->isTokenExpired()) {
            $this->authenticateAndRefreshToken();
        }
        return $this->accessToken;
    }

    private function authenticateAndRefreshToken(): void
    {
        try {
            $authResponse = $this->httpClient->request('POST', $this->getBaseUrl() . '/oauth/token', [
                'json' => [
                    'grant_type' => 'client_credentials',
                    'client_id' => $_ENV['INPOST_CLIENT_ID'],
                    'client_secret' => $_ENV['INPOST_CLIENT_SECRET'],
                    'scope' => 'shipping_api'
                ]
            ])->toArray(false);

            $this->accessToken = $authResponse['access_token'];
            $this->tokenExpiresAt = new \DateTime('+' . $authResponse['expires_in'] . ' seconds');
        } catch (\Exception $e) {
            throw new InPostApiException('Authentication failed: ' . $e->getMessage(), $e->getCode(), $e);
        }
    }

    private function isTokenExpired(): bool
    {
        return $this->tokenExpiresAt === null || new \DateTime() >= $this->tokenExpiresAt;
    }

    /**
     * Execute HTTP request to InPost API with retry logic
     *
     * @throws InPostApiException
     */
    public function request(
        string $method,
        string $endpoint,
        array $data = [],
        bool $authenticate = true,
        int $retries = 3
    ): array {
        $attempt = 0;
        while ($attempt < $retries) {
            try {
                $options = [
                    'headers' => [
                        'Content-Type' => 'application/json',
                    ],
                ];

                if ($authenticate) {
                    $options['headers']['Authorization'] = 'Bearer ' . $this->getAccessToken();
                }

                if (!empty($data)) {
                    if ($method !== 'GET') {
                        $options['json'] = $data;
                    } else {
                        $endpoint .= (strpos($endpoint, '?') !== false ? '&' : '?') . http_build_query($data);
                    }
                }

                $response = $this->httpClient->request(
                    $method,
                    $this->getBaseUrl() . $endpoint,
                    $options
                );

                $content = $response->toArray(false);

                if (isset($content['error'])) {
                    throw new InPostApiException($content['error']);
                }

                return $content;

            } catch (\Exception $e) {
                $attempt++;

                // Handle specific error scenarios
                if ($e instanceof ClientException && $e->getResponse()->getStatusCode() === 401) {
                    // Force token refresh
                    $this->accessToken = null;
                    continue;
                }

                if ($attempt >= $retries) {
                    throw new InPostApiException(
                        "Request failed after {$retries} attempts: " . $e->getMessage(),
                        $e->getCode(),
                        $e
                    );
                }

                // Exponential backoff
                usleep(pow(2, $attempt) * 100000);
            }
        }

        throw new InPostApiException('Unexpected error in request method');
    }
}