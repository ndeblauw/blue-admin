{{-- The colours have no specificity, so a class such as bg-green-500 on the tag always wins. --}}
<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center px-4 py-2 border border-transparent rounded-md font-semibold text-xs uppercase tracking-widest [:where(&)]:bg-accent [:where(&)]:text-accent-foreground [:where(&:hover)]:bg-[color-mix(in_oklab,_var(--color-accent),_transparent_10%)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent disabled:opacity-25 transition ease-in-out duration-150']) }}>
    {{ $slot }}
</button>
