<?php

/**
 * ST Users by Group — Service TIC Soluções Tecnológicas.
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

declare(strict_types=1);

namespace GlpiPlugin\Stusersbygroup\QuestionType;

use Glpi\Form\QuestionType\QuestionTypeCategoryInterface;

final class Category implements QuestionTypeCategoryInterface
{
    public function getLabel(): string
    {
        return __('ST Users by Group', 'stusersbygroup');
    }

    public function getIcon(): string
    {
        return 'ti ti-users-group';
    }

    public function getWeight(): int
    {
        return 120;
    }
}
