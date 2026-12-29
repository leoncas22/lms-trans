<?php

namespace App\Enums;

enum AuditEvent: string
{
    case LoginSucceeded = 'auth.login_succeeded';
    case LoginFailed = 'auth.login_failed';
    case LoginThrottled = 'auth.login_throttled';
    case LoggedOut = 'auth.logged_out';
    case PasswordReset = 'auth.password_reset';
    case EmailVerified = 'auth.email_verified';
    case SessionsRevoked = 'auth.sessions_revoked';
    case TwoFactorEnabled = 'two_factor.enabled';
    case TwoFactorDisabled = 'two_factor.disabled';
    case TwoFactorFailed = 'two_factor.failed';
    case RecoveryCodeUsed = 'two_factor.recovery_code_used';
    case RecoveryCodesRegenerated = 'two_factor.recovery_codes_regenerated';
    case AccountLocked = 'account.locked';
    case AccountLockEscalated = 'account.lock_escalated';
    case AccountUnlocked = 'account.unlocked';
    case AccountCreated = 'account.created';
    case ProfileUpdated = 'account.profile_updated';
    case EmailChangeRequested = 'account.email_change_requested';
    case EmailChanged = 'account.email_changed';
    case PasswordChanged = 'account.password_changed';
    case PlatformRoleGranted = 'platform_role.granted';
    case CompanyCreated = 'company.created';
    case CompanyUpdated = 'company.updated';
    case CompanyStatusChanged = 'company.status_changed';
    case CompanyLogoChanged = 'company.logo_changed';
    case LastAdministratorLocked = 'company.last_administrator_locked';
    case MembershipCreated = 'membership.created';
    case MembershipSuspended = 'membership.suspended';
    case MembershipReactivated = 'membership.reactivated';
    case MembershipRolesChanged = 'membership.roles_changed';
    case MembershipUpdated = 'membership.updated';
    case InvitationCreated = 'invitation.created';
    case InvitationResent = 'invitation.resent';
    case InvitationRevoked = 'invitation.revoked';
    case InvitationAccepted = 'invitation.accepted';
    case DepartmentCreated = 'department.created';
    case DepartmentUpdated = 'department.updated';
    case DepartmentArchived = 'department.archived';
    case DepartmentRestored = 'department.restored';
    case PositionCreated = 'position.created';
    case PositionUpdated = 'position.updated';
    case PositionArchived = 'position.archived';
    case PositionRestored = 'position.restored';
    case CompanySelected = 'company.selected';
    case CompanySwitched = 'company.switched';
    case CompanyAccessRefused = 'company.access_refused';
    case BreakGlassRequested = 'break_glass.requested';
    case BreakGlassApproved = 'break_glass.approved';
    case BreakGlassRejected = 'break_glass.rejected';
    case BreakGlassStarted = 'break_glass.started';
    case BreakGlassViewed = 'break_glass.viewed';
    case BreakGlassRefused = 'break_glass.refused';
    case BreakGlassEnded = 'break_glass.ended';
    case BreakGlassRevoked = 'break_glass.revoked';
    case BreakGlassExpired = 'break_glass.expired';
    case BreakGlassReviewed = 'break_glass.reviewed';

    public function label(): string
    {
        return __('audit.events')[$this->value] ?? $this->value;
    }
}
