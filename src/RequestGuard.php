<?php
/** ST Users by Group — Service TIC. SPDX-License-Identifier: GPL-3.0-or-later */
declare(strict_types=1);
namespace GlpiPlugin\Stusersbygroup;

use Glpi\Http\CsrfChecker;
use Symfony\Component\HttpFoundation\Request;

/** Native GLPI 12 CSRF policy plus explicit AJAX intent; never trusts request IDs. */
final class RequestGuard
{
    public static function allowsAjax(Request $request): bool
    {
        if (!$request->isMethod('POST') || $request->headers->get('X-Requested-With') !== 'XMLHttpRequest') {
            return false;
        }
        try {
            return (new CsrfChecker())->isRequestSafeFromCSRF($request);
        } catch (\Throwable) {
            return false;
        }
    }
}
