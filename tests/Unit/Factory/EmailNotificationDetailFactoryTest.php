<?php

declare(strict_types=1);

namespace Tests\Waaz\SyliusFedexPlugin\Unit\Factory;

use BitBag\SyliusShippingExportPlugin\Entity\ShippingGatewayInterface;
use PHPUnit\Framework\TestCase;
use Sylius\Component\Core\Model\AddressInterface;
use Sylius\Component\Core\Model\CustomerInterface;
use Sylius\Component\Core\Model\OrderInterface;
use Sylius\Component\Core\Model\ShipmentInterface;
use Waaz\SyliusFedexPlugin\Factory\EmailNotificationDetailFactory;
use Waaz\SyliusFedexPlugin\PhoneNumber\PhoneNumberNormalizer;

final class EmailNotificationDetailFactoryTest extends TestCase
{
    public function testReturnsNullWhenNotificationsAreDisabled(): void
    {
        $gateway = $this->createGateway(['notify_recipient' => false, 'notify_recipient_sms' => false]);

        $this->assertNull($this->createFactory()->createNew($gateway, $this->createShipment('customer@example.com')));
    }

    public function testReturnsNullWhenNotificationsAreMissingFromConfig(): void
    {
        $this->assertNull($this->createFactory()->createNew($this->createGateway([]), $this->createShipment('customer@example.com')));
    }

    public function testReturnsNullWhenCustomerEmailIsMissing(): void
    {
        $gateway = $this->createGateway(['notify_recipient' => true]);

        $this->assertNull($this->createFactory()->createNew($gateway, $this->createShipment(null)));
    }

    public function testReturnsNullWhenCustomerEmailIsInvalid(): void
    {
        $gateway = $this->createGateway(['notify_recipient' => true]);

        $this->assertNull($this->createFactory()->createNew($gateway, $this->createShipment('not-an-email')));
    }

    public function testBuildsEmailNotificationDetailForTheRecipient(): void
    {
        $gateway = $this->createGateway([
            'notify_recipient' => true,
            'notification_event_types' => ['ON_DELIVERY', 'ON_EXCEPTION', 'NOT_A_REAL_EVENT'],
            'notification_format_type' => 'TEXT',
            'notification_locale' => 'fr_FR',
            'notification_personal_message' => 'Votre colis est disponible.',
        ]);

        $detail = $this->createFactory()->createNew($gateway, $this->createShipment('customer@example.com'));

        $this->assertNotNull($detail);
        $this->assertSame('PER_SHIPMENT', $detail['aggregationType']);
        $this->assertSame('Votre colis est disponible.', $detail['personalMessage']);
        $this->assertCount(1, $detail['emailNotificationRecipients']);

        $recipient = $detail['emailNotificationRecipients'][0];

        $this->assertSame('RECIPIENT', $recipient['emailNotificationRecipientType']);
        $this->assertSame('customer@example.com', $recipient['emailAddress']);
        $this->assertSame('EMAIL', $recipient['notificationType']);
        $this->assertSame('TEXT', $recipient['notificationFormatType']);
        $this->assertSame('fr_FR', $recipient['locale']);
        $this->assertSame('Jane Doe', $recipient['name']);
        $this->assertSame(['ON_DELIVERY', 'ON_EXCEPTION'], $recipient['notificationEventType']);
        $this->assertArrayNotHasKey('smsDetail', $recipient);
    }

    public function testBuildsSmsNotificationDetailWhenOnlySmsIsEnabled(): void
    {
        $gateway = $this->createGateway([
            'notify_recipient' => false,
            'notify_recipient_sms' => true,
            'notification_event_types' => ['ON_DELIVERY'],
        ]);

        $detail = $this->createFactory()->createNew(
            $gateway,
            $this->createShipment('customer@example.com', '06 12 34 56 78', 'FR'),
        );

        $this->assertNotNull($detail);
        $this->assertCount(1, $detail['emailNotificationRecipients']);

        $recipient = $detail['emailNotificationRecipients'][0];

        $this->assertSame('SMS_TEXT_MESSAGE', $recipient['notificationType']);
        $this->assertSame('customer@example.com', $recipient['emailAddress']);
        $this->assertSame([
            'phoneNumber' => '33612345678',
            'phoneNumberCountryCode' => '33',
        ], $recipient['smsDetail']);
        $this->assertArrayNotHasKey('notificationFormatType', $recipient);
    }

