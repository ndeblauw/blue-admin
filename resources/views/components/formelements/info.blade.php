@component('BlueAdminFormelements::_field', ['bordered' => false])
    @include('BlueAdminFormelements::_label')
    <div class="text-sm text-zinc-700">{!! $value !!}</div>
    @include('BlueAdminFormelements::_errorandcomment')
@endcomponent
