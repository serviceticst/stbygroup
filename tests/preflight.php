<?php
/** Read-only compatibility check using the supplied real GLPI distribution; no boot or DB. CLI only. */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit(2); }
$root = isset($argv[1]) ? realpath($argv[1]) : false;
if ($root === false || !is_file($root . '/vendor/autoload.php')) {
    fwrite(STDERR, "Uso: php tests/preflight.php /caminho/para/glpi\n"); exit(2);
}
$loader = require $root . '/vendor/autoload.php';
$loader->addPsr4('GlpiPlugin\\Stusersbygroup\\', dirname(__DIR__) . '/src', true);
use GlpiPlugin\Stusersbygroup\Compatibility;
use GlpiPlugin\Stusersbygroup\PluginUrl;
$missing = Compatibility::missingRequirements();
if ($missing !== []) {
    foreach ($missing as $requirement) { fwrite(STDERR, "FALHA: $requirement\n"); }
    exit(1);
}
// Loading every production class exercises PHP's own override checks. No instances,
// native Kernel, DB connection or controller dispatch are necessary here.
$files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(dirname(__DIR__) . '/src', FilesystemIterator::SKIP_DOTS));
$prefix = dirname(__DIR__) . '/src/';
$loaded = 0;
foreach ($files as $file) {
    if (!$file->isFile() || $file->getExtension() !== 'php') { continue; }
    $class = 'GlpiPlugin\\Stusersbygroup\\' . str_replace(DIRECTORY_SEPARATOR, '\\', substr($file->getPathname(), strlen($prefix), -4));
    if (!class_exists($class)) { throw new RuntimeException('Classe não carregada: ' . $class); }
    $loaded++;
}
$CFG_GLPI['root_doc'] = '/portal';
if (PluginUrl::userLookup() !== '/portal/plugins/stusersbygroup/lookup') { throw new RuntimeException('URL inválida'); }
echo 'OK GLPI ' . GLPI_VERSION . ', PHP ' . PHP_VERSION . ', ' . $loaded . " classes do plugin carregadas. Contratos e URL verificados, sem iniciar banco.\n";
