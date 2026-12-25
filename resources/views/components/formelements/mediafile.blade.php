@component('BlueAdminFormelements::_field')
    @include('BlueAdminFormelements::_label')
    <div
        id="{{ $id }}"
        wire:ignore
        data-ba-upload="{{ $multiple ? "{$name}[]" : $name }}"
        data-max-files="{{ $maxFiles }}"
        data-max-bytes="{{ $maximumBytes() }}"
        data-accept="{{ $accept }}"
    >
        @php($files = $files())
        @php($isFull = $maxFiles !== null && count($files) >= $maxFiles)
        <div data-ba-files role="list" class="space-y-2 not-empty:mb-2">@foreach($files as $file)@include('BlueAdminFormelements::_mediafileitem', ['file' => $file])@endforeach</div>

        @unless($disabled)
            <div data-ba-dropzone @if($isFull) hidden @endif>
                <flux:file-upload :multiple="$multiple" :accept="$accept ?: null">
                    <flux:file-upload.dropzone inline class="cursor-pointer" :heading="__('Drop a file here or click to browse')" :text="$hint()" role="button" :aria-label="html_entity_decode(strip_tags($label)).': '.__('Drop a file here or click to browse')" />
                </flux:file-upload>
            </div>
            <div data-ba-full @unless($isFull) hidden @endunless>
                <flux:text size="sm" class="flex items-center gap-1.5">
                    <flux:icon.information-circle variant="micro" class="shrink-0" />
                    {{ $multiple ? __('To add another file, remove one first.') : __('To replace this file, remove it first.') }}
                </flux:text>
            </div>
            <div role="status" class="sr-only"></div>
            <template>@include('BlueAdminFormelements::_mediafileitem', ['file' => null])</template>
        @endunless
    </div>
    @if($hasExpiredFiles())
        <flux:text size="sm" color="red" role="alert">{{ __('An uploaded file is no longer available. Add it again.') }}</flux:text>
    @endif
    @include('BlueAdminFormelements::_errorandcomment')
@endcomponent
@unless($disabled)
    @include('BlueAdminFormelements::_mediafilescript')
@endunless
