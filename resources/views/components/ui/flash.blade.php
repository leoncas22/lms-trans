@if (session('status'))
    <x-ui.alert tone="success">{{ session('status') }}</x-ui.alert>
@endif
@if (session('warning'))
    <x-ui.alert tone="warning">{{ session('warning') }}</x-ui.alert>
@endif
