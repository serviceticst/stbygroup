<?php
/** ST Users by Group — Service TIC. SPDX-License-Identifier: GPL-3.0-or-later */
declare(strict_types=1);
namespace GlpiPlugin\Stusersbygroup;

use RuntimeException;

/** Explicit CLI-only identity migration; no install/uninstall side effects. */
final class IdentityMigration
{
    public const OLD = 'GlpiPlugin\\Stusuariosgrupo\\QuestionType\\UserFromGroup';
    public const NEW = 'GlpiPlugin\\Stusersbygroup\\QuestionType\\UserFromGroup';
    public const TABLES = ['glpi_forms_questions' => 'type', 'glpi_forms_answerssets' => 'answers'];
    private const MAX_ROWS = 1000000;

    /** Replace only the native answer metadata, never answer values or labels. */
    public static function rewriteAnswers(string $json, string $from, string $to): array
    {
        $data = json_decode($json, false, 512, JSON_THROW_ON_ERROR | JSON_BIGINT_AS_STRING);
        if (!is_array($data)) {
            throw new RuntimeException(__('Unexpected answer-set JSON format.', 'stusersbygroup'));
        }
        $expected = 0;
        foreach ($data as $answer) {
            if ($answer instanceof \stdClass && ($answer->raw_question_type ?? null) === $from) {
                $answer->raw_question_type = $to;
                ++$expected;
            }
        }
        if ($expected === 0) {
            return [$json, 0];
        }
        // Tokenise JSON strings rather than doing a blind namespace replacement.
        // The optional key/value match consumes a whole string token, including
        // escaped quote characters. Validate the result against the parsed model.
        $pattern = '~("(?:[^"\\\\]++|\\\\.)*+")(\s*:\s*("(?:[^"\\\\]++|\\\\.)*+"))?~s';
        $count = 0;
        $changed = preg_replace_callback($pattern, static function (array $m) use ($from, $to, &$count): string {
            if (isset($m[3]) && json_decode($m[1], false, 512, JSON_THROW_ON_ERROR) === 'raw_question_type'
                && json_decode($m[3], false, 512, JSON_THROW_ON_ERROR) === $from) {
                ++$count;
                return substr($m[0], 0, strlen($m[0]) - strlen($m[3])) . json_encode($to, JSON_THROW_ON_ERROR);
            }
            return $m[0];
        }, $json);
        if ($changed === null || $count !== $expected
            || self::canonical(json_decode($changed, false, 512, JSON_THROW_ON_ERROR | JSON_BIGINT_AS_STRING)) !== self::canonical($data)) {
            throw new RuntimeException(__('Unexpected answer-set JSON format.', 'stusersbygroup'));
        }
        return [$changed, $count];
    }

    private static function canonical(mixed $data): string
    {
        return json_encode($data, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION | JSON_UNESCAPED_UNICODE);
    }

    private static function hash(string $column, string $value): string
    {
        // The driver reads the server's stored representation. The token-only
        // replacement preserves all unrelated bytes; if the server rewrites
        // anything else, read-back verification safely refuses the migration.
        return hash('sha256', $value);
    }

    private static function rewrite(string $column, string $value, bool $reverse): array
    {
        $from = $reverse ? self::NEW : self::OLD;
        $to = $reverse ? self::OLD : self::NEW;
        return $column === 'type' ? ($value === $from ? [$to, 1] : [$value, 0]) : self::rewriteAnswers($value, $from, $to);
    }

    private static function fingerprint(object $db): string
    {
        return hash('sha256', json_encode([$db->dbhost, $db->dbdefault, GLPI_VERSION], JSON_THROW_ON_ERROR));
    }

    private static function ensureSchema(object $db): void
    {
        foreach (self::TABLES as $table => $column) {
            if (!$db->tableExists($table) || !$db->fieldExists($table, $column)) {
                throw new RuntimeException(__('Unexpected migration database schema.', 'stusersbygroup'));
            }
        }
    }

    public static function plan(object $db, bool $reverse = false): array
    {
        self::ensureSchema($db);
        $plan = ['format' => 1, 'database' => self::fingerprint($db), 'glpi' => GLPI_VERSION, 'rows' => []];
        foreach (self::TABLES as $table => $column) {
            $last = 0;
            do {
                $where = ['id' => ['>', $last]];
                if ($column === 'type') { $where['type'] = $reverse ? self::NEW : self::OLD; }
                $read = 0;
                foreach ($db->request(['SELECT' => ['id', $column], 'FROM' => $table, 'WHERE' => $where, 'ORDERBY' => 'id ASC', 'LIMIT' => 500]) as $row) {
                    ++$read;
                    $last = (int) $row['id'];
                    if ($row[$column] === null) { continue; }
                    $value = (string) $row[$column];
                    [$changed, $count] = self::rewrite($column, $value, $reverse);
                    if ($count === 0) { continue; }
                    // Mixed old/new type metadata in one answer-set would make
                    // reverse replacement ambiguous. Refuse rather than guess.
                    if ($column === 'answers' && self::rewriteAnswers($value, $reverse ? self::OLD : self::NEW, $reverse ? self::NEW : self::OLD)[1] !== 0) {
                        throw new RuntimeException(__('An answer set contains both plugin identities; manual review is required.', 'stusersbygroup'));
                    }
                    $plan['rows'][] = ['table' => $table, 'id' => $last, 'before' => self::hash($column, $value), 'after' => self::hash($column, $changed), 'references' => $count];
                    if (count($plan['rows']) > self::MAX_ROWS) { throw new RuntimeException(__('Migration plan is too large.', 'stusersbygroup')); }
                }
            } while ($read === 500);
        }
        return $plan;
    }

