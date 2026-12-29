<fieldset class="flex flex-col gap-5 border-t border-line pt-5">
    <legend class="sr-only">{{ __('platform.break_glass.confirm_identity') }}</legend>
    <p aria-hidden="true" class="font-semibold">{{ __('platform.break_glass.confirm_identity') }}</p>
    <x-ui.input name="password" type="password" :label="__('auth.fields.password')" autocomplete="current-password" />
    <x-ui.input name="code" :value="''" :label="__('platform.break_glass.code_label')" autocomplete="one-time-code" maxlength="50" />
</fieldset>
