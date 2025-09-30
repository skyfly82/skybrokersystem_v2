<?php

declare(strict_types=1);

namespace App\Courier\InPost\Client;

use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Component\HttpClient\Exception\ClientException;
use Symfony\Component\HttpClient\Exception\ServerException;
use App\Courier\InPost\Exception\InPostApiException;
use Psr\Log\LoggerInterface;

class InPostInternationalClient
{
    private const TEST_OAUTH_URL = 'https://sandbox-login.inpost-group.com/';
    private const PROD_OAUTH_URL = 'https://login.inpost-group.com/';
    private const PROD_URL = 'https://api.inpost-group.com/';
    private const TEST_URL = 'https://sandbox-api.inpost-group.com/';

    private HttpClientInterface $httpClient;
    private LoggerInterface $logger;
    private bool $inProduction;

    public function __construct(
        HttpClientInterface $httpClient,
        LoggerInterface $logger,
        bool $inProduction = false
    ) {
        $this->httpClient = $httpClient;
        $this->logger = $logger;
        $this->inProduction = $inProduction;
    }

    /**
     * @throws InPostApiException
     */
    public function send(string $endpoint, ?string $token = null, array $data = []): array
    {
        $options = [
            'headers' => [
                'content-type' => 'application/json',
            ],
        ];

        if ($token) {
            $options['headers']['Authorization'] = 'Bearer ' . $token;
        } else {
            $options['headers']['content-type'] = 'application/x-www-form-urlencoded';
        }

        $method = 'GET';

        if ($data && !str_contains($endpoint, 'tracking/parcels')) {
            $method = 'POST';
            if (str_contains($endpoint, 'protocol/openid-connect/token')) {
                $options['form_params'] = $data;
            } else {
                $options['json'] = $data;
            }
        }

        try {
            $response = $this->httpClient->request(
                $method,
                $this->buildFullUrl($endpoint, $data),
                $options
            );

            $responseContent = $response->getContent();

            $this->logger->info('InPost International API request', [
                'endpoint' => $endpoint,
                'method' => $method,
                'response_code' => $response->getStatusCode()
            ]);

            return json_decode($responseContent, true) ?? [];

        } catch (ClientException $e) {
            $responseContent = $e->getResponse()->getContent(false);
            $errorData = json_decode($responseContent, true);

            $this->logger->error('InPost International API client error', [
                'endpoint' => $endpoint,
                'error' => $errorData,
                'code' => $e->getCode()
            ]);

            $message = $errorData ? $this->formatErrorMessage($errorData) : $e->getMessage();
            throw new InPostApiException('InPost International API error: ' . $message, $e->getCode(), $e);

        } catch (ServerException $e) {
            $responseContent = $e->getResponse()->getContent(false);
            $errorData = json_decode($responseContent, true);

            $this->logger->error('InPost International API server error', [
                'endpoint' => $endpoint,
                'error' => $errorData,
                'code' => $e->getCode()
            ]);

            $message = $errorData ? $this->formatErrorMessage($errorData) : $e->getMessage();
            throw new InPostApiException('InPost International server error: ' . $message, $e->getCode(), $e);
        }
    }

    private function buildFullUrl(string $endpoint, array $data = []): string
    {
        if (str_contains($endpoint, 'protocol/openid-connect/token')) {
            $baseUrl = $this->inProduction ? self::PROD_OAUTH_URL : self::TEST_OAUTH_URL;
        } else {
            $baseUrl = $this->inProduction ? self::PROD_URL : self::TEST_URL;
        }

        if (str_contains($endpoint, 'tracking/parcels') && isset($data['trackingNumbers'])) {
            $endpoint = sprintf($endpoint, $data['trackingNumbers']);
        }

        return $baseUrl . $endpoint;
    }

    private function formatErrorMessage(array $errorData): string
    {
        if (isset($errorData['message'])) {
            return $errorData['message'];
        }

        if (isset($errorData['error_description'])) {
            return $errorData['error_description'];
        }

        return json_encode($errorData);
    }
}