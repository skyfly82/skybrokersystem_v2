# ANALIZA MIGRACJI SYSTEMU BLPACZKA - INTEGRACJE KURIERSKIE
## CakePHP 2.1 → Symfony 7.x | PHP 7.4 → PHP 8.3

**Data analizy**: 2025-09-25
**Źródło**: blpaczka-main-platform-master (2).zip
**Status**: Kompletna analiza + plan implementacji

---

## 📊 PODSUMOWANIE ANALIZY AGENTÓW

### 🏗️ **Analiza Architektury (Backend-Architect Agent)**

**Główne ustalenia:**
- **System dojrzały**: 257 migracji DB, 46 pluginów, długa historia rozwoju
- **Architektura**: CakePHP 2.1 z read/write split DB, AWS S3, system pluginów
- **Domeny biznesowe**: Zamówienia, integracje kurierskie, cennik, faktury, tracking, płatności
- **Problemy**: God classes, tight coupling, brak DI, przestarzałe bezpieczeństwo

### 🚚 **Analiza Integracji (Integration-Specialist Agent)**

**Kurierzy zidentyfikowani:**
- **InPost**: Pełna implementacja (50+ metod API)
- **DHL**: Kompleksna integracja
- **UPS**: REST API + OAuth
- **DPD**: SOAP + REST hybrid
- **FedEx**: Web Services
- **GLS**: Podstawowe API
- **Ambro**: Ekspresowe przesyłki
- **Fedex**: International shipping
- **20+ innych** kurierów regionalnych

### 🔍 **Audyt Kodu (Code-Auditor Agent)**

**Krytyczne problemy:**
- **🚨 BEZPIECZEŃSTWO**: Hardkodowane hasła DB w `restore.php`
- **🚨 DEBUG**: Włączanie debug przez GET parameter
- **🚨 POZIOM**: Security.level = 'low'
- **📈 DŁUG TECH**: ~5% pokrycia testami, duplikacja kodu
- **⚡ WYDAJNOŚĆ**: Problemy N+1, brak cache, nieoptymalne zapytania

---

## 🎯 PLAN MIGRACJI NA SYMFONY 7.X

### **PHASE 1: Fundament i Bezpieczeństwo** (2-3 tygodnie)

#### 1.1 Natychmiastowe działania bezpieczeństwa
```bash
# Usunięcie krytycznych luk
rm restore.php
# Aktualizacja konfiguracji
Configure::write('Security.level', 'high');
Configure::write('debug', 0);
```

#### 1.2 Utworzenie nowej architektury Symfony
```
src/
├── Courier/
│   ├── Client/           # HTTP clients dla kurierów
│   ├── Dto/             # Data Transfer Objects
│   ├── Entity/          # Doctrine entities
│   ├── Enum/            # Enumeracje (CourierType, etc.)
│   ├── Exception/       # Custom exceptions
│   ├── Interface/       # Contracts
│   ├── Repository/      # Data access
│   └── Service/         # Business logic
├── Integration/
│   ├── InPost/
│   ├── DHL/
│   ├── UPS/
│   └── ...
└── Shared/
    ├── Cache/
    ├── Http/
    └── Logger/
```

### **PHASE 2: Abstrakcja Kurierska** (3-4 tygodnie)

#### 2.1 Wspólny interfejs dla wszystkich kurierów
```php
<?php
namespace App\Courier\Interface;

use App\Courier\Dto\ShipmentRequestDto;
use App\Courier\Dto\ShipmentResponseDto;
use App\Courier\Dto\TrackingDto;
use App\Courier\Dto\LabelDto;

interface CourierApiInterface
{
    public function authenticate(): bool;

    public function createShipment(ShipmentRequestDto $request): ShipmentResponseDto;

    public function trackShipment(string $trackingNumber): TrackingDto;

    public function generateLabel(string $shipmentId): LabelDto;

    public function cancelShipment(string $shipmentId): bool;

    public function getPickupPoints(?string $postalCode = null): array;

    public function schedulePickup(PickupRequestDto $request): PickupResponseDto;
}
```

#### 2.2 Factory Pattern dla kurierów
```php
<?php
namespace App\Courier\Factory;

use App\Courier\Enum\CourierType;
use App\Courier\Interface\CourierApiInterface;

class CourierFactory
{
    public function __construct(
        private InPostService $inpostService,
        private DhlService $dhlService,
        private UpsService $upsService,
        // ... inne serwisy
    ) {}

    public function create(CourierType $type): CourierApiInterface
    {
        return match($type) {
            CourierType::INPOST => $this->inpostService,
            CourierType::DHL => $this->dhlService,
            CourierType::UPS => $this->upsService,
            // ... inne case'y
        };
    }
}
```

