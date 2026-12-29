@if ($errors->any())
    <div data-error-summary tabindex="-1" role="alert" class="rounded-card border border-danger bg-danger-soft p-4 text-danger-ink">
        <p class="font-semibold">{{ __('common.error_summary') }}</p>
        <ul class="mt-1 list-disc pl-5">
            @foreach ($errors->keys() as $key)
                <li><a href="#{{ Str::before($key, '.') }}" class="underline">{{ $errors->first($key) }}</a></li>
            @endforeach
        </ul>
    </div>
@endif
