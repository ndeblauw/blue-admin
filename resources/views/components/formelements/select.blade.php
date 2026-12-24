@component('BlueAdminFormelements::_field')
    @include('BlueAdminFormelements::_label')
    <flux:select :name="$name" :id="$id" :class="$size" :required="(bool) $required" :disabled="(bool) $disabled">
        @if($allowNullOption)
            <option value="" @selected($selectedValue() === null)>-</option>
        @elseif($selectedValue() === null && ! array_key_exists('', $optionsWithCurrent()))
            <option value="" hidden selected>---Select---</option>
        @endif
        @foreach($optionsWithCurrent() as $optionValue => $optionLabel)
            <option value="{{ $optionValue }}" @selected($isSelected($optionValue))>{{ $optionLabel }}</option>
        @endforeach
    </flux:select>
    @include('BlueAdminFormelements::_errorandcomment')
@endcomponent
