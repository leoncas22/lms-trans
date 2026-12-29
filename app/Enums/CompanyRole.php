<?php

namespace App\Enums;

enum CompanyRole: string
{
    case CompanyAdmin = 'COMPANY_ADMIN';
    case Trainer = 'TRAINER';
    case Employee = 'EMPLOYEE';

    public function label(): string
    {
        return __('companies.roles.'.$this->value);
    }

    /**
     * @return list<CompanyPermission>
     */
    public function permissions(): array
    {
        return match ($this) {
            self::CompanyAdmin => CompanyPermission::cases(),
            self::Trainer, self::Employee => [CompanyPermission::ViewOwnMembership],
        };
    }

    /**
     * The roles a company administrator may give. Only a super admin gives or takes COMPANY_ADMIN.
     *
     * @return list<self>
     */
    public static function assignableByCompany(): array
    {
        return [self::Trainer, self::Employee];
    }
}
