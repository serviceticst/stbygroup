<?php

/** ST Users by Group — Service TIC. SPDX-License-Identifier: GPL-3.0-or-later */

declare(strict_types=1);

namespace GlpiPlugin\Stusersbygroup;

use Glpi\Form\QuestionType\QuestionTypesManager;

/**
 * Check the supported GLPI major release and REQUIRED API capabilities.
 * A new GLPI patch is not approved merely because it shares the version range:
 * the smoke/integration tests still must be run before production deployment.
 *
 * QuestionTypeValidationInterface is optional on 11.0.0. On that release,
 * prepareEndUserAnswer() performs the same server-side authorization/validation
 * immediately before persistence; see QuestionType/UserFromGroup.php.
 */
final class Compatibility
{
    private static function tr(string $message): string
    {
        return function_exists('__') ? __($message, 'stusersbygroup') : $message;
    }

    public const MIN_GLPI = '11.0.0';
    /** Exclusive upper bound. Future stable GLPI 11 releases are candidates, not homologated. */
    public const MAX_GLPI = '12.0.0';
    public const MIN_PHP_ID = 80200;

    /** Native override contracts observed identically in GLPI 11.0.8 and 11.0.13. */
    private const EXTENSION_CONTRACTS = [
        \Glpi\Form\QuestionType\AbstractQuestionType::class => [
            'exportDynamicDefaultValue' => 'public (?Glpi\DBAL\JsonFieldInterface,array|bool|float|int|null|string):Glpi\Form\Export\Serializer\DynamicExportDataField',
            'exportDynamicExtraData' => 'public (?array):Glpi\Form\Export\Serializer\DynamicExportDataField',
            'formatDefaultValueForDB' => 'public (mixed):?string',
            'formatRawAnswer' => 'public (mixed,Glpi\Form\Question):string',
            'getCategory' => 'public ():Glpi\Form\QuestionType\QuestionTypeCategoryInterface',
            'getConditionHandlers' => 'public (?Glpi\DBAL\JsonFieldInterface):array',
            'getExtraDataConfigClass' => 'public ():?string',
            'getIcon' => 'public ():string',
            'getName' => 'public ():string',
            'getWeight' => 'public ():int',
            'isAllowedForUnauthenticatedAccess' => 'public ():bool',
            'prepareDynamicDefaultValueForImport' => 'static public (?array,array|bool|float|int|null|string,Glpi\Form\Export\Context\DatabaseMapper):array|bool|float|int|null|string',
            'prepareDynamicExtraDataForImport' => 'static public (?array,Glpi\Form\Export\Context\DatabaseMapper):?array',
            'prepareEndUserAnswer' => 'public (Glpi\Form\Question,mixed):mixed',
            'prepareExtraData' => 'public (array):array',
            'renderAdministrationTemplate' => 'public (?Glpi\Form\Question):string',
            'renderEndUserTemplate' => 'public (Glpi\Form\Question):string',
            'validateExtraDataInput' => 'public (array):bool',
        ],
        \Glpi\Form\QuestionType\QuestionTypeValidationInterface::class => [
            'validateAnswer' => 'public (Glpi\Form\Question,mixed):Glpi\Form\ValidationResult',
        ],
        \Glpi\Form\QuestionType\QuestionTypeCategoryInterface::class => [
            'getIcon' => 'public ():string',
            'getLabel' => 'public ():string',
            'getWeight' => 'public ():int',
        ],
        \Glpi\Form\Condition\ConditionValueTransformerInterface::class => [
            'transformConditionValueForComparisons' => 'public (mixed,?Glpi\DBAL\JsonFieldInterface):array|string',
        ],
        \Glpi\Form\Condition\ConditionHandler\ConditionHandlerInterface::class => [
            'applyValueOperator' => 'public (mixed,Glpi\Form\Condition\ValueOperator,mixed):bool',
            'getSupportedValueOperators' => 'public ():array',
            'getTemplate' => 'public ():?string',
            'getTemplateParameters' => 'public (Glpi\Form\Condition\ConditionData):array',
        ],
        \Glpi\DBAL\JsonFieldInterface::class => [
            'jsonDeserialize' => 'static public (array):self',
            'jsonSerialize' => 'public ():',
        ],
        \Glpi\Controller\AbstractController::class => [
        ],
        \Glpi\Console\AbstractCommand::class => [
            'configure' => 'protected ():',
            'execute' => 'protected (Symfony\Component\Console\Input\InputInterface,Symfony\Component\Console\Output\OutputInterface):',
        ],
    ];

