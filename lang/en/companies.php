<?php

return [

    'roles' => [
        'COMPANY_ADMIN' => 'Company administrator',
        'TRAINER' => 'Trainer',
        'EMPLOYEE' => 'Employee',
    ],

    'membership_status' => [
        'ACTIVE' => 'Active',
        'SUSPENDED' => 'Suspended',
        'ENDED' => 'Ended',
    ],

    'select' => [
        'title' => 'Choose a company',
        'intro' => 'Choose the company you want to work in now. You can switch at any time.',
        'active' => 'Active',
    ],

    'none' => [
        'title' => 'You do not have access to a company yet',
        'text' => 'Contact your company administrator to get access.',
    ],

    'switch' => [
        'title' => 'Switch company?',
        'question' => 'You are working in :current. Switch to :target?',
        'question_none' => 'This page belongs to :target. Start working in :target?',
        'confirm' => 'Switch to :company',
        'stay' => 'Stay in :company',
        'choose' => 'Choose a company',
    ],

    'switched' => 'You are now working in :company.',

    'home' => [
        'title' => 'Home',
        'welcome' => 'Hello, :name',
        'intro' => 'Courses and training will appear here in the next phase.',
        'your_roles' => 'Your roles in this company',
        'my_membership' => 'View my membership',
        'grants_waiting' => ':count break-glass request is waiting for you.|:count break-glass requests are waiting for you.',
        'open_grants' => 'Open requests',
    ],

    'navigation' => [
        'home' => 'Home',
        'members' => 'Members',
        'break_glass' => 'Break-glass access',
        'change' => 'Change company',
        'choose' => 'Choose a company',
    ],

    'members' => [
        'title' => 'Members',
        'intro' => 'People who have access to this company.',
        'search' => 'Search by name, email or employee number',
        'no_results' => 'No member matches this search.',
        'name' => 'Name',
        'email' => 'Email address',
        'employee_number' => 'Employee number',
        'roles' => 'Roles',
        'status' => 'Status',
        'joined' => 'Joined',
        'expires' => 'Valid until',
        'actions' => 'Actions',
        'you' => 'You',
        'suspend' => 'Suspend',
        'suspend_confirm' => 'Suspend the membership of :name? They lose access to :company at once. Their access to other companies does not change.',
        'reactivate' => 'Reactivate',
        'suspended' => 'The membership of :name is suspended.',
        'reactivated' => 'The membership of :name is active again.',
        'detail' => 'Membership details',
    ],

    'errors' => [
        'role_required' => 'Choose at least one role.',
        'platform_account' => 'A platform account cannot be a member of a company.',
        'duplicate' => 'This person is already a member of the company.',
        'last_admin' => 'The company must keep at least one active administrator.',
    ],

];
