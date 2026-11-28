<?php

/**
 * Testes isolados com as classes REAIS da distribuição GLPI indicada.
 * Não inicializa o GLPI operacional, não conecta ao banco e não altera registros.
 * Uso: php tests/run.php /caminho/para/glpi
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$glpiPath = isset($argv[1]) ? realpath($argv[1]) : false;
if ($glpiPath === false || !is_file($glpiPath . '/vendor/autoload.php')) {
    fwrite(STDERR, "Uso: php tests/run.php /caminho/para/glpi\n");
    exit(2);
}

$loader = require $glpiPath . '/vendor/autoload.php';
$loader->addPsr4('GlpiPlugin\\Stusersbygroup\\', dirname(__DIR__) . '/src', true);

use Glpi\Form\Answer;
use Glpi\Form\AnswersSet;
use Glpi\Form\Destination\CommonITILField\ValidationField;
use Glpi\Form\Destination\CommonITILField\ValidationFieldConfig;
use Glpi\Form\Destination\CommonITILField\ValidationFieldStrategy;
use Glpi\Form\Destination\CommonITILField\ValidationFieldStrategyConfig;
use Glpi\Form\Condition\ConditionHandler\EmptyConditionHandler;
use Glpi\Form\Condition\ConditionHandler\VisibilityConditionHandler;
use Glpi\Form\Condition\ValueOperator;
use Glpi\Form\Export\Context\DatabaseMapper;
use Glpi\Form\Export\Specification\DataRequirementSpecification;
use Glpi\Form\Form;
use Glpi\Form\Question;
use Glpi\Form\QuestionType\QuestionTypesManager;
use Glpi\Http\Firewall;
use Glpi\Security\Attribute\SecurityStrategy;
use GlpiPlugin\Stusersbygroup\Compatibility;
use GlpiPlugin\Stusersbygroup\Condition\UserConditionHandler;
use GlpiPlugin\Stusersbygroup\Controller\UserLookupController;
use GlpiPlugin\Stusersbygroup\Controller\ValidationQuestionsController;
use GlpiPlugin\Stusersbygroup\Input;
use GlpiPlugin\Stusersbygroup\QuestionContext;
use GlpiPlugin\Stusersbygroup\QuestionGuard;
use GlpiPlugin\Stusersbygroup\QuestionType\Category;
use GlpiPlugin\Stusersbygroup\QuestionType\GroupConfig;
use GlpiPlugin\Stusersbygroup\QuestionType\UserFromGroup;
use GlpiPlugin\Stusersbygroup\RateLimiter;
use GlpiPlugin\Stusersbygroup\UserRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

require_once dirname(__DIR__) . '/setup.php';
require_once dirname(__DIR__) . '/hook.php';

// A safety tripwire, not a replacement implementation of GLPI's database.
// An accidental database operation fails the suite instead of touching data.
$DB = new class {
    public int $attempts = 0;

    public function __call(string $name, array $arguments): never
    {
        $this->attempts++;
        throw new LogicException('Database access is forbidden in the isolated test suite.');
    }
};

$_SESSION = [
    'stusersbygroup_audit' => ['access_denied' => time(), 'answer_rejected' => time()],
];
$_GET = [];
$_POST = [];

$passed = [];
$failed = [];

function expectSame(mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        throw new RuntimeException(
            'Expected ' . var_export($expected, true) . '; received ' . var_export($actual, true)
        );
    }
}

function expectThrows(callable $callback, string $class): void
{
    try {
        $callback();
    } catch (Throwable $error) {
        if (!$error instanceof $class) {
            throw new RuntimeException('Expected ' . $class . '; received ' . $error::class);
        }
        return;
    }
    throw new RuntimeException('Expected an exception of type ' . $class);
}

function check(string $name, callable $callback): void
{
    global $passed, $failed;
    try {
        $callback();
        $passed[] = $name;
    } catch (Throwable $error) {
        $failed[] = ['test' => $name, 'error' => $error::class . ': ' . $error->getMessage()];
    }
}

// Real dependency loading detects incompatible inheritance and signatures.
$sourceFiles = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(
    dirname(__DIR__) . '/src',
    FilesystemIterator::SKIP_DOTS
));
$classes = [];
foreach ($sourceFiles as $sourceFile) {
    if ($sourceFile->getExtension() !== 'php') {
        continue;
    }
    $relative = substr($sourceFile->getPathname(), strlen(dirname(__DIR__) . '/src/'), -4);
    $classes[] = 'GlpiPlugin\\Stusersbygroup\\' . str_replace(DIRECTORY_SEPARATOR, '\\', $relative);
}
sort($classes);
foreach ($classes as $class) {
    check('autoload: ' . $class, static fn() => expectSame(true, class_exists($class)));
}

check('compatibility accepts the supplied reviewed version', static function (): void {
    expectSame(
        Compatibility::supportsVersion(GLPI_VERSION),
        Compatibility::isSupported()
    );
});

check('prerequisite hook succeeds with real distribution APIs', static function (): void {
    expectSame([], Compatibility::missingRequirements());
    expectSame(true, plugin_stusersbygroup_check_prerequisites());
    expectSame(['min' => Compatibility::MIN_GLPI, 'max' => Compatibility::MAX_GLPI], plugin_version_stusersbygroup()['requirements']['glpi']);
});
foreach (['12.0.0', '12.0.1', '12.0.2', '12.0.13', '12.0.99', '12.0.100', '12.1.0', '12.99.99'] as $version) {
    check('stable GLPI 12 version policy allows ' . $version, static fn() => expectSame(true, Compatibility::supportsVersion($version)));
}
foreach (['', '10.0.26', '11.0.13', '13.0.0', '12.0.0-rc1', '12.0.14-dev', '12.0.13-rc1', '12', '12.0.13foo'] as $version) {
    check('version policy rejects ' . ($version ?: 'empty'), static fn() => expectSame(false, Compatibility::supportsVersion($version)));
}

foreach ([1, 17, PHP_INT_MAX, '1', '17', (string) PHP_INT_MAX] as $index => $input) {
    check('positive integer accepted #' . $index, static fn() => expectSame((int) $input, Input::positiveId($input)));
}
$invalidIds = [
    null, false, true, 0, -1, 1.0, 1.5, INF, NAN, '', '0', '-1', '+1',
    '01', ' 1', '1 ', "1\n", '1e2', '1.0', '0x10', '1 OR 1=1',
    '<script>alert(1)</script>', '１', [], [1], ['items_id' => 1], new stdClass(),
    str_repeat('9', 80), (string) PHP_INT_MAX . '0',
];
foreach ($invalidIds as $index => $input) {
    check('invalid ID rejected #' . $index, static fn() => expectSame(null, Input::positiveId($input)));
}

check('question context preserves root zero in an explicit entity scope', static function (): void {
    $root = new QuestionContext(new Question(), new Form(), new Group(), [0]);
    expectSame([0], $root->entityIds);
    $multiple = new QuestionContext(new Question(), new Form(), new Group(), [0, 24]);
    expectSame([0, 24], $multiple->entityIds);
});
check('question context rejects empty and malformed entity scopes before any query', static function (): void {
    foreach ([[], [1 => 24], ['entity' => 0], ['0'], [false], [true], [1.0], [-1], [[0]], [null]] as $entities) {
        expectThrows(
            static fn() => new QuestionContext(new Question(), new Form(), new Group(), $entities),
            InvalidArgumentException::class,
        );
    }
});
check('native complete entity criteria keep root scope under show-all session state', static function (): void {
    $session = $_SESSION;
    try {
        $_SESSION['glpishowallentities'] = 1;
        $_SESSION['glpiactiveentities'] = [0, 999];
        // The native global alias wraps the criterion under a collision-safe
        // numeric key. Assert its restriction, independent of that wrapper key.
        expectSame(
            [['glpi_profiles_users.entities_id' => [0]]],
            array_values(getEntitiesRestrictCriteria('glpi_profiles_users', '', [0], true, true)),
        );
    } finally {
        $_SESSION = $session;
    }
});

check('group JSON roundtrip preserves the numeric reference only', static function (): void {
    $config = GroupConfig::jsonDeserialize(['groups_id' => '24']);
    expectSame(24, $config->getGroupId());
    expectSame(['groups_id' => 24], $config->jsonSerialize());
    expectSame('{"groups_id":24}', json_encode($config, JSON_THROW_ON_ERROR));
});
check('missing or unknown stored group configuration fails closed', static function (): void {
    expectSame(0, GroupConfig::jsonDeserialize([])->getGroupId());
    expectSame(0, GroupConfig::jsonDeserialize(['groups_id' => 24, 'untrusted' => 'ignored'])->getGroupId());
    expectSame(0, GroupConfig::jsonDeserialize([24])->getGroupId());
});
foreach ([null, 0, false, [], '24 OR 1=1'] as $index => $input) {
    check('corrupt stored group fails closed #' . $index, static function () use ($input): void {
        expectSame(0, GroupConfig::jsonDeserialize(['groups_id' => $input])->getGroupId());
    });
}

$type = new UserFromGroup();
$question = new Question();
$question->fields = [
    'id' => 42,
    'name' => 'Colaborador de teste',
    'type' => UserFromGroup::class,
    'is_mandatory' => 1,
    'extra_data' => '{"groups_id":24}',
];

check('official registration resolves the custom question class', static function () use ($question, $type): void {
    $manager = QuestionTypesManager::getInstance();
    $manager->registerPluginCategory(new Category());
    $manager->registerPluginQuestionType($type);
    expectSame(true, $manager->isValidQuestionType(UserFromGroup::class));
    expectSame(UserFromGroup::class, $question->getQuestionType()::class);
    $options = $manager->getQuestionTypesDropdownValuesForCategory(new Category());
    expectSame(true, isset($options[UserFromGroup::class]));
});

check('native Question hydrates the custom JSON config', static function () use ($question): void {
    $config = $question->getExtraDataConfig();
    expectSame(GroupConfig::class, $config::class);
    expectSame(24, $config->getGroupId());
});

check('anonymous access and all prefilled defaults remain disabled', static function () use ($type): void {
    expectSame(false, $type->isAllowedForUnauthenticatedAccess());
    expectSame(null, $type->formatPredefinedValue('24'));
    expectSame(null, $type->formatDefaultValueForDB('24'));
    expectSame(null, $type->getDefaultValueConfigClass());
    expectSame(false, $type->validateExtraDataInput(['groups_id' => 24]));
});

$snapshot = ['itemtype' => User::class, 'items_id' => 17, 'label' => 'Ana de Teste (#17)'];
check('native Answer roundtrip preserves ID and immutable display label', static function () use ($question, $snapshot): void {
    $encoded = json_encode(new Answer($question, $snapshot), JSON_THROW_ON_ERROR);
    $answer = Answer::fromDecodedJsonData(json_decode($encoded, true, 512, JSON_THROW_ON_ERROR));
    expectSame($snapshot, $answer->getRawAnswer());
    expectSame(UserFromGroup::class, $answer->getRawType());
    expectSame(42, $answer->getQuestionId());
});
check('optional empty string reloads through the real native Answer', static function () use ($question): void {
    $encoded = json_encode(new Answer($question, ''), JSON_THROW_ON_ERROR);
    $answer = Answer::fromDecodedJsonData(json_decode($encoded, true, 512, JSON_THROW_ON_ERROR));
    expectSame('', $answer->getRawAnswer());
});
check('native specific-answer approval reads saved custom User snapshot and step', static function () use ($question, $snapshot): void {
    $answers = new AnswersSet();
    $answers->fields['answers'] = json_encode([new Answer($question, $snapshot)], JSON_THROW_ON_ERROR);
    $strategy = new ValidationFieldStrategyConfig(ValidationFieldStrategy::SPECIFIC_ANSWERS, specific_question_ids: [42], specific_validation_step_id: 7);
    $config = ValidationFieldConfig::jsonDeserialize((new ValidationFieldConfig([$strategy]))->jsonSerialize());
    $result = (new ValidationField())->applyConfiguratedValueToInputUsingAnswers($config, ['name' => 'unchanged'], $answers);
    expectSame('unchanged', $result['name']);
    expectSame(0, $result['_add_validation']);
    expectSame([['validatortype' => User::class, 'itemtype_target' => User::class, 'items_id_target' => 17, 'validationsteps_id' => 7]], $result['_validation_targets']);
});
check('empty optional custom answer cannot create a native approval target', static function () use ($question): void {
    $answers = new AnswersSet();
    $answers->fields['answers'] = json_encode([new Answer($question, '')], JSON_THROW_ON_ERROR);
    $config = new ValidationFieldConfig([new ValidationFieldStrategyConfig(ValidationFieldStrategy::SPECIFIC_ANSWERS, specific_question_ids: [42])]);
    expectSame(['name' => 'unchanged'], (new ValidationField())->applyConfiguratedValueToInputUsingAnswers($config, ['name' => 'unchanged'], $answers));
});
check('native approval targets coexist with custom answers without rewriting native actor', static function () use ($question, $snapshot): void {
    $answers = new AnswersSet();
    $answers->fields['answers'] = json_encode([new Answer($question, $snapshot)], JSON_THROW_ON_ERROR);
    $config = new ValidationFieldConfig([
        new ValidationFieldStrategyConfig(ValidationFieldStrategy::SPECIFIC_ACTORS, specific_actors: [Group::class => [25]]),
        new ValidationFieldStrategyConfig(ValidationFieldStrategy::SPECIFIC_ANSWERS, specific_question_ids: [42]),
    ]);
    $result = (new ValidationField())->applyConfiguratedValueToInputUsingAnswers($config, [], $answers);
    expectSame([Group::class, User::class], array_column($result['_validation_targets'], 'itemtype_target'));
    expectSame([25, 17], array_column($result['_validation_targets'], 'items_id_target'));
});
check('snapshot formatting does not reload users or group membership', static function () use ($type, $question, $snapshot): void {
    expectSame($snapshot['label'], $type->formatRawAnswer($snapshot, $question));
    expectSame('', $type->formatRawAnswer('', $question));
    expectSame('User #17', $type->formatRawAnswer(['itemtype' => 'User', 'items_id' => 17], $question));
});
check('HTML-like names remain plain text for native escaping', static function () use ($type, $question): void {
    $label = '<img src=x onerror=alert(1)> & "Teste"';
    $raw = $type->formatRawAnswer(['itemtype' => 'User', 'items_id' => 17, 'label' => $label], $question);
    expectSame($label, $raw);
    $escaped = htmlescape($raw);
    expectSame(false, str_contains($escaped, '<img'));
    expectSame(true, str_contains($escaped, '&lt;img'));
    expectSame(false, $type instanceof \Glpi\Form\QuestionType\RawAnswerIsHtmlInterface);
});

check('condition values are stable before and after persistence', static function () use ($type, $snapshot): void {
    expectSame('17', $type->transformConditionValueForComparisons('17', new GroupConfig(24)));
    expectSame('17', $type->transformConditionValueForComparisons($snapshot, new GroupConfig(24)));
    foreach (['', null, 0, '0', false, [], ['itemtype' => 'Group', 'items_id' => 17]] as $value) {
        expectSame('', $type->transformConditionValueForComparisons($value, new GroupConfig(24)));
    }
});
check('condition editor retains visibility/empty and adds scoped User ID comparisons', static function () use ($type, $snapshot): void {
    $handlers = $type->getConditionHandlers(new GroupConfig(24));
    expectSame([VisibilityConditionHandler::class, EmptyConditionHandler::class, UserConditionHandler::class], array_map('get_class', $handlers));
    $empty = $handlers[1];
    expectSame(true, $empty->applyValueOperator('', ValueOperator::EMPTY, null, null));
    expectSame(false, $empty->applyValueOperator('17', ValueOperator::EMPTY, null, null));
    expectSame(true, $empty->applyValueOperator($snapshot, ValueOperator::NOT_EMPTY, null, null));
});
check('native User equality compares IDs before and after answer persistence', static function () use ($snapshot): void {
    $handler = new UserConditionHandler();
    $reference = ['itemtype' => User::class, 'items_id' => 17];
    expectSame(true, $handler->applyValueOperator('17', ValueOperator::EQUALS, $reference, null));
    expectSame(true, $handler->applyValueOperator($snapshot, ValueOperator::EQUALS, $reference, null));
    expectSame(false, $handler->applyValueOperator('18', ValueOperator::EQUALS, $reference, null));
    expectSame(true, $handler->applyValueOperator('18', ValueOperator::NOT_EQUALS, $reference, null));
    expectSame(false, $handler->applyValueOperator($snapshot, ValueOperator::NOT_EQUALS, $reference, null));
    expectSame(false, $handler->applyValueOperator($snapshot, ValueOperator::CONTAINS, $reference, null));
});
check('User condition ignores names and preserves optional-empty semantics', static function () use ($snapshot): void {
    $handler = new UserConditionHandler();
    $renamed = ['itemtype' => User::class, 'items_id' => '17', 'label' => 'Nome alterado'];
    expectSame(true, $handler->applyValueOperator($snapshot, ValueOperator::EQUALS, $renamed, null));
    expectSame(false, $handler->applyValueOperator('', ValueOperator::EQUALS, $renamed, null));
    expectSame(true, $handler->applyValueOperator('', ValueOperator::NOT_EQUALS, $renamed, null));
});
check('malformed User condition operands fail closed', static function (): void {
    $handler = new UserConditionHandler();
    foreach ([0, '0', true, '17e0', ['itemtype' => 'Group', 'items_id' => 17], ['items_id' => 17], ['17']] as $invalid) {
        expectSame(false, $handler->applyValueOperator('17', ValueOperator::EQUALS, $invalid, null));
        expectSame(false, $handler->applyValueOperator('17', ValueOperator::NOT_EQUALS, $invalid, null));
        expectSame(false, $handler->applyValueOperator($invalid, ValueOperator::NOT_EQUALS, '17', null));
    }
});

check('native export requirement uses full group path', static function (): void {
    $group = new Group();
    $group->fields = ['id' => 24, 'name' => 'Suporte', 'completename' => 'TI > Suporte'];
    $requirement = DataRequirementSpecification::fromItem($group);
    expectSame(Group::class, $requirement->itemtype);
    expectSame('TI > Suporte', $requirement->name);
});
check('import remaps a group name to the destination ID', static function (): void {
    $mapper = new DatabaseMapper([0]);
    $mapper->addMappedItem(Group::class, 'TI > Suporte', 456);
    expectSame(['groups_id' => 456], UserFromGroup::prepareDynamicExtraDataForImport(['groups_id' => 'TI > Suporte'], $mapper));
});
check('numeric group names remain names, not source IDs', static function (): void {
    $mapper = new DatabaseMapper([0]);
    $mapper->addMappedItem(Group::class, '123', 456);
    expectSame(['groups_id' => 456], UserFromGroup::prepareDynamicExtraDataForImport(['groups_id' => '123'], $mapper));
});
check('import refuses an unmapped group', static function (): void {
    $mapper = new DatabaseMapper([0]);
    expectThrows(static fn() => UserFromGroup::prepareDynamicExtraDataForImport(['groups_id' => 'Ausente'], $mapper), LogicException::class);
});
foreach ([null, [], ['groups_id' => 24], ['groups_id' => false], ['groups_id' => ['TI']]] as $index => $extra) {
    check('import rejects malformed or installation-local reference #' . $index, static function () use ($extra): void {
        expectThrows(static fn() => UserFromGroup::prepareDynamicExtraDataForImport($extra, new DatabaseMapper([0])), InvalidArgumentException::class);
    });
}

check('display labels omit IDs, email and login when a human name exists', static function (): void {
    $_SESSION['glpinames_format'] = User::FIRSTNAME_BEFORE;
    $row = ['id' => 17, 'name' => 'private.login', 'firstname' => 'Ana', 'realname' => 'Teste', 'email' => 'private@example.invalid'];
    expectSame('Ana Teste', UserRepository::label($row));
    $row['id'] = 18;
    expectSame('Ana Teste', UserRepository::label($row));
});
check('unnamed accounts have a stable minimal label', static function (): void {
    expectSame('conta.teste', UserRepository::label(['id' => 17, 'name' => 'conta.teste']));
    expectSame('User', UserRepository::label(['id' => 18]));
});

check('rate limit allows exactly 60 requests and blocks the next', static function (): void {
    unset($_SESSION['stusersbygroup_lookup_times']);
    for ($i = 0; $i < RateLimiter::LIMIT; $i++) {
        expectSame(true, RateLimiter::consume(1000.0));
    }
    expectSame(false, RateLimiter::consume(1000.0));
    expectSame(RateLimiter::LIMIT, count($_SESSION['stusersbygroup_lookup_times']));
});
check('rate limit expires at the documented window boundary', static function (): void {
    expectSame(false, RateLimiter::consume(1059.999));
    expectSame(true, RateLimiter::consume(1060.0));
    expectSame([1060.0], $_SESSION['stusersbygroup_lookup_times']);
});
check('rate limiter ignores corrupt, expired and future timestamps', static function (): void {
    $_SESSION['stusersbygroup_lookup_times'] = ['1000', null, false, [], 1000, 999.0, 1100.0, 1040.0];
    expectSame(true, RateLimiter::consume(1060.0));
    expectSame([1040.0, 1060.0], $_SESSION['stusersbygroup_lookup_times']);
});

check('anonymous answer validation fails without querying the database', static function () use ($type, $question): void {
    unset($_SESSION['glpiID']);
    $result = $type->validateAnswer($question, '17');
    expectSame(false, $result->isValid());
    expectSame(42, $result->getErrors()[0]['question_id']);
});
check('final preparation rejects direct anonymous and malformed submissions', static function () use ($type, $question): void {
    foreach (['17', 0, '0', false, [], ['items_id' => 17], ''] as $value) {
        expectThrows(static fn() => $type->prepareEndUserAnswer($question, $value), RuntimeException::class);
    }
});
check('native GLPI 12 CSRF with AJAX intent', static function (): void {
    $guard = \GlpiPlugin\Stusersbygroup\RequestGuard::class;
    $headers = ['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest'];
    expectSame(true, $guard::allowsAjax(Request::create('/lookup', 'POST', [], [], [], $headers + ['HTTP_SEC_FETCH_SITE' => 'same-origin'])));
    foreach (['cross-site', 'same-site', 'invalid'] as $site) {
        expectSame(false, $guard::allowsAjax(Request::create('/lookup', 'POST', [], [], [], $headers + ['HTTP_SEC_FETCH_SITE' => $site])));
    }
    expectSame(false, $guard::allowsAjax(Request::create('/lookup', 'POST', [], [], [], ['HTTP_SEC_FETCH_SITE' => 'same-origin'])));
    expectSame(false, $guard::allowsAjax(Request::create('/lookup', 'GET', [], [], [], $headers)));
});

check('lookup controller refuses anonymous callers', static function (): void {
    $request = Request::create('/lookup', 'POST', ['form_id' => '1', 'question_id' => '42', 'term' => 'Ana']);
    $response = (new UserLookupController())($request);
    expectSame(403, $response->getStatusCode());
    $payload = json_decode($response->getContent(), true, 512, JSON_THROW_ON_ERROR);
    expectSame([], $payload['results']);
    expectSame(false, $payload['pagination']['more']);
    expectSame('no-store, private', $response->headers->get('Cache-Control'));
});
check('lookup refuses non-POST requests before any query', static function (): void {
    foreach (['GET', 'HEAD', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'] as $method) {
        $response = (new UserLookupController())(Request::create('/lookup', $method));
        expectSame(405, $response->getStatusCode());
        expectSame('POST', $response->headers->get('Allow'));
    }
});
check('question lifecycle guard leaves native question types untouched', static function (): void {
    $native = new Question();
    $native->fields = ['id' => 7, 'type' => \Glpi\Form\QuestionType\QuestionTypeShortText::class];
    $native->input = ['id' => 7, 'name' => 'Texto nativo'];
    $before = $native->input;
    QuestionGuard::beforeUpdate($native);
    expectSame($before, $native->input);
    $native->input = ['type' => \Glpi\Form\QuestionType\QuestionTypeShortText::class, 'name' => 'Novo texto'];
    $before = $native->input;
    QuestionGuard::beforeAdd($native);
    expectSame($before, $native->input);
});
check('question lifecycle guard ignores non-question objects', static function (): void {
    $user = new User();
    $user->fields = ['id' => 7];
    $user->input = ['name' => 'teste'];
    QuestionGuard::beforeUpdate($user);
    expectSame(['name' => 'teste'], $user->input);
});
check('lookup registers a native authenticated route with the GLPI 11 compatible metadata', static function (): void {
    // Public method metadata only; no private properties or methods are read.
    $method = new ReflectionMethod(UserLookupController::class, '__invoke');
    $routes = $method->getAttributes(Route::class);
    expectSame(1, count($routes));
    expectSame('/lookup', $routes[0]->newInstance()->getPath());
    // These plugin route listeners do not convert a route method mismatch into
    // an HTTP 405 response. The explicit controller gate above is tested.
    expectSame([], $routes[0]->newInstance()->getMethods());
    $policies = $method->getAttributes(SecurityStrategy::class);
    expectSame(1, count($policies));
    expectSame(Firewall::STRATEGY_AUTHENTICATED, $policies[0]->newInstance()->strategy);
});
check('approval editor refuses anonymous discovery without querying the database', static function (): void {
    $response = (new ValidationQuestionsController())(Request::create(
        '/validation-questions', 'POST', ['form_id' => '1', 'destination_id' => '1']
    ));
    expectSame(403, $response->getStatusCode());
    $payload = json_decode($response->getContent(), true, 512, JSON_THROW_ON_ERROR);
    expectSame([], $payload['questions']);
    expectSame([], $payload['selected_by_index']);
    expectSame('no-store, private', $response->headers->get('Cache-Control'));
});
check('approval editor refuses non-POST methods before any query', static function (): void {
    foreach (['GET', 'HEAD', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'] as $method) {
        $response = (new ValidationQuestionsController())(Request::create('/validation-questions', $method));
        expectSame(405, $response->getStatusCode());
        expectSame('POST', $response->headers->get('Allow'));
    }
});
check('approval editor is registered as an authenticated native plugin route', static function (): void {
    $method = new ReflectionMethod(ValidationQuestionsController::class, '__invoke');
    $routes = $method->getAttributes(Route::class);
    expectSame(1, count($routes));
    expectSame('/validation-questions', $routes[0]->newInstance()->getPath());
    expectSame([], $routes[0]->newInstance()->getMethods());
    $policies = $method->getAttributes(SecurityStrategy::class);
    expectSame(1, count($policies));
    expectSame(Firewall::STRATEGY_AUTHENTICATED, $policies[0]->newInstance()->strategy);
});

check('suite performed no database operations', static function () use ($DB): void {
    expectSame(0, $DB->attempts);
});

$report = [
    'suite' => 'isolated_real_glpi_contracts',
    'plugin_version' => PLUGIN_STUSERSBYGROUP_VERSION,
    'glpi' => GLPI_VERSION,
    'php' => PHP_VERSION,
    'passed' => count($passed),
    'failed' => count($failed),
    'database_operations' => $DB->attempts,
    'failures' => $failed,
    'executed_tests' => $passed,
    'scope' => 'Real GLPI classes and libraries, isolated PHP tests; not a running GLPI web/database installation.',
    'not_covered' => [
        'Positive authenticated form lookup and submission',
        'Mandatory question validation through the full AnswersHandler and persisted form',
        'Database eligibility, active-profile entity grant intersection, inheritance, revocation and membership changes',
        'Authenticated empty-term and one-character search results',
        'Actual export queries, editor UI and browser interaction',
    ],
];
echo json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n";
exit($failed === [] ? 0 : 1);
