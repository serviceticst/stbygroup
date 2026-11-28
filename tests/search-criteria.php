<?php
/** Search regression. Optional GLPI path uses real compiler without a DB connection. CLI only. */
declare(strict_types=1);
namespace {
    if (PHP_SAPI !== 'cli') { http_response_code(404); exit(2); }
    $real = isset($argv[1]);
    if ($real) {
        $root = realpath($argv[1]);
        if ($root === false || !is_file($root . '/vendor/autoload.php')) {
            fwrite(STDERR, "Usage: php tests/search-criteria.php [/path/to/glpi]\n"); exit(2);
        }
        require $root . '/vendor/autoload.php';
    }
}
namespace Glpi\DBAL {
    if (!$real) {
        // Deliberately small test doubles; these do not simulate MySQL.
        final class QueryValue {
            public function __construct(public mixed $value) {}
            public function getValue(): string { return '?'; }
            public function getParams(): array { return [$this->value]; }
        }
        class QueryExpression {
            public function __construct(private string $sql, ?string $alias = null, private array $params = []) {}
            public function getValue(): string { return $this->sql; }
            public function getParams(): array { return $this->params; }
        }
        class QueryFunction {
            public static function locate(QueryValue $value, string $column): QueryExpression {
                return new QueryExpression('LOCATE(?, ' . $column . ')', null, $value->getParams());
            }
        }
        class QuerySubQuery {
            public function __construct(private array $criteria) {}
            public function getParams(): array { return $this->criteria['WHERE'][0]->getParams(); }
            public function getQuery(): string {
                return '(SELECT ' . $this->criteria['SELECT'] . ' FROM ' . $this->criteria['FROM'] . ' WHERE ' . $this->criteria['WHERE'][0]->getValue() . ')';
            }
        }
    }
}
namespace {
    use GlpiPlugin\Stusersbygroup\UserRepository;
    use Glpi\DBAL\QueryExpression;
    use Glpi\DBAL\QuerySubQuery;
    require dirname(__DIR__) . '/src/UserRepository.php';
    // Native compiler accepts null and never executes SQL when using buildQuery.
    $DB = null;
    $method = new \ReflectionMethod(UserRepository::class, 'termCriteria');
    $checks = 0;
    function verify(bool $ok, string $message): void {
        global $checks;
        if (!$ok) { throw new \RuntimeException($message); }
        $checks++;
    }
    $criteria = [];
    $allValues = [];
    foreach (['João', "D'Ávila", 'null', '100%_real', 'a?b', 'mail@example.test', 'a\\b', '0'] as $token) {
        $criterion = $method->invoke(null, $token);
        $parts = $criterion['OR'];
        verify(count($parts) === 4, 'expected four search fields');
        foreach (['firstname', 'realname', 'name'] as $i => $column) {
            verify($parts[$i] instanceof QueryExpression, 'not an expression');
            verify(substr_count($parts[$i]->getValue(), '?') === 1 && str_contains($parts[$i]->getValue(), $column) && str_ends_with($parts[$i]->getValue(), ' > 0'), 'incorrect LOCATE expression');
            verify($parts[$i]->getParams() === [$token], 'literal changed or lost');
        }
        $sub = $parts[3]['glpi_users.id'];
        verify($sub instanceof QuerySubQuery, 'email membership must use subquery');
        verify(substr_count($sub->getQuery(), '?') === 1 && str_contains($sub->getQuery(), 'glpi_useremails') && str_contains($sub->getQuery(), 'email'), 'email subquery incorrect');
        verify($sub->getParams() === [$token], 'email literal changed or lost');
        $criteria[] = $criterion;
        array_push($allValues, ...array_fill(0, 4, $token));
    }
    if ($real) {
        $iterator = new \DBmysqlIterator(null);
        $iterator->buildQuery(['SELECT' => 'id', 'FROM' => 'glpi_users', 'WHERE' => $criteria]);
        verify(substr_count($iterator->getSql(), '?') === count($allValues), 'outer query placeholder count mismatch');
        verify($iterator->getValues() === $allValues, 'outer query failed to propagate bound values in order');
    }
    echo 'OK ' . $checks . ' search criteria checks (' . ($real ? 'real GLPI query compiler; no database execution' : 'simulated DBAL contracts; no database execution') . ").\n";
}
