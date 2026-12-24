@php
    $attributesOfPicker = new \Illuminate\View\ComponentAttributeBag([
        'id' => $id,
        'name' => $disabled ? null : $name,
        'value' => $selectedValue(),
        'disabled' => (bool) $disabled,
        'clearable' => true,
    ]);
@endphp
@component('BlueAdminFormelements::_field')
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
@endcomponent
