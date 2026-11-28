<?php

/**
 * ST Users by Group — Service TIC Soluções Tecnológicas.
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

declare(strict_types=1);

namespace GlpiPlugin\Stusersbygroup;

use CommonDBTM;
use Glpi\Form\Question;
use GlpiPlugin\Stusersbygroup\QuestionType\UserFromGroup;
use Session;

final class QuestionGuard
{
    public static function beforeAdd(CommonDBTM $item): void
    {
        self::check($item, false);
    }

    public static function beforeUpdate(CommonDBTM $item): void
    {
        self::check($item, true);
    }

    private static function check(CommonDBTM $item, bool $updating): void
    {
        if (!$item instanceof Question || !is_array($item->input)) {
            return;
        }

        // The effective type can change in this request. Native questions exit immediately.
        $type = $item->input['type'] ?? ($updating ? ($item->fields['type'] ?? null) : null);
        if ($type !== UserFromGroup::class) {
            return;
        }

        $effective = $updating ? array_replace($item->fields, $item->input) : $item->input;
        if (AccessPolicy::validateQuestionInput($effective, $updating ? $item : null)) {
            return;
        }

        $item->input = false;
        Audit::event('question_configuration_rejected', ['question_id' => $item->getID()]);
        Session::addMessageAfterRedirect(
            htmlescape(__(
                'Unable to save the question. Check the group, the form entity and your permissions to edit and read groups.',
                'stusersbygroup',
            )),
            false,
            ERROR,
        );
    }
}
