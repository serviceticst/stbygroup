<?php

/**
 * ST Users by Group — Service TIC Soluções Tecnológicas.
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

declare(strict_types=1);

namespace GlpiPlugin\Stusersbygroup\QuestionType;

use Glpi\Application\View\TemplateRenderer;
use Glpi\DBAL\JsonFieldInterface;
use Glpi\Form\Condition\ConditionHandler\EmptyConditionHandler;
use Glpi\Form\Condition\ConditionHandler\VisibilityConditionHandler;
use Glpi\Form\Condition\ConditionValueTransformerInterface;
use Glpi\Form\Export\Context\DatabaseMapper;
use Glpi\Form\Export\Serializer\DynamicExportDataField;
use Glpi\Form\Export\Specification\DataRequirementSpecification;
use Glpi\Form\Question;
use Glpi\Form\QuestionType\AbstractQuestionType;
use Glpi\Form\QuestionType\QuestionTypeCategoryInterface;
use Glpi\Form\ValidationResult;
use GlpiPlugin\Stusersbygroup\AccessPolicy;
use GlpiPlugin\Stusersbygroup\Audit;
use GlpiPlugin\Stusersbygroup\Condition\UserConditionHandler;
use GlpiPlugin\Stusersbygroup\Input;
use GlpiPlugin\Stusersbygroup\UserRepository;
use DomainException;
use Group;
use InvalidArgumentException;
use GlpiPlugin\Stusersbygroup\PluginUrl;
use RuntimeException;
use Session;
use Throwable;
use User;

/**
 * A single User reference scoped by the saved question's group and entity.
 * The validation integration extends native question discovery; GLPI consumes
 * the stored User/items_id snapshot itself. No ticket actor inputs are rewritten.
 */
