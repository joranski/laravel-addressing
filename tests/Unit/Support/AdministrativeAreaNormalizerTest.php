<?php

declare(strict_types=1);

use Joranski\Addressing\Support\AdministrativeAreaNormalizer;

test('state input is normalized to the subdivision code', function (string $input, string $country, string $expected): void {
    expect(AdministrativeAreaNormalizer::normalize(input: $input, countryCode: $country))->toBe($expected);
})->with([
    'code' => ['AZ', 'US', 'AZ'],
    'lowercase code with spaces' => [' az ', 'US', 'AZ'],
    'upper-case full name' => ['ARIZONA', 'US', 'AZ'],
    'title-case full name' => ['Arizona', 'US', 'AZ'],
    'abbreviation with period' => ['Ariz.', 'US', 'AZ'],
    'two-word name' => ['North Carolina', 'US', 'NC'],
    'abbreviated two-word name' => ['N. Carolina', 'US', 'NC'],
    'district of columbia' => ['Washington DC', 'US', 'DC'],
    'territory' => ['Puerto Rico', 'US', 'PR'],
    'canadian province' => ['Ontario', 'CA', 'ON'],
    'lower-case country code' => ['Arizona', 'us', 'AZ'],
]);

test('unknown input is returned upper-cased so validation can reject it', function (): void {
    expect(AdministrativeAreaNormalizer::normalize(input: 'Narnia', countryCode: 'US'))->toBe('NARNIA')
        ->and(AdministrativeAreaNormalizer::normalize(input: '  ', countryCode: 'US'))->toBe('')
        ->and(AdministrativeAreaNormalizer::normalize(input: null, countryCode: 'US'))->toBe('');
});

test('countries without registered subdivisions pass input through upper-cased', function (): void {
    expect(AdministrativeAreaNormalizer::normalize(input: 'Bavaria', countryCode: 'DE'))->toBe('BAVARIA');
});

test('known codes are recognised case-insensitively', function (): void {
    expect(AdministrativeAreaNormalizer::isKnownCode(code: 'az', countryCode: 'US'))->toBeTrue()
        ->and(AdministrativeAreaNormalizer::isKnownCode(code: 'ARIZONA', countryCode: 'US'))->toBeFalse()
        ->and(AdministrativeAreaNormalizer::isKnownCode(code: '', countryCode: 'US'))->toBeFalse();
});

test('knownCode maps a name to its code and rejects anything else', function (): void {
    expect(AdministrativeAreaNormalizer::knownCode(input: 'ARKANSAS', countryCode: 'US'))->toBe('AR')
        ->and(AdministrativeAreaNormalizer::knownCode(input: 'nc', countryCode: 'US'))->toBe('NC')
        ->and(AdministrativeAreaNormalizer::knownCode(input: 'Narnia', countryCode: 'US'))->toBeNull()
        ->and(AdministrativeAreaNormalizer::knownCode(input: 'Bavaria', countryCode: 'DE'))->toBeNull()
        ->and(AdministrativeAreaNormalizer::knownCode(input: null, countryCode: 'US'))->toBeNull();
});
