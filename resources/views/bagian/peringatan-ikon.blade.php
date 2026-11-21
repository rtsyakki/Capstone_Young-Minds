@if ($jenis === 'penyimpangan')
    <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-bahaya-muda text-bahaya" aria-hidden="true">
        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 17l6-6 4 4 8-8M15 7h6v6"/></svg>
    </span>
@else
    <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-awas-muda text-awas" aria-hidden="true">
        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M8 3h8v3l2 3v12H6V9l2-3V3zM6 16h12"/></svg>
    </span>
@endif
