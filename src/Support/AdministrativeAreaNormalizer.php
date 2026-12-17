<?php

declare(strict_types=1);

namespace Joranski\Addressing\Support;

use CommerceGuys\Addressing\Subdivision\Subdivision;
use CommerceGuys\Addressing\Subdivision\SubdivisionRepository;
use Throwable;

/**
 * Turns whatever a customer typed for a state / province ("Arizona", "az",
 * "Ariz.", "N. Carolina") into the canonical subdivision code ("AZ", "NC")
 * the address validator and carriers expect. Unknown input is returned
 * trimmed and upper-cased so the validator can still reject it.
 */
final class AdministrativeAreaNormalizer
{
    /**
     * Common shorthand that is neither the ISO code nor the official name.
     *
     * @var array<string, array<string, string>>
     */
    private const ALIASES = [
        'US' => [
            'washington dc' => 'DC',
            'washington d c' => 'DC',
            'd c' => 'DC',
            'dist of columbia' => 'DC',
            'district of colombia' => 'DC',
            'n carolina' => 'NC',
            's carolina' => 'SC',
            'n dakota' => 'ND',
            's dakota' => 'SD',
            'w virginia' => 'WV',
            'ariz' => 'AZ',
            'calif' => 'CA',
            'cal' => 'CA',
            'colo' => 'CO',
            'conn' => 'CT',
            'fla' => 'FL',
            'ill' => 'IL',
            'ind' => 'IN',
            'kans' => 'KS',
            'mass' => 'MA',
            'mich' => 'MI',
            'minn' => 'MN',
            'miss' => 'MS',
            'mont' => 'MT',
            'nebr' => 'NE',
            'nev' => 'NV',
            'okla' => 'OK',
            'oreg' => 'OR',
            'penn' => 'PA',
            'penna' => 'PA',
            'tenn' => 'TN',
            'tex' => 'TX',
            'wash' => 'WA',
            'wis' => 'WI',
            'wisc' => 'WI',
            'wyo' => 'WY',
            'puerto rico' => 'PR',
        ],
    ];

    public static function normalize(?string $input, ?string $countryCode): string
    {
        $raw = trim((string) $input);

        if ($raw === '') {
            return '';
        }

        $country = strtoupper(trim((string) $countryCode));
        $subdivisions = self::subdivisionsFor($country);

        if ($subdivisions === []) {
            return strtoupper($raw);
        }

        $needle = self::fold($raw);

        foreach ($subdivisions as $code => $subdivision) {
            $code = (string) $code;

            if (self::fold($code) === $needle) {
                return $code;
            }
        }

        foreach ($subdivisions as $code => $subdivision) {
            if (! $subdivision instanceof Subdivision) {
                continue;
            }

            foreach ([$subdivision->getName(), $subdivision->getLocalName()] as $name) {
                if ($name !== null && $name !== '' && self::fold($name) === $needle) {
                    return (string) $code;
                }
            }
        }

        $alias = self::ALIASES[$country][$needle] ?? null;

        if ($alias !== null && array_key_exists($alias, $subdivisions)) {
            return $alias;
        }

        return strtoupper($raw);
    }

    /**
     * The subdivision code the input names ("Arizona" → "AZ"), or null when
     * the country has no subdivision list or the input is not one of them.
     */
    public static function knownCode(?string $input, ?string $countryCode): ?string
    {
        $code = self::normalize(input: $input, countryCode: $countryCode);

        return self::isKnownCode(code: $code, countryCode: $countryCode) ? $code : null;
    }

    /**
     * Whether the value is a known subdivision code for the country.
     */
    public static function isKnownCode(?string $code, ?string $countryCode): bool
    {
        $code = strtoupper(trim((string) $code));

        if ($code === '') {
            return false;
        }

        $subdivisions = self::subdivisionsFor(strtoupper(trim((string) $countryCode)));

        foreach (array_keys($subdivisions) as $known) {
            if (strcasecmp((string) $known, $code) === 0) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<string, Subdivision>
     */
    private static function subdivisionsFor(string $country): array
    {
        if ($country === '') {
            return [];
        }

        try {
            return (new SubdivisionRepository)->getAll([$country]);
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * Case-, punctuation- and whitespace-insensitive comparison key.
     */
    private static function fold(string $value): string
    {
        $value = mb_strtolower(trim($value));
        $value = preg_replace('/[.\-_,]+/u', ' ', $value) ?? $value;
        $value = preg_replace('/\s+/u', ' ', $value) ?? $value;

        return trim($value);
    }
}
