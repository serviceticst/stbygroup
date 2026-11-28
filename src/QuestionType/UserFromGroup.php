<?php

/** ST Users by Group — Service TIC. SPDX-License-Identifier: GPL-3.0-or-later */

declare(strict_types=1);

namespace GlpiPlugin\Stusersbygroup\QuestionType;

use Glpi\Form\QuestionType\QuestionTypeValidationInterface;
use GlpiPlugin\Stusersbygroup\Compatibility;

/**
 * Persisted question type: changes require an explicit migration.
 * GLPI 12 requires the native validation interface.
 */
if (!Compatibility::isSupported()) {
    // Core may attempt to autoload an old saved question before checking the
    // registry. Avoid an incompatible inheritance declaration on that path.
    return;
}

final class UserFromGroup extends UserFromGroupImplementation implements QuestionTypeValidationInterface
{
}
