{{-- Combobox root — behaviour in resources/js/ui/combobox.js. Compose with input / content / item / empty. Dispatches `change` with { value }. --}}
@props(['defaultValue' => null, 'name' => null])
<div data-slot="combobox" data-ui-root x-data="uiCombobox({{ \Illuminate\Support\Js::from(['value' => $defaultValue]) }})" {{ $attributes->merge(['class' => 'contents']) }}>
    @if ($name)
        <input type="hidden" name="{{ $name }}" x-bind:value="value ?? ''" />
    @endif
    {{ $slot }}
</div>
