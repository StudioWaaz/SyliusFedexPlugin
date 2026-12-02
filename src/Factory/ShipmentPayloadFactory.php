<?php

declare(strict_types=1);

namespace Waaz\SyliusFedexPlugin\Factory;

use BitBag\SyliusShippingExportPlugin\Entity\ShippingGatewayInterface;
use Sylius\Component\Core\Model\ShipmentInterface;

final class ShipmentPayloadFactory implements ShipmentPayloadFactoryInterface
{
    public function __construct(
        private ShipperFactoryInterface $shipperFactory,
        private RecipientFactoryInterface $recipientFactory,
        private PackageLineItemsFactoryInterface $packageLineItemsFactory,
        private EmailNotificationDetailFactoryInterface $emailNotificationDetailFactory,
    ) {
    }

    public function createNew(
        ShippingGatewayInterface $shippingGateway,
        ShipmentInterface $shipment,
        string $weightUnit = 'KG',
    ): array {
        $config = $shippingGateway->getConfig();

        $accountNumber = (string) ($config['account_number'] ?? '');
        $serviceType = (string) ($config['service_type'] ?? 'FEDEX_GROUND');
        $dropoffType = (string) ($config['dropoff_type'] ?? 'USE_SCHEDULED_PICKUP');
        $packagingType = (string) ($config['packaging_type'] ?? 'YOUR_PACKAGING');
        $labelImageType = (string) ($config['label_image_type'] ?? 'PDF');
        $labelStockType = (string) ($config['label_stock_type'] ?? 'PAPER_4X6');

        $pickupType = $this->resolvePickupType($dropoffType);

        $shipper = $this->shipperFactory->createNew($shippingGateway);
        $recipient = $this->recipientFactory->createNew($shipment);
        $packageLineItems = $this->packageLineItemsFactory->createNew($shipment, $weightUnit);
        $emailNotificationDetail = $this->emailNotificationDetailFactory->createNew($shippingGateway, $shipment);

        /** @var array<string, mixed> $requestedShipment */
        $requestedShipment = [
            'shipper' => $shipper,
            'recipients' => [$recipient],
            'shipDatestamp' => (new \DateTime())->format('Y-m-d'),
            'serviceType' => $serviceType,
            'packagingType' => $packagingType,
            'pickupType' => $pickupType,
            'shippingChargesPayment' => [
                'paymentType' => 'SENDER',
                'payor' => [
                    'responsibleParty' => [
                        'accountNumber' => [
                            'value' => $accountNumber,
                        ],
                    ],
                ],
            ],
            'labelSpecification' => [
                'labelFormatType' => 'COMMON2D',
                'imageType' => strtoupper($labelImageType),
                'labelStockType' => $labelStockType,
            ],
            'requestedPackageLineItems' => $packageLineItems,
        ];

        if (null !== $emailNotificationDetail) {
            $requestedShipment['emailNotificationDetail'] = $emailNotificationDetail;
        }

        return [
            'labelResponseOptions' => 'LABEL',
            'requestedShipment' => $requestedShipment,
            'accountNumber' => [
                'value' => $accountNumber,
            ],
        ];
    }

    private function resolvePickupType(string $dropoffType): string
    {
        return match (strtoupper($dropoffType)) {
            'USE_SCHEDULED_PICKUP', 'REGULAR_PICKUP' => 'USE_SCHEDULED_PICKUP',
            'DROPOFF_AT_FEDEX_LOCATION', 'DROP_BOX', 'BUSINESS_SERVICE_CENTER', 'STATION' => 'DROPOFF_AT_FEDEX_LOCATION',
            'CONTACT_FEDEX_TO_SCHEDULE', 'REQUEST_COURIER' => 'CONTACT_FEDEX_TO_SCHEDULE',
            default => 'USE_SCHEDULED_PICKUP',
        };
    }
}
