{{-- The key stops Livewire from keeping a question open for another record when it reorders a list. --}}
<div wire:key="delete-{{ md5($action) }}" x-data="{ confirming: false, submitting: false }" x-on:keydown.escape="confirming = false">
    <flux:tooltip :content="$buttonText" x-show="! confirming">
        <flux:button
            variant="ghost"
            icon="trash"
            size="sm"
            class="cursor-pointer"
            :aria-label="$buttonText"
            x-ref="delete"
            x-on:click="confirming = true; $nextTick(() => $refs.no.focus({ preventScroll: true }))"
        />
    </flux:tooltip>

    <form
        method="POST"
        action="{{ $action }}"
        class="grid"
        x-show="confirming"
        x-cloak
        x-transition:enter="min-w-8 transition-all ease-out duration-500 *:overflow-hidden"
        x-transition:enter-start="grid-cols-[0fr] opacity-0"
        x-transition:enter-end="grid-cols-[1fr] opacity-100"
        x-on:submit="submitting = true"
    >
        @csrf
        @method('DELETE')

        <div class="flex items-center gap-2 whitespace-nowrap *:shrink-0">
            <span class="me-1 text-sm text-zinc-500 dark:text-zinc-400">{{ __('Are you sure?') }}</span>
            <flux:button type="submit" variant="danger" icon="trash" size="sm" x-bind:disabled="submitting">{{ __('Yes') }}</flux:button>
            <flux:button size="sm" x-ref="no" x-bind:disabled="submitting" x-on:click="confirming = false; $nextTick(() => $refs.delete.focus())">{{ __('No') }}</flux:button>
        </div>
    </form>
</div>
