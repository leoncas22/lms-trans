<x-layouts.app :title="__('platform.home.title')">
    <x-ui.page-header :title="__('platform.home.title')" :intro="__('platform.home.intro')" />
    <dl class="grid gap-4 sm:grid-cols-2">
        @foreach ([[__('platform.home.companies'), $activeCompanies], [__('platform.home.accounts'), $activeAccounts]] as [$label, $number])
            <div class="flex flex-col rounded-card border border-line bg-surface p-6">
                <dt class="text-ink-muted">{{ $label }}</dt>
                <dd class="text-[1.75rem] leading-9 font-semibold tabular-nums">{{ number_format($number, 0, "", app()->isLocale("id") ? "." : ",") }}</dd>
            </div>
        @endforeach
    </dl>
</x-layouts.app>
