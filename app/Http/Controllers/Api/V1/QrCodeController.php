<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Models\Restaurant;
use App\Models\Table;
use App\Services\QrCodeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class QrCodeController extends Controller
{
    public function __construct(private readonly QrCodeService $qrCodeService) {}

    public function generateForTable(Request $request, Table $table): JsonResponse
    {
        $table->load('hall.branch.restaurant');
        $this->authorize('update', $table->hall->branch->restaurant);

        $qr = $this->qrCodeService->generateForTable($table);
        return ApiResponse::success($qr, 'QR code generated for table.');
    }

    public function generateForReservation(Request $request, Reservation $reservation): JsonResponse
    {
        $this->authorize('view', $reservation);
        $qr = $this->qrCodeService->generateForReservation($reservation);
        return ApiResponse::success($qr, 'QR code generated for reservation.');
    }

    public function generateForMenu(Request $request, Restaurant $restaurant): JsonResponse
    {
        $this->authorize('update', $restaurant);

        $qr = $this->qrCodeService->generateForMenu($restaurant, $request->integer('branch_id') ?: null);
        return ApiResponse::success($qr, 'Menu QR code generated.');
    }

    public function scan(string $uuid): JsonResponse
    {
        $context = $this->qrCodeService->scan($uuid);
        return ApiResponse::success($context, 'QR scanned successfully.');
    }
}
