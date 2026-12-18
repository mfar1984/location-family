<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeviceCommand extends Model
{
    public const LOCK = 'lock';
    public const UNLOCK = 'unlock';
    public const ALARM = 'alarm';
    public const STOP_ALARM = 'stop_alarm';

    public const TYPES = [self::LOCK, self::UNLOCK, self::ALARM, self::STOP_ALARM];

    /** A command cancels a waiting command of its opposite. */
    public const OPPOSITES = [
        self::LOCK => self::UNLOCK,
        self::UNLOCK => self::LOCK,
        self::ALARM => self::STOP_ALARM,
        self::STOP_ALARM => self::ALARM,
    ];

    /** An alarm the phone collects later than this is not played any more. */
    public const ALARM_VALID_MINUTES = 10;

    protected $fillable = ['device_id', 'type', 'message', 'status', 'requested_by', 'delivered_at'];

    protected $casts = ['delivered_at' => 'datetime'];

    public function device()
    {
        return $this->belongsTo(Device::class);
    }

    public function toApi(): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'message' => $this->message,
            'status' => $this->status,
            'requestedAt' => $this->created_at?->getTimestampMs(),
            'deliveredAt' => $this->delivered_at?->getTimestampMs(),
        ];
    }
}
