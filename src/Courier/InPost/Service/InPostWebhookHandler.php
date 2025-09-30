<?php

namespace App\Courier\InPost\Service;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Psr\Log\LoggerInterface;
use App\Courier\InPost\Exception\InPostApiException;

class InPostWebhookHandler
{
    private LoggerInterface $logger;
    private InPostService $inpostService;

    public function __construct(
        LoggerInterface $logger, 
        InPostService $inpostService
    ) {
        $this->logger = $logger;
        $this->inpostService = $inpostService;
    }

    public function handleWebhook(Request $request): Response
    {
        try {
            $payload = json_decode($request->getContent(), true, 512, JSON_THROW_ON_ERROR);

            // Walidacja sygnatury webhook'a (TODO: dodać weryfikację)
            $this->validateWebhookSignature($request);

            // Obsługa różnych zdarzeń
            switch ($payload['event_type'] ?? null) {
                case 'shipment_status_update':
                    $this->handleShipmentStatusUpdate($payload);
                    break;
                case 'parcel_tracking':
                    $this->handleParcelTracking($payload);
                    break;
                default:
                    $this->logger->warning('Nieznany typ zdarzenia InPost', ['payload' => $payload]);
            }

            return new Response('Webhook processed', Response::HTTP_OK);

        } catch (\JsonException $e) {
            $this->logger->error('Błąd parsowania JSON webhook\'a', ['error' => $e->getMessage()]);
            return new Response('Invalid JSON', Response::HTTP_BAD_REQUEST);
        } catch (InPostApiException $e) {
            $this->logger->error('Błąd przetwarzania webhook\'a', ['error' => $e->getMessage()]);
            return new Response('Processing error', Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    private function validateWebhookSignature(Request $request): void
    {
        // TODO: Implementacja weryfikacji sygnatury
        // Porównanie nagłówka X-Inpost-Signature z wygenerowaną sygnaturą
    }

    private function handleShipmentStatusUpdate(array $payload): void
    {
        $trackingNumber = $payload['tracking_number'] ?? null;
        $status = $payload['status'] ?? null;

        if (!$trackingNumber || !$status) {
            throw new InPostApiException('Brak wymaganych danych dla statusu przesyłki');
        }

        $this->logger->info('Aktualizacja statusu przesyłki InPost', [
            'tracking_number' => $trackingNumber,
            'status' => $status
        ]);

        // Tutaj można dodać logikę aktualizacji statusu w systemie
    }

    private function handleParcelTracking(array $payload): void
    {
        $trackingNumber = $payload['tracking_number'] ?? null;

        if (!$trackingNumber) {
            throw new InPostApiException('Brak numeru śledzenia');
        }

        try {
            $shipmentDetails = $this->inpostService->trackShipment($trackingNumber);
            
            $this->logger->info('Śledzenie przesyłki InPost', [
                'tracking_number' => $trackingNumber,
                'status' => $shipmentDetails->getStatus()
            ]);

        } catch (InPostApiException $e) {
            $this->logger->error('Błąd śledzenia przesyłki', [
                'tracking_number' => $trackingNumber,
                'error' => $e->getMessage()
            ]);
        }
    }
}