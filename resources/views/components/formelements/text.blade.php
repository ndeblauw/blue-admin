@component('BlueAdminFormelements::_field')
    @include('BlueAdminFormelements::_label')
    <flux:input
        :type="$type"
        :name="$name"
        :id="$id"
        :placeholder="$placeholder"
        :value="$selectedValue()"
        :required="(bool) $required"
        :disabled="(bool) $disabled"
    />
    @include('BlueAdminFormelements::_errorandcomment')
@endcomponent
