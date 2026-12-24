{{-- Flux fields post through JavaScript. These inputs post the current value until Flux has loaded. --}}
@foreach(Arr::wrap($values) as $fallbackValue)
    <input
        type="hidden"
        name="{{ $name }}"
        value="{{ $fallbackValue }}"
        x-data
        x-init="customElements.whenDefined('{{ $element }}').then(() => {{ $loaded === null ? '$el.remove()' : '$el.value = '.Js::from($loaded) }})"
    >
@endforeach
