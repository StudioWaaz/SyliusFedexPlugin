<?php

declare(strict_types=1);

namespace Waaz\SyliusFedexPlugin\Factory;

use BitBag\SyliusShippingExportPlugin\Entity\ShippingGatewayInterface;
use Sylius\Component\Core\Model\ShipmentInterface;
use Waaz\SyliusFedexPlugin\PhoneNumber\PhoneNumberNormalizerInterface;

final class EmailNotificationDetailFactory implements EmailNotificationDetailFactoryInterface
{
    public const DEFAULT_EVENT_TYPES = ['ON_DELIVERY'];

    public const ALLOWED_EVENT_TYPES = [
        'ON_SHIPMENT',
        'ON_TENDER',
        'ON_DELIVERY',
        'ON_EXCEPTION',
        'ON_ESTIMATED_DELIVERY',
        'ON_PICKUP',
    ];

    private const MAX_PERSONAL_MESSAGE_LENGTH = 500;

    public function __construct(
        private PhoneNumberNormalizerInterface $phoneNumberNormalizer,
    ) {
    }

    public function createNew(
        ShippingGatewayInterface $shippingGateway,
        ShipmentInterface $shipment,
    ): ?array {
        $config = $shippingGateway->getConfig();

        $notifyByEmail = $this->isEnabled($config['notify_recipient'] ?? false);
        $notifyBySms = $this->isEnabled($config['notify_recipient_sms'] ?? false);

        if (!$notifyByEmail && !$notifyBySms) {
            return null;
        }

        $order = $shipment->getOrder();
        if (null === $order) {
            return null;
        }

        $emailAddress = trim($order->getCustomer()?->getEmail() ?? '');

        // FedEx expects an email address on every notification recipient, even for SMS.
        if ('' === $emailAddress || false === filter_var($emailAddress, \FILTER_VALIDATE_EMAIL)) {
            return null;
        }

        $eventTypes = $this->resolveEventTypes($config['notification_event_types'] ?? []);
        $name = $this->resolvePersonName($shipment);

        $recipients = [];

        if ($notifyByEmail) {
            $recipients[] = array_filter([
                'name' => $name,
                'emailNotificationRecipientType' => 'RECIPIENT',
                'emailAddress' => $emailAddress,
                'notificationFormatType' => $this->resolveFormatType($config['notification_format_type'] ?? null),
                'notificationType' => 'EMAIL',
                'locale' => $this->resolveLocale($config['notification_locale'] ?? null),
                'notificationEventType' => $eventTypes,
            ], static fn (mixed $value): bool => null !== $value);
        }

        if ($notifyBySms) {
            $smsRecipient = $this->createSmsRecipient($shipment, $emailAddress, $name, $eventTypes);
            if (null !== $smsRecipient) {
                $recipients[] = $smsRecipient;
            }
        }

        if ([] === $recipients) {
            return null;
        }

        $detail = [
            'aggregationType' => 'PER_SHIPMENT',
            'emailNotificationRecipients' => $recipients,
        ];

        $personalMessage = $this->resolvePersonalMessage($config['notification_personal_message'] ?? null);
        if (null !== $personalMessage) {
            $detail['personalMessage'] = $personalMessage;
        }

        return $detail;
    }

    /**
     * @param list<string> $eventTypes
     *
     * @return array<string, mixed>|null
     */
    private function createSmsRecipient(
        ShipmentInterface $shipment,
        string $emailAddress,
        ?string $name,
        array $eventTypes,
    ): ?array {
        $shippingAddress = $shipment->getOrder()?->getShippingAddress();
        if (null === $shippingAddress) {
            return null;
        }

        $phoneNumber = $this->phoneNumberNormalizer->normalize(
            $shippingAddress->getPhoneNumber(),
            $shippingAddress->getCountryCode(),
        );

        if (null === $phoneNumber) {
            return null;
        }

        return array_filter([
            'name' => $name,
            'emailNotificationRecipientType' => 'RECIPIENT',
            'emailAddress' => $emailAddress,
            'notificationType' => 'SMS_TEXT_MESSAGE',
            'notificationEventType' => $eventTypes,
            'smsDetail' => [
                'phoneNumber' => $phoneNumber['number'],
                'phoneNumberCountryCode' => $phoneNumber['countryCode'],
            ],
        ], static fn (mixed $value): bool => null !== $value);
    }

    private function isEnabled(mixed $value): bool
    {
        if (\is_bool($value)) {
            return $value;
        }

        return \in_array($value, [1, '1', 'true', 'on'], true);
    }

    /**
     * @return list<string>
     */
    private function resolveEventTypes(mixed $value): array
    {
        if (!\is_array($value)) {
            return self::DEFAULT_EVENT_TYPES;
        }

        $eventTypes = [];
        foreach ($value as $eventType) {
            if (\is_string($eventType) && \in_array($eventType, self::ALLOWED_EVENT_TYPES, true)) {
                $eventTypes[] = $eventType;
            }
        }

        return [] === $eventTypes ? self::DEFAULT_EVENT_TYPES : array_values(array_unique($eventTypes));
    }

    private function resolveFormatType(mixed $value): string
    {
        return \in_array($value, ['HTML', 'TEXT'], true) ? $value : 'HTML';
    }

    private function resolveLocale(mixed $value): ?string
    {
        if (!\is_string($value)) {
            return null;
        }

        $locale = trim($value);

        return '' === $locale ? null : $locale;
    }

    private function resolvePersonalMessage(mixed $value): ?string
    {
        if (!\is_string($value)) {
            return null;
        }

        $message = trim($value);

        return '' === $message ? null : mb_substr($message, 0, self::MAX_PERSONAL_MESSAGE_LENGTH);
    }

    private function resolvePersonName(ShipmentInterface $shipment): ?string
    {
        $shippingAddress = $shipment->getOrder()?->getShippingAddress();
        if (null === $shippingAddress) {
            return null;
        }

        $personName = trim(sprintf(
            '%s %s',
            (string) $shippingAddress->getFirstName(),
            (string) $shippingAddress->getLastName(),
        ));

        return '' === $personName ? null : $personName;
    }
}
