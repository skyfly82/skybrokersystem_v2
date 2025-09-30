<?php

declare(strict_types=1);

namespace App\Domain\Courier\DTO;

use App\Domain\Courier\Enum\LabelFormat;

/**
 * Label generation request DTO with comprehensive shipment details
 * Migrated from CakePHP array structures to type-safe DTO
 */
readonly class LabelRequestDTO
{
    public function __construct(
        public string $trackingNumber,
        public string $shipmentId,
        public AddressDTO $senderAddress,
        public AddressDTO $recipientAddress,
        public ParcelDetailsDTO $parcelDetails,
        public array $customFields = [],
        public ?string $pickupPointId = null,
        public ?string $returnAddress = null,
        public ?string $instructions = null,
        public bool $cashOnDelivery = false,
        public ?float $codAmount = null,
        public ?string $codCurrency = 'PLN',
        public bool $requireSignature = false,
        public ?array $customization = null,
    ) {}

    /**
     * Create from shipment response
     */
    public static function fromShipmentResponse(ShipmentResponseDTO $shipmentResponse): self
    {
        return new self(
            trackingNumber: $shipmentResponse->trackingNumber,
            shipmentId: $shipmentResponse->shipmentId,
            senderAddress: $shipmentResponse->senderAddress,
            recipientAddress: $shipmentResponse->recipientAddress,
            parcelDetails: $shipmentResponse->parcelDetails,
            customFields: $shipmentResponse->metadata ?? [],
            cashOnDelivery: $shipmentResponse->cashOnDelivery ?? false,
            codAmount: $shipmentResponse->codAmount,
            requireSignature: $shipmentResponse->requireSignature ?? false,
        );
    }

    /**
     * Create from array (for legacy compatibility)
     */
    public static function fromArray(array $data): self
    {
        return new self(
            trackingNumber: $data['tracking_number'],
            shipmentId: $data['shipment_id'],
            senderAddress: AddressDTO::fromArray($data['sender']),
            recipientAddress: AddressDTO::fromArray($data['recipient']),
            parcelDetails: ParcelDetailsDTO::fromArray($data['parcel']),
            customFields: $data['custom_fields'] ?? [],
            pickupPointId: $data['pickup_point_id'] ?? null,
            returnAddress: $data['return_address'] ?? null,
            instructions: $data['instructions'] ?? null,
            cashOnDelivery: $data['cod'] ?? false,
            codAmount: $data['cod_amount'] ?? null,
            codCurrency: $data['cod_currency'] ?? 'PLN',
            requireSignature: $data['require_signature'] ?? false,
            customization: $data['customization'] ?? null,
        );
    }

    /**
     * Convert to array for API requests
     */
    public function toArray(): array
    {
        return [
            'tracking_number' => $this->trackingNumber,
            'shipment_id' => $this->shipmentId,
            'sender' => $this->senderAddress->toArray(),
            'recipient' => $this->recipientAddress->toArray(),
            'parcel' => $this->parcelDetails->toArray(),
            'custom_fields' => $this->customFields,
            'pickup_point_id' => $this->pickupPointId,
            'return_address' => $this->returnAddress,
            'instructions' => $this->instructions,
            'cod' => $this->cashOnDelivery,
            'cod_amount' => $this->codAmount,
            'cod_currency' => $this->codCurrency,
            'require_signature' => $this->requireSignature,
            'customization' => $this->customization,
        ];
    }

    /**
     * Validate required fields
     */
    public function validate(): array
    {
        $errors = [];

        if (empty($this->trackingNumber)) {
            $errors[] = 'Tracking number is required';
        }

        if (empty($this->shipmentId)) {
            $errors[] = 'Shipment ID is required';
        }

        // Validate addresses
        $senderErrors = $this->senderAddress->validate();
        if (!empty($senderErrors)) {
            $errors = array_merge($errors, array_map(fn($e) => "Sender: {$e}", $senderErrors));
        }

        $recipientErrors = $this->recipientAddress->validate();
        if (!empty($recipientErrors)) {
            $errors = array_merge($errors, array_map(fn($e) => "Recipient: {$e}", $recipientErrors));
        }

        // Validate parcel details
        $parcelErrors = $this->parcelDetails->validate();
        if (!empty($parcelErrors)) {
            $errors = array_merge($errors, array_map(fn($e) => "Parcel: {$e}", $parcelErrors));
        }

        // Validate COD amount if COD is enabled
        if ($this->cashOnDelivery && ($this->codAmount === null || $this->codAmount <= 0)) {
            $errors[] = 'COD amount must be greater than 0 when COD is enabled';
        }

        return $errors;
    }
}