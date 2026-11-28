<?php
/** Regression: PHP compiles the actual GroupConfig against simulated JSON interfaces.
 * CLI only, no GLPI/DB. SPDX-License-Identifier: GPL-3.0-or-later
 */
declare(strict_types=1);
namespace Glpi\DBAL {
    if (PHP_SAPI !== 'cli') { http_response_code(404); exit(2); }
    $scenario = $argv[1] ?? 'official';
    switch ($scenario) {
        case 'official':
            interface JsonFieldInterface extends \JsonSerializable { public static function jsonDeserialize(array $data): self; }
            break;
        case 'explicit':
            interface JsonFieldInterface extends \JsonSerializable { public static function jsonDeserialize(array $data): JsonFieldInterface; }
            break;
        case 'static':
            interface JsonFieldInterface extends \JsonSerializable { public static function jsonDeserialize(array $data): static; }
            break;
        case 'nullable':
            interface JsonFieldInterface extends \JsonSerializable { public static function jsonDeserialize(?array $data = null): ?self; }
            break;
        case 'mixed':
            interface JsonFieldInterface extends \JsonSerializable { public static function jsonDeserialize(mixed $data = []): mixed; public function jsonSerialize(): mixed; }
            break;
        case 'untyped':
            interface JsonFieldInterface extends \JsonSerializable { public static function jsonDeserialize($data); }
            break;
        case 'typed-serialize':
            interface JsonFieldInterface extends \JsonSerializable { public static function jsonDeserialize(array $data): self; public function jsonSerialize(): array; }
            break;
        case 'union-return':
            interface JsonFieldInterface extends \JsonSerializable { public static function jsonDeserialize(array $data): self|false; }
            break;
        case 'wrong-input':
            interface JsonFieldInterface extends \JsonSerializable { public static function jsonDeserialize(string $data): self; }
            break;
        case 'wrong-return':
            interface JsonFieldInterface extends \JsonSerializable { public static function jsonDeserialize(array $data): int; }
            break;
        case 'non-static':
            interface JsonFieldInterface extends \JsonSerializable { public function jsonDeserialize(array $data): self; }
            break;
        case 'reference':
            interface JsonFieldInterface extends \JsonSerializable { public static function jsonDeserialize(array &$data): self; }
            break;
        case 'variadic':
            interface JsonFieldInterface extends \JsonSerializable { public static function jsonDeserialize(array ...$data): self; }
            break;
        case 'extra-param':
            interface JsonFieldInterface extends \JsonSerializable { public static function jsonDeserialize(array $data, bool $extra): self; }
            break;
        case 'wrong-serialize':
            interface JsonFieldInterface extends \JsonSerializable { public static function jsonDeserialize(array $data): self; public function jsonSerialize(): string; }
            break;
        case 'new-method':
            interface JsonFieldInterface extends \JsonSerializable { public static function jsonDeserialize(array $data): self; public function extraMethod(): void; }
            break;
        case 'missing-factory':
            interface JsonFieldInterface extends \JsonSerializable {}
            break;
        case 'missing-parent':
            interface JsonFieldInterface { public static function jsonDeserialize(array $data): self; public function jsonSerialize(): array; }
            break;
        default:
            fwrite(STDERR, "Cenário desconhecido.\n"); exit(2);
    }
}
namespace {
    use Glpi\DBAL\JsonFieldInterface;
    use GlpiPlugin\Stusersbygroup\Compatibility;
    use GlpiPlugin\Stusersbygroup\QuestionType\GroupConfig;
    require dirname(__DIR__) . '/src/Compatibility.php';
    // Exercise the actual pre-load gate, not just the signature formatter.
    $check = new \ReflectionMethod(Compatibility::class, 'extensionContractIssues');
    $issues = array_values(array_filter($check->invoke(null), static fn(string $issue): bool => str_contains($issue, JsonFieldInterface::class)));
    $expected = in_array($scenario, ['official','explicit','static','nullable','mixed','untyped','typed-serialize','union-return'], true);
    if (($issues === []) !== $expected) {
        throw new \RuntimeException($scenario . ': unexpected decision: ' . implode('; ', $issues));
    }
    if (!$expected) {
        echo 'OK rejected ' . $scenario . ': ' . implode('; ', $issues) . PHP_EOL;
        exit(0);
    }
    require dirname(__DIR__) . '/src/Input.php';
    require dirname(__DIR__) . '/src/QuestionType/GroupConfig.php';
    $config = GroupConfig::jsonDeserialize(['groups_id' => '17']);
    if (!($config instanceof JsonFieldInterface) || $config->getGroupId() !== 17
        || $config->jsonSerialize() !== ['groups_id' => 17]
        || json_encode($config, JSON_THROW_ON_ERROR) !== '{"groups_id":17}') {
        throw new \RuntimeException('Round-trip failed.');
    }
    foreach ([null, false, '17', 17, new \stdClass(), [], ['groups_id' => 17, 'extra' => true]] as $invalid) {
        if (GroupConfig::jsonDeserialize($invalid)->getGroupId() !== 0) {
            throw new \RuntimeException('Invalid configuration accepted.');
        }
    }
    if (GroupConfig::jsonDeserialize()->getGroupId() !== 0) {
        throw new \RuntimeException('Missing configuration accepted.');
    }
    echo 'OK accepted ' . $scenario . ': actual GroupConfig loaded, valid and invalid configuration checks passed.' . PHP_EOL;
}
