@props(['item'])

<div data-item="{{ $item['key'] }}">
    <label for="invoice-{{ $item['key'] }}" class="text-[14px] text-soft">{{ $item['name'] }}</label>
    <input id="invoice-{{ $item['key'] }}" type="{{ $item['kind'] === 'date' ? 'date' : 'text' }}" @if($item['kind'] === 'ice') inputmode="numeric" @endif autocomplete="off" class="invoice-input" aria-describedby="mark-{{ $item['key'] }}">
    <p class="mark" id="mark-{{ $item['key'] }}" dir="auto"></p>
</div>
