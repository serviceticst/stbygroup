<?php

/**
 * ST Users by Group — Service TIC Soluções Tecnológicas.
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

declare(strict_types=1);

namespace GlpiPlugin\Stusersbygroup;

use CommonDBTM;
use DomainException;
use Entity;
use Glpi\Form\AccessControl\FormAccessControlManager;
use Glpi\Form\AccessControl\FormAccessParameters;
use Glpi\Form\Form;
use Glpi\Form\Question;
use Glpi\Form\Section;
use GlpiPlugin\Stusersbygroup\QuestionType\GroupConfig;
use GlpiPlugin\Stusersbygroup\QuestionType\UserFromGroup;
use Group;
use Plugin;
use Profile;
use Profile_User;
use Session;
use Throwable;

final class AccessPolicy
{
    /**
     * Re-load all authorization inputs from persisted objects.
     * The only browser-derived access parameter admitted is GLPI's direct-access token.
     * A preview bypass is granted only to a current editor of this particular form.
     */
    public static function forQuestion(
        Question $question,
        bool $allowPreview = false,
        array $urlParameters = [],
    ): QuestionContext {
        $questionId = Input::positiveId($question->getID());
        $ids = $questionId === null ? [] : ['question_id' => $questionId];

        if (!Session::isAuthenticated() || !Plugin::isPluginActive('stusersbygroup')) {
            self::deny('access_denied', $ids);
        }

        $persisted = $questionId === null ? false : Question::getById($questionId);
        if (
            !$persisted instanceof Question
            || ($persisted->fields['type'] ?? null) !== UserFromGroup::class
        ) {
            self::deny('question_denied', $ids);
        }

        try {
            $form = $persisted->getForm();
        } catch (Throwable $exception) {
            Audit::event('question_context_failed', $ids, $exception);
            self::deny('question_denied', $ids);
        }

        $ids['form_id'] = (int) $form->getID();
        $ids['entity_id'] = (int) $form->getEntityID();
        if ($form->isDeleted()) {
            self::deny('form_denied', $ids);
        }

        $preview = $allowPreview && $form->can($form->getID(), UPDATE);
        $parameters = new FormAccessParameters(
            session_info: Session::getCurrentSessionInfo(),
            url_parameters: self::accessParameters($urlParameters),
            bypass_restriction: $preview,
        );
        if (!FormAccessControlManager::getInstance()->canAnswerForm($form, $parameters)) {
            self::deny('form_denied', $ids);
        }

        try {
            $config = $persisted->getExtraDataConfig();
        } catch (Throwable $exception) {
            Audit::event('group_config_failed', $ids, $exception);
            self::deny('group_unavailable', $ids, true);
        }
        if (!$config instanceof GroupConfig || $config->getGroupId() <= 0) {
            self::deny('group_unavailable', $ids, true);
        }

        $group = Group::getById($config->getGroupId());
        if (
            !$group instanceof Group
            || $group->isDeleted()
            || !self::appliesToEntity($group, (int) $form->getEntityID())
        ) {
            self::deny('group_unavailable', $ids, true);
        }

        $entityIds = self::authorizedEntityIds($form, $group);
        if ($entityIds === []) {
            self::deny('entity_denied', $ids);
        }

        return new QuestionContext($persisted, $form, $group, $entityIds);
    }

    /** Native question-type validation receives extra_data only. */
    public static function validateConfiguration(array $input): bool
    {
        try {
            if (
                !Session::isAuthenticated()
                || !(
                    Session::haveRight(Form::$rightname, CREATE)
                    || Session::haveRight(Form::$rightname, UPDATE)
                )
                || array_diff(array_keys($input), ['groups_id']) !== []
            ) {
                return false;
            }

            $groupId = Input::positiveId($input['groups_id'] ?? null);
            $group = $groupId === null ? false : Group::getById($groupId);
            return $group instanceof Group
                && !$group->isDeleted()
                && $group->can($groupId, READ)
                && Session::haveAccessToEntity(
                    (int) $group->getEntityID(),
                    (bool) ($group->fields['is_recursive'] ?? false),
                );
        } catch (Throwable $exception) {
            Audit::event('configuration_check_failed', [], $exception);
            return false;
        }
    }

    /**
     * Official pre-item hooks supply the persisted parent context missing from
     * QuestionTypeInterface::validateExtraDataInput(). No native data is rewritten.
     */
    public static function validateQuestionInput(array $input, ?Question $original = null): bool
    {
        try {
            $config = self::decodeConfiguration($input['extra_data'] ?? null);
            if ($config === null || !self::validateConfiguration($config)) {
                return false;
            }

            $sectionId = Input::positiveId($input['forms_sections_id'] ?? null);
            $section = $sectionId === null ? false : Section::getById($sectionId);
            if (!$section instanceof Section) {
                return false;
            }

            $form = $section->getForm();
            if ($form->isDeleted() || !$form->can($form->getID(), UPDATE)) {
                return false;
            }

            if ($original !== null) {
                $originalForm = $original->getForm();
                if ($originalForm->isDeleted() || !$originalForm->can($originalForm->getID(), UPDATE)) {
                    return false;
                }
            }

            $group = Group::getById(Input::positiveId($config['groups_id']));
            return $group instanceof Group
                && self::appliesToEntity($group, (int) $form->getEntityID());
        } catch (Throwable $exception) {
            Audit::event('question_configuration_failed', [], $exception);
            return false;
        }
    }

    /** A recursive object applies downward through the native entity tree only. */
    public static function appliesToEntity(CommonDBTM $item, int $entityId): bool
    {
        $ownerEntity = self::entityId($item->getEntityID());
        if ($entityId < 0 || $ownerEntity === null) {
            return false;
        }
        if ($ownerEntity === $entityId) {
            return true;
        }
        if (!(bool) ($item->fields['is_recursive'] ?? false)) {
            return false;
        }

        $ancestors = array_map('intval', array_values(getAncestorsOf(Entity::getTable(), $entityId)));
        return in_array($ownerEntity, $ancestors, true);
    }

    /**
     * The entity selector is a presentation filter, not the complete set of
     * current grants. Read only the logged-in user's active profile from the
     * database, then intersect it with both persisted objects' entity scopes.
     * Native form ACLs above still use the original SessionInfo unchanged.
     *
     * @return list<int> Existing entity IDs; an empty result denies the question.
     */
    private static function authorizedEntityIds(Form $form, Group $group): array
    {
        global $DB;

        $userId = Input::positiveId(Session::getLoginUserID());
        $profileId = Input::positiveId($_SESSION['glpiactiveprofile']['id'] ?? null);
        if ($userId === null || $profileId === null || !(Profile::getById($profileId) instanceof Profile)) {
            return [];
        }

        // Unlike getUserEntities(), this native helper never unions other profiles.
        // Passing true expands only grants whose own is_recursive flag is set.
        $granted = [];
        foreach (Profile_User::getEntitiesForProfileByUser($userId, $profileId, true) as $value) {
            $entityId = self::entityId($value);
            if ($entityId !== null) {
                $granted[$entityId] = $entityId;
            }
        }
        if ($granted === []) {
            return [];
        }

        $candidateIds = array_values(array_intersect(
            $granted,
            self::objectEntityIds($form),
            self::objectEntityIds($group),
        ));
        if ($candidateIds === []) {
            return [];
        }

        // Stale session state, orphan grants or cached tree IDs cannot authorize
        // an entity that no longer exists. The resulting list is always explicit.
        $existing = [];
        foreach ($DB->request([
            'SELECT' => 'id',
            'FROM' => Entity::getTable(),
            'WHERE' => ['id' => $candidateIds],
            'ORDERBY' => 'id ASC',
        ]) as $row) {
            $entityId = self::entityId($row['id']);
            if ($entityId !== null) {
                $existing[] = $entityId;
            }
        }
        return $existing;
    }

    /** @return list<int> Owner plus descendants only when the object is recursive. */
    private static function objectEntityIds(CommonDBTM $item): array
    {
        $owner = self::entityId($item->getEntityID());
        if ($owner === null || !(Entity::getById($owner) instanceof Entity)) {
            return [];
        }
        if (!(bool) ($item->fields['is_recursive'] ?? false)) {
            return [$owner];
        }

        $ids = [];
        foreach (getSonsOf(Entity::getTable(), $owner) as $value) {
            $entityId = self::entityId($value);
            if ($entityId !== null) {
                $ids[$entityId] = $entityId;
            }
        }
        return array_values($ids);
    }

    private static function entityId(mixed $value): ?int
    {
        return $value === 0 || $value === '0' ? 0 : Input::positiveId($value);
    }

    /** @return array{token?:string} */
    private static function accessParameters(array $parameters): array
    {
        if (!array_key_exists('token', $parameters) && !array_key_exists('token', $_GET)) {
            return [];
        }
        $value = $parameters['token'] ?? ($_GET['token'] ?? null);
        // An explicitly malformed token must not silently fall back to a cached token.
        return ['token' => is_string($value) && strlen($value) <= 128 ? $value : ''];
    }

    /** @return array<string,mixed>|null */
    private static function decodeConfiguration(mixed $value): ?array
    {
        if (is_array($value)) {
            return $value;
        }
        if (!is_string($value) || strlen($value) > 512) {
            return null;
        }

        $decoded = json_decode($value, true, 8, JSON_THROW_ON_ERROR);
        return is_array($decoded) ? $decoded : null;
    }

    private static function deny(string $code, array $ids, bool $groupUnavailable = false): never
    {
        Audit::event($code, $ids);
        throw new DomainException(
            $groupUnavailable
                ? __('The configured group is unavailable.', 'stusersbygroup')
                : __('You do not have permission to look up these users.', 'stusersbygroup'),
        );
    }
}
