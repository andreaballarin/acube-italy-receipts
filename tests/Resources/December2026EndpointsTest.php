<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Tests\Resources;

use AndreaBallarin\ACubeItalyReceipts\Client;
use AndreaBallarin\ACubeItalyReceipts\Resources\BackofficeReport;
use AndreaBallarin\ACubeItalyReceipts\Resources\DeviceEvent;
use AndreaBallarin\ACubeItalyReceipts\Resources\DeviceEventTransmission;
use AndreaBallarin\ACubeItalyReceipts\Resources\Enums\BackofficeReportStatus;
use AndreaBallarin\ACubeItalyReceipts\Resources\Enums\BackofficeReportType;
use AndreaBallarin\ACubeItalyReceipts\Resources\Enums\DeviceEventStatus;
use AndreaBallarin\ACubeItalyReceipts\Resources\Enums\Mf2ReportStatus;
use AndreaBallarin\ACubeItalyReceipts\Resources\Enums\SwidComponent;
use AndreaBallarin\ACubeItalyReceipts\Resources\Enums\SwidStatus;
use AndreaBallarin\ACubeItalyReceipts\Resources\InactivityPeriod;
use AndreaBallarin\ACubeItalyReceipts\Resources\Swid;
use AndreaBallarin\ACubeItalyReceipts\Tests\Support\FakePsr18Client;
use PHPUnit\Framework\TestCase;

/**
 * Test per i nuovi endpoint MF1 e MF2 della release dicembre 2026:
 * DeviceEvent, DeviceEventTransmission, InactivityPeriod, BackofficeReport e Swid.
 */
class December2026EndpointsTest extends TestCase
{
    private const string EVENT_UUID = '11111111-2222-4333-8444-555555555555';
    private const string TX_UUID = '22222222-3333-4444-8555-666666666666';
    private const string REPORT_UUID = '33333333-4444-4555-8666-777777777777';
    private const string REQUEST_UUID = '44444444-5555-4666-8777-888888888888';

    public function testDeviceEventsMf1AndMf2(): void
    {
        $eventPayload = [
            'uuid' => self::EVENT_UUID,
            'code' => '02',
            'datetime' => '2026-12-01T10:00:00Z',
            'status' => 'ok',
            'transmission_uuid' => self::TX_UUID,
            'serial_number' => 'A2F4-000001',
        ];
        $fakeClient = new FakePsr18Client([
            new \GuzzleHttp\Psr7\Response(200, ['Content-Type' => 'application/json'], json_encode([
                'members' => [$eventPayload],
                'total' => 1,
                'page' => 1,
                'size' => 30,
                'pages' => 1,
            ], JSON_THROW_ON_ERROR)),
            new \GuzzleHttp\Psr7\Response(200, ['Content-Type' => 'application/json'], json_encode($eventPayload, JSON_THROW_ON_ERROR)),
            new \GuzzleHttp\Psr7\Response(200, ['Content-Type' => 'application/json'], json_encode([$eventPayload], JSON_THROW_ON_ERROR)),
            new \GuzzleHttp\Psr7\Response(200, ['Content-Type' => 'application/json'], json_encode($eventPayload, JSON_THROW_ON_ERROR)),
        ]);
        DeviceEvent::setClient(new Client(bearerToken: 'token', httpClient: $fakeClient));

        $page = DeviceEvent::listForPem('A2F4-000001', sentToMf2: true, code: '02');
        $this->assertCount(1, $page->members);
        $this->assertSame(DeviceEventStatus::Ok, $page->members[0]->status);
        $this->assertStringContainsString('/v1/mf1/pems/A2F4-000001/device-events?', (string) $fakeClient->lastRequest?->getUri());
        $this->assertStringContainsString('sent_to_mf2=true', (string) $fakeClient->lastRequest?->getUri());

        $single = DeviceEvent::getForPem('A2F4-000001', self::EVENT_UUID);
        $this->assertSame('02', $single->code);
        $this->assertStringEndsWith('/v1/mf1/pems/A2F4-000001/device-events/' . self::EVENT_UUID, (string) $fakeClient->lastRequest?->getUri());

        $mf2List = DeviceEvent::list(pem: 'A2F4-000001', existsPem: true);
        $this->assertCount(1, $mf2List);
        $this->assertSame('A2F4-000001', $mf2List[0]->serialNumber);
        $this->assertStringContainsString('/v1/mf2/device-events?', (string) $fakeClient->lastRequest?->getUri());

        $mf2Single = DeviceEvent::get(self::EVENT_UUID);
        $this->assertSame(self::EVENT_UUID, $mf2Single->uuid);
        $this->assertStringEndsWith('/v1/mf2/device-events/' . self::EVENT_UUID, (string) $fakeClient->lastRequest?->getUri());
    }

