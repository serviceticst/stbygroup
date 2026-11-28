<?php

/**
 * ST Users by Group — Service TIC Soluções Tecnológicas.
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

declare(strict_types=1);

namespace GlpiPlugin\Stusersbygroup;

use Glpi\Form\Form;
use Glpi\Form\Question;
use Group;
use InvalidArgumentException;

/** Server-resolved intersection of profile grants, form scope and group scope. */
final readonly class QuestionContext
{
    /** @param non-empty-list<int> $entityIds Existing entity IDs, including root 0. */
    public function __construct(
        public Question $question,
        public Form $form,
        public Group $group,
        public array $entityIds,
    ) {
        // An empty list must never reach native criteria helpers, whose default
        // shortcuts may use the session's broader display scope.
        if ($entityIds === [] || !array_is_list($entityIds)) {
            throw new InvalidArgumentException(__('An explicit non-empty entity scope is required.', 'stusersbygroup'));
        }
        foreach ($entityIds as $entityId) {
            if (!is_int($entityId) || $entityId < 0) {
                throw new InvalidArgumentException(__('Invalid entity scope.', 'stusersbygroup'));
            }
        }
    }
}
