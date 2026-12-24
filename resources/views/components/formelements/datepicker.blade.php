@php
    $attributesOfPicker = new \Illuminate\View\ComponentAttributeBag([
        'id' => $id,
        'name' => $disabled ? null : $name,
        'value' => $selectedValue(),
        'disabled' => (bool) $disabled,
        'clearable' => true,
    ]);
@endphp
{{-- The clear button of Flux needs an Alpine scope around it. --}}
<flux:field x-data class="max-w-2xl py-3">
    @include('BlueAdminFormelements::_label')
    @unless($disabled)
        @include('BlueAdminFormelements::_fallback', ['element' => "ui-{$picker}", 'values' => $selectedValue() ?? '', 'loaded' => ''])
    @endunless
    @switch($picker)
        @case('date-picker')
            <flux:date-picker :attributes="$attributesOfPicker" />
            @break
        @case('time-picker')
            <flux:time-picker type="input" :attributes="$attributesOfPicker" />
            @break
        @default
            <flux:datetime-picker time="input" :attributes="$attributesOfPicker" />
    @endswitch
    @include('BlueAdminFormelements::_errorandcomment')
</flux:field>
