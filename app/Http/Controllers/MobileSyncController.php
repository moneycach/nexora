<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use App\Models\User;

class MobileSyncController extends Controller
{
    /**
     * Generate a short-lived Handover Token for QR Code.
     * This endpoint is called by the Web Frontend (authenticated user).
     */
    public function generateToken(Request $request)
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();
        
        if (!$user) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        // Clean up old tokens for this user
        DB::table('mobile_login_tokens')
            ->where('user_id', $user->id)
            ->where(function ($query) {
                $query->where('expires_at', '<', now())
                      ->orWhere('status', '!=', 'pending');
            })
            ->delete();

        $token = Str::random(64);
        $expiresAt = now()->addMinutes(2); // 2 minutes validity

        DB::table('mobile_login_tokens')->insert([
            'token' => $token,
            'user_id' => $user->id,
            'status' => 'pending',
            'expires_at' => $expiresAt,
            'ip_address' => $request->ip(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Log::info("Mobile Sync Token generated for user ID: {$user->id}");

        activity()
            ->causedBy($user)
            ->withProperties(['ip' => $request->ip()])
            ->log('mobile_sync_token_generated');

        return response()->json([
            'token' => $token,
            'expires_at' => $expiresAt->toIso8601String(),
            'qr_data' => json_encode([
                'action' => 'mobile_sync_login',
                'token' => $token,
                'url' => route('api.mobile.sync.redeem') // Helper for mobile to know where to send
            ])
        ]);
    }

    /**
     * Redeem the Handover Token for an Access Token.
     * This endpoint is called by the Mobile App (unauthenticated).
     */
    public function redeemToken(Request $request)
    {
        $request->validate([
            'token' => 'required|string|size:64',
            'device_name' => 'required|string|max:191',
        ]);

        $handoverToken = DB::table('mobile_login_tokens')
            ->where('token', $request->token)
            ->where('status', 'pending')
            ->where('expires_at', '>', now())
            ->first();

        if (!$handoverToken) {
            Log::warning("Invalid or expired mobile sync token attempt from IP: " . $request->ip());
            return response()->json(['message' => 'Invalid or expired token'], 400);
        }

        // Token is valid. Authenticate the user.
        $user = User::find($handoverToken->user_id);

        if (!$user) {
            return response()->json(['message' => 'User not found'], 404);
        }

        // Update Handover Token status
        DB::table('mobile_login_tokens')
            ->where('id', $handoverToken->id)
            ->update([
                'status' => 'redeemed',
                'device_name' => $request->device_name,
                'updated_at' => now(),
            ]);

        // Generate Sanctum Token for Mobile App
        // NOTE: Assuming User model uses HasApiTokens
        $tokenName = 'Mobile App - ' . $request->device_name;
        $accessToken = $user->createToken($tokenName)->plainTextToken;

        Log::info("Mobile Sync Login successful for user ID: {$user->id} on device: {$request->device_name}");

        activity()
            ->causedBy($user)
            ->withProperties([
                'ip' => $request->ip(),
                'device' => $request->device_name,
                'user_agent' => $request->header('User-Agent')
            ])
            ->log('mobile_sync_token_redeemed');

        return response()->json([
            'access_token' => $accessToken,
            'token_type' => 'Bearer',
            'user' => [
                'id' => $user->id,
                'username' => $user->username,
                'email' => $user->email,
                'business_id' => $user->business_id,
            ]
        ]);
    }

    /**
     * Check the status of a Handover Token.
     * This endpoint is called by the Web Frontend (authenticated user) to poll for completion.
     */
    public function checkStatus(Request $request)
    {
        $request->validate([
            'token' => 'required|string|size:64',
        ]);

        /** @var \App\Models\User $user */
        $user = Auth::user();
        
        $token = DB::table('mobile_login_tokens')
            ->where('token', $request->token)
            ->where('user_id', $user->id)
            ->first();

        if (!$token) {
            return response()->json(['status' => 'not_found'], 404);
        }

        return response()->json(['status' => $token->status]);
    }
}
