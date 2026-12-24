@if($errors->has($name) || $errors->has("{$name}.*"))
    <flux:error :name="$name" />
@elseif($comment ?? null)
    <flux:description>{!! $comment !!}</flux:description>
@endif
