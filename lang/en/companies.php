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
        'active_members' => 'Active members',
        'pending_invitations' => 'Pending invitations',
        'recent' => 'Recent activity',
        'all_activity' => 'Open audit log',
    ],

    'navigation' => [
        'home' => 'Home',
        'members' => 'Members',
        'break_glass' => 'Break-glass access',
        'change' => 'Change company',
        'choose' => 'Choose a company',
        'invitations' => 'Invitations',
        'departments' => 'Departments',
        'positions' => 'Positions',
        'audit' => 'Audit log',
    ],

    'members' => [
        'title' => 'Members',
        'intro' => 'People who have access to this company.',
        'search' => 'Search by name, email or employee number',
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
        'department' => 'Department',
        'position' => 'Position',
        'account_status' => 'Account status',
        'membership_status' => 'Membership status',
        'employment_status' => 'Employment status',
        'hired_on' => 'Joining date',
        'account_name' => 'Account name',
        'display_name' => 'Name in this company',
        'display_name_hint' => 'Leave empty to use the account name: :name.',
        'edit' => 'Edit details',
        'edit_intro' => 'Changes apply to this company only. People manage their own account name, email and password.',
        'edit_roles' => 'Change roles',
        'roles_intro' => 'A person can have several roles. Changes apply at once.',
        'admin_role_note' => 'This person is also a company administrator. Only a super admin can give or take away that role.',
        'admin_role_hint' => 'Only a super admin can give the administrator role.',
        'permissions' => 'What this person can do',
        'no_permissions' => 'No permissions.',
        'inactive_permissions' => 'These permissions do not apply while the membership is not active.',
        'history' => 'Membership history',
        'updated' => 'The member details have been saved.',
        'roles_updated' => 'The roles of :name have been saved.',
        'reactivate_confirm' => 'Reactivate the membership of :name? The person can access :company again at once.',
        'no_results' => 'No members match this search or these filters.',
    ],

    'errors' => [
        'role_required' => 'Choose at least one role.',
        'platform_account' => 'A platform account cannot be a member of a company.',
        'duplicate' => 'This person is already a member of the company.',
        'last_admin' => 'The company must keep at least one active administrator.',
        'admin_role_reserved' => 'Only a super admin can appoint, remove, suspend or reactivate a company administrator.',
        'own_roles' => 'You cannot change your own roles.',
        'position_department' => 'This position belongs to another department. Select that department first.',
        'archive_with_members' => 'There is still :count member here. Move this person first.|There are still :count members here. Move them first.',
        'archive_with_positions' => 'This department still has active positions. Archive or move them first.',
        'restore_department_first' => 'The department of this position is archived. Restore the department first.',
    ],

    'employment_status' => [
        'PERMANENT' => 'Permanent',
        'CONTRACT' => 'Contract',
        'PROBATION' => 'Probation',
        'INTERNSHIP' => 'Internship',
        'EXTERNAL' => 'External',
    ],

    'catalog_status' => [
        'ACTIVE' => 'Active',
        'ARCHIVED' => 'Archived',
    ],

    'account_status' => [
        'ACTIVE' => 'Active',
        'LOCKED' => 'Locked',
    ],

    'permissions' => [
        'VIEW_OWN_MEMBERSHIP' => 'View their own membership',
        'VIEW_MEMBERS' => 'View the member directory',
        'MANAGE_MEMBERS' => 'Edit, suspend and reactivate members',
        'INVITE_MEMBERS' => 'Invite members',
        'ASSIGN_ROLES' => 'Assign the trainer and employee roles',
        'MANAGE_DEPARTMENTS' => 'Manage departments',
        'MANAGE_POSITIONS' => 'Manage positions',
        'VIEW_AUDIT_LOG' => 'Read the audit log',
        'DECIDE_BREAK_GLASS' => 'Decide on emergency access requests',
    ],

    'catalog' => [
        'name' => 'Name',
        'code' => 'Code',
        'code_hint' => 'Letters, numbers, hyphens or underscores. Unique in this company.',
        'description' => 'Description',
        'status' => 'Status',
        'members' => 'Members',
    ],

    'departments' => [
        'title' => 'Departments',
        'create' => 'Add department',
        'edit' => 'Edit department',
        'search' => 'Search name or code',
        'empty' => 'No departments yet',
        'no_results' => 'No departments match.',
        'archive' => 'Archive',
        'archive_confirm' => 'Archive :name? This department can no longer be selected, but its history stays.',
        'restore' => 'Restore',
        'restore_confirm' => 'Restore :name? This department can be selected again.',
        'flash' => [
            'created' => 'Department :name has been created.',
            'updated' => 'Department :name has been saved.',
            'archived' => 'Department :name has been archived.',
            'restored' => 'Department :name has been restored.',
        ],
        'intro' => 'The parts of the organisation where members work.',
        'empty_hint' => 'Add a department to group and filter members.',
    ],

    'positions' => [
        'title' => 'Positions',
        'create' => 'Add position',
        'edit' => 'Edit position',
        'search' => 'Search name or code',
        'empty' => 'No positions yet',
        'no_results' => 'No positions match.',
        'archive' => 'Archive',
        'archive_confirm' => 'Archive :name? This position can no longer be selected, but its history stays.',
        'restore' => 'Restore',
        'restore_confirm' => 'Restore :name? This position can be selected again.',
        'flash' => [
            'created' => 'Position :name has been created.',
            'updated' => 'Position :name has been saved.',
            'archived' => 'Position :name has been archived.',
            'restored' => 'Position :name has been restored.',
        ],
        'intro' => 'The positions members can have.',
        'empty_hint' => 'Add a position, then select it in a member\'s details.',
        'department_hint' => 'If set, the position is only for members of that department.',
    ],

];
