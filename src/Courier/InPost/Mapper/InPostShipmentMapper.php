<?php

namespace App\Courier\InPost\Mapper;

use App\Courier\InPost\DTO\ShipmentDTO;
use App\Courier\InPost\Exception\InPostApiException;
use App\Domain\Courier\DTO\ShipmentRequestDTO;
use App\Domain\Courier\DTO\ShipmentResponseDTO;
use App\Domain\Courier\DTO\TrackingDetailsDTO;
use App\Courier\InPost\DTO\InPostShipmentRequestDTO;
use App\Courier\InPost\DTO\InPostDimensionsDTO;
use App\Courier\InPost\DTO\InPostInsuranceDTO;
use App\Courier\InPost\DTO\InPostCodDTO;

class InPostShipmentMapper
{
    /**
     * @throws InPostApiException
     */
    public function mapFromApiResponse(array $response): ShipmentDTO
    {
        try {
            return new ShipmentDTO(
                $response['tracking_number'] ?? throw new \InvalidArgumentException('Tracking number missing'),
                $response['status'] ?? 'unknown',
                new \DateTimeImmutable($response['created_at'] ?? 'now'),
                $response['pickup_point'] ?? null,
                $response['price'] ?? null
            );
        } catch (\Throwable $e) {
            throw new InPostApiException('Failed to map shipment: ' . $e->getMessage(), 0, $e);
        }
    }

    /**
     * @param array $responses
     * @return ShipmentDTO[]
     * @throws InPostApiException
     */
    public function mapMultipleFromApiResponse(array $responses): array
    {
        return array_map(fn($response) => $this->mapFromApiResponse($response), $responses);
    }

    /**
     * Map domain ShipmentRequestDTO to InPost specific DTO
     */
    public function mapToInPostRequest(ShipmentRequestDTO $domainRequest): InPostShipmentRequestDTO
    {
        // Parse sender name
        $senderNameParts = $this->parseName($domainRequest->senderName);
        $recipientNameParts = $this->parseName($domainRequest->recipientName);

        $dimensions = null;
        if ($domainRequest->length && $domainRequest->width && $domainRequest->height) {
            $dimensions = new InPostDimensionsDTO(
                $domainRequest->length,
                $domainRequest->width,
                $domainRequest->height
            );
        }

        $insurance = null;
        if ($domainRequest->insuranceAmount) {
            $insurance = new InPostInsuranceDTO($domainRequest->insuranceAmount);
        }

        $cod = null;
        if ($domainRequest->codAmount) {
            $cod = new InPostCodDTO($domainRequest->codAmount);
        }

        return new InPostShipmentRequestDTO(
            senderFirstName: $senderNameParts['firstName'],
            senderLastName: $senderNameParts['lastName'],
            senderEmail: $domainRequest->senderEmail,
            senderPhone: $domainRequest->senderPhone ?? '',
            senderAddressLine1: $domainRequest->senderAddress,
            senderAddressLine2: '',
            senderCity: $domainRequest->senderCity,
            senderPostCode: $domainRequest->senderPostalCode,
            senderCountryCode: $domainRequest->senderCountryCode,
            recipientFirstName: $recipientNameParts['firstName'],
            recipientLastName: $recipientNameParts['lastName'],
            recipientEmail: $domainRequest->recipientEmail,
            recipientPhone: $domainRequest->recipientPhone ?? '',
            recipientAddressLine1: $domainRequest->recipientAddress,
            recipientAddressLine2: '',
            recipientCity: $domainRequest->recipientCity,
            recipientPostCode: $domainRequest->recipientPostalCode,
            recipientCountryCode: $domainRequest->recipientCountryCode,
            weight: $domainRequest->weight,
            service: $this->mapServiceType($domainRequest->serviceType),
            reference: $domainRequest->reference,
            comments: $domainRequest->description,
            dimensions: $dimensions,
            insurance: $insurance,
            cod: $cod
        );
    }

    /**
     * Map InPost API response to domain ShipmentResponseDTO
     */
    public function mapToShipmentResponse(array $response): ShipmentResponseDTO
    {
        return new ShipmentResponseDTO(
            trackingNumber: $response['tracking_number'] ?? '',
            shipmentId: $response['id'] ?? '',
            status: $this->mapStatusToDomain($response['status'] ?? 'unknown'),
            labelUrl: $response['label_url'] ?? null,
            totalCost: isset($response['price']) ? (float) $response['price'] : null,
            currency: 'PLN',
            estimatedDelivery: $response['estimated_delivery_date'] ?? null,
            courierReference: $response['reference'] ?? null,
            additionalData: [
                'service' => $response['service'] ?? null,
                'pickup_point' => $response['pickup_point'] ?? null,
                'offers' => $response['offers'] ?? []
            ]
        );
    }