    public function testBuildsBothEmailAndSmsRecipients(): void
    {
        $gateway = $this->createGateway([
            'notify_recipient' => true,
            'notify_recipient_sms' => '1',
            'notification_event_types' => ['ON_DELIVERY', 'ON_ESTIMATED_DELIVERY'],
        ]);

        $detail = $this->createFactory()->createNew(
            $gateway,
            $this->createShipment('customer@example.com', '+33612345678', 'FR'),
        );

        $this->assertNotNull($detail);
        $this->assertCount(2, $detail['emailNotificationRecipients']);
        $this->assertSame('EMAIL', $detail['emailNotificationRecipients'][0]['notificationType']);
        $this->assertSame('SMS_TEXT_MESSAGE', $detail['emailNotificationRecipients'][1]['notificationType']);
    }

    public function testDropsSmsRecipientWhenPhoneNumberIsUnusable(): void
    {
        $gateway = $this->createGateway([
            'notify_recipient' => true,
            'notify_recipient_sms' => true,
        ]);

        $detail = $this->createFactory()->createNew(
            $gateway,
            $this->createShipment('customer@example.com', '0000000000', 'FR'),
        );

        $this->assertNotNull($detail);
        $this->assertCount(1, $detail['emailNotificationRecipients']);
        $this->assertSame('EMAIL', $detail['emailNotificationRecipients'][0]['notificationType']);
    }

    public function testReturnsNullWhenOnlySmsIsEnabledAndPhoneNumberIsUnusable(): void
    {
        $gateway = $this->createGateway([
            'notify_recipient' => false,
            'notify_recipient_sms' => true,
        ]);

        $detail = $this->createFactory()->createNew(
            $gateway,
            $this->createShipment('customer@example.com', null, 'FR'),
        );

        $this->assertNull($detail);
    }

    public function testFallsBackToDefaultEventTypesAndHtmlFormat(): void
    {
        $gateway = $this->createGateway([
            'notify_recipient' => '1',
            'notification_event_types' => [],
            'notification_format_type' => 'INVALID',
        ]);

        $detail = $this->createFactory()->createNew($gateway, $this->createShipment('customer@example.com'));

        $this->assertNotNull($detail);

        $recipient = $detail['emailNotificationRecipients'][0];

        $this->assertSame(EmailNotificationDetailFactory::DEFAULT_EVENT_TYPES, $recipient['notificationEventType']);
        $this->assertSame('HTML', $recipient['notificationFormatType']);
        $this->assertArrayNotHasKey('locale', $recipient);
        $this->assertArrayNotHasKey('personalMessage', $detail);
    }

    private function createFactory(): EmailNotificationDetailFactory
    {
        return new EmailNotificationDetailFactory(new PhoneNumberNormalizer());
    }

    /**
     * @param array<string, mixed> $config
     */
    private function createGateway(array $config): ShippingGatewayInterface
    {
        $gateway = $this->createMock(ShippingGatewayInterface::class);
        $gateway->method('getConfig')->willReturn($config);

        return $gateway;
    }

    private function createShipment(
        ?string $customerEmail,
        ?string $phoneNumber = '+33612345678',
        ?string $countryCode = 'FR',
    ): ShipmentInterface {
        $customer = $this->createMock(CustomerInterface::class);
        $customer->method('getEmail')->willReturn($customerEmail);

        $address = $this->createMock(AddressInterface::class);
        $address->method('getFirstName')->willReturn('Jane');
        $address->method('getLastName')->willReturn('Doe');
        $address->method('getPhoneNumber')->willReturn($phoneNumber);
        $address->method('getCountryCode')->willReturn($countryCode);

        $order = $this->createMock(OrderInterface::class);
        $order->method('getCustomer')->willReturn($customer);
        $order->method('getShippingAddress')->willReturn($address);

        $shipment = $this->createMock(ShipmentInterface::class);
        $shipment->method('getOrder')->willReturn($order);

        return $shipment;
    }
}