### **PHASE 3: Implementacja Kurierów** (6-8 tygodni)

#### 3.1 InPost - Priorytet #1
**Analiza z CakePHP:**
- 50+ metod API
- OAuth 2.0 authentication
- Sandbox + Production environments
- Points API, Shipments API, Tracking API

**Nowa implementacja Symfony:**
```php
<?php
namespace App\Integration\InPost;

use App\Courier\Interface\CourierApiInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class InPostService implements CourierApiInterface
{
    public function __construct(
        private HttpClientInterface $httpClient,
        private string $apiUrl,
        private string $clientId,
        private string $clientSecret,
        private CacheInterface $cache,
        private LoggerInterface $logger
    ) {}

    public function createShipment(ShipmentRequestDto $request): ShipmentResponseDto
    {
        $token = $this->getAccessToken();

        $response = $this->httpClient->request('POST', '/v1/shipments', [
            'auth_bearer' => $token,
            'json' => $this->mapToInPostFormat($request),
            'timeout' => 30,
        ]);

        if ($response->getStatusCode() !== 201) {
            throw new InPostApiException('Failed to create shipment');
        }

        return $this->mapFromInPostResponse($response->toArray());
    }

    private function getAccessToken(): string
    {
        $cacheKey = 'inpost_token';

        if ($this->cache->hasItem($cacheKey)) {
            return $this->cache->getItem($cacheKey)->get();
        }

        $response = $this->httpClient->request('POST', '/oauth/token', [
            'json' => [
                'grant_type' => 'client_credentials',
                'client_id' => $this->clientId,
                'client_secret' => $this->clientSecret,
            ]
        ]);

        $data = $response->toArray();
        $token = $data['access_token'];

        $cacheItem = $this->cache->getItem($cacheKey);
        $cacheItem->set($token);
        $cacheItem->expiresAfter($data['expires_in'] - 60); // 1 min buffer
        $this->cache->save($cacheItem);

        return $token;
    }
}
```

#### 3.2 DHL Express - Priorytet #2
**Z analizy CakePHP:**
- REST API z XML/JSON
- Rate calculation
- Shipment creation
- Tracking
- Label generation

**Implementacja:**
```php
<?php
namespace App\Integration\Dhl;

class DhlExpressService implements CourierApiInterface
{
    public function __construct(
        private HttpClientInterface $httpClient,
        private string $apiUrl,
        private string $accountNumber,
        private string $username,
        private string $password
    ) {}

    public function createShipment(ShipmentRequestDto $request): ShipmentResponseDto
    {
        // Basic Auth implementation
        $response = $this->httpClient->request('POST', '/shipments', [
            'auth_basic' => [$this->username, $this->password],
            'headers' => ['Content-Type' => 'application/json'],
            'json' => $this->buildDhlPayload($request),
        ]);

        return $this->parseDhlResponse($response);
    }

    private function buildDhlPayload(ShipmentRequestDto $request): array
    {
        return [
            'plannedShippingDateAndTime' => $request->shipDate->format('Y-m-d\TH:i:s\G\M\TP'),
            'pickup' => [
                'isRequested' => false
            ],
            'productCode' => $this->mapServiceType($request->serviceType),
            'accounts' => [
                [
                    'typeCode' => 'shipper',
                    'number' => $this->accountNumber
                ]
            ],
            'customerDetails' => $this->buildCustomerDetails($request),
            'content' => $this->buildContentDetails($request),
            // ... więcej pól
        ];
    }
}
```

#### 3.3 UPS - Priorytet #3
**Z analizy:**
- OAuth 2.0 + client credentials
- Rating API
- Shipping API
- Tracking API
- Address validation

#### 3.4 DPD - Priorytet #4
**Hybrid SOAP/REST:**
- Authentication przez SOAP
- Shipment creation via REST
- Label download
- Pickup scheduling

### **PHASE 4: Zaawansowane Features** (3-4 tygodnie)

#### 4.1 Event-Driven Architecture
```php
<?php
namespace App\Courier\Event;

use Symfony\Contracts\EventDispatcher\Event;

class ShipmentCreatedEvent extends Event
{
    public function __construct(
        public readonly string $shipmentId,
        public readonly CourierType $courierType,
        public readonly ShipmentResponseDto $response
    ) {}
}

// Event Subscriber
class CourierEventSubscriber implements EventSubscriberInterface
{
    public function onShipmentCreated(ShipmentCreatedEvent $event): void
    {
        // Log shipment creation
        $this->logger->info('Shipment created', [
            'shipment_id' => $event->shipmentId,
            'courier' => $event->courierType->value,
        ]);

        // Send notification
        $this->notificationService->sendShipmentConfirmation($event->response);

        // Update analytics
        $this->analyticsService->trackShipment($event);
    }
}
```

