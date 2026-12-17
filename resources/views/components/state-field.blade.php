{{--
    State / province field for one address.

    <x-addressing::state-field model="addressForm.administrative_area" :country="$form->country_code" :value="$form->administrative_area" />

    A country with a subdivision list (US, CA, AU, MX, …) gets a native select
    whose option values are the codes carriers and validators expect ("AZ").
    Native on purpose: browser autofill (address-level1) and type-ahead work,
    and a value that is not an option never throws. Other countries get a
    text input. A stored value that is not a known code ("Ariz", an old
    import) stays selectable, so opening and saving the form never wipes it;
    normalise it with AdministrativeAreaNormalizer when loading the form.
--}}
@props([
    'model',
    'country' => 'US',
    'value' => null,
    'label' => null,
    'required' => false,
    'size' => null,
])

@php
    use Joranski\Addressing\Support\AdministrativeAreaNormalizer;
    use Joranski\Addressing\Support\SubdivisionSelectOptions;

    $country = strtoupper(trim((string) $country)) ?: 'US';
    $options = SubdivisionSelectOptions::shouldUseSubdivisionSelect($country)
        ? SubdivisionSelectOptions::optionsForCountry($country)
        : [];
    $current = trim((string) $value);

    if ($options !== [] && $current !== '' && ! array_key_exists($current, $options)
        && AdministrativeAreaNormalizer::knownCode(input: $current, countryCode: $country) === null) {
        $options = [$current => $current] + $options;
    }

    $label ??= $country === 'US' ? __('State') : __('State / region');
@endphp

@if ($options !== [])
    <flux:select
        wire:model="{{ $model }}"
        :label="$label"
        :required="$required"
        :size="$size"
        autocomplete="address-level1"
        :placeholder="__('Select…')"
        data-addressing-state-select
        {{ $attributes }}
    >
        @foreach ($options as $code => $optionLabel)
            <flux:select.option value="{{ $code }}" wire:key="state-{{ $country }}-{{ $code }}">{{ $optionLabel }}</flux:select.option>
        @endforeach
    </flux:select>
@else
    <flux:input
        wire:model="{{ $model }}"
        :label="$label"
        :required="$required"
        :size="$size"
        autocomplete="address-level1"
        :placeholder="__('State / province / region')"
        {{ $attributes }}
    />
@endif
