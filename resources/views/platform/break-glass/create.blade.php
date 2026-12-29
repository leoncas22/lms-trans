<x-layouts.app :title="__('platform.break_glass.new')">
    <x-ui.page-header :title="__('platform.break_glass.new')" :intro="__('platform.break_glass.intro')" />
    <x-ui.error-summary />
    <x-ui.card class="w-full max-w-2xl">
        <form method="POST" action="{{ route('platform.break-glass.store') }}" class="flex flex-col gap-5">
            @csrf
            <x-ui.field name="company" :label="__('platform.break_glass.fields.company')">
                <select id="company" name="company" required @error('company') aria-invalid="true" aria-describedby="company-error" @enderror class="min-h-11 rounded-control border border-line-strong bg-surface px-3">
                    <option value="">{{ __('platform.break_glass.fields.company_placeholder') }}</option>
                    @foreach ($companies as $company)
                        <option value="{{ $company->public_id }}" @selected(old('company') === $company->public_id)>{{ $company->name }}</option>
                    @endforeach
                </select>
            </x-ui.field>
            <x-ui.field name="category" :label="__('platform.break_glass.fields.category')">
                <select id="category" name="category" required @error('category') aria-invalid="true" aria-describedby="category-error" @enderror class="min-h-11 rounded-control border border-line-strong bg-surface px-3">
                    @foreach ($categories as $category)
                        <option value="{{ $category->value }}" @selected(old('category') === $category->value)>{{ $category->label() }}</option>
                    @endforeach
                </select>
            </x-ui.field>
            <x-ui.field name="reason" :label="__('platform.break_glass.fields.reason')" :hint="__('platform.break_glass.fields.reason_hint')">
                <textarea id="reason" name="reason" rows="4" minlength="20" maxlength="2000" required aria-describedby="reason-hint @error('reason') reason-error @enderror" @error('reason') aria-invalid="true" @enderror class="rounded-control border border-line-strong bg-surface px-3 py-2">{{ old('reason') }}</textarea>
            </x-ui.field>
            <x-ui.input name="reference" :label="__('platform.break_glass.fields.reference')" optional maxlength="255" />
            <fieldset id="areas" tabindex="-1" class="flex flex-col gap-1" @error('areas') aria-describedby="areas-error" @enderror>
                <legend class="mb-1 font-medium">{{ __('platform.break_glass.fields.areas') }}</legend>
                @foreach ($areas as $area)
                    <label class="flex min-h-11 items-center gap-3"><input type="checkbox" name="areas[]" value="{{ $area->value }}" @checked(in_array($area->value, (array) old('areas', []), true)) class="size-5 accent-primary" /> {{ $area->label() }}</label>
                @endforeach
                @error('areas')
                    <p id="areas-error" class="text-sm font-medium text-danger-ink">{{ $message }}</p>
                @enderror
            </fieldset>
            <x-ui.input name="duration" type="number" min="5" max="60" :value="30" :label="__('platform.break_glass.fields.duration')" :hint="__('platform.break_glass.fields.duration_hint')" class="tabular-nums" />
            <div class="flex flex-col gap-1">
                <label class="flex min-h-11 items-center gap-3 font-medium"><input id="emergency" type="checkbox" name="emergency" value="1" @checked(old('emergency')) aria-describedby="emergency-hint @error('emergency') emergency-error @enderror" class="size-5 accent-primary" /> {{ __('platform.break_glass.fields.emergency') }}</label>
                <p id="emergency-hint" class="text-sm text-ink-muted">{{ __('platform.break_glass.fields.emergency_hint') }}</p>
                @error('emergency')
                    <p id="emergency-error" class="text-sm font-medium text-danger-ink">{{ $message }}</p>
                @enderror
            </div>
            @include('partials.confirm-identity')
            <x-ui.button type="submit" class="self-start">{{ __('platform.break_glass.actions.submit') }}</x-ui.button>
        </form>
    </x-ui.card>
</x-layouts.app>
