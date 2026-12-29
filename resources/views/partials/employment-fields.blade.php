{{-- $member is the current membership, or null for an invitation. --}}
<x-ui.input name="display_name" :value="$member?->display_name" :label="__('companies.members.display_name')" :hint="$member ? __('companies.members.display_name_hint', ['name' => $member->user->name]) : null" optional maxlength="255" autocomplete="off" />
<x-ui.input name="employee_number" :value="$member?->employee_number" :label="__('companies.members.employee_number')" optional maxlength="50" autocomplete="off" />
<x-ui.select name="department" :selected="$member?->department?->public_id" :label="__('companies.members.department')" :options="$departments" :placeholder="__('common.choose_none')" optional />
<x-ui.select name="position" :selected="$member?->position?->public_id" :label="__('companies.members.position')" :options="$positions" :placeholder="__('common.choose_none')" optional />
