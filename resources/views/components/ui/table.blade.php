@props(['label', 'columns'])

{{-- Wide tables scroll inside this region, never the page. The region takes focus so the keyboard can scroll it. --}}
<div {{ $attributes->class('overflow-x-auto rounded-card border border-line bg-surface') }} tabindex="0" role="region" aria-label="{{ $label }}">
    <table class="w-full text-left text-sm">
        <thead class="bg-subtle">
            <tr>
                @foreach ($columns as $column)
                    <th scope="col" class="px-4 py-3 font-semibold whitespace-nowrap">{{ $column }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody class="divide-y divide-line">{{ $slot }}</tbody>
    </table>
</div>
