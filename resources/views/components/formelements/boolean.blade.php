@php($isOn = (bool) $selectedValue())
@component('BlueAdminFormelements::_field', ['bordered' => false])
    @include('BlueAdminFormelements::_label')
    @if($disabled)
        <input type="hidden" name="{{ $name }}" value="{{ $isOn ? 1 : 0 }}">
    @else
        @include('BlueAdminFormelements::_fallback', ['element' => 'ui-checkbox', 'values' => $isOn ? '1' : '0', 'loaded' => '0'])
    @endif
    <flux:field variant="inline">
        <flux:checkbox :id="$id" :name="$disabled ? null : $name" value="1" :checked="$isOn" :disabled="(bool) $disabled" />
        <flux:label>{{ $legend === '' ? __('Yes') : $legend }}</flux:label>
    </flux:field>
    @include('BlueAdminFormelements::_errorandcomment')
@endcomponent
