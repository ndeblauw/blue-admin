@component('BlueAdminFormelements::_field', ['bordered' => false])
    @include('BlueAdminFormelements::_label')
    <flux:radio.group :name="$name" :id="$id" :disabled="(bool) $disabled" class="{{ $inline ? 'flex flex-wrap items-start gap-x-6' : '' }}">
        @foreach($optionsWithCurrent() as $optionValue => $optionLabel)
            <flux:field variant="inline">
                <flux:radio :id="$name.'-'.$optionValue" :value="$optionValue" :checked="$isSelected($optionValue)" />
                <flux:label>{{ $optionLabel }}</flux:label>
            </flux:field>
        @endforeach
    </flux:radio.group>
    @include('BlueAdminFormelements::_errorandcomment')
@endcomponent