    public static function supportsVersion(string $version): bool
    {
        // Do not accidentally admit 12.0.0-rc1 (which compares below 12.0.0).
        return preg_match('/\A11\.\d+\.\d+\z/D', $version) === 1
            && version_compare($version, self::MIN_GLPI, '>=')
            && version_compare($version, self::MAX_GLPI, '<');
    }

    /** @return list<string> */
    public static function missingRequirements(): array
    {
        try {
            return self::inspectRequirements();
        } catch (\Throwable) {
            return [self::tr('failed to verify native contracts; check the GLPI environment diagnostics')];
        }
    }

    /** @return list<string> */
    private static function inspectRequirements(): array
    {
        $missing = [];
        $version = defined('GLPI_VERSION') ? (string) GLPI_VERSION : '';
        if (!self::supportsVersion($version)) {
            $missing[] = self::tr('version outside the stable GLPI 11 family (>=11.0.0 and <12.0.0)');
        }
        if (PHP_VERSION_ID < self::MIN_PHP_ID) {
            $missing[] = self::tr('PHP below 8.2');
        }
        if ($missing !== []) {
            return $missing; // Do not autoload an unsupported core.
        }

        $requiredClasses = [
            \Glpi\Form\QuestionType\AbstractQuestionType::class,
            \Glpi\Form\AnswersSet::class,
            \Glpi\Form\Condition\ConditionData::class,
            \Glpi\Application\View\TemplateRenderer::class,
            \Glpi\DBAL\QueryFunction::class,
            \Glpi\DBAL\QuerySubQuery::class,
            \Glpi\Plugin\Hooks::class,
            \Glpi\Features\CloneMapper::class,
            \Glpi\Form\QuestionType\QuestionTypesManager::class,
            \Glpi\Form\Question::class,
            \Glpi\Form\Form::class,
            \Glpi\Form\Section::class,
            \Glpi\Form\Destination\FormDestination::class,
            \Glpi\Form\Destination\AbstractCommonITILFormDestination::class,
            \Glpi\Form\Destination\CommonITILField\ValidationField::class,
            \Glpi\Form\Destination\CommonITILField\ValidationFieldConfig::class,
            \Glpi\Form\Destination\CommonITILField\ValidationFieldStrategyConfig::class,
            \Glpi\Form\AccessControl\FormAccessControlManager::class,
            \Glpi\Form\AccessControl\FormAccessParameters::class,
            \Glpi\Form\Condition\ConditionHandler\EmptyConditionHandler::class,
            \Glpi\Form\Condition\ConditionHandler\VisibilityConditionHandler::class,
            \Glpi\Form\Export\Context\DatabaseMapper::class,
            \Glpi\Form\Export\Serializer\DynamicExportDataField::class,
            \Glpi\Form\Export\Specification\DataRequirementSpecification::class,
            \Glpi\Form\ValidationResult::class,
            \Glpi\Controller\AbstractController::class,
            \Glpi\Http\Firewall::class,
            \Glpi\Security\Attribute\SecurityStrategy::class,
            \Symfony\Component\Routing\Attribute\Route::class,
        ];
        foreach ($requiredClasses as $class) {
            if (!class_exists($class)) {
                $missing[] = self::tr('missing class: ') . $class;
            }
        }

        $requiredInterfaces = [
            \Glpi\DBAL\JsonFieldInterface::class,
            \Glpi\Form\QuestionType\QuestionTypeCategoryInterface::class,
            \Glpi\Form\Condition\ConditionValueTransformerInterface::class,
            \Glpi\Form\Condition\ConditionHandler\ConditionHandlerInterface::class,
        ];
        foreach ($requiredInterfaces as $interface) {
            if (!interface_exists($interface)) {
                $missing[] = self::tr('missing interface: ') . $interface;
            }
        }

        // Public entry points actually used by the plugin; no whitelist of patches.
        $methods = [
            QuestionTypesManager::class => ['getInstance', 'isValidQuestionType', 'registerPluginQuestionType', 'registerPluginCategory'],
            \Glpi\Form\Question::class => ['getForm', 'getExtraDataConfig', 'getEndUserInputName', 'getById', 'getByUuid'],
            \Glpi\Form\Form::class => ['getQuestionsByType', 'can', 'getForeignKeyField'],
            \Glpi\Form\Section::class => ['getForm'],
            \Glpi\Form\AccessControl\FormAccessControlManager::class => ['getInstance', 'canAnswerForm'],
            \Glpi\Form\Destination\FormDestination::class => ['getConfig', 'getConcreteDestinationItem'],
            \Glpi\Form\Destination\AbstractCommonITILFormDestination::class => ['getConfigurableFieldByKey'],
            \Glpi\Form\Destination\CommonITILField\ValidationField::class => ['getKey', 'applyConfiguratedValueToInputUsingAnswers'],
            \Glpi\Form\Destination\CommonITILField\ValidationFieldConfig::class => ['jsonSerialize', 'jsonDeserialize'],
            \Glpi\Form\Destination\CommonITILField\ValidationFieldStrategyConfig::class => ['jsonSerialize', 'jsonDeserialize'],
            \Glpi\Form\Export\Context\DatabaseMapper::class => ['getItemId'],
            \Glpi\Form\Export\Specification\DataRequirementSpecification::class => ['fromItem'],
            \Glpi\Application\View\TemplateRenderer::class => ['getInstance', 'render'],
            \Glpi\DBAL\QueryFunction::class => ['locate', 'now'],
            \Profile_User::class => ['getEntitiesForProfileByUser'],
            \Session::class => ['isAuthenticated', 'getCurrentSessionInfo', 'validateCSRF', 'haveAccessToEntity'],
            \Glpi\Features\CloneMapper::class => ['getInstance', 'getItemId'],
        ];
        foreach ($methods as $class => $names) {
            if (!class_exists($class)) {
                $missing[] = self::tr('missing class: ') . $class;
                continue;
            }
            foreach ($names as $method) {
                if (!method_exists($class, $method) || !(new \ReflectionMethod($class, $method))->isPublic()) {
                    $missing[] = self::tr('missing public method: ') . $class . '::' . $method;
                }
            }
        }
        $strategy = \Glpi\Form\Destination\CommonITILField\ValidationFieldStrategy::class;
        if (!enum_exists($strategy) || !defined($strategy . '::SPECIFIC_ANSWERS')
            || constant($strategy . '::SPECIFIC_ANSWERS')->value !== 'specific_answers') {
            $missing[] = self::tr('native approval-by-answers strategy unavailable');
        }
        foreach ([
            \Glpi\Form\Destination\CommonITILField\ValidationFieldConfig::class => ['STRATEGIES', 'STRATEGY_CONFIGS'],
            \Glpi\Form\Destination\CommonITILField\ValidationFieldStrategyConfig::class => ['STRATEGY', 'SPECIFIC_QUESTION_IDS'],
            \Glpi\Plugin\Hooks::class => ['CSRF_COMPLIANT', 'ADD_JAVASCRIPT', 'PRE_ITEM_ADD', 'PRE_ITEM_UPDATE'],
            \Glpi\Http\Firewall::class => ['STRATEGY_AUTHENTICATED'],
        ] as $class => $constants) {
            foreach ($constants as $constant) {
                if (!defined($class . '::' . $constant)) {
                    $missing[] = self::tr('missing constant: ') . $class . '::' . $constant;
                }
            }
        }
        if ($missing === []) {
            $missing = self::extensionContractIssues();
            // The native constructor is called with named parameters by AccessPolicy.
            $constructor = new \ReflectionMethod(\Glpi\Form\AccessControl\FormAccessParameters::class, '__construct');
            $names = array_map(static fn(\ReflectionParameter $p): string => $p->getName(), $constructor->getParameters());
            foreach (['session_info', 'url_parameters', 'bypass_restriction'] as $name) {
                if (!in_array($name, $names, true)) {
                    $missing[] = self::tr('missing form access parameter: ') . $name;
                }
            }
        }
        return $missing;
    }

