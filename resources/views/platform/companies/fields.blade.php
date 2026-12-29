@php($zones = ['Asia/Jakarta' => 'WIB · Asia/Jakarta', 'Asia/Makassar' => 'WITA · Asia/Makassar', 'Asia/Jayapura' => 'WIT · Asia/Jayapura'])

<x-ui.input name="name" :value="$company?->name" :label="__('platform.companies.fields.name')" maxlength="255" autocomplete="off" />
<x-ui.input name="company_code" :value="$company?->code" :label="__('platform.companies.fields.code')" :hint="__('platform.companies.fields.code_hint')" maxlength="20" autocomplete="off" class="uppercase" />
<x-ui.input name="email" type="email" :value="$company?->email" :label="__('platform.companies.fields.email')" optional maxlength="254" autocomplete="off" />
<x-ui.input name="phone" type="tel" :value="$company?->phone" :label="__('platform.companies.fields.phone')" optional maxlength="30" autocomplete="off" />
<x-ui.textarea name="address" :value="$company?->address" :label="__('platform.companies.fields.address')" optional maxlength="500" />
<x-ui.select name="timezone" :selected="$company->timezone ?? 'Asia/Jakarta'" :label="__('platform.companies.fields.timezone')" :hint="__('platform.companies.fields.timezone_hint')" :options="$zones + array_diff_key(array_combine(timezone_identifiers_list(), timezone_identifiers_list()), $zones)" />
<x-ui.select name="locale" :selected="$company->locale ?? 'id'" :label="__('platform.companies.fields.locale')" :hint="__('platform.companies.fields.locale_hint')" :options="['id' => 'Bahasa Indonesia', 'en' => 'English']" />
