@component('BlueAdminFormelements::_field')
    @include('BlueAdminFormelements::_label')
    @include('BlueAdminFormelements::_fallback', ['element' => 'ui-pillbox', 'name' => "{$name}[]", 'values' => $selectedValues(), 'loaded' => null])
    <flux:pillbox :name="$name" :id="$id" :placeholder="__('Select...')" :disabled="(bool) $disabled" multiple searchable>
        @foreach($optionsWithCurrent() as $optionValue => $optionLabel)
            <flux:pillbox.option :value="$optionValue" :selected="$isSelected($optionValue)">{{ $optionLabel }}</flux:pillbox.option>
        @endforeach
    </flux:pillbox>
    @include('BlueAdminFormelements::_errorandcomment')
@endcomponent
