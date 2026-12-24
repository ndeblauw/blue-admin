@php
    $wide ??= false;
    // The label lines up with the text inside an input, or with the first line of a field without a border.
    $bordered ??= true;
    $labelPosition = config('blue-admin.layout.labels', 'left') === 'top' ? 'top' : 'left';

    $classes = Arr::toCssClasses([
        'py-3',
        'max-w-2xl' => ! $wide && $labelPosition === 'top',
        'max-w-[54rem]' => ! $wide && $labelPosition === 'left',
        'sm:grid sm:grid-cols-[11rem_minmax(0,1fr)] sm:items-start sm:gap-x-4 sm:*:col-start-2' => $labelPosition === 'left',
        'sm:*:data-flux-label:col-start-1 sm:*:data-flux-label:row-span-2 sm:*:data-flux-label:mb-0 sm:*:data-flux-label:block sm:*:data-flux-label:wrap-anywhere' => $labelPosition === 'left',
        'sm:*:data-flux-label:pt-2.5' => $labelPosition === 'left' && $bordered,
    ]);
@endphp
{{-- The clear button of some Flux fields needs an Alpine scope around it. --}}
<flux:field x-data :class="$classes" :data-label-position="$labelPosition">
    {{ $slot }}
</flux:field>
