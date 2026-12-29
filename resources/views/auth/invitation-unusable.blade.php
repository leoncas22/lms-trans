<x-layouts.auth :title="__('invitations.accept.states.'.$problem.'.title')" :intro="__('invitations.accept.states.'.$problem.'.text')">
    <x-ui.button variant="secondary" :href="route('home')">{{ __('errors.back_home') }}</x-ui.button>
</x-layouts.auth>
