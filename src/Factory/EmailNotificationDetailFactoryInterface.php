<?php

declare(strict_types=1);

namespace Waaz\SyliusFedexPlugin\Factory;

use BitBag\SyliusShippingExportPlugin\Entity\ShippingGatewayInterface;
use Sylius\Component\Core\Model\ShipmentInterface;

interface EmailNotificationDetailFactoryInterface
{
    /**
     * Builds the FedEx `emailNotificationDetail` node for the given shipment, or returns null
     * when recipient notifications are disabled or the customer has no usable email address.
     *
     * @return array<string, mixed>|null
     */
    public function createNew(
        ShippingGatewayInterface $shippingGateway,
        ShipmentInterface $shipment,
    ): ?array;
}
