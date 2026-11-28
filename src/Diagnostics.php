<?php

/** ST Users by Group — Service TIC. SPDX-License-Identifier: GPL-3.0-or-later */

namespace GlpiPlugin\Stusersbygroup;

use Glpi\Form\Form;
use Glpi\Form\Question;
use Glpi\Form\QuestionType\QuestionTypeValidationInterface;
use Glpi\Form\QuestionType\QuestionTypesManager;
use Glpi\Form\Section;
use GlpiPlugin\Stusersbygroup\QuestionType\UserFromGroup;
use GlpiPlugin\Stusersbygroup\QuestionType\GroupConfig;
use Group;
use Throwable;

final class Diagnostics
{
    /** Read-only inspection; never creates missing policies or alters a question. */
    public static function inspect(?int $formId = null): array
    {
        global $DB;

        $questions = Question::getTable();
        $sections = Section::getTable();
        $forms = Form::getTable();
        $criteria = [
            'SELECT' => [
                "$questions.id AS question_id", "$questions.name AS question_name",
                "$questions.extra_data", "$forms.id AS form_id", "$forms.name AS form_name",
                "$forms.entities_id", "$forms.is_recursive", "$forms.is_active", "$forms.is_deleted",
            ],
            'FROM' => $questions,
            'INNER JOIN' => [
                $sections => ['ON' => [$sections => 'id', $questions => 'forms_sections_id']],
                $forms => ['ON' => [$forms => 'id', $sections => 'forms_forms_id']],
            ],
            'WHERE' => ["$questions.type" => UserFromGroup::class],
            'ORDERBY' => ["$forms.id ASC", "$questions.id ASC"],
        ];
        if ($formId !== null) {
            $criteria['WHERE']["$forms.id"] = $formId;
        }

        $rows = [];
        $groupIds = [];
        foreach ($DB->request($criteria) as $row) {
            try {
                $config = json_decode((string) $row['extra_data'], true, 8, JSON_THROW_ON_ERROR);
                $groupId = is_array($config) ? GroupConfig::jsonDeserialize($config)->getGroupId() : 0;
                $row['group_id'] = Input::positiveId($groupId);
            } catch (Throwable) {
                $row['group_id'] = null;
            }
            unset($row['extra_data']);
            if ($row['group_id'] !== null) {
                $groupIds[$row['group_id']] = $row['group_id'];
            }
            $rows[] = $row;
        }

        $groupsById = [];
        if ($groupIds !== []) {
            foreach ($DB->request([
                'SELECT' => ['id', 'name', 'entities_id', 'is_recursive'],
                'FROM' => Group::getTable(),
                'WHERE' => ['id' => array_values($groupIds)],
            ]) as $row) {
                $group = new Group();
                $group->fields = $row;
                $groupsById[(int) $row['id']] = $group;
            }
        }

        $invalid = 0;
        $formIds = [];
        foreach ($rows as &$row) {
            $formIds[(int) $row['form_id']] = true;
            $group = $groupsById[$row['group_id'] ?? 0] ?? null;
            $row['configuration_valid'] = $group !== null
                && AccessPolicy::appliesToEntity($group, (int) $row['entities_id']);
            if (!$row['configuration_valid']) {
                $invalid++;
            }
        }
        unset($row);

        return [
            'plugin' => __('ST Users by Group', 'stusersbygroup'),
            'version' => PLUGIN_STUSERSBYGROUP_VERSION,
            'glpi' => GLPI_VERSION,
            'php' => PHP_VERSION,
            'supported_version' => Compatibility::isSupported(),
            'missing_requirements' => Compatibility::missingRequirements(),
            'validation_interface' => interface_exists(QuestionTypeValidationInterface::class),
            'question_registered' => QuestionTypesManager::getInstance()->isValidQuestionType(UserFromGroup::class),
            'questions_count' => count($rows),
            'forms_count' => count($formIds),
            'invalid_configurations' => $invalid,
            'dependencies' => $rows,
            'notice' => __('Take dependent forms out of use before deactivating or removing the plugin. GLPI may omit questions of unavailable types.', 'stusersbygroup'),
        ];
    }
}
