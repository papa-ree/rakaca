@php
    $span = $span ?? '';
    $grid = $grid ?? 0;
    $height = $height ?? 'h-32';

    $rootClass = $grid > 0
        ? $span
        : 'rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800 '.$span;
@endphp

{{-- Root element must come first: Livewire injects the component attributes into the first tag at the start of a line, and a top-level @if wraps it in a morph marker that breaks that match. --}}
<section class="{{ $rootClass }}" aria-hidden="true">
    @if ($grid > 0)
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            @for ($i = 0; $i < $grid; $i++)
                <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <div class="h-3 w-24 animate-pulse rounded bg-gray-100 dark:bg-gray-700"></div>
                    <div class="mt-2 h-6 w-32 animate-pulse rounded bg-gray-100 dark:bg-gray-700"></div>
                    <div class="mt-2 h-2.5 w-40 max-w-full animate-pulse rounded bg-gray-100 dark:bg-gray-700"></div>
                </div>
            @endfor
        </div>
    @else
        <div class="border-b border-gray-100 px-4 py-3 dark:border-gray-700">
            <div class="h-4 w-28 animate-pulse rounded bg-gray-100 dark:bg-gray-700"></div>
            <div class="mt-2 h-3 w-40 max-w-full animate-pulse rounded bg-gray-100 dark:bg-gray-700"></div>
        </div>
        <div class="p-4">
            <div class="{{ $height }} animate-pulse rounded-lg bg-gray-100 dark:bg-gray-700"></div>
        </div>
    @endif
</section>
