<?php

/** ST Users by Group — Service TIC. SPDX-License-Identifier: GPL-3.0-or-later */

declare(strict_types=1);

namespace GlpiPlugin\Stusersbygroup\Validation;

use CommonDBTM;
use DomainException;
use Glpi\Features\CloneMapper;
use Glpi\Form\Destination\AbstractCommonITILFormDestination;
use Glpi\Form\Destination\FormDestination;
use Glpi\Form\Form;
use Glpi\Form\Question;
use GlpiPlugin\Stusersbygroup\Audit;
use GlpiPlugin\Stusersbygroup\Input;
use GlpiPlugin\Stusersbygroup\QuestionType\UserFromGroup;
use Session;
use Throwable;

/** Protects references to this plugin's questions in GLPI's native approval field. */
final class DestinationGuard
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
        if (!$item instanceof FormDestination || !is_array($item->input)) {
            return;
        }

        try {
            $effective = $updating ? array_replace($item->fields, $item->input) : $item->input;
            $destinationType = $effective['itemtype'] ?? null;
            if (!is_string($destinationType) || !is_a($destinationType, AbstractCommonITILFormDestination::class, true)) {
                return;
            }

            $originalConfig = $effective['config'] ?? null;
            $config = QuestionReferences::decode($originalConfig);
            $rows = QuestionReferences::rows($config);
            $references = [];
            $candidateIds = [];
            foreach ($rows as $rowIndex => $row) {
                foreach ($row['ids'] as $idIndex => $rawId) {
                    // Native code accepts is_numeric then coerces the ID. Detect
                    // that target too, so "01" or "1e2" cannot bypass our guard.
                    $possibleId = self::possibleNativeId($rawId);
                    if ($possibleId !== null) {
                        $candidateIds[$possibleId] = $possibleId;
                        $references[] = [$rowIndex, $idIndex, $rawId, $possibleId];
                    }
                }
            }
            $customIds = self::customQuestionIds(array_values($candidateIds));
            $custom = [];
            $loaded = [];
            foreach ($references as [$rowIndex, $idIndex, $rawId, $possibleId]) {
                if (!isset($customIds[$possibleId])) {
                    continue;
                }
                if (Input::positiveId($rawId) === null) {
                    throw new DomainException(__('Malformed custom question reference.', 'stusersbygroup'));
                }
                $question = $loaded[$possibleId] ??= Question::getById($possibleId);
                if (!$question instanceof Question || ($question->fields['type'] ?? null) !== UserFromGroup::class) {
                    throw new DomainException(__('Custom question changed while validating the destination.', 'stusersbygroup'));
                }
                $custom[] = [$rowIndex, $idIndex, $question];
            }
            if ($custom === []) {
                return; // Native-only destinations retain their native behavior.
            }

            $formId = Input::positiveId($effective[Form::getForeignKeyField()] ?? null);
            $form = $formId === null ? null : Form::getById($formId);
            if (!Session::isAuthenticated() || !$form instanceof Form || $form->isDeleted() || !$form->can($formId, UPDATE)) {
                throw new DomainException(__('Destination form is not editable.', 'stusersbygroup'));
            }
            if ($updating) {
                $sourceFormId = Input::positiveId($item->fields[Form::getForeignKeyField()] ?? null);
                $sourceForm = $sourceFormId === null ? null : Form::getById($sourceFormId);
                if (!$sourceForm instanceof Form || $sourceForm->isDeleted() || !$sourceForm->can($sourceFormId, UPDATE)) {
                    throw new DomainException(__('Original destination form is not editable.', 'stusersbygroup'));
                }
            }

            $changed = false;
            foreach ($custom as [$rowIndex, $idIndex, $question]) {
                if ((int) $question->getForm()->getID() === $formId) {
                    continue;
                }

                // ValidationFieldConfig in these cores has no clone-reference
                // attribute. Use the real native mapper, never a client map or
                // an import flag, and only during creation of a cloned object.
                if ($updating || ($item->input['clone'] ?? null) !== true) {
                    throw new DomainException(__('Custom question belongs to another form.', 'stusersbygroup'));
                }
                $mappedId = CloneMapper::getInstance()->getItemId(Question::class, (int) $question->getID());
                $mapped = Question::getById($mappedId);
                if (
                    !$mapped instanceof Question
                    || ($mapped->fields['type'] ?? null) !== UserFromGroup::class
                    || (int) $mapped->getForm()->getID() !== $formId
                ) {
                    throw new DomainException(__('Invalid native clone mapping.', 'stusersbygroup'));
                }
                $rows[$rowIndex]['ids'][$idIndex] = $mappedId;
                $changed = true;
            }

            if ($changed) {
                foreach ($rows as $row) {
                    $config = QuestionReferences::replaceIds($config, $row, $row['ids']);
                }
                $item->input['config'] = is_string($originalConfig)
                    ? json_encode($config, JSON_THROW_ON_ERROR)
                    : $config;
            }
        } catch (Throwable $exception) {
            $item->input = false;
            Audit::event('validation_configuration_rejected', [], $exception instanceof DomainException ? null : $exception);
            Session::addMessageAfterRedirect(
                htmlescape(__(
                    'Unable to save approval steps. Select questions from this form and check your edit permission.',
                    'stusersbygroup',
                )),
                false,
                ERROR,
            );
        }
    }

    /** @return array<int, true> Only plugin-owned question IDs, never native payloads. */
    private static function customQuestionIds(array $ids): array
    {
        global $DB;
        $custom = [];
        // Avoid one full-object query per reference, including native ones.
        // No cache across requests; changes of type are rechecked on hydration.
        foreach (array_chunk($ids, 500) as $chunk) {
            foreach ($DB->request([
                'SELECT' => 'id',
                'FROM' => Question::getTable(),
                'WHERE' => ['id' => $chunk, 'type' => UserFromGroup::class],
            ]) as $row) {
                $custom[(int) $row['id']] = true;
            }
        }
        return $custom;
    }

    private static function possibleNativeId(mixed $value): ?int
    {
        if ((!is_int($value) && !is_float($value) && !is_string($value)) || !is_numeric($value)) {
            return null;
        }
        $id = (int) $value;
        return $id > 0 ? $id : null;
    }
}
