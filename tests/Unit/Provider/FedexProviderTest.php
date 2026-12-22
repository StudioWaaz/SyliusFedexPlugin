<?php

declare(strict_types=1);

namespace Tests\Waaz\SyliusFedexPlugin\Unit\Provider;

use BitBag\SyliusShippingExportPlugin\Repository\ShippingGatewayRepositoryInterface;
use PHPUnit\Framework\TestCase;
use Setono\SyliusPickupPointPlugin\DTO\Address;
use Waaz\SyliusFedexPlugin\Api\FedexClientInterface;
use Waaz\SyliusFedexPlugin\Provider\FedexProvider;

final class FedexProviderTest extends TestCase
{
    public function testFindPickupPoints(): void
    {
        $client = $this->createMock(FedexClientInterface::class);
        $client->method('searchLocations')->willReturn([
            [
                'locationId' => 'FXO123',
                'locationContactAndAddress' => [
                    'contact' => ['companyName' => 'FedEx Office Paris'],
                    'address' => [
                        'streetLines' => ['15 Boulevard Saint-Michel'],
                        'city' => 'Paris',
                        'postalCode' => '75005',
                        'countryCode' => 'FR',
                    ],
                ],
            ],
        ]);

        $provider = new FedexProvider($client, $this->createMock(ShippingGatewayRepositoryInterface::class), 'key', 'secret');
        $provider->setCode('fedex');
        $pickupPoints = $provider->findPickupPoints(new Address('10 Rue Soufflot', '75005', 'Paris', 'FR'));

        self::assertCount(1, $pickupPoints);
        self::assertSame('FedEx Office Paris', $pickupPoints[0]->name);
        self::assertSame('FXO123###75005###Paris', $pickupPoints[0]->id);
        self::assertSame('fedex', $pickupPoints[0]->provider);
    }

    public function testFindPickupPointById(): void
    {
        $client = $this->createMock(FedexClientInterface::class);
        $client->method('searchLocations')->willReturn([
            [
                'locationId' => 'FXO123',
                'locationContactAndAddress' => [
                    'contact' => ['companyName' => 'FedEx Office Paris'],
                    'address' => ['postalCode' => '75005', 'countryCode' => 'FR'],
                ],
            ],
        ]);

        $provider = new FedexProvider($client, $this->createMock(ShippingGatewayRepositoryInterface::class), 'key', 'secret');
        $provider->setCode('fedex');
        $pickupPoint = $provider->findPickupPoint('FXO123###75005###Paris', ['country' => 'FR']);

        self::assertNotNull($pickupPoint);
        self::assertSame('FedEx Office Paris', $pickupPoint->name);
    }
}
