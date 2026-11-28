<?php
/** Version-policy smoke; synthetic version strings, no GLPI or database boot. */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit(2); }
require_once dirname(__DIR__) . '/src/Compatibility.php';
use GlpiPlugin\Stusersbygroup\Compatibility;
$version = getenv('GLPI_TEST_VERSION') ?: '11.0.13';
$expected = preg_match('/\A11\.\d+\.\d+\z/D', $version) === 1;
if (Compatibility::supportsVersion($version) !== $expected) {
    throw new RuntimeException('Unexpected version decision: ' . $version);
}
define('GLPI_VERSION', $version);
// Even an admissible number cannot pass without the native contracts.
if (Compatibility::isSupported()) {
    throw new RuntimeException('Missing GLPI runtime incorrectly accepted.');
}
echo 'OK version-policy GLPI=' . $version . ' admissible=' . ($expected ? 'yes' : 'no') . ' runtime_without_core=denied' . PHP_EOL;
