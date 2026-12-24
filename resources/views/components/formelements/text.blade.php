<flux:field class="max-w-2xl py-3">
    @include('BlueAdminFormelements::_label')
    <flux:input
        :type="$type"
        :name="$name"
        :id="$id"
        :placeholder="$placeholder"
        :value="old($name, $value)"
        :required="(bool) $required"
        :disabled="(bool) $disabled"
    />
    @include('BlueAdminFormelements::_errorandcomment')
</flux:field>
