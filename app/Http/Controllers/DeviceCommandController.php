<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\DeviceCommand;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Lock, unlock and alarm requests from the website or the parent app.
 * The phone collects them when it checks in (every 30 seconds).
 */
class DeviceCommandController extends Controller
{
    /**
     * POST /api/devices/{deviceId}/commands  {type, message?}
     */
    public function store(Request $request, $deviceId)
    {
        $data = $request->validate([
            'type' => 'required|string|in:' . implode(',', DeviceCommand::TYPES),
            'message' => 'nullable|string|max:200',
        ]);

        $device = Device::visibleTo($request->user())->where('device_id', $deviceId)->first();

        if (!$device) {
            return $this->notFound();
        }

        $command = DB::transaction(function () use ($device, $data, $request) {
            // A newer request replaces a waiting one of the same kind or its opposite
            $device->commands()
                ->where('status', 'pending')
                ->whereIn('type', [$data['type'], DeviceCommand::OPPOSITES[$data['type']]])
                ->update(['status' => 'cancelled']);

            if ($data['type'] === DeviceCommand::LOCK) {
                $device->update(['locked_at' => now()]);
            } elseif ($data['type'] === DeviceCommand::UNLOCK) {
                $device->update(['locked_at' => null]);
            }

            return $device->commands()->create([
                'type' => $data['type'],
                'message' => $data['message'] ?? null,
                'status' => 'pending',
                'requested_by' => $request->user()->id,
            ]);
        });

        return response()->json([
            'success' => true,
            'command' => $command->toApi(),
            'locked' => $device->locked_at !== null,
        ], 201);
    }

    /**
     * Latest requests for one phone and whether it is locked.
     *
     * GET /api/devices/{deviceId}/commands
     */
    public function index(Request $request, $deviceId)
    {
        $device = Device::visibleTo($request->user())->where('device_id', $deviceId)->first();

        if (!$device) {
            return $this->notFound();
        }

        return response()->json([
            'locked' => $device->locked_at !== null,
            'lockedAt' => $device->locked_at?->getTimestampMs(),
            'commands' => $device->commands()->latest('id')->limit(5)->get()
                ->map(fn (DeviceCommand $command) => $command->toApi()),
        ]);
    }

    /**
     * Unlock on the phone itself with the family's app password.
     *
     * POST /api/devices/{deviceId}/unlock  {app_password}
     *
     * Public like the other phone endpoints; rate limited. An unknown phone gets
     * the same answer as a wrong password.
     */
    public function unlockWithPassword(Request $request, $deviceId)
    {
        $request->validate(['app_password' => 'required|string|max:100']);

        $device = Device::with('user')->where('device_id', $deviceId)->first();

        if (!$device || !$device->user?->checkAppPassword($request->app_password)) {
            return response()->json([
                'error' => true,
                'message' => 'Wrong password',
                'code' => 'WRONG_APP_PASSWORD',
            ], 403);
        }

        DB::transaction(function () use ($device) {
            $device->commands()
                ->where('status', 'pending')
                ->whereIn('type', [DeviceCommand::LOCK, DeviceCommand::UNLOCK])
                ->update(['status' => 'cancelled']);
            $device->update(['locked_at' => null]);
        });

        return response()->json(['success' => true, 'locked' => false]);
    }

    /**
     * Requests for the phone, handed out once. Called from checkUpdates.
     *
     * @return array<int, array>
     */
    public static function collectFor(Device $device): array
    {
        return DB::transaction(function () use ($device) {
            $pending = $device->commands()
                ->where('status', 'pending')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($pending->isEmpty()) {
                return [];
            }

            DeviceCommand::whereIn('id', $pending->pluck('id'))
                ->update(['status' => 'delivered', 'delivered_at' => now()]);

            $alarmCutoff = now()->subMinutes(DeviceCommand::ALARM_VALID_MINUTES);

            return $pending
                // Do not start ringing a phone long after it was asked for
                ->reject(fn (DeviceCommand $c) => $c->type === DeviceCommand::ALARM && $c->created_at < $alarmCutoff)
                ->map(fn (DeviceCommand $c) => ['id' => $c->id, 'type' => $c->type, 'message' => $c->message])
                ->values()
                ->all();
        });
    }

    private function notFound()
    {
        return response()->json([
            'error' => true,
            'message' => 'Device not found',
            'code' => 'DEVICE_NOT_FOUND',
        ], 404);
    }
}
