<?php

declare(strict_types=1);

namespace Tests\Waaz\SyliusFedexPlugin\Unit\Factory;

use PHPUnit\Framework\TestCase;
use Sylius\Component\Core\Model\AddressInterface;
use Sylius\Component\Core\Model\CustomerInterface;
use Sylius\Component\Core\Model\OrderInterface;
use Sylius\Component\Core\Model\ShipmentInterface;
use Waaz\SyliusFedexPlugin\Factory\RecipientFactory;
use Waaz\SyliusFedexPlugin\PhoneNumber\PhoneNumberNormalizer;

final class RecipientFactoryTest extends TestCase
{
    public function testCreateNew(): void
    {
        $result = $this->createFactory()->createNew($this->createShipment('+33612345678', 'FR'));

        $this->assertEquals([
            'personName' => 'Jane Smith',
            'companyName' => 'Customer LLC',
            'phoneNumber' => '33612345678',
            'emailAddress' => 'jane@example.com',
        ], $result['contact']);

        $this->assertEquals([
            'streetLines' => ['20 Avenue des Champs-Elysees'],
            'city' => 'Paris',
            'postalCode' => '75008',
            'countryCode' => 'FR',
        ], $result['address']);
    }

    public function testNormalizesLocallyFormattedPhoneNumber(): void
    {
        $result = $this->createFactory()->createNew($this->createShipment('06 12 34 56 78', 'FR'));

        $this->assertSame('33612345678', $result['contact']['phoneNumber']);
    }

    public function testOmitsPhoneNumberWhenItCannotBeNormalized(): void
    {
        $result = $this->createFactory()->createNew($this->createShipment('0000000000', 'FR'));

        $this->assertArrayNotHasKey('phoneNumber', $result['contact']);
    }

    public function testOmitsPhoneNumberWhenItIsMissing(): void
    {
        $result = $this->createFactory()->createNew($this->createShipment(null, 'FR'));

        $this->assertArrayNotHasKey('phoneNumber', $result['contact']);
    }

    private function createFactory(): RecipientFactory
    {
        return new RecipientFactory(new PhoneNumberNormalizer());
    }

    private function createShipment(?string $phoneNumber, ?string $countryCode): ShipmentInterface
    {
        $address = $this->createMock(AddressInterface::class);
        $address->method('getFirstName')->willReturn('Jane');
        $address->method('getLastName')->willReturn('Smith');
        $address->method('getCompany')->willReturn('Customer LLC');
        $address->method('getPhoneNumber')->willReturn($phoneNumber);
        $address->method('getStreet')->willReturn('20 Avenue des Champs-Elysees');
        $address->method('getCity')->willReturn('Paris');
        $address->method('getPostcode')->willReturn('75008');
        $address->method('getCountryCode')->willReturn($countryCode);

        $customer = $this->createMock(CustomerInterface::class);
        $customer->method('getEmail')->willReturn('jane@example.com');

        $order = $this->createMock(OrderInterface::class);
        $order->method('getShippingAddress')->willReturn($address);
        $order->method('getCustomer')->willReturn($customer);

        $shipment = $this->createMock(ShipmentInterface::class);
        $shipment->method('getOrder')->willReturn($order);

        return $shipment;
    }
}
