<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\DeviceToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DeviceTokenController extends Controller
{
    /**
     * Register or refresh a device token for the authenticated user.
     * Idempotent: re-registering an existing token updates its platform and
     * marks it active (handles app reinstalls that reuse the same token).
     */
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'token'    => ['required', 'string', 'max:512'],
            'platform' => ['required', 'in:android,ios,web'],
        ]);

        DeviceToken::updateOrCreate(
            ['token' => $data['token']],
            [
                'user_id'      => $request->user()->id,
                'platform'     => $data['platform'],
                'is_active'    => true,
                'last_used_at' => now(),
            ]
        );

        return ApiResponse::success(null, 'Device token registered.');
    }

    /**
     * Deactivate a specific token (called on logout or permission revoked).
     */
    public function deregister(Request $request): JsonResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'max:512'],
        ]);

        DeviceToken::where('token', $data['token'])
            ->where('user_id', $request->user()->id)
            ->update(['is_active' => false]);

        return ApiResponse::success(null, 'Device token removed.');
    }
}