    /**
     * Detect incompatible overrides before loading plugin subclasses. This is
     * deliberately conservative, not a claim about future core semantics.
     * New concrete native methods are allowed; new abstract obligations are not.
     * @return list<string>
     */
    private static function extensionContractIssues(): array
    {
        $issues = [];
        foreach (self::EXTENSION_CONTRACTS as $base => $expected) {
            if ($base === \Glpi\Form\QuestionType\QuestionTypeValidationInterface::class && !interface_exists($base)) {
                continue; // GLPI 11.0.0 uses final answer preparation instead.
            }
            if (!class_exists($base) && !interface_exists($base)) {
                $issues[] = self::tr('missing extension contract: ') . $base;
                continue;
            }
            $reflection = new \ReflectionClass($base);
            if ($reflection->isFinal()) {
                $issues[] = self::tr('native class became final: ') . $base;
            }
            foreach ($expected as $name => $signature) {
                if (!$reflection->hasMethod($name)) {
                    $issues[] = self::tr('missing extension method: ') . $base . '::' . $name;
                    continue;
                }
                $method = $reflection->getMethod($name);
                if ($method->isFinal() || self::methodKey($method) !== $signature) {
                    $issues[] = self::tr('extension signature changed: ') . $base . '::' . $name;
                }
            }
            foreach ($reflection->getMethods() as $method) {
                if ($method->isAbstract() && !isset($expected[$method->getName()])) {
                    $issues[] = self::tr('new required abstract method: ') . $base . '::' . $method->getName();
                }
            }
        }
        return $issues;
    }

