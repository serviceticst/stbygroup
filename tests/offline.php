<?php
/** Local tests with small simulated contracts, not a GLPI installation. GPL-3.0-or-later. */
namespace {
    if (PHP_SAPI !== 'cli') { http_response_code(404); exit(2); }
    class User {}
}
namespace Glpi\DBAL {
    interface JsonFieldInterface extends \JsonSerializable { public static function jsonDeserialize(array $data): self; }
}
namespace Glpi\Form\Condition {
    enum ValueOperator { case EQUALS; case NOT_EQUALS; case CONTAINS; }
    class ConditionData {}
}
namespace Glpi\Form\Condition\ConditionHandler {
    use Glpi\DBAL\JsonFieldInterface;
    use Glpi\Form\Condition\ConditionData;
    use Glpi\Form\Condition\ValueOperator;
    interface ConditionHandlerInterface {
        public function getSupportedValueOperators(): array;
        public function getTemplate(): ?string;
        public function getTemplateParameters(ConditionData $condition): array;
        public function applyValueOperator(mixed $a, ValueOperator $operator, mixed $b, ?JsonFieldInterface $config): bool;
    }
}
namespace Symfony\Component\HttpFoundation {
    final class Request {
        public object $headers;
        public function __construct(private string $method, ?string $intent) {
            $this->headers = new class($intent) {
                public function __construct(private ?string $intent) {}
                public function get(string $key): ?string { return $key === 'X-Requested-With' ? $this->intent : null; }
            };
        }
        public function isMethod(string $method): bool { return $method === $this->method; }
    }
}
namespace Glpi\Http {
    final class CsrfChecker {
        public static bool $allow = true;
        public static bool $throws = false;
        public static int $calls = 0;
        public function isRequestSafeFromCSRF(\Symfony\Component\HttpFoundation\Request $request): bool {
            self::$calls++;
            if (self::$throws) { throw new \RuntimeException('simulated native error'); }
            return self::$allow;
        }
    }
}
namespace {
    use Glpi\Form\Condition\ValueOperator as Op;
    use Glpi\Http\CsrfChecker;
    use GlpiPlugin\Stusersbygroup\Condition\UserConditionHandler;
    use GlpiPlugin\Stusersbygroup\QuestionType\GroupConfig;
    use GlpiPlugin\Stusersbygroup\RequestGuard;
    use GlpiPlugin\Stusersbygroup\Input;
    use Symfony\Component\HttpFoundation\Request;
    $root = dirname(__DIR__) . '/src/';
    foreach (['Input.php', 'QuestionType/GroupConfig.php', 'Condition/UserConditionHandler.php', 'RequestGuard.php'] as $file) { require $root . $file; }
    $count = 0;
    function same(mixed $expected, mixed $actual, string $name): void {
        global $count;
        if ($expected !== $actual) { throw new \RuntimeException($name . ': unexpected result'); }
        $count++;
    }
    $config = GroupConfig::jsonDeserialize(['groups_id' => '17']);
    same(['groups_id' => 17], $config->jsonSerialize(), 'configuration preserved');
    same(17, $config->getGroupId(), 'group ID');
    same(0, GroupConfig::jsonDeserialize(['groups_id' => 17, 'extra' => true])->getGroupId(), 'unknown keys');
    foreach ([null, false, true, 0, -1, 1.0, '', '01', ' 1', '1e2', [], str_repeat('9', 80)] as $bad) {
        same(null, Input::positiveId($bad), 'reject malformed ID');
        same(0, GroupConfig::jsonDeserialize(['groups_id' => $bad])->getGroupId(), 'invalid config closed');
    }
    $handler = new UserConditionHandler();
    $ref = ['itemtype' => 'User', 'items_id' => 17];
    $answer = $ref + ['label' => 'Nome anterior'];
    same(true, $handler->applyValueOperator('17', Op::EQUALS, $ref, $config), 'legacy scalar');
    same(true, $handler->applyValueOperator($answer, Op::EQUALS, $ref, $config), 'persisted snapshot');
    same(false, $handler->applyValueOperator($answer, Op::NOT_EQUALS, $ref, $config), 'same ID');
    same(true, $handler->applyValueOperator('18', Op::NOT_EQUALS, $ref, $config), 'different ID');
    same(false, $handler->applyValueOperator('18', Op::EQUALS, $ref, null), 'different ID equality');
    same(false, $handler->applyValueOperator('17', Op::CONTAINS, $ref, null), 'unsupported operator');
    same(false, $handler->applyValueOperator('17', Op::EQUALS, ['itemtype' => 'Group', 'items_id' => 17], $config), 'wrong itemtype');
    same(false, $handler->applyValueOperator('01', Op::NOT_EQUALS, $ref, $config), 'malformed input');
    same(false, $handler->applyValueOperator('', Op::EQUALS, $ref, $config), 'empty equality');
    same(true, $handler->applyValueOperator('', Op::NOT_EQUALS, $ref, $config), 'empty inequality');
    same(false, RequestGuard::allowsAjax(new Request('GET', 'XMLHttpRequest')), 'GET denied');
    same(false, RequestGuard::allowsAjax(new Request('POST', null)), 'missing intent denied');
    same(false, RequestGuard::allowsAjax(new Request('POST', 'other')), 'wrong intent denied');
    same(0, CsrfChecker::$calls, 'rejected before checker');
    same(true, RequestGuard::allowsAjax(new Request('POST', 'XMLHttpRequest')), 'native allow delegated');
    CsrfChecker::$allow = false;
    same(false, RequestGuard::allowsAjax(new Request('POST', 'XMLHttpRequest')), 'native deny delegated');
    CsrfChecker::$throws = true;
    same(false, RequestGuard::allowsAjax(new Request('POST', 'XMLHttpRequest')), 'native error denied');
    same(3, CsrfChecker::$calls, 'native calls');
    echo "OK $count local checks with simulated GLPI/Symfony contracts; no real core, database or HTTP.\n";
}
