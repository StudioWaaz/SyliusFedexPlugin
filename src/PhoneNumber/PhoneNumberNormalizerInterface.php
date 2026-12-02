<?php

declare(strict_types=1);

namespace Waaz\SyliusFedexPlugin\PhoneNumber;

interface PhoneNumberNormalizerInterface
{
    /**
     * Normalizes a phone number to the digits-only format expected by the FedEx API.
     *
     * Returns null when the number cannot be parsed or is not valid, so callers can
     * omit the field instead of sending a made-up value.
     *
     * @return array{number: string, countryCode: string}|null `number` is what FedEx expects in
     *                                                         `contact.phoneNumber` / `smsDetail.phoneNumber`,
     *                                                         `countryCode` is the international dialing code
     */
    public function normalize(?string $number, ?string $regionCode = null): ?array;
}
