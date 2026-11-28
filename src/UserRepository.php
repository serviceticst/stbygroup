<?php

/**
 * ST Users by Group — Service TIC Soluções Tecnológicas.
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

declare(strict_types=1);

namespace GlpiPlugin\Stusersbygroup;

use Config;
use DomainException;
use Glpi\DBAL\QueryFunction;
use Glpi\DBAL\QuerySubQuery;
use User;

final class UserRepository
{
    public const PAGE_SIZE = 20;
    public const MAX_PAGE = 50;
    public const MIN_TERM_LENGTH = 0;
    public const MAX_TERM_LENGTH = 100;

    /** @return array{id:mixed,name:mixed,firstname:mixed,realname:mixed}|null */
    public static function findEligible(QuestionContext $context, int $id): ?array
    {
        global $DB;

        if ($id <= 0) {
            return null;
        }
        $criteria = self::criteria($context);
        $criteria['WHERE']['glpi_users.id'] = $id;
        $criteria['LIMIT'] = 1;
        foreach ($DB->request($criteria) as $row) {
            return $row;
        }
        return null;
    }

    /** @return array{results:array<array{id:string,text:string,title:string}>,pagination:array{more:bool}} */
    public static function search(QuestionContext $context, string $term, int $page): array
    {
        global $DB;

        $term = trim($term);
        if (
            $page < 1
            || $page > self::MAX_PAGE
            || !mb_check_encoding($term, 'UTF-8')
            || mb_strlen($term, 'UTF-8') < self::MIN_TERM_LENGTH
            || mb_strlen($term, 'UTF-8') > self::MAX_TERM_LENGTH
            || preg_match('/[\x00-\x1F\x7F]/u', $term) === 1
        ) {
            throw new DomainException(__('Invalid search. Use up to 100 characters and refine the name searched.', 'stusersbygroup'));
        }

        $terms = preg_split('/\s+/u', $term, -1, PREG_SPLIT_NO_EMPTY);
        if (!is_array($terms) || count($terms) > 10) {
            throw new DomainException(__('Invalid search. Use up to 100 characters and refine the name searched.', 'stusersbygroup'));
        }

        $criteria = self::criteria($context);
        foreach ($terms as $token) {
            // Native LOCATE quotes the token as a value. It treats % and _ literally,
            // including when MySQL's NO_BACKSLASH_ESCAPES SQL mode is enabled.
            $criteria['WHERE'][] = [
                'OR' => [
                    ['RAW' => [(string) QueryFunction::locate($token, 'glpi_users.firstname') => ['>', 0]]],
                    ['RAW' => [(string) QueryFunction::locate($token, 'glpi_users.realname') => ['>', 0]]],
                    ['RAW' => [(string) QueryFunction::locate($token, 'glpi_users.name') => ['>', 0]]],
                    // Keep emails inside a subquery so multiple addresses cannot
                    // duplicate users or change the page size/order. The outer
                    // query still applies every group/entity/account restriction.
                    ['glpi_users.id' => new QuerySubQuery([
                        'SELECT' => 'users_id',
                        'FROM' => 'glpi_useremails',
                        'WHERE' => [
                            'RAW' => [(string) QueryFunction::locate($token, 'email') => ['>', 0]],
                        ],
                    ])],
                ],
            ];
        }

        $criteria['ORDERBY'] = [
            'glpi_users.realname ASC',
            'glpi_users.firstname ASC',
            'glpi_users.name ASC',
            'glpi_users.id ASC',
        ];
        $criteria['LIMIT'] = self::PAGE_SIZE + 1;
        $criteria['START'] = ($page - 1) * self::PAGE_SIZE;

        $results = [];
        foreach ($DB->request($criteria) as $row) {
            $results[] = ['id' => (string) $row['id'], 'text' => self::label($row)];
        }
        $more = count($results) > self::PAGE_SIZE && $page < self::MAX_PAGE;
        $results = array_slice($results, 0, self::PAGE_SIZE);
        // Fetch one default/fallback email only for this authorized page. This
        // follows UserEmail::getDefaultForUser without an N+1 lookup or an
        // unrestricted native user-info-card endpoint.
        $emails = self::getDefaultEmails(array_column($results, 'id'));
        foreach ($results as &$result) {
            $result['title'] = $emails[(int) $result['id']] ?? '';
        }
        unset($result);

        return [
            'results' => $results,
            'pagination' => ['more' => $more],
        ];
    }

    /** Text only; the output boundary must apply HTML escaping when needed. */
    public static function label(array $row): string
    {
        $first = trim((string) ($row['firstname'] ?? ''));
        $last = trim((string) ($row['realname'] ?? ''));
        $name = (int) ($_SESSION['glpinames_format'] ?? User::FIRSTNAME_BEFORE) === User::FIRSTNAME_BEFORE
            ? trim($first . ' ' . $last)
            : trim($last . ' ' . $first);
        if ($name === '') {
            $name = trim((string) ($row['name'] ?? ''));
        }
        if ($name === '') {
            $name = __('User', 'stusersbygroup');
        }
        return mb_substr($name, 0, 200, 'UTF-8');
    }

    /**
     * @param list<string> $ids IDs from the already authorized, bounded page.
     * @return array<int, string>
     */
    private static function getDefaultEmails(array $ids): array
    {
        global $DB;

        if ($ids === []) {
            return [];
        }

        $emails = [];
        foreach ($DB->request([
            'SELECT' => ['users_id', 'email'],
            'FROM' => 'glpi_useremails',
            'WHERE' => ['users_id' => array_map('intval', $ids)],
            'ORDERBY' => ['users_id ASC', 'is_default DESC', 'id ASC'],
        ]) as $row) {
            $id = (int) $row['users_id'];
            if (!array_key_exists($id, $emails)) {
                $emails[$id] = (string) $row['email'];
            }
        }

        return $emails;
    }

    /**
     * One query, direct membership, native entity inheritance and an existing profile.
     * No group members, permission decision or name result is cached by this plugin.
     */
    private static function criteria(QuestionContext $context): array
    {
        $configuration = Config::getConfigurationValues('core', ['system_user']);
        $systemUser = (int) ($configuration['system_user'] ?? 0);

        return [
            'SELECT' => [
                'glpi_users.id',
                'glpi_users.name',
                'glpi_users.firstname',
                'glpi_users.realname',
            ],
            'DISTINCT' => true,
            'FROM' => 'glpi_users',
            'INNER JOIN' => [
                'glpi_groups_users' => [
                    'ON' => ['glpi_groups_users' => 'users_id', 'glpi_users' => 'id'],
                ],
                'glpi_profiles_users' => [
                    'ON' => ['glpi_profiles_users' => 'users_id', 'glpi_users' => 'id'],
                ],
                'glpi_profiles' => [
                    'ON' => ['glpi_profiles' => 'id', 'glpi_profiles_users' => 'profiles_id'],
                ],
            ],
            'WHERE' => [
                'glpi_groups_users.groups_id' => (int) $context->group->getID(),
                'glpi_users.is_active' => 1,
                'glpi_users.is_deleted' => 0,
                ['NOT' => ['glpi_users.id' => $systemUser]],
                // Complete criteria prevent GLPI's show-all-entities shortcut;
                // an explicit empty scope must never become an unrestricted query.
                getEntitiesRestrictCriteria('glpi_profiles_users', '', $context->entityIds, true, true),
                ['OR' => [
                    ['glpi_users.begin_date' => null],
                    ['glpi_users.begin_date' => ['<', QueryFunction::now()]],
                ]],
                ['OR' => [
                    ['glpi_users.end_date' => null],
                    ['glpi_users.end_date' => ['>', QueryFunction::now()]],
                ]],
            ],
        ];
    }
}
