<?php

declare(strict_types=1);

namespace App\Courier\InPost\DTO;

/**
 * InPost specific shipment request DTO
 */
readonly class InPostShipmentRequestDTO
{
    public function __construct(
        public string $senderFirstName,
        public string $senderLastName,
        public string $senderEmail,
        public string $senderPhone,
        public string $senderAddressLine1,
        public string $senderAddressLine2,
        public string $senderCity,
        public string $senderPostCode,
        public string $senderCountryCode,
        public string $recipientFirstName,
        public string $recipientLastName,
        public string $recipientEmail,
        public string $recipientPhone,
        public string $recipientAddressLine1,
        public string $recipientAddressLine2,
        public string $recipientCity,
        public string $recipientPostCode,
        public string $recipientCountryCode,
        public float $weight,
        public string $service,
        public ?string $reference = null,
        public ?string $comments = null,
        public ?array $customAttributes = null,
        public ?InPostDimensionsDTO $dimensions = null,
        public ?InPostInsuranceDTO $insurance = null,
        public ?InPostCodDTO $cod = null
    ) {
    }

    public function toApiArray(): array
    {
        $data = [
            'service' => $this->service,
            'reference' => $this->reference,
            'comments' => $this->comments,
            'sender' => [
                'first_name' => $this->senderFirstName,
                'last_name' => $this->senderLastName,
                'email' => $this->senderEmail,
                'phone' => $this->senderPhone,
                'address_line_1' => $this->senderAddressLine1,
                'address_line_2' => $this->senderAddressLine2,
                'city' => $this->senderCity,
                'post_code' => $this->senderPostCode,
                'country_code' => $this->senderCountryCode
            ],
            'receiver' => [
                'first_name' => $this->recipientFirstName,
                'last_name' => $this->recipientLastName,
                'email' => $this->recipientEmail,
                'phone' => $this->recipientPhone,
                'address_line_1' => $this->recipientAddressLine1,
                'address_line_2' => $this->recipientAddressLine2,
                'city' => $this->recipientCity,
                'post_code' => $this->recipientPostCode,
                'country_code' => $this->recipientCountryCode
            ],
            'parcels' => [
                [
                    'weight' => [
                        'amount' => $this->weight,
                        'unit' => 'kg'
                    ]
                ]
            ]
        ];

        if ($this->dimensions) {
            $data['parcels'][0]['dimensions'] = $this->dimensions->toApiArray();
        }

        if ($this->insurance) {
            $data['insurance'] = $this->insurance->toApiArray();
        }

        if ($this->cod) {
            $data['cod'] = $this->cod->toApiArray();
        }

        if ($this->customAttributes) {
            $data['custom_attributes'] = $this->customAttributes;
        }

        return $data;
    }
}