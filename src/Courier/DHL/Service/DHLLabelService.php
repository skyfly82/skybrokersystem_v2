<?php

declare(strict_types=1);

namespace App\Courier\DHL\Service;

use App\Courier\DHL\Exception\DHLIntegrationException;
use App\Service\CourierSecretsService;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class DHLLabelService
{
    private const THERMAL_LABEL_TYPES = [
        'ZPL' => ['ext' => '.zpl', 'file_prefix' => 'ZPL_', 'apiType' => 'ZBLP'],
        'LBL' => ['ext' => '.pdf', 'file_prefix' => 'LBL_', 'apiType' => 'BLP'],
        'LP' => ['ext' => '.pdf', 'file_prefix' => 'LP_', 'apiType' => 'LP'],
    ];

    private HttpClientInterface $httpClient;
    private CourierSecretsService $courierSecretsService;
    private LoggerInterface $logger;
    private bool $isProduction;

    public function __construct(
        HttpClientInterface $httpClient,
        CourierSecretsService $courierSecretsService,
        LoggerInterface $logger,
        bool $isProduction = false
    ) {
        $this->httpClient = $httpClient;
        $this->courierSecretsService = $courierSecretsService;
        $this->logger = $logger;
        $this->isProduction = $isProduction;
    }

    /**
     * Generate standard PDF label
     * @throws DHLIntegrationException
     */
    public function generateStandardLabel(string $waybillNumber): string
    {
        return $this->generateLabel($waybillNumber, 'LP');
    }

    /**
     * Generate thermal ZPL label
     * @throws DHLIntegrationException
     */
    public function generateZplLabel(string $waybillNumber): string
    {
        return $this->generateLabel($waybillNumber, 'ZBLP');
    }

    /**
     * Generate thermal BLP label
     * @throws DHLIntegrationException
     */
    public function generateBlpLabel(string $waybillNumber, bool $cutSecondPage = false): string
    {
        $labelData = $this->generateLabel($waybillNumber, 'BLP');

        if ($cutSecondPage) {
            $labelData = $this->cutSecondPageFromPdf($labelData);
        }

        return $labelData;
    }

    /**
     * Generate multiple labels at once
     * @throws DHLIntegrationException
     */
    public function generateBatchLabels(array $waybillNumbers, string $labelType = 'LP'): array
    {
        $labels = [];

        foreach ($waybillNumbers as $waybillNumber) {
            try {
                $labels[$waybillNumber] = $this->generateLabel($waybillNumber, $labelType);
            } catch (DHLIntegrationException $e) {
                $this->logger->error('Failed to generate label for waybill', [
                    'waybill_number' => $waybillNumber,
                    'label_type' => $labelType,
                    'error' => $e->getMessage()
                ]);

                $labels[$waybillNumber] = null;
            }
        }

        return $labels;
    }

    /**
     * Get all available thermal label types
     */
    public function getAvailableLabelTypes(): array
    {
        return array_keys(self::THERMAL_LABEL_TYPES);
    }

    /**
     * Get label type configuration
     */
    public function getLabelTypeConfig(string $type): ?array
    {
        return self::THERMAL_LABEL_TYPES[$type] ?? null;
    }

    /**
     * @throws DHLIntegrationException
     */
    private function generateLabel(string $waybillNumber, string $labelType): string
    {
        $credentials = $this->courierSecretsService->getDhlCredentials();

        if (!$credentials) {
            throw DHLIntegrationException::authenticationFailed();
        }

        $payload = [
            'authData' => [
                'username' => $credentials['username'],
                'password' => $credentials['password'],
            ],
            'itemsToPrint' => [
                'item' => [
                    [
                        'labelType' => $labelType,
                        'shipmentId' => $waybillNumber
                    ]
                ]
            ]
        ];

        try {
            $response = $this->makeApiRequest($payload);

            if (!isset($response['getLabelsResult']['item']['labelData'])) {
                throw new DHLIntegrationException('Label data not found in response');
            }

            $this->logger->info('DHL label generated successfully', [
                'waybill_number' => $waybillNumber,
                'label_type' => $labelType
            ]);

            return $response['getLabelsResult']['item']['labelData'];

        } catch (\Exception $e) {
            $this->logger->error('Failed to generate DHL label', [
                'waybill_number' => $waybillNumber,
                'label_type' => $labelType,
                'error' => $e->getMessage()
            ]);

            throw new DHLIntegrationException(
                'Failed to generate DHL label: ' . $e->getMessage(),
                [],
                $e->getCode(),
                $e
            );
        }
    }

    /**
     * @throws DHLIntegrationException
     */
    private function makeApiRequest(array $payload): array
    {
        $baseUrl = $this->isProduction
            ? 'https://dhl24.dhl.com.pl:8443/webapi2'
            : 'https://sandbox.dhl24.com.pl/webapi2';

        $options = [
            'headers' => [
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ],
            'json' => $payload,
        ];

        $response = $this->httpClient->request('POST', $baseUrl . '/getLabels', $options);

        if ($response->getStatusCode() >= 400) {
            throw new DHLIntegrationException(
                'DHL API request failed with status: ' . $response->getStatusCode()
            );
        }

        return $response->toArray();
    }

    /**
     * Remove second page from PDF (used for thermal labels)
     */
    private function cutSecondPageFromPdf(string $base64Data): string
    {
        // This is a simplified implementation
        // In production, you would use a PDF manipulation library like TCPDF or FPDF

        $this->logger->info('Cutting second page from DHL PDF label');

        try {
            // For now, return the original data
            // TODO: Implement actual PDF page removal
            return $base64Data;

        } catch (\Exception $e) {
            $this->logger->error('Failed to cut PDF page', [
                'error' => $e->getMessage()
            ]);

            // Return original data if cutting fails
            return $base64Data;
        }
    }
}