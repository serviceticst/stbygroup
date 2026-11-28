<?php
/** Regression: render both PHP paths with simulated GLPI 12 contracts, no core or DB. */
declare(strict_types=1);
namespace {
    if (PHP_SAPI !== 'cli') { http_response_code(404); exit(2); }
    // Intentionally no getWebDir(), as in GLPI 12.
    class Plugin {}
    class User {}
    const UPDATE = 2;
    function __(string $text, ?string $domain = null): string { return $text; }
}
namespace Glpi\Application\View {
    final class TemplateRenderer {
        public static array $parameters = [];
        public static string $template = '';
        public static function getInstance(): self { return new self(); }
        public function render(string $template, array $parameters): string {
            self::$template = $template;
            self::$parameters = $parameters;
            return 'rendered';
        }
    }
}
namespace Glpi\Form {
    class Form {
        public function getID(): int { return 3; }
        public function can(int $id, int $right): bool { return true; }
    }
    class Question {
        public array $fields = ['type' => \GlpiPlugin\Stusersbygroup\QuestionType\UserFromGroup::class];
        public static function getByUuid(string $uuid): self { return new self(); }
        public function getID(): int { return 42; }
        public function getForm(): Form { return new Form(); }
        public function getEndUserInputName(): string { return 'question_42'; }
    }
}
namespace Glpi\Form\QuestionType { abstract class AbstractQuestionType {} }
namespace Glpi\DBAL { interface JsonFieldInterface extends \JsonSerializable {} }
namespace Glpi\Form\Condition {
    interface ConditionValueTransformerInterface {}
    enum Type { case QUESTION; case OTHER; }
    enum ValueOperator { case EQUALS; case NOT_EQUALS; }
    class ConditionData {
        public function __construct(private Type $type = Type::QUESTION) {}
        public function getItemType(): Type { return $this->type; }
        public function getItemUuid(): string { return 'test-question'; }
        public function getValue(): mixed { return null; }
    }
}
namespace Glpi\Form\Condition\ConditionHandler {
    interface ConditionHandlerInterface {}
}
namespace GlpiPlugin\Stusersbygroup {
    final class AccessPolicy {
        public static bool $allow = true;
        public static function forQuestion(\Glpi\Form\Question $question, bool $preview = false, array $params = []): object {
            if (!self::$allow) { throw new \DomainException('simulated denial'); }
            return (object) ['question' => $question, 'form' => $question->getForm()];
        }
    }
}
namespace {
    use Glpi\Application\View\TemplateRenderer;
    use Glpi\Form\Condition\ConditionData;
    use Glpi\Form\Condition\Type;
    use Glpi\Form\Question;
    use GlpiPlugin\Stusersbygroup\AccessPolicy;
    use GlpiPlugin\Stusersbygroup\Condition\UserConditionHandler;
    use GlpiPlugin\Stusersbygroup\QuestionType\UserFromGroupImplementation;
    foreach (['Input.php', 'PluginUrl.php', 'Condition/UserConditionHandler.php', 'QuestionType/UserFromGroupImplementation.php'] as $file) {
        require dirname(__DIR__) . '/src/' . $file;
    }
    $question = new Question();
    $renderer = new class extends UserFromGroupImplementation {};
    $handler = new UserConditionHandler();
    $checks = 0;
    function same(mixed $expected, mixed $actual, string $description): void {
        global $checks;
        if ($expected !== $actual) { throw new \RuntimeException($description . ': ' . var_export($actual, true)); }
        $checks++;
    }
    foreach (['' => '', '/' => '', '/glpi' => '/glpi', '/glpi/' => '/glpi', '/portal/ti' => '/portal/ti'] as $root => $expectedPrefix) {
        $CFG_GLPI = ['root_doc' => $root];
        $expected = $expectedPrefix . '/plugins/stusersbygroup/lookup';
        foreach ([true, false] as $allowed) {
            AccessPolicy::$allow = $allowed;
            same('rendered', $renderer->renderEndUserTemplate($question), 'renderer returns');
            same('@stusersbygroup/question_enduser.html.twig', TemplateRenderer::$template, 'template');
            same($expected, TemplateRenderer::$parameters['users_url'], 'renderer URL');
            same($allowed, TemplateRenderer::$parameters['available'], 'renderer access decision');
            same($allowed ? 3 : 0, TemplateRenderer::$parameters['form_id'], 'renderer form binding');
            $params = $handler->getTemplateParameters(new ConditionData());
            same($expected, $params['users_url'], 'condition URL');
            same($allowed, $params['available'], 'condition access decision');
            same($allowed ? 3 : 0, $params['form_id'], 'condition form binding');
        }
        $params = $handler->getTemplateParameters(new ConditionData(Type::OTHER));
        same(false, $params['available'], 'non-question denied');
        same($expected, $params['users_url'], 'non-question URL');
    }
    echo "OK $checks checks for both rendering methods with simulated GLPI contracts and no Plugin::getWebDir; no real Twig/HTTP/DB.\n";
}
