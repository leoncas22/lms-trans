<x-layouts.auth :title="__('auth.expired.title')" :intro="__('auth.expired.intro')">
    <x-ui.button :href="route('login')">{{ __('auth.expired.submit') }}</x-ui.button>
</x-layouts.auth>
