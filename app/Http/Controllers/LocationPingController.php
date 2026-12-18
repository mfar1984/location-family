<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\LocationPing;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LocationPingController extends Controller
{
    private const PING_RULES = [
        'latitude' => 'required|numeric|min:-90|max:90',
        'longitude' => 'required|numeric|min:-180|max:180',
        'accuracy' => 'nullable|numeric|min:0',
        'speed' => 'nullable|numeric|min:0',
        'batteryLevel' => 'required|integer|min:0|max:100',
        'signalStrength' => 'nullable|integer',
        'microphoneStatus' => 'nullable|boolean',
        'cameraStatus' => 'nullable|boolean',
        'recordingStatus' => 'nullable|boolean',
        'timestamp' => 'required|integer',
    ];

    private const DEVICE_RULES = [
        'licenseKey' => 'required|string',
        'deviceId' => 'required|string',
        'deviceModel' => 'nullable|string|max:255',
        'deviceBrand' => 'nullable|string|max:255',
        'osVersion' => 'nullable|string|max:255',
        'appVersion' => 'nullable|string|max:255',
        'serialNumber' => 'nullable|string|max:255',
        'phoneNumber' => 'nullable|string|max:255',
    ];

    /**
     * Receive one ping.
     *
     * POST /api/pings
     */
    public function store(Request $request)
    {
        $request->validate(self::DEVICE_RULES + self::PING_RULES + ['name' => 'required|string|min:1']);

        $device = $this->authorizedDevice($request);
        if ($device instanceof JsonResponse) {
            return $device;
        }

        $ids = $this->savePings($request, $device, [$request->all()]);

        return response()->json([
            'success' => true,
            'ping_id' => $ids[0],
        ], 201);
    }

    /**
     * Receive several pings at once, such as a route recorded without internet.
     *
     * POST /api/pings/batch
     */
    public function storeBatch(Request $request)
    {
        $rules = self::DEVICE_RULES + ['pings' => 'required|array|min:1|max:200'];
        foreach (self::PING_RULES as $field => $rule) {
            $rules["pings.*.$field"] = $rule;
        }
        $request->validate($rules);

        $device = $this->authorizedDevice($request);
        if ($device instanceof JsonResponse) {
            return $device;
        }

        $ids = $this->savePings($request, $device, $request->input('pings'));

        return response()->json([
            'success' => true,
            'saved' => count($ids),
        ], 201);
    }

    /** The device the request may write to, or the error response. */
    private function authorizedDevice(Request $request): Device|JsonResponse
    {
        $device = Device::with('user')->where('device_id', $request->deviceId)->first();

        if (!$device) {
            return $this->error('Device not found', 'DEVICE_NOT_FOUND', 404);
        }
        if (!$device->user || $device->user->license_key !== $request->licenseKey) {
            return $this->error('Invalid license key', 'INVALID_LICENSE_KEY', 403);
        }
        if (!$device->user->approved) {
            return $this->error('User account not approved', 'USER_NOT_APPROVED', 403);
        }
        // A suspended account keeps its phones reporting: suspension only
        // stops the parent signing in to the website and parent app.

        return $device;
    }

    /** Save pings; the same ping sent twice (a retry) is stored once. */
    private function savePings(Request $request, Device $device, array $pings): array
    {
        return DB::transaction(function () use ($request, $device, $pings) {
            $now = now();
            $nowMs = $now->getTimestampMs();

            $ids = array_map(fn (array $ping) => LocationPing::updateOrCreate([
                'device_id' => $device->id,
                // A phone clock set in the future would pin this ping as "latest" forever
                'ping_timestamp' => $ping['timestamp'] > $nowMs + 5 * 60 * 1000 ? $nowMs : $ping['timestamp'],
            ], [
                'name' => $device->name,
                'latitude' => $ping['latitude'],
                'longitude' => $ping['longitude'],
                'accuracy' => $ping['accuracy'] ?? null,
                'speed' => $ping['speed'] ?? null,
                'battery_level' => $ping['batteryLevel'],
                'signal_strength' => $ping['signalStrength'] ?? null,
                'microphone_status' => $ping['microphoneStatus'] ?? null,
                'camera_status' => $ping['cameraStatus'] ?? null,
                'recording_status' => $ping['recordingStatus'] ?? null,
                'received_at' => $now,
                'ip_address' => $request->ip(),
                'device_model' => $request->deviceModel,
                'device_brand' => $request->deviceBrand,
                'os_version' => $request->osVersion,
                'app_version' => $request->appVersion,
                'serial_number' => $request->serialNumber,
                'phone_number' => $request->phoneNumber,
            ])->id, $pings);

            // A device that reports again is active, even after the inactivity cleanup
            $device->update([
                'last_seen' => $now,
                'is_active' => true,
            ]);

            return $ids;
        });
    }

    private function error(string $message, string $code, int $status): JsonResponse
    {
        return response()->json([
            'error' => true,
            'message' => $message,
            'code' => $code,
            'timestamp' => now()->timestamp * 1000,
        ], $status);
    }
}
