<?php

/** ST Users by Group — Service TIC. SPDX-License-Identifier: GPL-3.0-or-later */

declare(strict_types=1);

namespace GlpiPlugin\Stusersbygroup\Condition;

use Glpi\DBAL\JsonFieldInterface;
use Glpi\Form\Condition\ConditionData;
use Glpi\Form\Condition\ConditionHandler\ConditionHandlerInterface;
use Glpi\Form\Condition\Type;
use Glpi\Form\Condition\ValueOperator;
use Glpi\Form\Question;
use GlpiPlugin\Stusersbygroup\AccessPolicy;
use GlpiPlugin\Stusersbygroup\Audit;
use DomainException;
use GlpiPlugin\Stusersbygroup\Input;
use GlpiPlugin\Stusersbygroup\QuestionType\UserFromGroup;
use GlpiPlugin\Stusersbygroup\UserRepository;
use GlpiPlugin\Stusersbygroup\PluginUrl;
use Throwable;
use User;

/** Native form conditions compare User IDs, never the mutable display name. */
final class UserConditionHandler implements ConditionHandlerInterface
{
    public function getSupportedValueOperators(): array
    {
        return [ValueOperator::EQUALS, ValueOperator::NOT_EQUALS];
    }

    public function getTemplate(): string
    {
        return '@stusersbygroup/condition_user.html.twig';
    }

    public function getTemplateParameters(ConditionData $condition): array
    {
        $parameters = [
            'available' => false,
            'question' => null,
            'question_id' => 0,
            'form_id' => 0,
            'field_id' => 'stusersbygroup_condition_' . random_int(1, 999999999),
            'users_url' => PluginUrl::userLookup(),
            'initial_user' => null,
            'error_message' => __(
                'Save the question and check form and group access to configure this condition.',
                'stusersbygroup'
            ),
        ];

        try {
            if ($condition->getItemType() !== Type::QUESTION) {
                return $parameters;
            }

            $question = Question::getByUuid($condition->getItemUuid());
            if (!$question instanceof Question || $question->fields['type'] !== UserFromGroup::class) {
                return $parameters;
            }

            // A condition UUID is not permission to enumerate another form's
            // users. The editor must be allowed to update this actual form.
            $form = $question->getForm();
            if (!$form->can($form->getID(), UPDATE)) {
                return $parameters;
            }

            $context = AccessPolicy::forQuestion($question, true);
            $parameters['available'] = true;
            $parameters['question'] = $context->question;
            $parameters['question_id'] = (int) $context->question->getID();
            $parameters['form_id'] = (int) $context->form->getID();

            $id = self::userId($condition->getValue());
            if ($id !== null) {
                $user = UserRepository::findEligible($context, $id);
                $parameters['initial_user'] = [
                    'id' => $id,
                    // Preserve the saved reference if a user has since left
                    // the group, without revealing their now-unavailable name.
                    'text' => $user === null
                        ? __('Selection unavailable.', 'stusersbygroup')
                        : UserRepository::label($user),
                ];
            }
        } catch (Throwable $exception) {
            if (!$exception instanceof DomainException) {
                Audit::event('condition_render_failed', [], $exception);
            }
            // Same generic, fail-closed result for inaccessible/missing records.
            $parameters['available'] = false;
            $parameters['initial_user'] = null;
        }

        return $parameters;
    }

    public function applyValueOperator(mixed $a, ValueOperator $operator, mixed $b, ?JsonFieldInterface $config): bool
    {
        $expected = self::userId($b);
        $selected = self::userId($a);
        if ($expected === null) {
            return false;
        }
        if ($selected === null && $a !== '' && $a !== null && $a !== []) {
            return false;
        }

        return match ($operator) {
            ValueOperator::EQUALS => $selected === $expected,
            ValueOperator::NOT_EQUALS => $selected !== $expected,
            default => false,
        };
    }

    private static function userId(mixed $value): ?int
    {
        if (is_array($value)) {
            if (($value['itemtype'] ?? null) !== User::class) {
                return null;
            }
            $value = $value['items_id'] ?? null;
        }

        return Input::positiveId($value);
    }
}
