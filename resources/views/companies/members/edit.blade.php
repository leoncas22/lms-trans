<x-layouts.app :title="__('companies.members.edit')">
    <x-ui.page-header :title="$member->name()" :intro="__('companies.members.edit_intro')" />
    <x-ui.error-summary />
    <x-ui.card class="w-full max-w-2xl">
        <form method="POST" action="{{ route('company.members.update', [$member->company, $member]) }}" class="flex flex-col gap-5">
            @csrf
            @method('PUT')
            @include('partials.employment-fields')
            <x-ui.select name="employment_status" :selected="$member->employment_status?->value" :label="__('companies.members.employment_status')" :options="collect(\App\Enums\EmploymentStatus::cases())->mapWithKeys(fn ($case) => [$case->value => $case->label()])" :placeholder="__('common.choose_none')" optional />
            <x-ui.input name="hired_on" type="date" :value="$member->hired_on?->toDateString()" :label="__('companies.members.hired_on')" optional />
            <div class="flex flex-wrap gap-3">
                <x-ui.button type="submit">{{ __('common.save') }}</x-ui.button>
                <x-ui.button variant="secondary" :href="route('company.members.show', [$member->company, $member])">{{ __('common.cancel') }}</x-ui.button>
            </div>
        </form>
    </x-ui.card>
</x-layouts.app>
