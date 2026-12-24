@php($headings = $h2h3 ? [2, 3] : [2, 3, 4])
@include('BlueAdminFormelements::_richtextscript')
@unless($disabled)
    @include('BlueAdminFormelements::_fallback', ['element' => 'ui-editor', 'values' => $value, 'loaded' => null])
@endunless
<flux:editor
    :name="$disabled ? null : $name"
    :id="$id"
    :value="$value"
    :placeholder="$placeholder"
    :disabled="(bool) $disabled"
    data-ba-editor="{{ $isMarkdown ? 'markdown' : 'html' }}"
    class="[&_:is(h4,h5,h6)]:mt-4 [&_:is(h4,h5,h6)]:font-semibold"
>
    <flux:editor.toolbar>
        <select data-ba-heading aria-label="{{ __('Styles') }}" class="h-7 rounded-sm bg-transparent px-1 text-sm font-medium text-zinc-600 hover:bg-zinc-200 dark:text-zinc-300 dark:hover:bg-white/10">
            <option value="0">{{ __('Text') }}</option>
            {{-- Other levels cannot be chosen, but a stored text can have them. --}}
            @foreach(range(1, 6) as $level)
                <option value="{{ $level }}" @if(! in_array($level, $headings, true)) hidden disabled @endif>{{ __('Heading :level', ['level' => $level]) }}</option>
            @endforeach
        </select>
        <flux:editor.separator />
        <flux:editor.bold />
        <flux:editor.italic />
        @unless($isMarkdown)
            <flux:editor.underline />
        @endunless
        <flux:editor.strike />
        <flux:editor.separator />
        <flux:editor.bullet />
        <flux:editor.ordered />
        <flux:editor.blockquote />
        <flux:editor.separator />
        <flux:editor.link />
        @if($isMarkdown)
            <flux:editor.button icon="photo" tooltip="{{ __('Add image') }}" data-ba-image />
            <input type="file" accept="image/jpeg,image/png,image/gif,image/webp" data-ba-image-file aria-label="{{ __('Add image') }}" hidden>
        @endif
        <flux:dropdown>
            <flux:editor.button icon="table-cells" tooltip="{{ __('Table') }}" />
            <flux:menu>
                <flux:menu.item data-editor="table">{{ __('Insert table') }}</flux:menu.item>
                <flux:menu.separator />
                <flux:menu.item data-editor="table-add-row-after">{{ __('Add row') }}</flux:menu.item>
                <flux:menu.item data-editor="table-add-column-after">{{ __('Add column') }}</flux:menu.item>
                <flux:menu.item data-editor="table-delete-row">{{ __('Delete row') }}</flux:menu.item>
                <flux:menu.item data-editor="table-delete-column">{{ __('Delete column') }}</flux:menu.item>
                <flux:menu.item data-editor="table-delete" variant="danger">{{ __('Delete table') }}</flux:menu.item>
            </flux:menu>
        </flux:dropdown>
        @unless($isMarkdown)
            <flux:editor.separator />
            <flux:editor.align />
        @endunless
        <flux:editor.separator />
        <flux:editor.undo />
        <flux:editor.redo />
    </flux:editor.toolbar>
    <p role="status" class="border-b border-zinc-200 px-3 py-1.5 text-xs text-zinc-500 empty:hidden dark:border-white/10 dark:text-zinc-400"></p>
    <flux:editor.content />
</flux:editor>
