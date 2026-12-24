@component('BlueAdminFormelements::_field', ['bordered' => false])
    @include('BlueAdminFormelements::_label')
    @include('BlueAdminFormelements::_fallback', ['element' => 'ui-checkbox-group', 'name' => "{$name}[]", 'values' => $selectedValues(), 'loaded' => null])
    <flux:checkbox.group :name="$name" :id="$id" :disabled="(bool) $disabled" class="{{ $inline ? 'flex flex-wrap items-start gap-x-6' : '' }}">
        @foreach($optionsWithCurrent() as $optionValue => $optionLabel)
            <flux:field variant="inline">
                <flux:checkbox :id="$name.'-'.$optionValue" :value="$optionValue" :checked="$isSelected($optionValue)" />
                <flux:label>{{ $optionLabel }}</flux:label>
            </flux:field>
        @endforeach
    </flux:checkbox.group>
    @include('BlueAdminFormelements::_errorandcomment')
@endcomponent
