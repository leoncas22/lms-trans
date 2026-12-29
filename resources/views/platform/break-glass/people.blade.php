<x-layouts.break-glass :title="__('platform.break_glass.areas.PEOPLE')" :$grant>
    <div class="overflow-x-auto rounded-card border border-line bg-surface" tabindex="0" role="region" aria-label="{{ __('platform.break_glass.areas.PEOPLE') }}">
        <table class="w-full text-left text-sm">
            <thead class="bg-subtle">
                <tr>
                    @foreach (['name', 'email', 'roles', 'status'] as $column)
                        <th scope="col" class="px-4 py-3 font-semibold">{{ __('companies.members.'.$column) }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @foreach ($members as $member)
                    <tr>
                        <th scope="row" class="px-4 py-3 font-medium">{{ $member->name() }}</th>
                        <td class="px-4 py-3">{{ $member->user->email }}</td>
                        <td class="px-4 py-3">{{ $member->roles->map(fn ($assigned) => $assigned->role->label())->join(', ') ?: __('common.none') }}</td>
                        <td class="px-4 py-3">@include('partials.membership-status')</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @include('partials.pagination', ['paginator' => $members])
</x-layouts.break-glass>
