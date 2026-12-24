<flux:brand
    :href="config('blue-admin.fluxlayout.logo.link', '/')"
    :logo="config('blue-admin.fluxlayout.logo.image')"
    :name="config('blue-admin.fluxlayout.logo.name') ?? session('tenant_name', config('app.name'))"
/>