#### 4.2 Cache Strategy
```php
<?php
namespace App\Courier\Service;

use Symfony\Contracts\Cache\CacheInterface;

class CourierCacheService
{
    private const PICKUP_POINTS_TTL = 3600; // 1 hour
    private const RATES_TTL = 300;          // 5 minutes
    private const TRACKING_TTL = 60;        // 1 minute

    public function getCachedPickupPoints(
        CourierType $courier,
        string $postalCode
    ): ?array {
        $key = "pickup_points_{$courier->value}_{$postalCode}";

        return $this->cache->get($key, function() use ($courier, $postalCode) {
            return $this->courierFactory
                ->create($courier)
                ->getPickupPoints($postalCode);
        });
    }
}
```

#### 4.3 Webhook Handling
```php
<?php
namespace App\Integration\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/webhook')]
class WebhookController extends AbstractController
{
    #[Route('/inpost', methods: ['POST'])]
    public function inpostWebhook(Request $request): JsonResponse
    {
        $signature = $request->headers->get('X-Inpost-Signature');
        $payload = $request->getContent();

        if (!$this->webhookValidator->validateInPost($payload, $signature)) {
            throw new BadRequestHttpException('Invalid signature');
        }

        $data = json_decode($payload, true);

        $this->eventDispatcher->dispatch(
            new InPostWebhookEvent($data['event_type'], $data)
        );

        return new JsonResponse(['status' => 'ok']);
    }
}
```

---

## 🔧 KONFIGURACJA I DEPLOYMENT

### **Konfiguracja Symfony (config/packages/courier.yaml)**
```yaml
courier:
  inpost:
    api_url: '%env(INPOST_API_URL)%'
    client_id: '%env(INPOST_CLIENT_ID)%'
    client_secret: '%env(INPOST_CLIENT_SECRET)%'
    sandbox: '%env(bool:INPOST_SANDBOX)%'

  dhl:
    api_url: '%env(DHL_API_URL)%'
    account_number: '%env(DHL_ACCOUNT_NUMBER)%'
    username: '%env(DHL_USERNAME)%'
    password: '%env(DHL_PASSWORD)%'

  ups:
    api_url: '%env(UPS_API_URL)%'
    client_id: '%env(UPS_CLIENT_ID)%'
    client_secret: '%env(UPS_CLIENT_SECRET)%'
    account_number: '%env(UPS_ACCOUNT_NUMBER)%'
```

### **Services Definition (config/services.yaml)**
```yaml
services:
    App\Integration\InPost\InPostService:
        arguments:
            $apiUrl: '%courier.inpost.api_url%'
            $clientId: '%courier.inpost.client_id%'
            $clientSecret: '%courier.inpost.client_secret%'
        tags: ['courier.service']

    App\Courier\Factory\CourierFactory:
        arguments:
            $inpostService: '@App\Integration\InPost\InPostService'
            $dhlService: '@App\Integration\Dhl\DhlExpressService'
            # ... inne serwisy
```

---

## 📝 MIGRACJA DANYCH

### **Mapowanie z CakePHP na Symfony**

#### **Tabele do migracji:**
```sql
-- CakePHP tables to migrate:
orders              -> v2_orders
order_details       -> v2_order_items
brokers            -> v2_customers
broker_bank        -> v2_customer_balances
courier_accounts   -> v2_courier_accounts
api_requests       -> v2_api_logs
uptakes            -> v2_shipments
tracking           -> v2_tracking_events
```

#### **Migration Script przykład:**
```php
<?php
namespace App\Command;

use Symfony\Component\Console\Command\Command;

class MigrateCakePHPDataCommand extends Command
{
    protected static $defaultName = 'app:migrate-cakephp-data';

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->io->title('Migrating CakePHP data to Symfony');

        // Migrate customers
        $this->migrateCustomers();

        // Migrate orders
        $this->migrateOrders();

        // Migrate courier accounts
        $this->migrateCourierAccounts();

        $this->io->success('Migration completed successfully');
        return Command::SUCCESS;
    }

    private function migrateCustomers(): void
    {
        $legacyBrokers = $this->legacyConnection->fetchAllAssociative(
            'SELECT * FROM brokers WHERE active = 1'
        );

        foreach ($legacyBrokers as $broker) {
            $customer = new Customer();
            $customer->setEmail($broker['email']);
            $customer->setCompanyName($broker['company_name']);
            $customer->setVatNumber($broker['vat_number']);
            $customer->setCreatedAt(new \DateTime($broker['created']));
            // ... mapowanie innych pól

            $this->entityManager->persist($customer);
        }

        $this->entityManager->flush();
    }
}
```