    private static function typeKey(?\ReflectionType $type): string
    {
        if ($type === null) {
            return '';
        }
        if ($type instanceof \ReflectionNamedType) {
            $name = $type->getName();
            return ($type->allowsNull() && !in_array($name, ['mixed', 'null'], true) ? '?' : '') . $name;
        }
        $types = array_map(self::typeKey(...), $type->getTypes());
        sort($types);
        return implode($type instanceof \ReflectionUnionType ? '|' : '&', $types);
    }

    private static function methodKey(\ReflectionMethod $method): string
    {
        $parameters = [];
        foreach ($method->getParameters() as $parameter) {
            $parameters[] = self::typeKey($parameter->getType())
                . ($parameter->isPassedByReference() ? '&' : '')
                . ($parameter->isVariadic() ? '...' : '')
                . ($parameter->isOptional() ? '=' : '');
        }
        return ($method->isStatic() ? 'static ' : '')
            . ($method->isPublic() ? 'public ' : ($method->isProtected() ? 'protected ' : 'private '))
            . ($method->returnsReference() ? '&' : '')
            . '(' . implode(',', $parameters) . '):' . self::typeKey($method->getReturnType());
    }

    public static function isSupported(): bool
    {
        // GLPI's loaded classes and version do not change during a request.
        // Do not repeat reflection for every lookup / question render.
        static $supported = null;
        return $supported ??= self::missingRequirements() === [];
    }

    public static function hasNativeQuestionValidation(): bool
    {
        return interface_exists(\Glpi\Form\QuestionType\QuestionTypeValidationInterface::class);
    }
}