    public function testDeviceEventTransmissionsMf1AndMf2(): void
    {
        $txPayload = [
            'uuid' => self::TX_UUID,
            'serial_number' => 'A2F4-000001',
            'scheduled_at' => '2026-12-01T11:00:00Z',
            'status' => 'ok',
            'completed_at' => '2026-12-01T11:01:00Z',
        ];
        $fakeClient = new FakePsr18Client([
            new \GuzzleHttp\Psr7\Response(200, ['Content-Type' => 'application/json'], json_encode([
                'members' => [$txPayload],
                'total' => 1,
                'page' => 1,
                'size' => 30,
                'pages' => 1,
            ], JSON_THROW_ON_ERROR)),
            new \GuzzleHttp\Psr7\Response(200, ['Content-Type' => 'application/json'], json_encode($txPayload, JSON_THROW_ON_ERROR)),
            new \GuzzleHttp\Psr7\Response(200, ['Content-Type' => 'application/xml'], '<Segnalazioni/>'),
            new \GuzzleHttp\Psr7\Response(200, ['Content-Type' => 'application/xml'], '<EsitoSegnalazioni/>'),
            new \GuzzleHttp\Psr7\Response(200, ['Content-Type' => 'application/json'], json_encode([$txPayload], JSON_THROW_ON_ERROR)),
            new \GuzzleHttp\Psr7\Response(200, ['Content-Type' => 'application/json'], json_encode($txPayload, JSON_THROW_ON_ERROR)),
            new \GuzzleHttp\Psr7\Response(200, ['Content-Type' => 'application/xml'], '<SegnalazioniMF2/>'),
            new \GuzzleHttp\Psr7\Response(200, ['Content-Type' => 'application/xml'], '<EsitoMF2/>'),
        ]);
        DeviceEventTransmission::setClient(new Client(bearerToken: 'token', httpClient: $fakeClient));

        $page = DeviceEventTransmission::listForPem('A2F4-000001', status: Mf2ReportStatus::Ok);
        $this->assertCount(1, $page->members);
        $this->assertSame(Mf2ReportStatus::Ok, $page->members[0]->status);

        $this->assertSame(self::TX_UUID, DeviceEventTransmission::getForPem('A2F4-000001', self::TX_UUID)->uuid);
        $this->assertSame('<Segnalazioni/>', DeviceEventTransmission::downloadForPem('A2F4-000001', self::TX_UUID));
        $this->assertSame('<EsitoSegnalazioni/>', DeviceEventTransmission::downloadResultForPem('A2F4-000001', self::TX_UUID));

        $mf2List = DeviceEventTransmission::list(status: Mf2ReportStatus::Ok);
        $this->assertCount(1, $mf2List);
        $this->assertSame(self::TX_UUID, DeviceEventTransmission::get(self::TX_UUID)->uuid);
        $this->assertSame('<SegnalazioniMF2/>', DeviceEventTransmission::download(self::TX_UUID));
        $this->assertSame('<EsitoMF2/>', DeviceEventTransmission::downloadResult(self::TX_UUID));
    }

    public function testInactivityPeriodsMf1AndMf2(): void
    {
        $periodPayload = [
            'uuid' => self::EVENT_UUID,
            'starts_at' => '2026-01-15T12:00:00Z',
            'ends_at' => '2026-01-25T12:00:00Z',
            'serial_number' => 'A2F4-000001',
            'status' => 'transmitted',
            'transmission_uuid' => self::TX_UUID,
        ];
        $fakeClient = new FakePsr18Client([
            new \GuzzleHttp\Psr7\Response(200, ['Content-Type' => 'application/json'], json_encode([
                'members' => [$periodPayload],
                'total' => 1,
                'page' => 1,
                'size' => 30,
                'pages' => 1,
            ], JSON_THROW_ON_ERROR)),
            new \GuzzleHttp\Psr7\Response(200, ['Content-Type' => 'application/json'], json_encode($periodPayload, JSON_THROW_ON_ERROR)),
            new \GuzzleHttp\Psr7\Response(200, ['Content-Type' => 'application/json'], json_encode([$periodPayload], JSON_THROW_ON_ERROR)),
            new \GuzzleHttp\Psr7\Response(200, ['Content-Type' => 'application/json'], json_encode($periodPayload, JSON_THROW_ON_ERROR)),
        ]);
        InactivityPeriod::setClient(new Client(bearerToken: 'token', httpClient: $fakeClient));

        $page = InactivityPeriod::listForPem('A2F4-000001', sentToMf2: true);
        $this->assertCount(1, $page->members);
        $this->assertSame(DeviceEventStatus::Transmitted, $page->members[0]->status);

        $single = InactivityPeriod::getForPem('A2F4-000001', self::EVENT_UUID);
        $this->assertSame('2026-01-15T12:00:00Z', $single->startsAt);

        $mf2List = InactivityPeriod::list(pem: 'A2F4-000001');
        $this->assertCount(1, $mf2List);
        $this->assertSame('A2F4-000001', $mf2List[0]->serialNumber);

        $mf2Single = InactivityPeriod::get(self::EVENT_UUID);
        $this->assertSame(self::EVENT_UUID, $mf2Single->uuid);
    }

