# InPost Integration Documentation

## Overview

The InPost integration provides a complete solution for managing shipments through the InPost courier service. The integration follows Domain-Driven Design principles and implements the CourierIntegrationInterface for consistent API across all courier providers.

## Architecture

### Components

1. **InPostClient** - HTTP client for InPost API communication
2. **InPostService** - Core service handling InPost-specific operations
3. **InPostServiceAdapter** - Adapter implementing CourierIntegrationInterface
4. **InPostShipmentMapper** - Maps between domain and InPost-specific DTOs
5. **DTOs** - Data Transfer Objects for type-safe data handling

### Key Files

```
src/Courier/InPost/
├── Adapter/
│   └── InPostServiceAdapter.php         # Main adapter implementing CourierIntegrationInterface
├── Client/
│   └── InPostClient.php                 # HTTP client for API communication
├── DTO/
│   ├── ShipmentDTO.php                  # InPost shipment DTO
│   ├── InPostShipmentRequestDTO.php     # InPost-specific request DTO
│   ├── InPostDimensionsDTO.php          # Package dimensions DTO
│   ├── InPostInsuranceDTO.php           # Insurance details DTO
│   └── InPostCodDTO.php                 # Cash on delivery DTO
├── Exception/
│   └── InPostApiException.php           # InPost-specific exceptions
├── Mapper/
│   └── InPostShipmentMapper.php         # DTO mapping logic
└── Service/
    └── InPostService.php                # Core InPost operations
```

## Configuration

### Environment Variables

Add these variables to your `.env` file:

```bash
# InPost API Configuration
INPOST_CLIENT_ID=your_client_id
INPOST_CLIENT_SECRET=your_client_secret
INPOST_ORGANIZATION_ID=your_organization_id

# API Mode (test/prod)
APP_ENV=test  # 'test' for sandbox, 'prod' for production
```

### Service Configuration

Services are automatically configured via Symfony's autowiring. Manual configuration is available in `config/services.yaml`:

```yaml
App\Courier\InPost\Client\InPostClient:
    arguments:
        - '@http_client'
        - '%env(APP_ENV)%'

App\Courier\InPost\Adapter\InPostServiceAdapter:
    arguments:
        - '@App\Courier\InPost\Service\InPostService'
        - '@App\Courier\InPost\Mapper\InPostShipmentMapper'
        - '@logger'
    tags:
        - { name: monolog.logger, channel: courier }
```

## Usage

### Basic Usage

```php
use App\Courier\InPost\Adapter\InPostServiceAdapter;
use App\Domain\Courier\DTO\ShipmentRequestDTO;

// Inject the adapter
public function __construct(
    private readonly InPostServiceAdapter $inpostAdapter
) {}

// Create a shipment
$shipmentRequest = ShipmentRequestDTO::fromArray([
    'senderName' => 'John Doe',
    'senderEmail' => 'john@example.com',
    'senderAddress' => 'Test Street 1',
    'senderPostalCode' => '00-001',
    'senderCity' => 'Warsaw',
    'senderCountryCode' => 'PL',
    'recipientName' => 'Jane Smith',
    'recipientEmail' => 'jane@example.com',
    'recipientAddress' => 'Test Avenue 2',
    'recipientPostalCode' => '00-002',
    'recipientCity' => 'Krakow',
    'recipientCountryCode' => 'PL',
    'weight' => 1.5,
    'serviceType' => 'standard'
]);

$shipmentResponse = $this->inpostAdapter->createShipment($shipmentRequest);
echo $shipmentResponse->trackingNumber; // 624122000000000001
```

### API Endpoints

The integration includes REST API endpoints:

#### Create Shipment
```
POST /api/v1/inpost/shipments
Content-Type: application/json

{
    "senderName": "John Doe",
    "senderEmail": "john@example.com",
    "senderAddress": "Test Street 1",
    "senderPostalCode": "00-001",
    "senderCity": "Warsaw",
    "senderCountryCode": "PL",
    "recipientName": "Jane Smith",
    "recipientEmail": "jane@example.com",
    "recipientAddress": "Test Avenue 2",
    "recipientPostalCode": "00-002",
    "recipientCity": "Krakow",
    "recipientCountryCode": "PL",
    "weight": 1.5,
    "serviceType": "standard"
}
```

#### Track Shipment
```
GET /api/v1/inpost/tracking/{trackingNumber}
```

#### Generate Label
```
POST /api/v1/inpost/labels/{trackingNumber}
```

#### Get Pickup Points
```
GET /api/v1/inpost/pickup-points?post_code=00-001&radius=10
```

#### Webhook Handler
```
POST /api/v1/inpost/webhook
```

## Service Types

Available service types:
- `standard` → `inpost_locker_standard`
- `express` → `inpost_locker_express`
- `courier` → `inpost_courier_standard`

## Status Mapping

InPost statuses are mapped to domain statuses:
- `created` → `pending`
- `confirmed` → `processing`
- `dispatched_by_sender`, `collected_from_sender`, etc. → `in_transit`
- `delivered`, `claimed` → `delivered`
- `ready_to_pickup` → `ready_for_pickup`
- `pickup_time_expired` → `failed`
- `returned_to_sender` → `returned`

## Error Handling

All InPost-specific exceptions are caught and wrapped in `CourierIntegrationException`:

```php
try {
    $shipment = $this->inpostAdapter->createShipment($request);
} catch (CourierIntegrationException $e) {
    // Handle courier integration error
    $this->logger->error('InPost integration error', [
        'error' => $e->getMessage(),
        'context' => $e->getContext()
    ]);
}
```

## Testing

Run unit tests:
```bash
php bin/phpunit tests/Unit/Courier/InPost/
```

Example test files:
- `tests/Unit/Courier/InPost/Adapter/InPostServiceAdapterTest.php`

## Advanced Features

### Pickup Points

Get available pickup points (Paczkomaty):
```php
$pickupPoints = $this->inpostAdapter->getPickupPoints(
    postCode: '00-001',
    latitude: 52.2297,
    longitude: 21.0122,
    radius: 5.0
);
```

### Find Nearest Paczkomat
```php
$nearest = $this->inpostAdapter->findNearestPaczkomat('00-001', 'Marszałkowska');
```

### Webhook Processing
```php
$payload = [
    'tracking_number' => '624122000000000001',
    'status' => 'delivered',
    'timestamp' => '2023-01-01T10:00:00Z'
];

$processed = $this->inpostAdapter->processWebhook($payload);
```

## Security Considerations

1. **API Credentials**: Store API credentials securely in environment variables
2. **Webhook Validation**: Implement webhook signature validation for production
3. **Rate Limiting**: The InPost client includes retry logic with exponential backoff
4. **Logging**: All operations are logged for audit purposes

## Troubleshooting

### Common Issues

1. **Authentication Failed**: Check INPOST_CLIENT_ID and INPOST_CLIENT_SECRET
2. **Invalid Tracking Number**: Use `validateTrackingNumber()` before operations
3. **API Rate Limits**: Client includes automatic retry with backoff
4. **Webhook Issues**: Check payload format and required fields

### Debug Mode

Enable debug logging:
```yaml
# config/packages/dev/monolog.yaml
monolog:
    channels: ['courier']
    handlers:
        courier:
            type: stream
            path: '%kernel.logs_dir%/courier.log'
            level: debug
            channels: ['courier']
```

### API Endpoints for Testing

- Sandbox: `https://sandbox-api-shipx-pl.easypack24.net`
- Production: `https://api-shipx-pl.easypack24.net`

The client automatically switches based on `APP_ENV` setting.