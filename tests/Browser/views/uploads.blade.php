<x-demo::layout>
    <form method="POST" action="/demo{{ request()->boolean('fail') && $errors->isEmpty() ? '?fail=1' : '' }}">
        @csrf
        <input type="hidden" name="_blueadmin_form" value="1">
        <p id="title-error">{{ $errors->first('title') }}</p>
        @bind($record)
            <x-ba-mediafile name="photo" :accepted-file-types="['image/*']" />
            <x-ba-mediafile name="attachments" multiple :max-files="3" />
            <x-ba-mediafile name="locked" disabled />
        @endbind
        <p id="formButtonHelpText" style="visibility: hidden">Please wait</p>
        <button type="submit" id="formButton" dusk="save">Save</button>
    </form>
</x-demo::layout>
