<?php

/** ST Users by Group — Service TIC. SPDX-License-Identifier: GPL-3.0-or-later */

namespace GlpiPlugin\Stusersbygroup;

final class RateLimiter
{
    public const LIMIT = 60;
    public const WINDOW_SECONDS = 60;

    public static function consume(?float $now = null): bool
    {
        $now ??= microtime(true);
        $previous = $_SESSION['stusersbygroup_lookup_times'] ?? [];
        $recent = [];
        foreach (is_array($previous) ? $previous : [] as $timestamp) {
            if (is_float($timestamp) && $timestamp > $now - self::WINDOW_SECONDS && $timestamp <= $now) {
                $recent[] = $timestamp;
            }
        }
        $recent = array_slice($recent, -self::LIMIT);
        if (count($recent) >= self::LIMIT) {
            $_SESSION['stusersbygroup_lookup_times'] = $recent;
            return false;
        }

        $recent[] = $now;
        $_SESSION['stusersbygroup_lookup_times'] = $recent;
        return true;
    }
}
