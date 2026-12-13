<?php

namespace App\Support;

/** Current active-room cohort; closures are counted as a union per room. */
final class OccupancyMath
{
    /** @param array<int,array{0:string,1:string}> $intervals */
    public static function closedNights(array $intervals, string $start, string $end): int
    {
        $clipped = [];
        foreach ($intervals as [$a, $b]) {
            $a = max($a, $start); $b = min($b, $end);
            if ($a < $b) $clipped[] = [$a, $b];
        }
        sort($clipped);
        $total = 0; $from = null; $to = null;
        foreach ($clipped as [$a, $b]) {
            if ($from === null) { $from = $a; $to = $b; continue; }
            if ($a <= $to) { $to = max($to, $b); continue; }
            $total += DateRange::nights($from, $to); $from = $a; $to = $b;
        }
        return $total + ($from === null ? 0 : DateRange::nights($from, $to));
    }

    /** @param array<int,array<int,array{0:string,1:string}>> $closuresByRoom */
    public static function availableNights(array $activeRoomIds, array $closuresByRoom, string $start, string $end): int
    {
        $ids = array_unique($activeRoomIds);
        $total = count($ids) * max(0, DateRange::nights($start, $end));
        foreach ($ids as $id) $total -= self::closedNights($closuresByRoom[$id] ?? [], $start, $end);
        return max(0, $total);
    }

    public static function percent(int $sold, int $available): float
    {
        return $available > 0 ? round($sold / $available * 100, 1) : 0.0;
    }
}
