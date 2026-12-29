<?php

namespace App\Support;

use BackedEnum;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Str;
use Throwable;

/** Reads the filters of a list from its address. Anything that is not understood counts as no filter. */
final class Search
{
    public static function text(Request $request, string $key): string
    {
        $value = $request->query($key);

        return is_string($value) ? Str::limit(trim($value), 100, '') : '';
    }

    /**
     * @template TOption of BackedEnum
     *
     * @param  class-string<TOption>  $options
     * @return TOption|null
     */
    public static function option(Request $request, string $key, string $options): ?BackedEnum
    {
        return $options::tryFrom(self::text($request, $key));
    }

    /** The start of a day in the given time zone, as a moment in UTC. */
    public static function day(Request $request, string $key, string $timezone): ?\DateTimeInterface
    {
        $value = self::text($request, $key);

        try {
            return Date::createFromFormat('!Y-m-d', $value, $timezone)->utc();
        } catch (Throwable) {
            return null;
        }
    }

    /** What a person types is text: the wildcards of the database have no meaning in it. */
    public static function pattern(string $text): string
    {
        return '%'.addcslashes($text, '\\%_').'%';
    }
}
