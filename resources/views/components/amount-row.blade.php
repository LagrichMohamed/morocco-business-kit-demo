@props(['text', 'id'])

<div class="flex flex-wrap items-baseline justify-between gap-x-4 border-b border-ink px-4 py-3 last:border-b-0">
    <dt><span class="font-semibold" data-text="{{ $text }}">{{ __("home.{$text}") }}</span> <bdi class="block text-[14px] text-soft" lang="fr" id="{{ $id }}-source"></bdi></dt>
    <dd class="font-type text-2xl font-bold" dir="ltr" id="{{ $id }}"></dd>
</div>
