<form method="POST" action="{{ route('language.update') }}" class="-ml-2 flex items-center sm:ml-0" aria-label="{{ __('common.language') }}">
    @csrf
    @foreach (['id' => 'Bahasa Indonesia', 'en' => 'English'] as $locale => $name)
        <button type="submit" name="locale" value="{{ $locale }}" lang="{{ $locale }}" @if (app()->isLocale($locale)) aria-current="true" @endif @class(['min-h-11 rounded-control px-2 text-sm sm:px-3', 'font-semibold text-ink underline underline-offset-4' => app()->isLocale($locale), 'text-ink-muted hover:text-ink' => ! app()->isLocale($locale)])>{{ $name }}</button>
    @endforeach
</form>
