<?php

/** ST Users by Group — Service TIC. SPDX-License-Identifier: GPL-3.0-or-later */

declare(strict_types=1);

namespace GlpiPlugin\Stusersbygroup\Validation;

use DomainException;
use Glpi\Form\Destination\CommonITILField\ValidationField;
use Glpi\Form\Destination\CommonITILField\ValidationFieldConfig;
use Glpi\Form\Destination\CommonITILField\ValidationFieldStrategy;
use Glpi\Form\Destination\CommonITILField\ValidationFieldStrategyConfig;
use JsonException;

/** Reads GLPI's own configuration; this plugin does not introduce another field. */
final class QuestionReferences
{
    public static function decode(mixed $value): array
    {
        if ($value === null) {
            return [];
        }
        if (is_string($value)) {
            try {
                $value = json_decode($value, true, 512, JSON_THROW_ON_ERROR);
            } catch (JsonException $e) {
                throw new DomainException(__('Invalid destination configuration.', 'stusersbygroup'), 0, $e);
            }
        }
        if (!is_array($value)) {
            throw new DomainException(__('Invalid destination configuration.', 'stusersbygroup'));
        }
        return $value;
    }

    /**
     * The editor submits strategies plus indexed options. The database, imports
     * and clones contain strategy_configs. Keep each native layout intact.
     *
     * @return list<array{index:int|string,layout:string,ids:array}>
     */
    public static function rows(array $config): array
    {
        $field = $config[ValidationField::getKey()] ?? null;
        if ($field === null) {
            return [];
        }
        if ($field instanceof ValidationFieldConfig) {
            $field = $field->jsonSerialize();
        }
        if (!is_array($field)) {
            throw new DomainException(__('Invalid validation configuration.', 'stusersbygroup'));
        }

        $rows = [];
        if (array_key_exists(ValidationFieldConfig::STRATEGIES, $field)) {
            $strategies = $field[ValidationFieldConfig::STRATEGIES];
            if (!is_array($strategies)) {
                throw new DomainException(__('Invalid validation strategies.', 'stusersbygroup'));
            }
            foreach ($strategies as $index => $strategy) {
                if ($strategy !== ValidationFieldStrategy::SPECIFIC_ANSWERS->value) {
                    continue;
                }
                $row = $field[$index] ?? [];
                if (!is_array($row)) {
                    throw new DomainException(__('Invalid validation strategy.', 'stusersbygroup'));
                }
                $ids = $row[ValidationFieldStrategyConfig::SPECIFIC_QUESTION_IDS] ?? [];
                if (!is_array($ids)) {
                    throw new DomainException(__('Invalid validation question references.', 'stusersbygroup'));
                }
                $rows[] = ['index' => $index, 'layout' => 'editor', 'ids' => $ids];
            }
            return $rows;
        }

        $strategies = $field[ValidationFieldConfig::STRATEGY_CONFIGS] ?? [];
        if (!is_array($strategies)) {
            throw new DomainException(__('Invalid stored validation strategies.', 'stusersbygroup'));
        }
        foreach ($strategies as $index => $row) {
            if (!is_array($row)) {
                throw new DomainException(__('Invalid stored validation strategy.', 'stusersbygroup'));
            }
            if (($row[ValidationFieldStrategyConfig::STRATEGY] ?? null) !== ValidationFieldStrategy::SPECIFIC_ANSWERS->value) {
                continue;
            }
            $ids = $row[ValidationFieldStrategyConfig::SPECIFIC_QUESTION_IDS] ?? [];
            if (!is_array($ids)) {
                throw new DomainException(__('Invalid stored validation question references.', 'stusersbygroup'));
            }
            $rows[] = ['index' => $index, 'layout' => 'stored', 'ids' => $ids];
        }
        return $rows;
    }

    public static function replaceIds(array $config, array $row, array $ids): array
    {
        $key = ValidationField::getKey();
        if (($config[$key] ?? null) instanceof ValidationFieldConfig) {
            $config[$key] = $config[$key]->jsonSerialize();
        }
        if ($row['layout'] === 'editor') {
            $config[$key][$row['index']][ValidationFieldStrategyConfig::SPECIFIC_QUESTION_IDS] = $ids;
        } else {
            $config[$key][ValidationFieldConfig::STRATEGY_CONFIGS][$row['index']][ValidationFieldStrategyConfig::SPECIFIC_QUESTION_IDS] = $ids;
        }
        return $config;
    }
}
