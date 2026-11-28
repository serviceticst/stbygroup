<?php

/** ST Users by Group — Service TIC. SPDX-License-Identifier: GPL-3.0-or-later */

function plugin_stusersbygroup_install(): bool
{
    // GLPI owns installation state. There are no plugin tables or migrations.
    return plugin_stusersbygroup_check_prerequisites();
}

function plugin_stusersbygroup_uninstall(): bool
{
    // Never delete native questions, configurations, answers or tickets.
    return true;
}

function plugin_stusersbygroup_deactivate(): void
{
    // The native lifecycle offers no reliable cancellation of deactivation.
    // A generic warning avoids querying every form during plugin shutdown.
    if (PHP_SAPI !== 'cli' && Session::isAuthenticated()) {
        Session::addMessageAfterRedirect(
            __('Before deactivating ST Users by Group, take dependent forms out of use. Plugin questions may be omitted while it is inactive.', 'stusersbygroup'),
            false,
            WARNING
        );
    }
}
