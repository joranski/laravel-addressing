{{--
    Canonical address fields (Flux) bound to a Livewire property prefix.

    <x-addressing::fields wire-model-prefix="addressForm" :country="$form->country_code" :state="$form->administrative_area" />

    Binds label, recipient, organization, address_line1, address_line2, locality,
    administrative_area, postal_code, country_code, delivery_instructions and
    validate_address. Pair with Joranski\Addressing\Verification\AddressFormDataVerifier
    on save.

    Pass the form's current `country` and `state`: the country is a select
    (wire:model.live) and the state a select of that country's subdivisions
    ({@see x-addressing::state-field}), falling back to text where there is no
    list. Without `country` the state list is the United States'.
--}}
@props([
    'wireModelPrefix' => null,
    'country' => null,
    'state' => null,
    'autocomplete' => true,
    'coordinates' => false,
    'showLabel' => true,
    'showVerifyToggle' => true,
])

@php
    $prefix = filled($wireModelPrefix) ? rtrim((string) $wireModelPrefix, '.').'.' : '';
    $autocomplete = $autocomplete && \Joranski\Addressing\Support\GoogleMapsBrowserKey::resolve() !== null;
    $populate = \Joranski\Addressing\Support\AddressFieldNames::canonical()->googlePlacesPopulateMap();
    $country = strtoupper(trim((string) $country)) ?: 'US';
    $countries = once(fn (): array => rescue(fn (): array => \Joranski\Addressing\Support\CountrySelectOptions::allPlain(), [], report: false));

    if ($countries !== [] && ! array_key_exists($country, $countries)) {
        $countries = [$country => $country] + $countries;
    }

    if (! $coordinates) {
        unset($populate['latitude'], $populate['longitude'], $populate['location']);
    }
@endphp

<div {{ $attributes->class('space-y-6') }}>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        @if ($autocomplete)
            <div class="sm:col-span-2">
                <x-addressing::google-places-autocomplete :wire-model-prefix="$wireModelPrefix" :populate="$populate" />
            </div>
        @endif

        @if ($showLabel)
            <flux:input wire:model="{{ $prefix }}label" :label="__('Label')" :placeholder="__('e.g. Warehouse')" />
        @endif
        <flux:input wire:model="{{ $prefix }}recipient" :label="__('Recipient')" autocomplete="name" />
        <div class="sm:col-span-2"><flux:input wire:model="{{ $prefix }}organization" :label="__('Organization')" autocomplete="organization" /></div>
        <div class="sm:col-span-2"><flux:input wire:model="{{ $prefix }}address_line1" :label="__('Address line 1')" autocomplete="address-line1" required /></div>
        <div class="sm:col-span-2"><flux:input wire:model="{{ $prefix }}address_line2" :label="__('Address line 2')" autocomplete="address-line2" /></div>
        <flux:input wire:model="{{ $prefix }}locality" :label="__('City')" autocomplete="address-level2" />
        <x-addressing::state-field :model="$prefix.'administrative_area'" :country="$country" :value="$state" />
        <flux:input wire:model="{{ $prefix }}postal_code" :label="__('Postal code')" autocomplete="postal-code" />
        @if ($countries !== [])
            <flux:select wire:model.live="{{ $prefix }}country_code" :label="__('Country')" autocomplete="country" required data-addressing-country-select>
                @foreach ($countries as $iso2 => $countryLabel)
                    <flux:select.option value="{{ $iso2 }}" wire:key="country-{{ $iso2 }}">{{ $countryLabel }}</flux:select.option>
                @endforeach
            </flux:select>
        @else
            <flux:input wire:model.live.blur="{{ $prefix }}country_code" :label="__('Country code')" maxlength="2" required />
        @endif
        <div class="sm:col-span-2"><flux:textarea wire:model="{{ $prefix }}delivery_instructions" :label="__('Delivery instructions')" rows="2" /></div>
    </div>

    @if ($showVerifyToggle)
        <flux:switch wire:model="{{ $prefix }}validate_address" :label="__('Verify address')" :description="__('Checks deliverability before saving.')" />
    @endif
</div>
