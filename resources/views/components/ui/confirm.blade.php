@props(['id', 'action', 'label', 'method' => 'POST', 'variant' => 'danger', 'trigger' => 'quiet', 'fields' => []])

{{-- A button that asks first. The dialog names the action, and only its own button sends the form. --}}
<x-ui.button :variant="$trigger" data-dialog-open="{{ $id }}" {{ $attributes }}>{{ $label }}</x-ui.button>
<x-ui.dialog :$id :title="$label">
    {{ $slot }}
    <x-slot:action>
        <form method="POST" action="{{ $action }}">
            @csrf
            @method($method)
            @foreach ($fields as $name => $value)
                <input type="hidden" name="{{ $name }}" value="{{ $value }}" />
            @endforeach
            <x-ui.button type="submit" :$variant>{{ $label }}</x-ui.button>
        </form>
    </x-slot:action>
</x-ui.dialog>