abstract class UserFromGroupImplementation extends AbstractQuestionType implements
    ConditionValueTransformerInterface
{
    public function getName(): string
    {
        return __('User from a group', 'stusersbygroup');
    }

    public function getIcon(): string
    {
        return 'ti ti-user-check';
    }

    public function getCategory(): QuestionTypeCategoryInterface
    {
        return new Category();
    }

    public function getWeight(): int
    {
        return 10;
    }

    public function isAllowedForUnauthenticatedAccess(): bool
    {
        return false;
    }

    public function getExtraDataConfigClass(): ?string
    {
        return GroupConfig::class;
    }

    public function validateExtraDataInput(array $input): bool
    {
        return AccessPolicy::validateConfiguration($input);
    }

    public function prepareExtraData(array $input): array
    {
        $groupId = Input::positiveId($input['groups_id'] ?? null);
        if ($groupId === null) {
            throw new InvalidArgumentException(__('Invalid group configuration.', 'stusersbygroup'));
        }

        // Store only the supported server-validated setting.
        return ['groups_id' => $groupId];
    }

    public function formatDefaultValueForDB(mixed $value): ?string
    {
        // Membership can change. Version 1.0.0 requires an explicit selection.
        return null;
    }

    public function renderAdministrationTemplate(?Question $question): string
    {
        $config = null;
        $groupEntityId = (int) Session::getActiveEntity();
        if ($question !== null) {
            try {
                $config = $question->getExtraDataConfig();
                $groupEntityId = (int) $question->getForm()->getEntityID();
            } catch (Throwable $exception) {
                Audit::event('question_unavailable', ['question_id' => (int) $question->getID()], $exception);
            }
        }

        return TemplateRenderer::getInstance()->render(
            '@stusersbygroup/question_admin.html.twig',
            [
                'question' => $question,
                'group_id' => $config instanceof GroupConfig ? $config->getGroupId() : 0,
                'group_entity_id' => $groupEntityId,
                'init' => $question !== null,
                'group_field_name' => 'groups_id',
                'group_input_attributes' => [
                    'data-glpi-form-editor-specific-question-extra-data' => true,
                ],
                'hint' => __(
                    'Single selection, eligible direct group members only. No default value.',
                    'stusersbygroup'
                ),
            ]
        );
    }

    public function renderEndUserTemplate(Question $question): string
    {
        $available = false;
        $formId = 0;
        try {
            $urlParameters = [];
            if (isset($_GET['token']) && is_string($_GET['token']) && strlen($_GET['token']) <= 128) {
                // Reuse the native direct-access policy; never use a client
                // parameter to request administrator preview privileges.
                $urlParameters['token'] = $_GET['token'];
            }
            $context = AccessPolicy::forQuestion($question, true, $urlParameters);
            $formId = (int) $context->form->getID();
            $available = true;
        } catch (DomainException) {
            // Expected denial: AccessPolicy already logged it.
        } catch (Throwable $exception) {
            Audit::event('render_access_failed', ['question_id' => (int) $question->getID()], $exception);
        }

        return TemplateRenderer::getInstance()->render(
            '@stusersbygroup/question_enduser.html.twig',
            [
                'question' => $question,
                'field_name' => $question->getEndUserInputName(),
                'field_id' => 'stusersbygroup_user_' . $question->getID() . '_' . random_int(1, 999999999),
                'form_id' => $formId,
                'question_id' => (int) $question->getID(),
                'available' => $available,
                'users_url' => PluginUrl::userLookup(),
                'error_message' => __(
                    'Unable to make this selection available. Check form access and group configuration.',
                    'stusersbygroup'
                ),
            ]
        );
    }

    public function validateAnswer(Question $question, mixed $answer): ValidationResult
    {
        $result = new ValidationResult();
        try {
            $this->resolveSubmittedAnswer($question, $answer);
        } catch (Throwable $exception) {
            Audit::event('answer_rejected', ['question_id' => (int) $question->getID()], $exception instanceof DomainException || $exception instanceof InvalidArgumentException ? null : $exception);
            $result->addError($question, $this->invalidSelectionMessage());
        }

        return $result;
    }

    public function prepareEndUserAnswer(Question $question, mixed $answer): mixed
    {
        try {
            // GLPI skips type validation for some empty() values. This second
            // check also runs inside the answer transaction before persistence.
            return $this->resolveSubmittedAnswer($question, $answer);
        } catch (Throwable $exception) {
            Audit::event('answer_rejected', ['question_id' => (int) $question->getID()], $exception instanceof DomainException || $exception instanceof InvalidArgumentException ? null : $exception);
            Session::addMessageAfterRedirect(htmlescape($this->invalidSelectionMessage()), false, ERROR);
            throw new RuntimeException(__('ST Users by Group: invalid or unavailable selection.', 'stusersbygroup'));
        }
    }

    public function formatRawAnswer(mixed $answer, Question $question): string
    {
        if ($answer === '') {
            return '';
        }
        if (
            !is_array($answer)
            || ($answer['itemtype'] ?? null) !== User::class
            || Input::positiveId($answer['items_id'] ?? null) === null
        ) {
            return __('Answer unavailable.', 'stusersbygroup');
        }

        // Preserve the submitted label even if membership, activity, or the
        // user record changes. GLPI's Answer class escapes this plain text.
        if (isset($answer['label']) && is_string($answer['label']) && $answer['label'] !== '') {
            return $answer['label'];
        }

        return sprintf(__('User #%d', 'stusersbygroup'), (int) $answer['items_id']);
    }

    public function getConditionHandlers(?JsonFieldInterface $question_config): array
    {
        // Reuse the scoped lookup in the condition editor as well.
        return [
            new VisibilityConditionHandler(),
            new EmptyConditionHandler($this, $question_config),
            new UserConditionHandler(),
        ];
    }

    public function transformConditionValueForComparisons(
        mixed $value,
        ?JsonFieldInterface $question_config
    ): string {
        if (is_array($value) && ($value['itemtype'] ?? null) === User::class) {
            $value = $value['items_id'] ?? null;
        }

        $id = Input::positiveId($value);
        return $id === null ? '' : (string) $id;
    }

    public function exportDynamicExtraData(?array $extra_data_config): DynamicExportDataField
    {
        $id = Input::positiveId($extra_data_config['groups_id'] ?? null);
        $group = $id === null ? false : Group::getById($id);
        if (!$group instanceof Group) {
            throw new RuntimeException(__('ST Users by Group: configured group is unavailable for export.', 'stusersbygroup'));
        }

        $requirement = DataRequirementSpecification::fromItem($group);
        return new DynamicExportDataField(
            ['groups_id' => $requirement->name],
            [$requirement]
        );
    }

    public static function prepareDynamicExtraDataForImport(
        ?array $extra_data,
        DatabaseMapper $mapper
    ): ?array {
        $groupName = $extra_data['groups_id'] ?? null;
        if (!is_string($groupName) || $groupName === '') {
            // Exported references are names; an integer here must never be
            // interpreted as an installation-local group ID.
            throw new InvalidArgumentException(__('ST Users by Group: invalid imported group reference.', 'stusersbygroup'));
        }

        $groupId = Input::positiveId($mapper->getItemId(Group::class, $groupName));
        if ($groupId === null) {
            throw new InvalidArgumentException(__('ST Users by Group: unresolved imported group reference.', 'stusersbygroup'));
        }

        return ['groups_id' => $groupId];
    }

    public function exportDynamicDefaultValue(
        ?JsonFieldInterface $extra_data_config,
        array|int|float|bool|string|null $default_value_config
    ): DynamicExportDataField {
        return new DynamicExportDataField(null, []);
    }

    public static function prepareDynamicDefaultValueForImport(
        ?array $extra_data,
        array|int|float|bool|string|null $default_value_data,
        DatabaseMapper $mapper
    ): array|int|float|bool|string|null {
        return null;
    }

    /** @return array{itemtype: string, items_id: int, label: string}|string */
    private function resolveSubmittedAnswer(Question $question, mixed $answer): array|string
    {
        $context = AccessPolicy::forQuestion($question);

        if ($answer === '' || $answer === null) {
            if (!empty($context->question->fields['is_mandatory'])) {
                throw new InvalidArgumentException(__('ST Users by Group: missing mandatory selection.', 'stusersbygroup'));
            }

            // A null raw_answer fails GLPI Answer::fromDecodedJsonData().
            return '';
        }

        $userId = Input::positiveId($answer);
        if ($userId === null) {
            throw new InvalidArgumentException(__('ST Users by Group: invalid selection format.', 'stusersbygroup'));
        }

        $user = UserRepository::findEligible($context, $userId);
        if ($user === null) {
            throw new InvalidArgumentException(__('ST Users by Group: unavailable selection.', 'stusersbygroup'));
        }

        return [
            'itemtype' => User::class,
            'items_id' => (int) $user['id'],
            'label' => UserRepository::label($user),
        ];
    }

    private function invalidSelectionMessage(): string
    {
        return __(
            'The selected user is unavailable or not allowed for this question. Update the selection; if the problem persists, contact the administrator.',
            'stusersbygroup'
        );
    }
}
