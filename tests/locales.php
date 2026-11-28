<?php
/** Real native GLPI gettext loader test, no boot, database or HTTP. */
declare(strict_types=1);
if (PHP_SAPI !== 'cli' || count($argv)!==2) { exit(2); }
require rtrim($argv[1],'/') . '/vendor/autoload.php';
require dirname(__DIR__) . '/setup.php';
$labels=[
 'pt_BR'=>['ST Usuários por Grupo','Usuário de um grupo','Grupo permitido'],
 'en_GB'=>['ST Users by Group','User from a group','Allowed group'],
 'en_US'=>['ST Users by Group','User from a group','Allowed group'],
 'es_ES'=>['ST Usuarios por grupo','Usuario de un grupo','Grupo permitido'],
 'pt_PT'=>['ST Utilizadores por Grupo','Utilizador de um grupo','Grupo permitido'],
];
$count=0;
foreach ($labels as $lang=>$expected) {
 $TRANSLATE=new Laminas\I18n\Translator\Translator();
 $TRANSLATE->setLocale($lang);
 $TRANSLATE->addTranslationFile('gettext', dirname(__DIR__).'/locales/'.$lang.'.mo','stusersbygroup',$lang);
 $actual=[plugin_version_stusersbygroup()['name'],__('User from a group','stusersbygroup'),__('Allowed group','stusersbygroup')];
 if ($actual!==$expected) { throw new RuntimeException('Incorrect native translation: '.$lang); }
 $count+=count($actual);
}
echo "OK $count translations through real GLPI gettext helper and Laminas MO loader; no web or DB.\n";
