<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\CourierConfiguration;
use App\Entity\CourierService;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

/**
 * Load sample courier configurations for testing
 */
class CourierConfigurationFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        $this->createCourierServices($manager);
        $this->createCourierConfigurations($manager);

        $manager->flush();
    }

    private function createCourierServices(ObjectManager $manager): void
    {
        $services = [
            ['inpost', 'InPost', 'Paczkomaty i doręczenia', true, true, false],
            ['dhl', 'DHL Express', 'Ekspresowa przesyłka międzynarodowa', true, false, true],
            ['ups', 'UPS', 'Usługi kurierskie UPS', true, true, true],
            ['dpd', 'DPD', 'Przesyłki krajowe i międzynarodowe', true, true, true],
            ['fedex', 'FedEx', 'Międzynarodowe usługi kurierskie', true, false, true],
            ['gls', 'GLS', 'General Logistics Systems', true, true, true],
            ['poczta_polska', 'Poczta Polska', 'Usługi pocztowe i kurierskie', true, true, false],
            ['meest', 'Meest', 'Przesyłki do Ukrainy i Europy', true, false, true],
        ];

        foreach ($services as [$code, $name, $description, $active, $domestic, $international]) {
            $service = new CourierService();
            $service->setCode($code);
            $service->setName($name);
            $service->setDescription($description);
            $service->setActive($active);
            $service->setDomestic($domestic);
            $service->setInternational($international);
            $service->setCreatedAt(new \DateTimeImmutable());

            $manager->persist($service);
            $this->addReference('courier_service_' . $code, $service);
        }
    }

    private function createCourierConfigurations(ObjectManager $manager): void
    {
        $configurations = [
            [
                'courier_code' => 'inpost',
                'environment' => 'sandbox',
                'api_credentials' => [
                    'token' => 'sandbox_inpost_token_12345',
                    'organization_id' => 'test_org_123',
                    'api_url' => 'https://sandbox-api-shipx-pl.easypack24.net'
                ],
                'settings' => [
                    'default_service' => 'inpost_paczkomaty_standard',
                    'label_format' => 'pdf',
                    'enable_locker_selection' => true,
                    'max_package_weight' => 25.0,
                    'webhook_secret' => 'inpost_webhook_secret'
                ]
            ],
            [
                'courier_code' => 'dhl',
                'environment' => 'sandbox',
                'api_credentials' => [
                    'username' => 'dhl_test_user',
                    'password' => 'dhl_test_password',
                    'account_number' => '123456789',
                    'api_url' => 'https://express-api.dhl.com/sandbox'
                ],
                'settings' => [
                    'default_service' => 'express_worldwide',
                    'label_format' => 'pdf',
                    'enable_signature_required' => true,
                    'max_package_weight' => 70.0
                ]
            ],
            [
                'courier_code' => 'meest',
                'environment' => 'production',
                'api_credentials' => [
                    'username' => 'meest_prod_user',
                    'password' => 'meest_prod_password',
                    'api_url' => 'https://api.meest.com'
                ],
                'settings' => [
                    'default_service' => 'standard',
                    'label_format' => 'pdf',
                    'enable_tracking' => true,
                    'max_package_weight' => 30.0,
                    'supported_countries' => ['UA', 'PL', 'DE', 'IT', 'ES']
                ]
            ],
        ];

        foreach ($configurations as $configData) {
            $config = new CourierConfiguration();
            $config->setCourierCode($configData['courier_code']);
            $config->setEnvironment($configData['environment']);
            $config->setApiCredentials($configData['api_credentials']);
            $config->setSettings($configData['settings']);
            $config->setIsActive(true);
            $config->setIsSandbox($configData['environment'] === 'sandbox');
            $config->setTimeoutSeconds(30);
            $config->setRetryAttempts(3);
            $config->setRateLimitPerHour(100);

            $manager->persist($config);
        }
    }
}