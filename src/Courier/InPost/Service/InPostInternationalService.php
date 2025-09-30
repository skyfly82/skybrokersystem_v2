<?php

declare(strict_types=1);

namespace App\Courier\InPost\Service;

use App\Courier\InPost\Client\InPostInternationalClient;
use App\Courier\InPost\Enum\InPostInternationalApiMethods;
use App\Courier\InPost\Exception\InPostApiException;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Psr\Log\LoggerInterface;

class InPostInternationalService
{
    private const TOKEN_CACHE_KEY = 'inpost_international_token';
    private const TOKEN_CACHE_TTL = 3000; // 50 minutes

    private InPostInternationalClient $client;
    private CacheInterface $cache;
    private LoggerInterface $logger;
    private string $clientId;
    private string $clientSecret;

    public function __construct(
        InPostInternationalClient $client,
        CacheInterface $cache,
        LoggerInterface $logger,
        string $clientId,
        string $clientSecret
    ) {
        $this->client = $client;
        $this->cache = $cache;
        $this->logger = $logger;
        $this->clientId = $clientId;
        $this->clientSecret = $clientSecret;
    }

    /**
     * @throws InPostApiException
     */
    public function getToken(): string
    {
        return $this->cache->get(self::TOKEN_CACHE_KEY, function (ItemInterface $item) {
            $item->expiresAfter(self::TOKEN_CACHE_TTL);

            $result = $this->client->send(InPostInternationalApiMethods::GET_TOKEN, null, [
                'client_id' => $this->clientId,
                'client_secret' => $this->clientSecret,
                'grant_type' => 'client_credentials',
                'scope' => 'openid'
            ]);

            if (!isset($result['access_token']) || !isset($result['expires_in'])) {
                throw new InPostApiException('Failed to obtain InPost International token');
            }

            $this->logger->info('InPost International token obtained', [
                'expires_in' => $result['expires_in']
            ]);

            return $result['access_token'];
        });
    }

    /**
     * @throws InPostApiException
     */
    public function getPoints(array $countries = [], ?string $pointId = null, int $perPage = 10, int $page = 1): array
    {
        $token = $this->getToken();

        $method = InPostInternationalApiMethods::GET_POINTS;
        $method .= sprintf('?perPage=%s&page=%s', $perPage, $page);

        if ($countries) {
            $method .= '&address.country=' . implode(',', $countries);
        }

        if ($pointId) {
            $method .= '&name=' . $pointId;
        }

        return $this->client->send($method, $token);
    }

    /**
     * @throws InPostApiException
     */
    public function getPointType(string $pointId): string
    {
        $token = $this->getToken();
        $point = $this->getPoints([], $pointId);

        if (isset($point['items'][0]['type'])) {
            return $point['items'][0]['type'];
        }

        return 'APM'; // Default fallback
    }

    /**
     * @throws InPostApiException
     */
    public function createShipment(array $shipmentData, string $method): array
    {
        $token = $this->getToken();
        return $this->client->send($method, $token, $shipmentData);
    }

    /**
     * @throws InPostApiException
     */
    public function createPointToPointShipment(array $shipmentData): array
    {
        return $this->createShipment($shipmentData, InPostInternationalApiMethods::POST_SHIPMENT_POINT_TO_POINT);
    }

    /**
     * @throws InPostApiException
     */
    public function createAddressToPointShipment(array $shipmentData): array
    {
        return $this->createShipment($shipmentData, InPostInternationalApiMethods::POST_SHIPMENT_ADDRESS_TO_POINT);
    }

    /**
     * @throws InPostApiException
     */
    public function getLabel(string $shipmentId): array
    {
        $token = $this->getToken();
        $endpoint = sprintf(InPostInternationalApiMethods::GET_LABEL, $shipmentId);
        return $this->client->send($endpoint, $token);
    }

    /**
     * @throws InPostApiException
     */
    public function trackShipment(string $waybillNumber): array
    {
        $token = $this->getToken();
        return $this->client->send(
            InPostInternationalApiMethods::GET_TRACKING,
            $token,
            ['trackingNumbers' => $waybillNumber]
        );
    }

    /**
     * @throws InPostApiException
     */
    public function createPickup(array $pickupData): array
    {
        $token = $this->getToken();
        return $this->client->send(InPostInternationalApiMethods::POST_PICKUP, $token, $pickupData);
    }
}