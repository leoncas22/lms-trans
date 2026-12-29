<?php

return [

    'name' => 'Platform administration',

    'navigation' => [
        'home' => 'Overview',
        'accounts' => 'Account status',
        'break_glass' => 'Break-glass access',
    ],

    'home' => [
        'title' => 'Platform overview',
        'intro' => 'You have no access to company data. Request break-glass access only when it is really needed.',
        'companies' => 'Active companies',
        'accounts' => 'Active accounts',
    ],

    'accounts' => [
        'title' => 'Account status',
        'intro' => 'Lock an account if someone else may know its password. A locked account cannot sign in to any company.',
        'find' => 'Find account',
        'not_found' => 'No account uses this email address.',
        'active' => 'Active',
        'is_locked' => 'Locked',
        'last_login' => 'Last sign-in',
        'lock' => 'Lock account',
        'lock_confirm' => 'Lock the account of :name? They are signed out on all devices at once and cannot sign in to any company.',
        'unlock' => 'Unlock account',
        'locked' => 'The account is locked and all its sessions have ended.',
        'unlocked' => 'The account can be used again.',
        'own_account' => 'You cannot lock your own account.',
    ],

    'create_admin' => [
        'intro' => 'Create a platform account (super admin). The password is not shown while you type.',
        'name' => 'Full name',
        'email' => 'Email address',
        'password' => 'Password (at least 12 characters)',
        'password_confirmation' => 'Repeat the password',
        'done' => 'The account has been created. Sign in with your browser, then turn on two-factor verification.',
    ],

    'break_glass' => [
        'title' => 'Break-glass access',
        'intro' => 'Temporary access to read the data of one company. Every step is recorded and visible to the company.',
        'company_intro' => 'Platform administrators cannot see your data without break-glass access. Here you see who asked for access, when and why.',
        'empty' => 'There are no access requests yet.',
        'new' => 'Request access',
        'read_only' => 'Read-only',
        'emergency' => 'Security incident',
        'open' => 'View details',
        'refused' => 'This access is not active or does not include that area.',

        'categories' => [
            'SUPPORT' => 'Support request',
            'SECURITY_INCIDENT' => 'Security incident',
            'LEGAL' => 'Legal obligation',
            'DATA_INVESTIGATION' => 'Data investigation',
        ],

        'areas' => [
            'PEOPLE' => 'Members',
            'AUDIT' => 'Audit log',
        ],

        'states' => [
            'REQUESTED' => 'Waiting for approval',
            'APPROVED' => 'Approved, not started',
            'REJECTED' => 'Rejected',
            'LAPSED' => 'Not used in time',
            'ACTIVE' => 'In progress',
            'EXPIRED' => 'Time is up',
            'REVOKED' => 'Revoked',
            'ENDED' => 'Ended',
        ],

        'fields' => [
            'company' => 'Company',
            'company_placeholder' => 'Choose a company',
            'requester' => 'Requested by',
            'category' => 'Reason',
            'reason' => 'Explanation',
            'reason_hint' => 'The company will read this explanation. Write at least 20 characters.',
            'reference' => 'Ticket number',
            'areas' => 'Areas',
            'duration' => 'Duration in minutes',
            'duration_hint' => 'At most 60 minutes, or 30 minutes for a security incident. It cannot be extended.',
            'emergency' => 'Security incident that cannot wait',
            'emergency_hint' => 'Access starts at once without approval. The company administrators are notified immediately, and this access must be reviewed afterwards.',
            'requested_at' => 'Requested',
            'expires_at' => 'Ends',
            'ended_at' => 'Ended',
            'review' => 'Review',
            'review_note' => 'Review note',
            'status' => 'Status',
        ],

        'confirm_identity' => 'Confirm your identity',
        'code_label' => 'Code from your authenticator app or a recovery code',

        'actions' => [
            'submit' => 'Send request',
            'approve' => 'Approve',
            'reject' => 'Reject',
            'start' => 'Start access',
            'end' => 'End access',
            'revoke' => 'Revoke access',
            'review' => 'Save review',
        ],

        'waiting_for_company' => 'Waiting for a company administrator to decide. An unanswered request lapses after 24 hours.',
        'waiting_for_colleague' => 'This company has no active administrator. Another super admin must decide.',
        'needs_review' => 'This incident access has not been reviewed yet.',
        'banner' => 'You are reading the data of :company. Access ends at :time.',

        'flash' => [
            'requested' => 'The request has been sent to the company.',
            'started' => 'Access has started. The company has been notified.',
            'approved' => 'The request has been approved.',
            'rejected' => 'The request has been rejected.',
            'ended' => 'Access has ended.',
            'revoked' => 'Access has been revoked.',
            'reviewed' => 'The review has been saved.',
        ],

        'errors' => [
            'emergency_category' => 'Access without approval is only for security incidents. Choose the reason "Security incident" or clear this box.',
            'emergency_duration' => 'Security incident access lasts at most 30 minutes.',
            'emergency_unreviewed' => 'Your previous incident access to this company has not been reviewed. Send a normal request.',
        ],
    ],

    'audit' => [
        'time' => 'Time',
        'event' => 'Event',
        'actor' => 'By',
        'system' => 'System',
        'empty' => 'There are no entries yet.',
    ],

];