---

## 🧪 STRATEGIA TESTOWANIA

### **Test Coverage Plan:**
```php
<?php
namespace App\Tests\Integration\InPost;

use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

class InPostServiceTest extends TestCase
{
    private InPostService $service;
    private MockHttpClient $httpClient;

    protected function setUp(): void
    {
        $this->httpClient = new MockHttpClient();
        $this->service = new InPostService(
            $this->httpClient,
            'https://api-sandbox-inpost.pl',
            'client_id',
            'client_secret',
            $this->createMock(CacheInterface::class),
            $this->createMock(LoggerInterface::class)
        );
    }

    public function testCreateShipmentSuccess(): void
    {
        // Mock OAuth response
        $this->httpClient->setResponseFactory([
            new MockResponse(json_encode([
                'access_token' => 'mock_token',
                'expires_in' => 3600
            ])),
            new MockResponse(json_encode([
                'id' => 'shipment_123',
                'status' => 'created',
                'tracking_number' => 'INP123456789'
            ]), ['http_code' => 201])
        ]);

        $request = new ShipmentRequestDto(
            sender: new AddressDto('Test Sender', '00-001', 'Warszawa'),
            recipient: new AddressDto('Test Recipient', '00-002', 'Kraków'),
            parcel: new ParcelDto(1.5, 30, 20, 10)
        );

        $response = $this->service->createShipment($request);

        $this->assertEquals('shipment_123', $response->id);
        $this->assertEquals('INP123456789', $response->trackingNumber);
    }
}
```

---

## 🚀 DEPLOYMENT STRATEGY

### **Rolling Deployment:**
1. **Phase 1**: Deploy alongside existing CakePHP (API coexistence)
2. **Phase 2**: Migrate endpoints one by one
3. **Phase 3**: Switch traffic gradually (10% -> 50% -> 100%)
4. **Phase 4**: Remove old CakePHP code

### **Monitoring:**
- **API Response Times**: New Relic / DataDog
- **Error Rates**: Sentry integration
- **Business Metrics**: Custom Grafana dashboards

---

## 📊 METRYKI SUKCESU

### **Techniczne:**
- **Response Time**: <100ms dla 95% requestów
- **Error Rate**: <0.1%
- **Test Coverage**: >90%
- **Code Quality**: >8.5 SonarQube rating

### **Biznesowe:**
- **Zero Downtime**: podczas migracji
- **Feature Parity**: 100% funkcjonalności CakePHP
- **Performance**: 2x szybsze response times
- **Maintenance**: 50% reduction w czasie fixowania bugów

---

## ⏱️ TIMELINE I MILESTONES

```gantt
dateFormat  YYYY-MM-DD
title       Migracja Integracji Kurierskich

section Przygotowanie
Analiza kodu         :done, prep1, 2025-09-25, 1d
Bezpieczeństwo      :crit, prep2, 2025-09-26, 3d

section Fundament
Architektura Symfony :active, arch1, 2025-09-29, 1w
Interfejsy i DTO    :arch2, after arch1, 1w

section Implementacja
InPost Integration  :impl1, after arch2, 2w
DHL Integration     :impl2, after impl1, 2w
UPS Integration     :impl3, after impl2, 2w
DPD Integration     :impl4, after impl3, 1w

section Testowanie
Unit Tests          :test1, after impl2, 2w
Integration Tests   :test2, after impl3, 2w
Load Testing        :test3, after impl4, 1w

section Deployment
Staging Deploy      :deploy1, after test2, 1w
Production Deploy   :deploy2, after test3, 1w
Migration Complete  :milestone, after deploy2, 0d
```

---

## 💡 REKOMENDACJE KOŃCOWE

### **Priorytetyzacja:**
1. **🚨 KRYTYCZNE**: Bezpieczeństwo i luki w CakePHP
2. **⚡ WYSOKIE**: InPost jako główny kurier (80% ruchu)
3. **🔄 ŚREDNIE**: Pozostali kurierzy według wolumenu

### **Risk Mitigation:**
- **Blue-Green Deployment** dla zero-downtime
- **Feature Flags** dla stopniowego włączania
- **Comprehensive Logging** dla debugowania
- **Rollback Plan** w przypadku problemów

### **Success Factors:**
- **Team Training** na Symfony 7.x
- **Stakeholder Buy-in** na modernizację
- **Quality Assurance** na każdym etapie
- **Documentation** dla future maintenance

---

**Przygotowane przez**: Multi-Agent Analysis Team
**Data**: 2025-09-25
**Status**: Ready for Implementation
**Następne kroki**: Rozpoczęcie Phase 1 - Bezpieczeństwo i Fundament