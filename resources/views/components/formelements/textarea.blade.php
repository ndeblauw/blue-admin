@component('BlueAdminFormelements::_field', ['wide' => $rte])
    @include('BlueAdminFormelements::_label')
    @if($rte)
        @include('BlueAdminFormelements::_richtext', ['value' => $editorValue(), 'isMarkdown' => $storesMarkdown()])
    @else
        <flux:textarea
            :name="$name"
            :id="$id"
            :rows="$rows"
            :placeholder="$placeholder"
            :required="(bool) $required"
            :disabled="(bool) $disabled"
        >{{ old($name, $value) }}</flux:textarea>
    @endif
    @include('BlueAdminFormelements::_errorandcomment')
@endcomponent
