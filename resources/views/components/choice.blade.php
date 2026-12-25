@props(['name', 'value', 'checked' => false])

<label class="has-checked:bg-ink has-checked:text-yellow-sheet has-focus-visible:outline-3 flex min-h-11 cursor-pointer items-center border-2 border-ink px-4 font-bold">
    <input class="sr-only" type="radio" name="{{ $name }}" value="{{ $value }}" @checked($checked)>{{ $slot }}
</label>
