<?php

namespace App\Services;

use App\Models\LoyaltyAccount;
use App\Models\Order;
use App\Models\User;

class LoyaltyService
{
    private const POINTS_PER_CURRENCY_UNIT = 1; // 1 point per EGP

    public function getOrCreateAccount(User $customer): LoyaltyAccount
    {
        return LoyaltyAccount::firstOrCreate(
            ['customer_id' => $customer->id],
            ['total_points' => 0, 'available_points' => 0, 'lifetime_points' => 0, 'tier' => 'bronze']
        );
    }

    public function awardOrderPoints(Order $order): void
    {
        $account = $this->getOrCreateAccount($order->customer);
        $points  = (int) floor($order->total * self::POINTS_PER_CURRENCY_UNIT * $account->tier->pointsMultiplier());

        if ($points > 0) {
            $account->addPoints(
                $points,
                'earned',
                "Order #{$order->order_number} — {$order->total} EGP",
                $order->id
            );
        }
    }

    public function redeemPoints(User $customer, int $points): float
    {
        $account = $this->getOrCreateAccount($customer);
        $account->redeemPoints($points);

        // 100 points = 10 EGP (10% rate)
        return $points / 10;
    }

    public function getAccountDetails(User $customer): array
    {
        $account = $this->getOrCreateAccount($customer);

        return [
            'account'      => $account,
            'next_tier'    => $this->getNextTierInfo($account),
            'transactions' => $account->transactions()->latest()->limit(10)->get(),
        ];
    }

    private function getNextTierInfo(LoyaltyAccount $account): ?array
    {
        $tiers = [
            ['name' => 'silver',   'min' => 500],
            ['name' => 'gold',     'min' => 2000],
            ['name' => 'platinum', 'min' => 5000],
        ];

        foreach ($tiers as $tier) {
            if ($account->lifetime_points < $tier['min']) {
                return [
                    'tier'         => $tier['name'],
                    'points_needed'=> $tier['min'] - $account->lifetime_points,
                ];
            }
        }

        return null; // Already platinum
    }
}
