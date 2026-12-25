@if(session()->has('loginas') && auth()->check())
    <div class="flex items-center justify-center gap-3 border-b border-amber-300 bg-amber-100 px-4 py-3 text-center text-amber-950">
        <flux:icon.exclamation-triangle variant="mini" class="shrink-0 text-amber-600" />
        <span>Attention, you are acting on behalf of another user (<span class="font-bold">{{ auth()->user()->name }}</span>). Don't forget to stop when you are ready!</span>
        @if(Route::has('stoploginas'))
            <a class="inline-flex shrink-0 items-center gap-1 rounded-md bg-amber-800 px-2 py-1 text-sm font-medium text-white hover:bg-amber-900" href="{{ route('stoploginas') }}">
                <flux:icon.arrow-uturn-left variant="micro" />
                Back to admin
            </a>
        @endif
    </div>
@endif
