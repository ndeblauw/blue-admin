{{-- A row of the upload field. Without a file it is the example that the script copies for a new upload. --}}
@php($file ??= ['value' => '', 'name' => '', 'size' => '', 'image' => 'data:,'])
<div data-ba-file role="listitem">
    <flux:file-item :image="$file['image']">
        <x-slot name="heading"><span data-ba-file-name title="{{ $file['name'] }}">{{ $file['name'] }}</span></x-slot>
        <x-slot name="text"><span data-ba-file-text>{{ $file['size'] }}</span></x-slot>
        <x-slot name="actions">
            @unless($disabled)
                @if($multiple)
                    <flux:button data-ba-file-up variant="subtle" size="sm" square class="cursor-pointer [[data-ba-file]:first-child_&]:hidden" :aria-label="__('Move up').' '.$file['name']" :data-label="__('Move up')">
                        <flux:icon.chevron-up variant="micro" />
                    </flux:button>
                    <flux:button data-ba-file-down variant="subtle" size="sm" square class="cursor-pointer [[data-ba-file]:last-child_&]:hidden" :aria-label="__('Move down').' '.$file['name']" :data-label="__('Move down')">
                        <flux:icon.chevron-down variant="micro" />
                    </flux:button>
                @endif
                <flux:button data-ba-file-remove variant="subtle" size="sm" square class="cursor-pointer" :aria-label="__('Remove').' '.$file['name']" :data-label="__('Remove')">
                    <flux:icon.x-mark variant="micro" />
                </flux:button>
            @endunless
        </x-slot>
    </flux:file-item>
    @if($file['value'] !== '')
        <input type="hidden" name="{{ $multiple ? "{$name}[]" : $name }}" value="{{ $file['value'] }}">
    @endif
</div>
