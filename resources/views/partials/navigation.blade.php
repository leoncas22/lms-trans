<ul class="flex flex-col gap-1">
    @foreach ($links as [$url, $label, $pattern, $icon])
        <li>
            <a href="{{ $url }}" @if (request()->routeIs($pattern)) aria-current="page" @endif class="flex min-h-11 items-center gap-3 rounded-control px-3 text-sidebar-ink hover:text-surface hover:underline underline-offset-4 aria-[current=page]:bg-primary aria-[current=page]:font-semibold aria-[current=page]:text-surface">
                <x-ui.icon :name="$icon" />
                <span class="min-w-0 break-words">{{ $label }}</span>
            </a>
        </li>
    @endforeach
</ul>
