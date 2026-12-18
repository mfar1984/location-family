<?php

namespace App\Http\Controllers;

use App\Models\Device;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class DeviceController extends Controller
{
    /**
     * Register a new device with name and device_id
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function register(Request $request)
    {
        $request->validate([
            'name' => 'required|string|min:1|max:255',
            'device_id' => 'required|string|unique:devices,device_id',
            'avatar_type' => 'nullable|in:icon,upload',
            'avatar_value' => 'nullable|string',
            'avatar_file' => 'nullable|image|max:2048', // 2MB max
        ]);

        // Get authenticated user (web or sanctum)
        $user = null;
        if (auth()->guard('web')->check()) {
            $user = auth()->guard('web')->user();
        } elseif (auth()->guard('sanctum')->check()) {
            $user = auth()->guard('sanctum')->user();
        }
        
        if (!$user) {
            return response()->json([
                'error' => true,
                'message' => 'Unauthorized',
                'code' => 'UNAUTHORIZED',
            ], 401);
        }

        // Check device limit (max 10 devices per user)
        $deviceCount = Device::where('user_id', $user->id)->count();
        if ($deviceCount >= 10) {
            return response()->json([
                'error' => true,
                'message' => 'Device limit reached. Maximum 10 devices per account.',
                'code' => 'DEVICE_LIMIT_REACHED',
                'current_count' => $deviceCount,
                'max_limit' => 10,
            ], 403);
        }

        // Handle avatar upload
        $avatarType = $request->avatar_type ?? 'icon';
        $avatarValue = $request->avatar_value ?? 'person'; // default icon
        
        if ($request->hasFile('avatar_file')) {
            $path = $request->file('avatar_file')->store('avatars', 'public');
            $avatarType = 'upload';
            $avatarValue = $path;
        }

        $device = Device::create([
            'device_id' => $request->device_id,
            'name' => $request->name,
            'user_id' => $user->id,
            'avatar_type' => $avatarType,
            'avatar_value' => $avatarValue,
            'registered_at' => now(),
            'is_active' => true,
        ]);

        return response()->json([
            'deviceId' => $device->device_id,
            'name' => $device->name,
            'registered' => true,
        ], 201);
    }

    /**
     * List the registered devices the user may see
     * 
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request)
    {
        $devices = Device::visibleTo($request->user())
            ->where('is_active', true)
            ->orderBy('registered_at', 'desc')
            ->get(['id', 'device_id', 'name', 'registered_at', 'last_seen', 'is_active']);

        return response()->json([
            'devices' => $devices,
        ], 200);
    }

    /**
     * Trigger manual update for a specific device
     * 
     * @param string $deviceId
     * @return \Illuminate\Http\JsonResponse
     */
    public function triggerUpdate(Request $request, $deviceId)
    {
        $device = Device::visibleTo($request->user())->where('device_id', $deviceId)->first();

        if (!$device) {
            return response()->json([
                'error' => true,
                'message' => 'Device not found',
                'code' => 'DEVICE_NOT_FOUND',
                'timestamp' => now()->timestamp * 1000,
            ], 404);
        }

        // Store update request in cache with 5 minute expiration
        // The device will poll this endpoint to check for pending updates
        $cacheKey = "manual_update:{$deviceId}";
        \Cache::put($cacheKey, [
            'device_id' => $deviceId,
            'requested_at' => now()->timestamp * 1000,
            'status' => 'pending',
        ], now()->addMinutes(5));

        return response()->json([
            'success' => true,
            'message' => 'Manual update request sent',
            'deviceId' => $deviceId,
        ], 200);
    }

    /**
     * Check for pending update requests for a device
     *
     * @param string $deviceId
     * @return \Illuminate\Http\JsonResponse
     */
    public function checkUpdates($deviceId)
    {
        // Find the device by device_id
        $device = Device::where('device_id', $deviceId)->first();

        if (!$device) {
            return response()->json([
                'error' => true,
                'message' => 'Device not found',
                'code' => 'DEVICE_NOT_FOUND',
                'timestamp' => now()->timestamp * 1000,
            ], 404);
        }

        // Lock, unlock and alarm requests, plus whether the phone should be locked now
        $extra = [
            'commands' => DeviceCommandController::collectFor($device),
            'locked' => $device->locked_at !== null,
        ];

        // Check for pending update request in cache
        $cacheKey = "manual_update:{$deviceId}";
        $updateRequest = \Cache::get($cacheKey);

        if ($updateRequest && $updateRequest['status'] === 'pending') {
            // Clear the request after device retrieves it
            \Cache::forget($cacheKey);

            return response()->json([
                'updateRequested' => true,
                'requestedAt' => $updateRequest['requested_at'],
            ] + $extra, 200);
        }

        // No pending update request
        return response()->json([
            'updateRequested' => false,
        ] + $extra, 200);
    }

    /**
     * Check an uninstall verification code entered on the device.
     *
     * POST /api/devices/{deviceId}/verify-code
     *
     * Public because the app has no login; the route is rate limited. An
     * unknown device gets the same answer as a wrong code.
     */
    public function verifyCode(Request $request, $deviceId)
    {
        $request->validate([
            'verification_code' => 'required|string|size:8',
        ]);

        $device = Device::where('device_id', $deviceId)->first();

        if (!$device
            || !$device->verification_code
            || !hash_equals($device->verification_code, $request->verification_code)) {
            return response()->json([
                'error' => true,
                'message' => 'Invalid verification code',
                'code' => 'INVALID_CODE',
            ], 400);
        }

        if (!$device->isVerificationCodeValid($request->verification_code)) {
            return response()->json([
                'error' => true,
                'message' => 'Verification code has expired',
                'code' => 'CODE_EXPIRED',
            ], 400);
        }

        return response()->json([
            'success' => true,
            'message' => 'Verification code accepted',
        ], 200);
    }

    /**
     * Get available avatar icons
     * 
     * @return \Illuminate\Http\JsonResponse
     */
    public function getAvatarIcons()
    {
        $iconsPath = public_path('avatars/icons.json');
        
        if (!file_exists($iconsPath)) {
            return response()->json([
                'error' => true,
                'message' => 'Icons file not found',
            ], 404);
        }
        
        $icons = json_decode(file_get_contents($iconsPath), true);
        
        return response()->json($icons, 200);
    }

    /**
     * Register a new device using license key (for Android app)
     * No login required - just license key + device name
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function registerWithLicense(Request $request)
    {
        $request->validate([
            'license_key' => 'required|string|size:14', // Format: XXXX-XXXX-XXXX
            'name' => 'required|string|min:1|max:255',
            'avatar_type' => 'nullable|in:icon,upload',
            'avatar_value' => 'nullable|string',
            'hardware_id' => 'nullable|string|max:64',
            'app_password' => 'nullable|string|max:100',
        ]);

        // Find user by license key
        $user = \App\Models\User::where('license_key', $request->license_key)->first();

        if (!$user) {
            return response()->json([
                'error' => true,
                'message' => 'Invalid license key',
                'code' => 'INVALID_LICENSE_KEY',
            ], 404);
        }

        // Every phone is set up with the password the family chose on the website
        if (!$user->hasAppPassword()) {
            return response()->json([
                'error' => true,
                'message' => 'Set an app password on the website first (Profile, Settings)',
                'code' => 'APP_PASSWORD_NOT_SET',
            ], 403);
        }

        if (!$user->checkAppPassword($request->app_password)) {
            return response()->json([
                'error' => true,
                'message' => 'Wrong app password',
                'code' => 'WRONG_APP_PASSWORD',
            ], 403);
        }

        // Same phone registered before (app reinstalled): keep its record and history
        $existing = $request->filled('hardware_id')
            ? Device::where('user_id', $user->id)->where('hardware_id', $request->hardware_id)->first()
            : null;

        if ($existing) {
            $existing->update([
                'name' => $request->name,
                'avatar_type' => $request->avatar_type ?? $existing->avatar_type,
                'avatar_value' => $request->avatar_value ?? $existing->avatar_value,
                'is_active' => true,
            ]);

            return $this->registeredResponse($user, $existing);
        }

        // Check device limit (max 10 devices per user)
        $deviceCount = Device::where('user_id', $user->id)->count();
        if ($deviceCount >= 10) {
            return response()->json([
                'error' => true,
                'message' => 'Device limit reached for this license key. Maximum 10 devices.',
                'code' => 'DEVICE_LIMIT_REACHED',
                'current_count' => $deviceCount,
                'max_limit' => 10,
            ], 403);
        }

        // Generate unique device_id. The name is slugged because the ID is used in URLs.
        $slug = Str::slug($request->name) ?: 'user';
        $deviceId = 'device-' . $slug . '-' . time() . rand(100, 999);
        
        // Check if device_id already exists (unlikely but possible)
        while (Device::where('device_id', $deviceId)->exists()) {
            $deviceId = 'device-' . $slug . '-' . time() . rand(100, 999);
        }

        // Handle avatar
        $avatarType = $request->avatar_type ?? 'icon';
        $avatarValue = $request->avatar_value ?? 'person'; // default icon

        $device = Device::create([
            'device_id' => $deviceId,
            'hardware_id' => $request->hardware_id,
            'name' => $request->name,
            'user_id' => $user->id,
            'avatar_type' => $avatarType,
            'avatar_value' => $avatarValue,
            'registered_at' => now(),
            'is_active' => true,
        ]);

        return $this->registeredResponse($user, $device);
    }

    private function registeredResponse(\App\Models\User $user, Device $device)
    {
        // One token per device: a new registration replaces the old one
        $user->tokens()->where('name', 'device-token-' . $device->device_id)->delete();
        $token = $user->createToken('device-token-' . $device->device_id)->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Device registered successfully',
            'token' => $token,
            'device' => [
                'device_id' => $device->device_id,
                'name' => $device->name,
                'avatar_type' => $device->avatar_type,
                'avatar_value' => $device->avatar_value,
                'registered_at' => $device->registered_at->toIso8601String(),
            ],
            'user' => [
                'name' => $user->name,
                'license_key' => $user->license_key,
                'devices_count' => $user->devices()->count(),
                'devices_limit' => 10,
            ],
        ], 201);
    }

    /**
     * Get authentication token using license key and device ID
     * This allows devices to authenticate without username/password
     * 
     * POST /api/devices/get-token
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getToken(Request $request)
    {
        $request->validate([
            'license_key' => 'required|string|size:14',
            'device_id' => 'required|string',
        ]);

        // Find user by license key
        $user = \App\Models\User::where('license_key', $request->license_key)->first();

        if (!$user) {
            return response()->json([
                'error' => true,
                'message' => 'Invalid license key',
                'code' => 'INVALID_LICENSE_KEY',
            ], 404);
        }

        // Check if user is approved and not suspended
        if (!$user->approved) {
            return response()->json([
                'error' => true,
                'message' => 'User account not approved',
                'code' => 'USER_NOT_APPROVED',
            ], 403);
        }

        if ($user->suspended) {
            return response()->json([
                'error' => true,
                'message' => 'User account suspended',
                'code' => 'USER_SUSPENDED',
            ], 403);
        }

        // Verify device belongs to this user
        $device = Device::where('device_id', $request->device_id)
            ->where('user_id', $user->id)
            ->first();

        if (!$device) {
            return response()->json([
                'error' => true,
                'message' => 'Device not found or does not belong to this license key',
                'code' => 'DEVICE_NOT_FOUND',
            ], 404);
        }

        // Create token for this user
        $token = $user->createToken('device-token-' . $device->device_id)->plainTextToken;

        return response()->json([
            'success' => true,
            'token' => $token,
            'device_id' => $device->device_id,
            'device_name' => $device->name,
        ], 200);
    }

    /**
     * Cleanup inactive devices (Admin only)
     * 
     * POST /api/admin/devices/cleanup-inactive
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function cleanupInactive(Request $request)
    {
        // Check if user is admin
        $user = null;
        if (auth()->guard('web')->check()) {
            $user = auth()->guard('web')->user();
        } elseif (auth()->guard('sanctum')->check()) {
            $user = auth()->guard('sanctum')->user();
        }
        
        if (!$user || !$user->isAdmin()) {
            return response()->json([
                'error' => true,
                'message' => 'Unauthorized. Admin access required.',
                'code' => 'UNAUTHORIZED',
            ], 403);
        }
        
        $request->validate([
            'days' => 'nullable|integer|min:1|max:365',
            'delete' => 'nullable|boolean',
        ]);
        
        $days = $request->input('days', 7);
        $shouldDelete = $request->input('delete', false);
        
        $cutoffDate = now()->subDays($days);
        
        // Get all active devices
        $activeDevices = Device::where('is_active', true)->get();
        
        $inactiveDevices = [];
        
        foreach ($activeDevices as $device) {
            if ($device->isInactive($days)) {
                $lastPingTime = $device->getLastPingTime();
                $inactiveDevices[] = [
                    'device_id' => $device->device_id,
                    'name' => $device->name,
                    'user_email' => $device->user->email ?? 'N/A',
                    'last_seen' => $lastPingTime ? $lastPingTime->toIso8601String() : null,
                ];
                
                if ($shouldDelete) {
                    // Delete location pings first
                    \App\Models\LocationPing::where('device_id', $device->id)->delete();
                    $device->delete();
                } else {
                    // Mark as inactive
                    $device->is_active = false;
                    $device->save();
                }
            }
        }
        
        return response()->json([
            'success' => true,
            'message' => $shouldDelete 
                ? 'Inactive devices deleted successfully' 
                : 'Inactive devices marked as inactive',
            'days' => $days,
            'action' => $shouldDelete ? 'deleted' : 'marked_inactive',
            'devices_processed' => count($inactiveDevices),
            'devices' => $inactiveDevices,
        ], 200);
    }
}
