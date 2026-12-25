@props(['text'])

<button type="button" {{ $attributes }} class="min-h-11 cursor-pointer font-semibold underline decoration-2 underline-offset-4" data-text="{{ $text }}">{{ __("home.{$text}") }}</button>
