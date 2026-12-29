<x-layouts.app :title="__('account.security.title')">
    <x-ui.page-header :title="__('account.security.title')" :intro="__('account.security.intro')" />
    <livewire:account.two-factor-settings />
    <livewire:account.active-sessions />
</x-layouts.app>
