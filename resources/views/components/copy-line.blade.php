<div class="mt-3 flex items-center gap-2 border-y border-oncarbon/40" dir="ltr" data-copy>
    <div class="flex-1 overflow-x-auto py-3"><code class="font-type text-[15px] whitespace-nowrap" data-copy-source>{{ $slot }}</code></div>
    <button type="button" class="flex min-h-11 min-w-11 cursor-pointer items-center justify-center" aria-label="{{ __('home.copy') }}">
        <svg data-icon="copy" width="22" height="22" aria-hidden="true" viewBox="0 0 256 256" fill="currentColor"><path d="M216,28H88A12,12,0,0,0,76,40V76H40A12,12,0,0,0,28,88V216a12,12,0,0,0,12,12H168a12,12,0,0,0,12-12V180h36a12,12,0,0,0,12-12V40A12,12,0,0,0,216,28ZM156,204H52V100H156Zm48-48H180V88a12,12,0,0,0-12-12H100V52H204Z"/></svg>
        <svg data-icon="check" class="hidden" width="22" height="22" aria-hidden="true" viewBox="0 0 256 256" fill="currentColor"><path d="M232.49,80.49l-128,128a12,12,0,0,1-17,0l-56-56a12,12,0,1,1,17-17L96,183,215.51,63.51a12,12,0,0,1,17,17Z"/></svg>
    </button>
</div>
