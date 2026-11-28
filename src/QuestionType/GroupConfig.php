<?php

/**
 * ST Users by Group — Service TIC Soluções Tecnológicas.
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

declare(strict_types=1);

namespace GlpiPlugin\Stusersbygroup\QuestionType;

use Glpi\DBAL\JsonFieldInterface;
use GlpiPlugin\Stusersbygroup\Input;

final class GroupConfig implements JsonFieldInterface
{
    public function __construct(private int $groupsId = 0)
    {
    }

    public static function jsonDeserialize(mixed $data = []): static
    {
        // An invalid stored configuration stays unusable; it never becomes an
        // unrestricted query or a request to select a different group.
        if (!is_array($data) || array_diff(array_keys($data), ['groups_id']) !== []) {
            return new self();
        }
        return new self(Input::positiveId($data['groups_id'] ?? null) ?? 0);
    }

    public function jsonSerialize(): array
    {
        return ['groups_id' => $this->groupsId];
    }

    public function getGroupId(): int
    {
        return $this->groupsId;
    }
}
