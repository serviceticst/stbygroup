<?php

/** ST Users by Group — Service TIC. SPDX-License-Identifier: GPL-3.0-or-later */

use Glpi\Form\Question;
use Glpi\Form\Destination\FormDestination;
use Glpi\Form\QuestionType\QuestionTypesManager;
use Glpi\Plugin\Hooks;
use GlpiPlugin\Stusersbygroup\Compatibility;
use GlpiPlugin\Stusersbygroup\QuestionGuard;
use GlpiPlugin\Stusersbygroup\QuestionType\Category;
use GlpiPlugin\Stusersbygroup\QuestionType\UserFromGroup;
use GlpiPlugin\Stusersbygroup\Validation\DestinationGuard;

const PLUGIN_STUSERSBYGROUP_VERSION = '1.0.0';

function plugin_init_stusersbygroup(): void
{
    global $PLUGIN_HOOKS;

    $PLUGIN_HOOKS[Hooks::CSRF_COMPLIANT]['stusersbygroup'] = true;
    if (!Plugin::isPluginActive('stusersbygroup') || !Compatibility::isSupported()) {
        return;
    }

    $manager = QuestionTypesManager::getInstance();
    if (!$manager->isValidQuestionType(UserFromGroup::class)) {
        $manager->registerPluginCategory(new Category());
        $manager->registerPluginQuestionType(new UserFromGroup());
    }

    // Extend only the native approval-question editor. Execution and storage
    // remain in GLPI's own ValidationField and SPECIFIC_ANSWERS strategy.
    $PLUGIN_HOOKS[Hooks::ADD_JAVASCRIPT]['stusersbygroup'] = ['js/validation-questions.js'];

    // Native lifecycle hooks, limited to this plugin's custom question type.
    $PLUGIN_HOOKS[Hooks::PRE_ITEM_ADD]['stusersbygroup'] = [
        Question::class => [QuestionGuard::class, 'beforeAdd'],
        FormDestination::class => [DestinationGuard::class, 'beforeAdd'],
    ];
    $PLUGIN_HOOKS[Hooks::PRE_ITEM_UPDATE]['stusersbygroup'] = [
        Question::class => [QuestionGuard::class, 'beforeUpdate'],
        FormDestination::class => [DestinationGuard::class, 'beforeUpdate'],
    ];
}

function plugin_version_stusersbygroup(): array
{
    return [
        'name' => __('ST Users by Group', 'stusersbygroup'),
        'version' => PLUGIN_STUSERSBYGROUP_VERSION,
        'author' => 'Service TIC Soluções Tecnológicas',
        'license' => 'GPLv3+',
        'homepage' => 'https://servicetic.com.br',
        'requirements' => [
            // Literal metadata: GLPI can discover this plugin BEFORE registering its PSR-4 loader.
            'glpi' => ['min' => '11.0.0', 'max' => '12.0.0'],
            'php' => ['min' => '8.2.0'],
        ],
    ];
}

function plugin_stusersbygroup_check_prerequisites(): bool
{
    // GLPI may call this before registering the plugin PSR-4 autoloader.
    // Loading the small, dependency-free compatibility checker is safe here.
    require_once __DIR__ . '/src/Compatibility.php';

    $missing = Compatibility::missingRequirements();
    if ($missing !== []) {
        echo htmlescape(sprintf(
            __('ST Users by Group %s: stable GLPI 11 and PHP 8.2+ required. Incompatible requirement: %s.', 'stusersbygroup'),
            PLUGIN_STUSERSBYGROUP_VERSION,
            implode('; ', $missing),
        ));
        return false;
    }

    return true;
}

function plugin_stusersbygroup_check_config(bool $verbose = false): bool
{
    return true; // Settings belong to native questions; no global configuration.
}
