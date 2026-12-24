<flux:brand
    class="min-w-0 lg:shrink-0"
    :href="config('blue-admin.fluxlayout.logo.link', '/')"
    :logo="config('blue-admin.fluxlayout.logo.image')"
    :name="config('blue-admin.fluxlayout.logo.name') ?? session('tenant_name', config('app.name'))"
/>
