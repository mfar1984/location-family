<?php

namespace App\Services;

/**
 * Turns a time-ordered list of pings into stops and movements.
 *
 * Points are arrays: ['lat' => float, 'lng' => float, 't' => int (ms), 'accuracy' => ?float]
 */
class RouteHistory
{
    /** Points this close together count as the same place (GPS drifts while still). */
    private const STOP_RADIUS_M = 75;

    /** Staying this long in one place is a stop. */
    private const STOP_MIN_MS = 5 * 60 * 1000;

    /** Points less accurate than this would draw false detours. */
    private const MAX_ACCURACY_M = 100;

    /** No data for this long while moving: that part of the route is a guess. */
    private const GAP_MS = 5 * 60 * 1000;

    public function build(array $points): array
    {
        $points = array_values(array_filter(
            $points,
            fn ($p) => $p['accuracy'] === null || $p['accuracy'] <= self::MAX_ACCURACY_M
        ));

        $segments = $this->connect($this->split($points));
        $distance = 0;
        foreach ($segments as $segment) {
            $distance += $segment['distance'] ?? 0;
        }

        return ['segments' => $segments, 'distance' => (int) round($distance)];
    }

    /** Split points into stops and the loose points between them. */
    private function split(array $points): array
    {
        $parts = [];
        $count = count($points);

        for ($i = 0; $i < $count;) {
            [$end, $center] = $this->stayFrom($points, $i);

            if ($points[$end]['t'] - $points[$i]['t'] >= self::STOP_MIN_MS) {
                $stop = [
                    'type' => 'stop', 'lat' => $center[0], 'lng' => $center[1],
                    'start' => $points[$i]['t'], 'end' => $points[$end]['t'],
                ];

                if ($this->isSamePlace($parts, $stop)) {
                    // Drifted out for a moment and came back: still one stop
                    if (end($parts)['type'] === 'points') {
                        array_pop($parts);
                    }
                    $parts[count($parts) - 1]['end'] = $stop['end'];
                } else {
                    $parts[] = $stop;
                }
                $i = $end + 1;
                continue;
            }

            if ($parts && end($parts)['type'] === 'points') {
                $parts[count($parts) - 1]['points'][] = $points[$i];
            } else {
                $parts[] = ['type' => 'points', 'points' => [$points[$i]]];
            }
            $i++;
        }

        return $parts;
    }

    /** Last index that still belongs to the place where $start is, and that place's centre. */
    private function stayFrom(array $points, int $start): array
    {
        $lat = $points[$start]['lat'];
        $lng = $points[$start]['lng'];
        $end = $start;
        $n = 1;

        for ($j = $start + 1; $j < count($points); $j++) {
            if (self::metres($lat, $lng, $points[$j]['lat'], $points[$j]['lng']) > self::STOP_RADIUS_M) {
                // Ignore a single stray fix
                $next = $points[$j + 1] ?? null;
                if ($next && self::metres($lat, $lng, $next['lat'], $next['lng']) <= self::STOP_RADIUS_M) {
                    continue;
                }
                break;
            }

            $n++;
            $lat += ($points[$j]['lat'] - $lat) / $n;
            $lng += ($points[$j]['lng'] - $lng) / $n;
            $end = $j;
        }

        return [$end, [$lat, $lng]];
    }

    private function isSamePlace(array $parts, array $stop): bool
    {
        $last = array_pop($parts);
        $between = [];
        if ($last && $last['type'] === 'points') {
            $between = $last['points'];
            $last = array_pop($parts);
        }

        if (!$last || self::metres($last['lat'], $last['lng'], $stop['lat'], $stop['lng']) > self::STOP_RADIUS_M) {
            return false;
        }

        foreach ($between as $p) {
            if (self::metres($last['lat'], $last['lng'], $p['lat'], $p['lng']) > 2 * self::STOP_RADIUS_M) {
                return false;
            }
        }

        return true;
    }

    /** Make movements start and finish at the neighbouring stops. */
    private function connect(array $parts): array
    {
        $segments = [];
        $previousStop = null;

        foreach ($parts as $index => $part) {
            if ($part['type'] === 'points') {
                $next = $parts[$index + 1] ?? null;
                $segments[] = $this->movement($previousStop, $part['points'], $next);
                $previousStop = null;
                continue;
            }

            if ($previousStop) {
                $segments[] = $this->movement($previousStop, [], $part);
            }
            $segments[] = $part;
            $previousStop = $part;
        }

        return array_values(array_filter($segments));
    }

    private function movement(?array $from, array $points, ?array $to): ?array
    {
        $path = array_map(fn ($p) => [$p['lat'], $p['lng'], $p['t']], $points);
        if ($from) {
            array_unshift($path, [$from['lat'], $from['lng'], $from['end']]);
        }
        if ($to) {
            $path[] = [$to['lat'], $to['lng'], $to['start']];
        }
        if (count($path) < 2) {
            return null;
        }

        // Never left the starting point: a short stay, or drift next to a stop
        $furthest = max(array_map(fn ($p) => self::metres($path[0][0], $path[0][1], $p[0], $p[1]), $path));
        if ($furthest <= self::STOP_RADIUS_M) {
            return $from || $to ? null : [
                'type' => 'stop', 'lat' => $path[0][0], 'lng' => $path[0][1],
                'start' => $path[0][2], 'end' => $path[count($path) - 1][2],
            ];
        }

        $distance = 0;
        $hasGap = false;
        for ($i = 1; $i < count($path); $i++) {
            $distance += self::metres($path[$i - 1][0], $path[$i - 1][1], $path[$i][0], $path[$i][1]);
            $hasGap = $hasGap || $path[$i][2] - $path[$i - 1][2] > self::GAP_MS;
        }

        return [
            'type' => 'move',
            'start' => $path[0][2],
            'end' => $path[count($path) - 1][2],
            'distance' => (int) round($distance),
            'hasGap' => $hasGap,
            'path' => $path,
        ];
    }

    public static function metres(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return 6371000 * 2 * asin(min(1, sqrt($a)));
    }
}
