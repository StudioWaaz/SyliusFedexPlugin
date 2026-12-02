<?php

declare(strict_types=1);

namespace Waaz\SyliusFedexPlugin\PhoneNumber;

use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumberUtil;

final class PhoneNumberNormalizer implements PhoneNumberNormalizerInterface
{
    /**
     * FedEx accepts 10 to 15 digits for a contact phone number.
     */
    private const MIN_DIGITS = 10;

    private const MAX_DIGITS = 15;

    /**
     * FedEx requires exactly 10 digits for US and CA numbers (no country prefix).
     */
    private const NATIONAL_ONLY_REGIONS = ['US', 'CA'];

    private PhoneNumberUtil $phoneNumberUtil;

    public function __construct(?PhoneNumberUtil $phoneNumberUtil = null)
    {
        $this->phoneNumberUtil = $phoneNumberUtil ?? PhoneNumberUtil::getInstance();
    }

    public function normalize(?string $number, ?string $regionCode = null): ?array
    {
        $rawNumber = trim((string) $number);
        if ('' === $rawNumber) {
            return null;
        }

        $region = null === $regionCode ? '' : strtoupper(trim($regionCode));
        $parseRegion = '' === $region ? PhoneNumberUtil::UNKNOWN_REGION : $region;

        try {
            $phoneNumber = $this->phoneNumberUtil->parse($rawNumber, $parseRegion);
        } catch (NumberParseException) {
            return null;
        }

        if (!$this->phoneNumberUtil->isValidNumber($phoneNumber)) {
            return null;
        }

        $countryCode = (string) $phoneNumber->getCountryCode();
        $nationalNumber = (string) $phoneNumber->getNationalNumber();

        if ('' === $countryCode || '' === $nationalNumber) {
            return null;
        }

        $detectedRegion = $this->phoneNumberUtil->getRegionCodeForNumber($phoneNumber);
        $normalizedNumber = \in_array($detectedRegion, self::NATIONAL_ONLY_REGIONS, true)
            ? $nationalNumber
            : $countryCode . $nationalNumber;

        $length = \strlen($normalizedNumber);
        if ($length < self::MIN_DIGITS || $length > self::MAX_DIGITS) {
            return null;
        }

        return [
            'number' => $normalizedNumber,
            'countryCode' => $countryCode,
        ];
    }
}
