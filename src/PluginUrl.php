<?php

/** ST Users by Group — Service TIC. SPDX-License-Identifier: GPL-3.0-or-later */

declare(strict_types=1);

namespace GlpiPlugin\Stusersbygroup;

/** GLPI 11+ plugin routes have a canonical /plugins prefix, regardless of installation directory. */
final class PluginUrl
{
    public static function userLookup(): string
    {
        global $CFG_GLPI;

        // The root_doc prefix is supplied by GLPI (empty at the web root).
        // Do not derive the path from the filesystem, request URI or client input.
        return rtrim($CFG_GLPI['root_doc'] ?? '', '/') . '/plugins/stusersbygroup/lookup';
    }
}
