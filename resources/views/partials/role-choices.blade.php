{{-- Only the roles this person may give. The server checks them again. --}}
@php($chosen = old('roles', $chosen))

<fieldset id="roles" tabindex="-1" class="flex flex-col gap-1" @if ($errors->has('roles') || $errors->has('roles.*')) aria-describedby="roles-error" @endif>
    <legend class="font-medium">{{ __('companies.members.roles') }}</legend>
    @foreach ($assignable as $role)
        <label class="flex min-h-11 items-center gap-3">
            <input type="checkbox" name="roles[]" value="{{ $role->value }}" @checked(in_array($role->value, (array) $chosen, true)) class="size-5 accent-primary" />
            {{ $role->label() }}
        </label>
    @endforeach
    @if ($errors->has('roles') || $errors->has('roles.*'))
        <p id="roles-error" class="flex items-start gap-1.5 text-sm font-medium text-danger-ink"><x-ui.icon name="danger" /> {{ $errors->first('roles') ?: $errors->first('roles.*') }}</p>
    @endif
</fieldset>
