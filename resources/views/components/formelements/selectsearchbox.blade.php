{{-- The clear button of Flux needs an Alpine scope around it. --}}
<flux:field x-data class="max-w-2xl py-3">
    @include('BlueAdminFormelements::_label')
    <flux:select
        variant="listbox"
        searchable
        :name="$disabled ? null : $name"
        :id="$id"
        :placeholder="__('Select an option')"
        :clearable="$allowNullOption"
        :disabled="(bool) $disabled"
    >
        @foreach($optionsWithCurrent() as $optionValue => $optionLabel)
            <flux:select.option :value="$optionValue" :selected="$isSelected($optionValue)">{{ $optionLabel }}</flux:select.option>
        @endforeach
    </flux:select>
    @include('BlueAdminFormelements::_errorandcomment')
</flux:field>
