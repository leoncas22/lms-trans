<?php

namespace App\Enums;

/** What the fixed roles allow. Policies ask for these, so the list shown to an administrator is the real one. */
enum CompanyPermission: string
{
    case ViewOwnMembership = 'VIEW_OWN_MEMBERSHIP';
    case ViewMembers = 'VIEW_MEMBERS';
    case ManageMembers = 'MANAGE_MEMBERS';
    case InviteMembers = 'INVITE_MEMBERS';
    case AssignRoles = 'ASSIGN_ROLES';
    case ManageDepartments = 'MANAGE_DEPARTMENTS';
    case ManagePositions = 'MANAGE_POSITIONS';
    case ViewAuditLog = 'VIEW_AUDIT_LOG';
    case DecideBreakGlass = 'DECIDE_BREAK_GLASS';

    public function label(): string
    {
        return __('companies.permissions.'.$this->value);
    }
}
