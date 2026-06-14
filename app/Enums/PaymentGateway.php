<?php namespace App\Enums;
enum PaymentGateway: string {
    case PAYMOB = 'paymob';
    case STRIPE = 'stripe';
    case FAWRY  = 'fawry';
    case CASH   = 'cash';
}
