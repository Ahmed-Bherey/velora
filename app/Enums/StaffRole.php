<?php namespace App\Enums;
enum StaffRole: string {
    case WAITER        = 'waiter';
    case CASHIER       = 'cashier';
    case KITCHEN_STAFF = 'kitchen_staff';
    case RECEPTIONIST  = 'receptionist';
    case MANAGER       = 'manager';
}
