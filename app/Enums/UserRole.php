<?php

namespace App\Enums;

enum UserRole: string
{
    case SUPER_ADMIN         = 'super-admin';
    case RESTAURANT_OWNER    = 'restaurant-owner';
    case RESTAURANT_MANAGER  = 'restaurant-manager';
    case CUSTOMER            = 'customer';

    public function label(): string
    {
        return match($this) {
            self::SUPER_ADMIN        => 'Super Admin',
            self::RESTAURANT_OWNER   => 'Restaurant Owner',
            self::RESTAURANT_MANAGER => 'Restaurant Manager',
            self::CUSTOMER           => 'Customer',
        };
    }

    public static function staffRoles(): array
    {
        return [
            self::RESTAURANT_OWNER->value,
            self::RESTAURANT_MANAGER->value,
        ];
    }
}
