@auth
    <flux:dropdown class="shrink-0" :position="$placement === 'sidebar' ? 'top' : 'bottom'" :align="$placement === 'sidebar' ? 'start' : 'end'">
        <flux:sidebar.profile :name="auth()->user()->name" :avatar:color="session()->has('loginas') ? 'pink' : null" />

        <flux:menu>
            @includeIf('admin._parts.usermenu')

            @if(session()->has('loginas') && Route::has('stoploginas'))
                <flux:menu.item :href="route('stoploginas')" icon="shield-exclamation">{{ __('Stop login as') }}</flux:menu.item>
                <flux:menu.separator />
            @endif

            @if(Route::has('logout'))
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <flux:menu.item type="submit" icon="arrow-right-start-on-rectangle">{{ __('Log out') }}</flux:menu.item>
                </form>
            @endif
        </flux:menu>
    </flux:dropdown>
@endauth