    /**
     * Map InPost tracking response to domain TrackingDetailsDTO
     */
    public function mapToTrackingDetails(array $response): TrackingDetailsDTO
    {
        $dto = new TrackingDetailsDTO();
        $dto->trackingNumber = $response['tracking_number'] ?? '';
        $dto->status = $this->mapStatusToDomain($response['status'] ?? 'unknown');
        $dto->statusDescription = $this->getStatusDescription($response['status'] ?? 'unknown');

        if (isset($response['estimated_delivery_date'])) {
            $dto->estimatedDelivery = new \DateTimeImmutable($response['estimated_delivery_date']);
        }

        if (isset($response['delivered_at'])) {
            $dto->deliveredAt = new \DateTimeImmutable($response['delivered_at']);
        }

        $dto->events = $this->mapTrackingEvents($response['tracking_details'] ?? []);
        $dto->currentLocation = $response['current_location'] ?? null;

        // Map recipient info
        if (isset($response['receiver'])) {
            $dto->recipientName = ($response['receiver']['first_name'] ?? '') . ' ' . ($response['receiver']['last_name'] ?? '');
            $dto->recipientPhone = $response['receiver']['phone'] ?? null;
        }

        // Map pickup point info for InPost
        if (isset($response['pickup_point'])) {
            $dto->deliveryMethod = 'pickup_point';
            $dto->lockerName = $response['pickup_point']['name'] ?? null;
            $dto->lockerAddress = $response['pickup_point']['address'] ?? null;
        }

        return $dto;
    }

    private function parseName(string $fullName): array
    {
        $parts = explode(' ', trim($fullName), 2);
        return [
            'firstName' => $parts[0] ?? '',
            'lastName' => $parts[1] ?? ''
        ];
    }

    private function mapServiceType(?string $serviceType): string
    {
        return match ($serviceType) {
            'express' => 'inpost_locker_express',
            'standard' => 'inpost_locker_standard',
            'courier' => 'inpost_courier_standard',
            default => 'inpost_locker_standard'
        };
    }

    private function mapStatusToDomain(string $inpostStatus): string
    {
        return match ($inpostStatus) {
            'created' => 'pending',
            'confirmed' => 'processing',
            'dispatched_by_sender' => 'in_transit',
            'collected_from_sender' => 'in_transit',
            'taken_by_courier' => 'in_transit',
            'adopted_at_source_branch' => 'in_transit',
            'sent_from_source_branch' => 'in_transit',
            'adopted_at_sorting_center' => 'in_transit',
            'sent_from_sorting_center' => 'in_transit',
            'other' => 'in_transit',
            'delivered' => 'delivered',
            'pickup_reminder_sent' => 'ready_for_pickup',
            'ready_to_pickup' => 'ready_for_pickup',
            'pickup_time_expired' => 'failed',
            'avizo' => 'delivery_attempt',
            'claimed' => 'delivered',
            'returned_to_sender' => 'returned',
            default => 'unknown'
        };
    }

    private function getStatusDescription(string $status): string
    {
        return match ($status) {
            'created' => 'Przesyłka została utworzona',
            'confirmed' => 'Przesyłka została potwierdzona',
            'dispatched_by_sender' => 'Przesyłka została nadana przez nadawcę',
            'collected_from_sender' => 'Przesyłka została odebrana od nadawcy',
            'taken_by_courier' => 'Przesyłka w transporcie',
            'adopted_at_source_branch' => 'Przesyłka przyjęta w oddziale źródłowym',
            'sent_from_source_branch' => 'Przesyłka wysłana z oddziału źródłowego',
            'adopted_at_sorting_center' => 'Przesyłka przyjęta w centrum sortowania',
            'sent_from_sorting_center' => 'Przesyłka wysłana z centrum sortowania',
            'other' => 'Przesyłka w transporcie',
            'delivered' => 'Przesyłka dostarczona',
            'pickup_reminder_sent' => 'Wysłano przypomnienie o odbiorze',
            'ready_to_pickup' => 'Przesyłka gotowa do odbioru',
            'pickup_time_expired' => 'Przekroczono czas odbioru',
            'avizo' => 'Nieudana próba dostarczenia',
            'claimed' => 'Przesyłka odebrana',
            'returned_to_sender' => 'Przesyłka zwrócona do nadawcy',
            default => 'Status nieznany'
        };
    }

    private function mapTrackingEvents(array $events): array
    {
        return array_map(function ($event) {
            return [
                'date' => $event['datetime'] ?? null,
                'status' => $this->mapStatusToDomain($event['status'] ?? ''),
                'description' => $this->getStatusDescription($event['status'] ?? ''),
                'location' => $event['origin_post_code'] ?? null
            ];
        }, $events);
    }
}