<flux:card.footer class="flex flex-wrap items-center justify-end gap-2">
    {{-- The upload field shows this text and disables the button by these ids. --}}
    <flux:text id="formButtonHelpText" size="sm" color="amber" class="me-4 [&[style*=hidden]]:hidden" style="visibility: hidden;">{{ __('Please wait until the file upload is ready to save...') }}</flux:text>
    <flux:button :href="$config->getBackOrIndexUrl()" variant="ghost">{{ __('Cancel') }}</flux:button>
    <flux:button type="submit" id="formButton" variant="primary">{{ $label }}</flux:button>
</flux:card.footer>
