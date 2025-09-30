<?php

namespace App\Courier\InPost\Service\Rating;

use App\Domain\Courier\Contracts\RatingCalculatorInterface;
use App\Domain\Courier\DTO\RatingRequestDTO;
use App\Domain\Courier\DTO\RatingResponseDTO;
use App\Domain\Courier\Exception\RatingCalculationException;
use App\Courier\InPost\Client\InPostClient;

class InPostRatingService implements RatingCalculatorInterface
{
    private InPostClient $client;

    public function __construct(InPostClient $client)
    {
        $this->client = $client;
    }

    public function calculateRates(RatingRequestDTO $request): RatingResponseDTO
    {
        $this->validateRequest($request);

        try {
            $response = $this->client->request('POST', '/v1/prices', [
                'sender_address' => $this->mapAddress($request->senderAddress),
                'receiver_address' => $this->mapAddress($request->receiverAddress),
                'parcels' => $this->mapParcels($request->parcels),
                'service' => $request->serviceType
            ]);

            return $this->transformResponse($response);
        } catch (\Exception $e) {
            throw new RatingCalculationException('Rate calculation failed: ' . $e->getMessage(), 0, $e);
        }
    }

    public function calculateAllRates(RatingRequestDTO $request): array
    {
        $availableServices = $this->getAvailableServices($request);
        $rates = [];

        foreach ($availableServices as $serviceCode) {
            $request->serviceType = $serviceCode;
            $rates[] = $this->calculateRates($request);
        }

        return $rates;
    }

    public function getAvailableServices(RatingRequestDTO $request): array
    {
        // Hard-coded InPost services, can be enhanced dynamically
        return [
            'standard_48h',
            'express_24h',
            'paczkomat_standard',
            'paczkomat_express',
            'courier_standard',
            'courier_express'
        ];
    }

    public function isServiceAvailable(RatingRequestDTO $request, string $serviceCode): bool
    {
        return in_array($serviceCode, $this->getAvailableServices($request));
    }

    public function getEstimatedDeliveryTime(RatingRequestDTO $request, string $serviceCode): ?\DateTimeInterface
    {
        $serviceDeliveryTimes = [
            'standard_48h' => new \DateInterval('P2D'),
            'express_24h' => new \DateInterval('P1D'),
            'paczkomat_standard' => new \DateInterval('P2D'),
            'paczkomat_express' => new \DateInterval('P1D'),
            'courier_standard' => new \DateInterval('P2D'),
            'courier_express' => new \DateInterval('P1D')
        ];

        $now = new \DateTime();
        if (isset($serviceDeliveryTimes[$serviceCode])) {
            $estimatedDelivery = clone $now;
            $estimatedDelivery->add($serviceDeliveryTimes[$serviceCode]);
            return $estimatedDelivery;
        }

        return null;
    }

    public function getAdditionalFees(RatingRequestDTO $request, string $serviceCode): array
    {
        // Example additional fees, should be dynamically fetched
        return [
            'insurance' => 5.00,
            'cod_fee' => $serviceCode === 'cod' ? 3.50 : 0,
        ];
    }

    public function validateRequest(RatingRequestDTO $request): bool
    {
        $errors = [];

        if (!$request->senderAddress) {
            $errors[] = 'Sender address is required';
        }

        if (!$request->receiverAddress) {
            $errors[] = 'Receiver address is required';
        }

        if (empty($request->parcels)) {
            $errors[] = 'At least one parcel is required';
        }

        if (!empty($errors)) {
            throw new RatingCalculationException(implode('; ', $errors));
        }

        return true;
    }

    private function mapAddress(object $address): array
    {
        return [
            'street' => $address->street,
            'building_number' => $address->buildingNumber,
            'city' => $address->city,
            'post_code' => $address->postCode,
            'country_code' => $address->countryCode ?? 'PL'
        ];
    }

    private function mapParcels(array $parcels): array
    {
        return array_map(function($parcel) {
            return [
                'weight' => $parcel->weight,
                'dimensions' => [
                    'length' => $parcel->length,
                    'width' => $parcel->width,
                    'height' => $parcel->height
                ]
            ];
        }, $parcels);
    }

    private function transformResponse(array $apiResponse): RatingResponseDTO
    {
        return new RatingResponseDTO(
            serviceCode: $apiResponse['service_type'] ?? 'unknown',
            totalPrice: $apiResponse['total_price'] ?? 0.0,
            currency: $apiResponse['currency'] ?? 'PLN',
            estimatedDeliveryDate: new \DateTime($apiResponse['estimated_delivery_date'] ?? 'now'),
            additionalServices: $apiResponse['additional_services'] ?? []
        );
    }
}