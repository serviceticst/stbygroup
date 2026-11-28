<?php
/** Local audit redaction and throttling regression; CLI only. */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit(2); }
final class Toolbox {
    public static array $lines = [];
    public static function logInFile(string $file, string $line, bool $force, bool $timestamp): void {
        self::$lines[] = [$file, json_decode($line, true, 512, JSON_THROW_ON_ERROR)];
    }
}
require dirname(__DIR__) . '/src/Input.php';
require dirname(__DIR__) . '/src/Audit.php';
use GlpiPlugin\Stusersbygroup\Audit;
$_SESSION = [];
$checks = 0;
function expect(bool $condition): void {
    global $checks;
    if (!$condition) { throw new RuntimeException('Audit check failed'); }
    $checks++;
}
$error = new RuntimeException('SECRET_INPUT_TOKEN');
Audit::event('lookup_failed', ['form_id' => '3', 'group_id' => -5, 'entity_id' => 0, 'email' => 'SECRET_EMAIL'], $error);
expect(count(Toolbox::$lines) === 1);
[$file, $event] = Toolbox::$lines[0];
expect($file === 'stusersbygroup');
expect($event['event'] === 'lookup_failed' && $event['form_id'] === 3 && $event['entity_id'] === 0);
expect(!isset($event['group_id']) && !isset($event['email']));
expect($event['exception_type'] === RuntimeException::class && $event['source_file'] === 'audit.php' && $event['source_line'] === $error->getLine());
expect(!str_contains(json_encode($event), 'SECRET_') && !str_contains(json_encode($event), __DIR__));
Audit::event('lookup_failed', [], $error);
expect(count(Toolbox::$lines) === 1);
Audit::event('bad event SECRET_INPUT');
expect(Toolbox::$lines[1][1] === ['event' => 'invalid_event_code']);
for ($i = 0; $i < 40; $i++) { Audit::event('test_' . $i); }
expect(count(Toolbox::$lines) === 32);
echo "OK $checks audit checks; simulated GLPI log sink.\n";