    private static function guardWrites(object $db): void
    {
        if (PHP_SAPI !== 'cli' || $db->isSlave() || !\Plugin::isPluginActive('stusersbygroup') || \Plugin::isPluginActive('stusuariosgrupo')) {
            throw new RuntimeException(__('Use CLI on the primary database with only the new plugin active.', 'stusersbygroup'));
        }
        $mode = null;
        foreach ($db->request(['SELECT' => 'value', 'FROM' => 'glpi_configs', 'WHERE' => ['context' => 'core', 'name' => 'maintenance_mode']]) as $row) { $mode = (string) $row['value']; }
        if ($mode !== '1') { throw new RuntimeException(__('Enable GLPI maintenance mode before writing.', 'stusersbygroup')); }
        $engines = [];
        foreach ($db->request(['SELECT' => ['TABLE_NAME', 'ENGINE'], 'FROM' => 'information_schema.TABLES', 'WHERE' => ['TABLE_SCHEMA' => $db->dbdefault, 'TABLE_NAME' => array_keys(self::TABLES)]]) as $row) {
            $engines[$row['TABLE_NAME']] = strtolower((string) $row['ENGINE']);
        }
        foreach (self::TABLES as $table => $column) {
            if (($engines[$table] ?? '') !== 'innodb') { throw new RuntimeException(__('Migration requires transactional InnoDB tables.', 'stusersbygroup')); }
        }
    }

    private static function read(object $db, string $table, string $column, int $id): string
    {
        foreach ($db->request(['SELECT' => [$column], 'FROM' => $table, 'WHERE' => ['id' => $id]]) as $row) {
            if (is_string($row[$column])) { return $row[$column]; }
        }
        throw new RuntimeException(__('Migration plan is stale or invalid; no changes committed.', 'stusersbygroup'));
    }

    /** Apply or revert only IDs in the reviewed plan; rollback refuses drift. */
    public static function execute(object $db, array $plan, bool $reverse): int
    {
        self::ensureSchema($db);
        self::guardWrites($db);
        if (($plan['format'] ?? null) !== 1 || ($plan['database'] ?? null) !== self::fingerprint($db)
            || ($plan['glpi'] ?? null) !== GLPI_VERSION || !is_array($plan['rows'] ?? null) || count($plan['rows']) > self::MAX_ROWS) {
            throw new RuntimeException(__('Migration plan is stale or invalid; no changes committed.', 'stusersbygroup'));
        }
        if (!$reverse && self::plan($db) !== $plan) {
            throw new RuntimeException(__('Migration plan is stale or invalid; no changes committed.', 'stusersbygroup'));
        }
        if ($reverse) {
            // Rollback is a cutover operation, not a way to erase later submissions.
            $inverse = $plan;
            foreach ($inverse['rows'] as &$row) {
                if (!is_array($row) || !isset($row['before'], $row['after'])) {
                    throw new RuntimeException(__('Migration plan is stale or invalid; no changes committed.', 'stusersbygroup'));
                }
                [$row['before'], $row['after']] = [$row['after'], $row['before']];
            }
            unset($row);
            if (self::plan($db, true) !== $inverse) {
                throw new RuntimeException(__('Migration plan is stale or invalid; no changes committed.', 'stusersbygroup'));
            }
        }
        $db->beginTransaction();
        try {
            $seen = [];
            foreach ($plan['rows'] as $row) {
                if (!is_array($row) || !is_string($row['table'] ?? null) || !isset(self::TABLES[$row['table']]) || !is_int($row['id'] ?? null) || $row['id'] <= 0
                    || !is_int($row['references'] ?? null) || $row['references'] <= 0) {
                    throw new RuntimeException(__('Migration plan is stale or invalid; no changes committed.', 'stusersbygroup'));
                }
                $table = $row['table']; $column = self::TABLES[$table]; $id = $row['id'];
                $key = $table . ':' . $id;
                if (isset($seen[$key])) { throw new RuntimeException(__('Migration plan is stale or invalid; no changes committed.', 'stusersbygroup')); }
                $seen[$key] = true;
                $before = $reverse ? ($row['after'] ?? null) : ($row['before'] ?? null);
                $after = $reverse ? ($row['before'] ?? null) : ($row['after'] ?? null);
                $value = self::read($db, $table, $column, $id);
                [$changed, $count] = self::rewrite($column, $value, $reverse);
                if (self::hash($column, $value) !== $before || self::hash($column, $changed) !== $after || $count !== $row['references']) {
                    throw new RuntimeException(__('Migration plan is stale or invalid; no changes committed.', 'stusersbygroup'));
                }
                // The operational maintenance window must stop all concurrent writers.
                if (!$db->update($table, [$column => $changed], ['id' => $id]) || $db->affectedRows() !== 1
                    || self::hash($column, self::read($db, $table, $column, $id)) !== $after) {
                    throw new RuntimeException(__('Migration write verification failed; no changes committed.', 'stusersbygroup'));
                }
            }
            if (self::plan($db, $reverse)['rows'] !== []) {
                throw new RuntimeException(__('Migration write verification failed; no changes committed.', 'stusersbygroup'));
            }
            $db->commit();
        } catch (\Throwable $e) {
            $db->rollBack();
            throw $e;
        }
        return count($plan['rows']);
    }
}
