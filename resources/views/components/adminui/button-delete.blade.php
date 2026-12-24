@php($modal = 'delete-'.md5($action))
{{-- The key stops Livewire from reusing the dialog of another record when it reorders a list. --}}
<div wire:key="{{ $modal }}">
    <flux:modal.trigger :name="$modal">
        <flux:button icon="trash" size="sm">{{ $buttonText }}</flux:button>
    </flux:modal.trigger>

    <flux:modal :name="$modal" class="max-w-sm">
        <form method="POST" action="{{ $action }}" x-data="{ submitting: false }" x-on:submit="submitting = true">
            @csrf
            @method('DELETE')

            <flux:heading size="lg">{{ __('Are you sure?') }}</flux:heading>

            <div class="mt-6 flex justify-end gap-2">
                <flux:modal.close>
                    <flux:button variant="ghost">{{ __('No') }}</flux:button>
                </flux:modal.close>
                <flux:button type="submit" variant="danger" x-bind:disabled="submitting">{{ __('Yes') }}</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
