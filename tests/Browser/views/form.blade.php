@php($options = [1 => 'One', 2 => 'Two', 3 => 'Three'])

<x-demo::layout>
    <form method="POST" action="/demo{{ request()->boolean('fail') && $errors->isEmpty() ? '?fail=1' : '' }}">
        @csrf
        @bind($record)
            <x-ba-text name="title" />
            <x-ba-textarea name="summary" />
            <x-ba-boolean name="active" />
            <x-ba-select name="status" :options="$options" />
            <x-ba-select-searchbox name="owner" :options="$options" />
            <x-ba-belongsto name="category" :options="$options" />
            <x-ba-radiobuttons name="kind" :options="$options" />
            <x-ba-checkboxes name="flags" :options="$options" />
            <x-ba-tagselect name="tags" :options="$options" />
            <x-ba-datepicker name="day" only-date />
            <x-ba-datepicker name="hour" only-time />
            <x-ba-datepicker name="starts_at" />
            <x-ba-hidden name="token_id" />
            <x-ba-text name="locked" disabled />
            <x-ba-boolean name="locked_flag" disabled />
            <x-ba-tagselect name="locked_tags" :options="$options" disabled />
        @endbind
        <button type="submit" dusk="save">Save</button>
    </form>
</x-demo::layout>
