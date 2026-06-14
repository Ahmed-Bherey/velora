<?php

namespace Tests\Feature\P0;

use App\Services\MarketplaceService;
use App\Services\DeliveryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * P0-003 — MarketplaceService PSR-4 Compliance
 *
 * Verifies that exactly one class exists per file and that both services
 * can be resolved independently from the container.
 */
class MarketplaceServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_marketplace_service_is_resolvable(): void
    {
        $service = app(MarketplaceService::class);
        $this->assertInstanceOf(MarketplaceService::class, $service);
    }

    public function test_delivery_service_is_resolvable(): void
    {
        $service = app(DeliveryService::class);
        $this->assertInstanceOf(DeliveryService::class, $service);
    }

    public function test_marketplace_service_is_not_instance_of_delivery_service(): void
    {
        $marketplace = app(MarketplaceService::class);
        $this->assertNotInstanceOf(DeliveryService::class, $marketplace);
    }

    public function test_delivery_service_is_not_instance_of_marketplace_service(): void
    {
        $delivery = app(DeliveryService::class);
        $this->assertNotInstanceOf(MarketplaceService::class, $delivery);
    }

    public function test_marketplace_service_file_contains_exactly_one_class(): void
    {
        $path    = app_path('Services/MarketplaceService.php');
        $content = file_get_contents($path);

        // Count top-level class definitions (not inside strings/comments)
        preg_match_all('/^\s*class\s+\w+/m', $content, $matches);

        $this->assertCount(
            1,
            $matches[0],
            'MarketplaceService.php must contain exactly one class definition. Found: '
                . implode(', ', $matches[0])
        );
    }

    public function test_delivery_service_file_contains_exactly_one_class(): void
    {
        $path    = app_path('Services/DeliveryService.php');
        $content = file_get_contents($path);

        preg_match_all('/^\s*class\s+\w+/m', $content, $matches);

        $this->assertCount(
            1,
            $matches[0],
            'DeliveryService.php must contain exactly one class definition.'
        );
    }

    public function test_marketplace_featured_returns_paginator(): void
    {
        $result = app(MarketplaceService::class)->featured();
        $this->assertInstanceOf(\Illuminate\Pagination\LengthAwarePaginator::class, $result);
    }

    public function test_marketplace_sponsored_returns_paginator(): void
    {
        $result = app(MarketplaceService::class)->sponsored();
        $this->assertInstanceOf(\Illuminate\Pagination\LengthAwarePaginator::class, $result);
    }
}
