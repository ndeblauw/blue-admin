<x-demo::layout>
    <form method="POST" action="/demo">
        @csrf
        @bind($record)
            <div id="html-field"><x-ba-textarea name="html" rte /></div>
            <div id="markdown-field"><x-ba-textarea name="markdown" rte /></div>
            <div id="locked-field"><x-ba-textarea name="locked" rte disabled /></div>
        @endbind
        <button type="submit" dusk="save">Save</button>
    </form>
</x-demo::layout>