    public function testBackofficeReportsAndMaintenanceOperations(): void
    {
        $reportPayload = [
            'uuid' => self::REPORT_UUID,
            'status' => 'ready',
            'issuance_datetime' => '2026-12-01 12:00:00',
            'type' => 'maintenance_operations',
            'filter_by' => ['starting_date' => '2026-11-01', 'ending_date' => '2026-11-30'],
            'document_number' => '0002-0008',
            'journal_id' => null,
            'request_uuid' => self::REQUEST_UUID,
            'request_datetime' => '2026-12-01 11:59:00',
        ];
        $requestPayload = [
            'request_uuid' => self::REQUEST_UUID,
            'type' => 'maintenance_operations',
            'filter_by' => ['starting_date' => '2026-11-01', 'ending_date' => '2026-11-30'],
            'status' => 'processed',
            'request_datetime' => '2026-12-01 11:59:00',
            'reports' => ['ready' => true, 'count' => 1, 'ready_count' => 1],
        ];
        $queuedPayload = json_encode(['request_uuid' => self::REQUEST_UUID], JSON_THROW_ON_ERROR);

        $fakeClient = new FakePsr18Client([
            new \GuzzleHttp\Psr7\Response(202, ['Content-Type' => 'application/json'], $queuedPayload),
            new \GuzzleHttp\Psr7\Response(202, ['Content-Type' => 'application/json'], $queuedPayload),
            new \GuzzleHttp\Psr7\Response(200, ['Content-Type' => 'application/json'], json_encode([
                'members' => [$reportPayload],
                'total' => 1,
                'page' => 1,
                'size' => 30,
                'pages' => 1,
            ], JSON_THROW_ON_ERROR)),
            new \GuzzleHttp\Psr7\Response(200, ['Content-Type' => 'application/json'], json_encode([
                'members' => [$requestPayload],
                'total' => 1,
                'page' => 1,
                'size' => 30,
                'pages' => 1,
            ], JSON_THROW_ON_ERROR)),
            new \GuzzleHttp\Psr7\Response(200, ['Content-Type' => 'application/pdf'], '%PDF-1.4 report'),
        ]);
        BackofficeReport::setClient(new Client(bearerToken: 'token', httpClient: $fakeClient));

        $reqUuid = BackofficeReport::queueMaintenanceOperations('A2F4-000001', '2026-11-01', '2026-11-30');
        $this->assertSame(self::REQUEST_UUID, $reqUuid);
        $body = json_decode((string) $fakeClient->lastRequest?->getBody(), associative: true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('2026-11-01', $body['filter_by']['starting_date']);
        $this->assertStringEndsWith('/v1/mf1/pems/A2F4-000001/backoffice-reports/maintenance-operations', (string) $fakeClient->lastRequest?->getUri());

        $this->assertSame(self::REQUEST_UUID, BackofficeReport::queueDiagnostics('A2F4-000001'));

        $reports = BackofficeReport::listForPem('A2F4-000001', type: BackofficeReportType::MaintenanceOperations);
        $this->assertSame(BackofficeReportType::MaintenanceOperations, $reports->members[0]->type);
        $this->assertSame(BackofficeReportStatus::Ready, $reports->members[0]->status);

        $requests = BackofficeReport::listRequestsForPem('A2F4-000001', type: BackofficeReportType::MaintenanceOperations);
        $this->assertTrue($requests->members[0]->reports?->ready);

        $pdf = BackofficeReport::downloadPdf('A2F4-000001', self::REPORT_UUID);
        $this->assertSame('%PDF-1.4 report', $pdf);
    }

    public function testSwidStatusAndDownloadComponent(): void
    {
        $swidPayload = [
            'system_tag_id' => 'acube-ereceipts-1.0',
            'components' => [
                [
                    'component' => 'pem-standalone-api',
                    'tag_id' => 'tag-1',
                    'system_tag_id' => 'acube-ereceipts-1.0',
                    'status' => 'ok',
                    'checked_at' => '2026-12-01T12:00:00Z',
                    'mismatches' => [],
                ],
            ],
        ];
        $fakeClient = new FakePsr18Client([
            new \GuzzleHttp\Psr7\Response(200, ['Content-Type' => 'application/json'], json_encode($swidPayload, JSON_THROW_ON_ERROR)),
            new \GuzzleHttp\Psr7\Response(200, ['Content-Type' => 'application/xml'], '<SoftwareIdentity/>'),
        ]);
        Swid::setClient(new Client(bearerToken: 'token', httpClient: $fakeClient));

        $status = Swid::status('A2F4-000001');
        $this->assertSame('acube-ereceipts-1.0', $status->systemTagId);
        $this->assertCount(1, $status->components);
        $this->assertSame(SwidStatus::Ok, $status->components[0]->status);
        $this->assertStringEndsWith('/v1/mf1/pems/A2F4-000001/swid', (string) $fakeClient->lastRequest?->getUri());

        $xml = Swid::downloadComponent('A2F4-000001', SwidComponent::PemStandaloneApi);
        $this->assertSame('<SoftwareIdentity/>', $xml);
        $this->assertStringEndsWith('/v1/mf1/pems/A2F4-000001/swid/pem-standalone-api', (string) $fakeClient->lastRequest?->getUri());
    }
}
