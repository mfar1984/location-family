<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\LocationPing;
use App\Services\RouteHistory;
use Illuminate\Http\Request;

class LocationController extends Controller
{
    /** Last ping newer than this: the device is online. */
    private const ONLINE_MINUTES = 2;

    /** Last ping newer than this (but not online): late. Older: offline. */
    private const LATE_MINUTES = 10;

    private const HISTORY_MAX_DAYS = 7;

    /**
     * Last known location of every active device the user may see.
     *
     * GET /api/locations
     *
     * Devices stay in the list when they go offline. Devices that never sent
     * a ping are returned separately in "withoutLocation".
     */
    public function index(Request $request)
    {
        $user = $request->user();

        $devices = Device::visibleTo($user)
            ->where('is_active', true)
            ->with('user:id,name,username')
            ->addSelect(['latest_ping_id' => LocationPing::select('id')
                ->whereColumn('location_pings.device_id', 'devices.id')
                ->orderByDesc('ping_timestamp')
                ->orderByDesc('id')
                ->limit(1),
            ])
            ->orderBy('name')
            ->get();

        $pings = LocationPing::whereIn('id', $devices->pluck('latest_ping_id')->filter())
            ->get()
            ->keyBy('id');

        [$located, $unlocated] = $devices->partition(
            fn (Device $device) => $pings->has($device->latest_ping_id)
        );

        return response()->json([
            'locations' => $located
                ->map(fn (Device $device) => $this->formatLocation($device, $pings[$device->latest_ping_id], $user->isAdmin()))
                ->values(),
            'withoutLocation' => $unlocated
                ->map(fn (Device $device) => $this->formatDevice($device, $user->isAdmin()) + ['status' => 'never'])
                ->values(),
        ], 200);
    }

    /**
     * Last known location of one device.
     *
     * GET /api/locations/{deviceId}
     */
    public function show(Request $request, $deviceId)
    {
        $user = $request->user();

        // A device owned by someone else looks the same as one that does not exist.
        $device = Device::visibleTo($user)->where('device_id', $deviceId)->first();

        if (!$device) {
            return response()->json([
                'error' => true,
                'message' => 'Device not found',
                'code' => 'DEVICE_NOT_FOUND',
                'timestamp' => now()->timestamp * 1000,
            ], 404);
        }

        $latestPing = LocationPing::where('device_id', $device->id)
            ->orderByDesc('ping_timestamp')
            ->orderByDesc('id')
            ->first();

        if (!$latestPing) {
            return response()->json([
                'error' => true,
                'message' => 'No location data found for this device',
                'code' => 'NO_LOCATION_DATA',
                'timestamp' => now()->timestamp * 1000,
            ], 404);
        }

        return response()->json([
            'location' => $this->formatLocation($device, $latestPing, $user->isAdmin()),
        ], 200);
    }

    /**
     * Stops and movements of one device in a time range.
     *
     * GET /api/locations/{deviceId}/history?from=<ms>&to=<ms>
     *
     * The browser sends the limits of the chosen day in its own time zone.
     */
    public function history(Request $request, RouteHistory $history, $deviceId)
    {
        $range = $request->validate([
            'from' => 'required|integer|min:0',
            'to' => 'required|integer|gt:from',
        ]);

        if ($range['to'] - $range['from'] > self::HISTORY_MAX_DAYS * 24 * 60 * 60 * 1000) {
            return response()->json([
                'error' => true,
                'message' => 'Choose at most ' . self::HISTORY_MAX_DAYS . ' days',
                'code' => 'RANGE_TOO_LONG',
            ], 422);
        }

        $device = Device::visibleTo($request->user())->where('device_id', $deviceId)->first();

        if (!$device) {
            return response()->json([
                'error' => true,
                'message' => 'Device not found',
                'code' => 'DEVICE_NOT_FOUND',
            ], 404);
        }

        $points = LocationPing::where('device_id', $device->id)
            ->whereBetween('ping_timestamp', [$range['from'], $range['to']])
            ->orderBy('ping_timestamp')
            ->toBase()
            ->get(['latitude', 'longitude', 'accuracy', 'ping_timestamp'])
            ->map(fn ($ping) => [
                'lat' => (float) $ping->latitude,
                'lng' => (float) $ping->longitude,
                't' => (int) $ping->ping_timestamp,
                'accuracy' => $ping->accuracy === null ? null : (float) $ping->accuracy,
            ])
            ->all();

        return response()->json($history->build($points));
    }

    private function formatDevice(Device $device, bool $includeOwner): array
    {
        $data = [
            'deviceId' => $device->device_id,
            'name' => $device->name,
            'avatar' => $device->avatar_data,
            'locked' => $device->locked_at !== null,
        ];

        if ($includeOwner) {
            $data['owner'] = $device->user?->name ?: $device->user?->username;
        }

        return $data;
    }

    private function formatLocation(Device $device, LocationPing $ping, bool $includeOwner): array
    {
        $status = $this->statusFor($ping);

        return $this->formatDevice($device, $includeOwner) + [
            'latitude' => (float) $ping->latitude,
            'longitude' => (float) $ping->longitude,
            'accuracy' => $ping->accuracy,
            'batteryLevel' => $ping->battery_level,
            'signalStrength' => $ping->signal_strength,
            'microphoneStatus' => $ping->microphone_status,
            'cameraStatus' => $ping->camera_status,
            'recordingStatus' => $ping->recording_status,
            'lastUpdate' => $ping->ping_timestamp,
            'lastSeen' => $ping->received_at->getTimestampMs(),
            'status' => $status,
            'isStale' => $status !== 'online',
            'ipAddress' => $ping->ip_address,
            'deviceModel' => $ping->device_model,
            'deviceBrand' => $ping->device_brand,
            'osVersion' => $ping->os_version,
            'appVersion' => $ping->app_version,
            'serialNumber' => $ping->serial_number,
            'phoneNumber' => $ping->phone_number,
        ];
    }

    private function statusFor(LocationPing $ping): string
    {
        if ($ping->received_at >= now()->subMinutes(self::ONLINE_MINUTES)) {
            return 'online';
        }

        return $ping->received_at >= now()->subMinutes(self::LATE_MINUTES) ? 'late' : 'offline';
    }
}
