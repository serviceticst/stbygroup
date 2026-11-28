<?php

/**
 * ST Users by Group — Service TIC Soluções Tecnológicas.
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

declare(strict_types=1);

namespace GlpiPlugin\Stusersbygroup;

use Throwable;
use Toolbox;

final class Audit
{
    private const SESSION_KEY = 'stusersbygroup_audit';
    private const INTERVAL_SECONDS = 60;
    private const MAX_CODES = 32;

    /** @var array<string,int> */
    private static array $requestEvents = [];

    /**
     * Log a fixed event code, structural IDs and optional exception location.
     * Names, search terms, submitted answers, tokens and exception text are excluded.
     * Native GLPI logging configuration remains authoritative.
     */
    public static function event(string $code, array $ids = [], ?Throwable $exception = null): void
    {
        if (preg_match('/\A[a-z][a-z0-9_]{0,63}\z/D', $code) !== 1) {
            $code = 'invalid_event_code';
        }

        $now = time();
        $events = $_SESSION[self::SESSION_KEY] ?? self::$requestEvents;
        if (!is_array($events)) {
            $events = [];
        }
        $events = array_filter(
            $events,
            static fn(mixed $timestamp): bool => is_int($timestamp)
                && $timestamp > $now - self::INTERVAL_SECONDS,
        );
        if (isset($events[$code]) || count($events) >= self::MAX_CODES) {
            return;
        }
        $events[$code] = $now;
        self::$requestEvents = $events;
        if (isset($_SESSION) && is_array($_SESSION)) {
            $_SESSION[self::SESSION_KEY] = $events;
        }

        $event = ['event' => $code];
        foreach (['question_id', 'form_id', 'group_id', 'entity_id'] as $key) {
            $value = $ids[$key] ?? null;
            if ($key === 'entity_id' && ($value === 0 || $value === '0')) {
                $event[$key] = 0;
            } elseif (($id = Input::positiveId($value)) !== null) {
                $event[$key] = $id;
            }
        }

        // Unexpected failures need enough context for troubleshooting, without
        // exception messages, SQL, input data, tokens, or full filesystem paths.
        if ($exception !== null) {
            $event['exception_type'] = get_class($exception);
            $event['source_file'] = basename($exception->getFile());
            $event['source_line'] = $exception->getLine();
        }

        try {
            $line = json_encode($event, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
            Toolbox::logInFile('stusersbygroup', $line . "\n", false, false);
        } catch (Throwable) {
            // Failure to write an operational log must not reveal internals or alter an answer.
        }
    }
}
