<?php
/** Isolated test: real GLPI class metadata, simulated DB iterator; no SQL executed. */
declare(strict_types=1);
if (PHP_SAPI !== 'cli' || count($argv) !== 2) { exit(2); }
$loader = require $argv[1] . '/vendor/autoload.php';
$loader->addPsr4('GlpiPlugin\\Stusersbygroup\\', dirname(__DIR__) . '/src', true);
use Glpi\Form\Question;
use GlpiPlugin\Stusersbygroup\QuestionType\UserFromGroup;
use GlpiPlugin\Stusersbygroup\Validation\DestinationGuard;
$DB = new class {
    public array $requests = [];
    public function request(array $criteria): array {
        $this->requests[] = $criteria;
        if ($criteria['SELECT'] !== 'id' || $criteria['FROM'] !== Question::getTable()
            || $criteria['WHERE']['type'] !== UserFromGroup::class || count($criteria['WHERE']['id']) > 500) {
            throw new LogicException('Unexpected lookup criteria');
        }
        return array_map(static fn(int $id): array => ['id' => (string) $id], array_values(array_intersect($criteria['WHERE']['id'], [3, 500, 501, 1001])));
    }
};
$method = new ReflectionMethod(DestinationGuard::class, 'customQuestionIds');
if ($method->invoke(null, []) !== [] || $DB->requests !== []) { throw new RuntimeException('Empty input queried database'); }
if ($method->invoke(null, range(1, 1001)) !== [3 => true, 500 => true, 501 => true, 1001 => true]
    || count($DB->requests) !== 3) { throw new RuntimeException('Incorrect batched result'); }
if (array_merge(...array_map(static fn(array $r): array => $r['WHERE']['id'], $DB->requests)) !== range(1, 1001)) {
    throw new RuntimeException('Candidates lost during batching');
}
echo 'OK GLPI=' . GLPI_VERSION . ' simulated iterator: empty=0 queries; 1001 IDs=3 queries; only custom type retained' . PHP_EOL;
