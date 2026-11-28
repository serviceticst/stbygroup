<?php

/**
 * Integração com banco REAL, permitida somente em instalação descartável.
 *
 * Uso: php tests/integration.php /caminho/absoluto/glpi --apply-fixtures
 * Requer GLPI 11 estável compatível, plugin instalado/ativo, defaults de instalação
 * (admin usuário 2 / perfil 4, autosserviço perfil 1 e perfil 3 existente),
 * tabelas InnoDB e banco stug_1108, stug_11011 ou stug_test_<sufixo>.
 * Não contém credenciais: usa o config_db.php da cópia de teste indicada.
 *
 * Cria/edita fixtures STSEC-* em transação e verifica sua remoção após rollback.
 * Logs, arquivos de sessão, caches e lacunas de AUTO_INCREMENT não são revertidos.
 * O cache nativo é limpo ao final. Nunca executar em produção ou cópia compartilhada.
 * Consulte README-integration.md para preparação, limites e códigos de saída.
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

declare(strict_types=1);

use Glpi\Form\AccessControl\FormAccessControl;
use Glpi\Form\Condition\ConditionData;
use Glpi\Form\Condition\Type as ConditionType;
use Glpi\Form\Condition\ValueOperator;
use Glpi\Form\Destination\CommonITILField\ValidationField;
use Glpi\Form\Destination\CommonITILField\ValidationFieldConfig;
use Glpi\Form\Destination\CommonITILField\ValidationFieldStrategy;
use Glpi\Form\Destination\CommonITILField\ValidationFieldStrategyConfig;
use Glpi\Form\Destination\FormDestination;
use Glpi\Form\Destination\FormDestinationTicket;
use Glpi\Form\Form;
use Glpi\Form\Question;
use Glpi\Form\QuestionType\QuestionTypeShortText;
use Glpi\Form\Section;
use GlpiPlugin\Stusersbygroup\AccessPolicy;
use GlpiPlugin\Stusersbygroup\Condition\UserConditionHandler;
use GlpiPlugin\Stusersbygroup\Controller\UserLookupController;
use GlpiPlugin\Stusersbygroup\Controller\ValidationQuestionsController;
use GlpiPlugin\Stusersbygroup\QuestionType\UserFromGroup;
use GlpiPlugin\Stusersbygroup\UserRepository;
use GlpiPlugin\Stusersbygroup\Validation\QuestionReferences;
use Symfony\Component\HttpFoundation\Request;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
if (count($argv) !== 3 || $argv[2] !== '--apply-fixtures') {
    fwrite(STDERR, "Uso: php tests/integration.php /caminho/absoluto/glpi --apply-fixtures\n");
    fwrite(STDERR, "ATENÇÃO: somente instalação descartável. A opção explícita autoriza fixtures sintéticos, não uso em produção.\n");
    exit(2);
}
$root = realpath($argv[1]);
if (
    $root === false
    || !is_file($root . '/vendor/autoload.php')
    || !is_file($root . '/src/Glpi/Kernel/Kernel.php')
) {
    fwrite(STDERR, "Diretório GLPI inválido. Informe a raiz absoluta de uma instalação de teste completa.\n");
    exit(2);
}

ob_start();
require $root . '/vendor/autoload.php';
$kernel = new Glpi\Kernel\Kernel();
$kernel->boot();
global $DB, $GLPI_CACHE;
$databaseName = (string) $DB->dbdefault;
if (
    !in_array($databaseName, ['stug_1108', 'stug_11011'], true)
    && preg_match('/\Astug_test_[a-z0-9_]+\z/D', $databaseName) !== 1
) {
    ob_end_clean();
    fwrite(STDERR, "Recusado: o banco deve se chamar stug_1108, stug_11011 ou stug_test_<sufixo>. Não renomeie um banco de produção para contornar esta proteção.\n");
    exit(2);
}
if (!\GlpiPlugin\Stusersbygroup\Compatibility::isSupported() || !Plugin::isPluginActive('stusersbygroup')) {
    ob_end_clean();
    fwrite(STDERR, "Requer GLPI 11 estável compatível e stusersbygroup instalado e ativo.\n");
    exit(2);
}
foreach ($DB->request([
    'SELECT' => ['TABLE_NAME', 'ENGINE'],
    'FROM' => 'information_schema.TABLES',
    'WHERE' => ['TABLE_SCHEMA' => $databaseName, 'TABLE_TYPE' => 'BASE TABLE'],
]) as $table) {
    if (strcasecmp((string) $table['ENGINE'], 'InnoDB') !== 0) {
        ob_end_clean();
        fwrite(STDERR, "Recusado: todas as tabelas do banco descartável devem usar InnoDB para permitir rollback.\n");
        exit(2);
    }
}

$checks = [];
$failures = [];
$fixtureIds = [];
$cleanupCounts = [];
$rolledBack = false;
$prefix = 'STSEC-' . bin2hex(random_bytes(4));

function verify(string $name, bool $condition): void
{
    global $checks, $failures;
    $checks[$name] = $condition;
    if (!$condition) {
        $failures[] = $name;
    }
}

function rejects(callable $callback): bool
{
    try {
        $callback();
        return false;
    } catch (DomainException | RuntimeException $error) {
        return true;
    }
}

function loginAs(int $id, ?int $entityId = null, ?int $profileId = null): void
{
    $user = User::getById($id);
    if (!$user instanceof User) {
        throw new RuntimeException('Missing synthetic session user.');
    }
    $auth = new Auth();
    $auth->auth_succeded = true;
    $auth->user = $user;
    Session::init($auth);
    if ($profileId !== null) {
        Session::changeProfile($profileId);
    }
    if ($entityId !== null) {
        Session::changeActiveEntities($entityId, false);
    }
    if (!Session::isAuthenticated()) {
        throw new RuntimeException('Could not establish the synthetic session.');
    }
}

function createFixture(string $class, array $input): int
{
    global $fixtureIds;
    $object = new $class();
    $id = $object->add($input);
    if (!$id) {
        throw new RuntimeException('Failed creating synthetic ' . $class);
    }
    $fixtureIds[$class][] = (int) $id;
    return (int) $id;
}

function fixtureUser(string $suffix, ?int $entityId, bool $recursive = false, array $overrides = []): int
{
    global $DB, $prefix;
    $id = createFixture(User::class, array_replace([
        'name' => $prefix . '-' . substr(hash('sha256', $suffix), 0, 12),
        'firstname' => 'STSEC',
        'realname' => $suffix,
        'is_active' => 1,
        'is_deleted' => 0,
        'authtype' => Auth::DB_GLPI,
        'begin_date' => null,
        'end_date' => null,
    ], $overrides));
    // Fixture isolation: remove automatic default rights before adding the exact test grant.
    $DB->delete(Profile_User::getTable(), ['users_id' => $id]);
    if ($entityId !== null) {
        createFixture(Profile_User::class, [
            'users_id' => $id,
            'profiles_id' => 1,
            'entities_id' => $entityId,
            'is_recursive' => $recursive ? 1 : 0,
        ]);
    }
    return $id;
}

function fixtureEmail(int $userId, string $email, bool $default = false): int
{
    return createFixture(UserEmail::class, [
        'users_id' => $userId,
        'email' => $email,
        'is_default' => $default ? 1 : 0,
    ]);
}

function lookup(int $formId, int $questionId, string $term = 'STSEC', array $overrides = [], bool $csrf = true): array
{
    $data = array_replace(['form_id' => $formId, 'question_id' => $questionId, 'term' => $term, 'page' => 1], $overrides);
    $server = ['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest'];
    if ($csrf) {
        $server['HTTP_X_GLPI_CSRF_TOKEN'] = Session::getNewCSRFToken(true);
    }
    $request = Request::create('/plugins/stusersbygroup/lookup', 'POST', $data, [], [], $server);
    $response = (new UserLookupController())($request);
    return [$response->getStatusCode(), json_decode($response->getContent(), true, 512, JSON_THROW_ON_ERROR), $response];
}

function validationLookup(int $formId, int $destinationId, array $overrides = [], bool $csrf = true): array
{
    $data = array_replace(['form_id' => $formId, 'destination_id' => $destinationId], $overrides);
    $server = ['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest'];
    if ($csrf) {
        $server['HTTP_X_GLPI_CSRF_TOKEN'] = Session::getNewCSRFToken(true);
    }
    $request = Request::create('/plugins/stusersbygroup/validation-questions', 'POST', $data, [], [], $server);
    $response = (new ValidationQuestionsController())($request);
    return [$response->getStatusCode(), json_decode($response->getContent(), true, 512, JSON_THROW_ON_ERROR), $response];
}

function approvalConfig(array $questionIds, bool $editor = false): array
{
    if ($editor) {
        return [ValidationField::getKey() => [
            ValidationFieldConfig::STRATEGIES => [ValidationFieldStrategy::SPECIFIC_ANSWERS->value],
            0 => [ValidationFieldStrategyConfig::SPECIFIC_QUESTION_IDS => $questionIds],
        ]];
    }
    return [ValidationField::getKey() => (new ValidationFieldConfig([
        new ValidationFieldStrategyConfig(ValidationFieldStrategy::SPECIFIC_ANSWERS, specific_question_ids: $questionIds),
    ]))->jsonSerialize()];
}

function destinationQuestionIds(int $destinationId): array
{
    $rows = QuestionReferences::rows(FormDestination::getById($destinationId)->getConfig());
    return array_map('intval', $rows[0]['ids'] ?? []);
}

function destinationAddIsRejected(array $input): bool
{
    global $fixtureIds;
    $id = (new FormDestination())->add($input);
    if ($id) {
        // Remember unexpected creations too, so rollback verification is honest.
        $fixtureIds[FormDestination::class][] = (int) $id;
    }
    return !$id;
}

loginAs(2, 0);
if (
    (int) ($_SESSION['glpiactiveprofile']['id'] ?? 0) !== 4
    || !Session::haveRight(Form::$rightname, UPDATE)
    || (Profile::getById(1)->fields['interface'] ?? null) !== 'helpdesk'
    || !Profile::getById(3) instanceof Profile
) {
    ob_end_clean();
    fwrite(STDERR, "Recusado: a instalação deve manter usuário admin 2/perfil 4, perfil de autosserviço 1 e perfil 3 padrão.\n");
    exit(2);
}
fwrite(STDERR, "Teste autorizado em banco descartável; fixtures em transação. Logs, sessão, cache e sequências não são revertidos.\n");
$DB->beginTransaction();
try {
    $entityA = createFixture(Entity::class, ['name' => $prefix . '-A', 'entities_id' => 0]);
    $entityB = createFixture(Entity::class, ['name' => $prefix . '-B', 'entities_id' => 0]);
    $groupId = createFixture(Group::class, ['name' => $prefix . '-RootGroup', 'entities_id' => 0, 'is_recursive' => 1]);
    $otherGroup = createFixture(Group::class, ['name' => $prefix . '-OtherGroup', 'entities_id' => $entityB, 'is_recursive' => 0]);
    $childGroup = createFixture(Group::class, ['name' => $prefix . '-ChildGroup', 'entities_id' => 0, 'groups_id' => $groupId, 'is_recursive' => 1]);
    $formId = createFixture(Form::class, ['name' => $prefix . '-Form', 'entities_id' => 0, 'is_recursive' => 1, 'is_active' => 1, '_init_destinations' => false]);
    $otherForm = createFixture(Form::class, ['name' => $prefix . '-OtherForm', 'entities_id' => 0, 'is_recursive' => 1, 'is_active' => 1, '_init_destinations' => false]);
    $form = Form::getById($formId);
    $sections = $form->getSections();
    $sectionId = (int) reset($sections)->getID();
    $questionId = createFixture(Question::class, [
        'name' => 'Quem precisa de atendimento?',
        'forms_sections_id' => $sectionId,
        'type' => UserFromGroup::class,
        'extra_data' => ['groups_id' => $groupId],
        'is_mandatory' => 0,
    ]);
    $nativeId = createFixture(Question::class, [
        'name' => 'Pergunta nativa preservada',
        'forms_sections_id' => $sectionId,
        'type' => QuestionTypeShortText::class,
        'extra_data' => '{}',
    ]);
    $question = Question::getById($questionId);
    verify('question_created_and_native_type_unchanged', $question instanceof Question && $nativeId > 0);
    verify('partial_update_preserves_group', $question->update(['id' => $questionId, 'name' => 'Pergunta atualizada']) && Question::getById($questionId)->getExtraDataConfig()->getGroupId() === $groupId);
    verify('foreign_group_configuration_rejected', !$question->update(['id' => $questionId, 'extra_data' => ['groups_id' => $otherGroup]]));
    verify('malformed_group_configuration_rejected', !$question->update(['id' => $questionId, 'extra_data' => ['groups_id' => [$groupId]]]));
    verify('nonexistent_parent_rejected', !$question->update(['id' => $questionId, 'forms_sections_id' => 2147483647]));
    verify('rejected_edits_preserve_saved_group', Question::getById($questionId)->getExtraDataConfig()->getGroupId() === $groupId);

    $foreignSections = Form::getById($otherForm)->getSections();
    $foreignQuestionId = createFixture(Question::class, [
        'name' => $prefix . '-ForeignQuestion',
        'forms_sections_id' => (int) reset($foreignSections)->getID(),
        'type' => UserFromGroup::class,
        'extra_data' => ['groups_id' => $groupId],
        'is_mandatory' => 0,
    ]);
    $destinationInput = [
        'name' => $prefix . '-Destination',
        'forms_forms_id' => $formId,
        'itemtype' => FormDestinationTicket::class,
        'config' => approvalConfig([$questionId]),
    ];
    $destinationId = createFixture(FormDestination::class, $destinationInput);
    $foreignDestinationId = createFixture(FormDestination::class, array_replace($destinationInput, [
        'name' => $prefix . '-ForeignDestination',
        'forms_forms_id' => $otherForm,
        'config' => approvalConfig([$foreignQuestionId]),
    ]));
    verify('approval_same_form_question_reference_is_saved', destinationQuestionIds($destinationId) === [$questionId]);
    $destination = FormDestination::getById($destinationId);
    verify('approval_partial_update_preserves_question_reference', $destination->update(['id' => $destinationId, 'name' => $prefix . '-RenamedDestination']) && destinationQuestionIds($destinationId) === [$questionId]);
    verify('approval_editor_layout_accepts_same_form_question', $destination->update(['id' => $destinationId, 'config' => approvalConfig([$questionId], true)]) && destinationQuestionIds($destinationId) === [$questionId]);
    verify('approval_json_layout_accepts_same_form_question', $destination->update(['id' => $destinationId, 'config' => json_encode(approvalConfig([$questionId]), JSON_THROW_ON_ERROR)]) && destinationQuestionIds($destinationId) === [$questionId]);
    verify('approval_native_question_reference_is_not_rewritten', $destination->update(['id' => $destinationId, 'config' => approvalConfig([$nativeId, $questionId], true)]) && destinationQuestionIds($destinationId) === [$nativeId, $questionId]);
    $destination->update(['id' => $destinationId, 'config' => approvalConfig([$questionId])]);
    foreach (['0' . $questionId, $questionId . '.0', $questionId . 'e0', (float) $questionId, ' ' . $questionId] as $index => $malformedId) {
        verify('approval_noncanonical_question_id_' . $index . '_rejected', !$destination->update(['id' => $destinationId, 'config' => approvalConfig([$malformedId], true)]));
    }
    verify('approval_foreign_form_question_rejected', !$destination->update(['id' => $destinationId, 'config' => approvalConfig([$foreignQuestionId], true)]));
    verify('approval_foreign_json_reference_rejected', !$destination->update(['id' => $destinationId, 'config' => json_encode(approvalConfig([$foreignQuestionId]), JSON_THROW_ON_ERROR)]));
    verify('approval_client_import_flag_does_not_bypass_binding', !$destination->update(['id' => $destinationId, 'config' => approvalConfig([$foreignQuestionId]), '_from_import' => true]));
    verify('approval_moving_destination_cannot_keep_foreign_reference', !$destination->update(['id' => $destinationId, 'forms_forms_id' => $otherForm]));
    verify('approval_add_foreign_reference_rejected', destinationAddIsRejected(array_replace($destinationInput, ['config' => approvalConfig([$foreignQuestionId])])));
    verify('approval_client_clone_flag_is_not_a_native_mapping', destinationAddIsRejected(array_replace($destinationInput, [
        'config' => approvalConfig([$foreignQuestionId]), 'clone' => true,
        '_from_import' => true, '_clone_map' => [$foreignQuestionId => $questionId],
    ])));
    verify('approval_rejected_edits_preserve_saved_configuration', destinationQuestionIds($destinationId) === [$questionId] && (int) FormDestination::getById($destinationId)->fields['forms_forms_id'] === $formId);

    [$approvalStatus, $approvalPayload, $approvalResponse] = validationLookup($formId, $destinationId);
    verify('approval_editor_endpoint_allows_authorized_admin', $approvalStatus === 200);
    verify('approval_editor_lists_only_same_form_custom_questions', array_column($approvalPayload['questions'] ?? [], 'id') === [(string) $questionId]);
    verify('approval_editor_restores_only_saved_custom_selections', ($approvalPayload['selected_by_index'][0] ?? null) === [(string) $questionId]);
    verify('approval_editor_payload_is_minimal', array_keys($approvalPayload) === ['questions', 'selected_by_index'] && array_keys($approvalPayload['questions'][0] ?? []) === ['id', 'text']);
    verify('approval_editor_response_is_not_cacheable', str_contains((string) $approvalResponse->headers->get('Cache-Control'), 'no-store'));
    verify('approval_editor_missing_csrf_denied', validationLookup($formId, $destinationId, csrf: false)[0] === 403);
    verify('approval_editor_destination_form_mismatch_denied', validationLookup($formId, $foreignDestinationId)[0] === 403);
    verify('approval_editor_missing_destination_denied', validationLookup($formId, 2147483647)[0] === 403);
    verify('approval_editor_array_form_id_denied', validationLookup($formId, $destinationId, ['form_id' => [$formId]])[0] === 400);
    verify('approval_editor_array_destination_id_denied', validationLookup($formId, $destinationId, ['destination_id' => [$destinationId]])[0] === 400);
    verify('approval_editor_unknown_parameter_denied', validationLookup($formId, $destinationId, ['question_id' => $foreignQuestionId])[0] === 400);
    $approvalGetResponse = (new ValidationQuestionsController())(Request::create('/plugins/stusersbygroup/validation-questions', 'GET'));
    verify('approval_editor_get_is_explicitly_rejected', $approvalGetResponse->getStatusCode() === 405);

    $respondent = fixtureUser('Respondente', $entityA);
    $users = [
        'eligible' => fixtureUser('Elegivel', $entityA, false, ['name' => $prefix . '-special.login']),
        'other_group' => fixtureUser('ForaGrupo', $entityA),
        'inactive' => fixtureUser('Inativo', $entityA, false, ['is_active' => 0]),
        'deleted' => fixtureUser('Excluido', $entityA, false, ['is_deleted' => 1]),
        'future' => fixtureUser('Futuro', $entityA, false, ['begin_date' => date('Y-m-d H:i:s', time() + 86400)]),
        'expired' => fixtureUser('Expirado', $entityA, false, ['end_date' => date('Y-m-d H:i:s', time() - 86400)]),
        'other_entity' => fixtureUser('OutraEntidade', $entityB),
        'ancestor_recursive' => fixtureUser('AncestralRecursivo', 0, true),
        'ancestor_nonrecursive' => fixtureUser('AncestralLocal', 0, false),
        'child_group' => fixtureUser('GrupoFilho', $entityA),
        'no_profile' => fixtureUser('SemPerfil', null),
        'missing_profile' => fixtureUser('PerfilInexistente', null),
        'duplicate_profile' => fixtureUser('PerfilDuplicado', $entityA),
        'percent' => fixtureUser('Literal%Especial', $entityA),
        'underscore' => fixtureUser('Literal_Especial', $entityA),
        'quote' => fixtureUser("O'Neil", $entityA),
        'xss' => fixtureUser('<img src=x onerror=alert(1)>', $entityA),
        'same_name_one' => fixtureUser('HomonimoA', $entityA, false, ['realname' => 'Homonimo']),
        'same_name_two' => fixtureUser('HomonimoB', $entityA, false, ['realname' => 'Homonimo']),
    ];
    foreach ($users as $kind => $id) {
        createFixture(Group_User::class, ['users_id' => $id, 'groups_id' => match ($kind) {
            'other_group' => $otherGroup,
            'child_group' => $childGroup,
            default => $groupId,
        }]);
    }
    createFixture(Profile_User::class, ['users_id' => $users['duplicate_profile'], 'profiles_id' => 3, 'entities_id' => $entityA, 'is_recursive' => 0]);
    $DB->insert(Profile_User::getTable(), ['users_id' => $users['missing_profile'], 'profiles_id' => 2147483647, 'entities_id' => $entityA, 'is_recursive' => 0]);

    // Regression 1.1.0: contacts are scoped by the exact same user eligibility.
    // The primary email is deliberately newer than an alternate email.
    $mailDomain = strtolower($prefix) . '.example.test';
    $primaryEmail = 'principal.email@' . $mailDomain;
    $alternateEmail = 'secundario.busca@' . $mailDomain;
    fixtureEmail($users['eligible'], $alternateEmail);
    $primaryEmailId = fixtureEmail($users['eligible'], $primaryEmail, true);
    fixtureEmail($users['eligible'], 'terceiro.busca@' . $mailDomain);
    foreach (['other_group', 'inactive', 'deleted', 'future', 'expired', 'other_entity', 'ancestor_nonrecursive', 'child_group', 'no_profile', 'missing_profile'] as $kind) {
        fixtureEmail($users[$kind], 'emailblocked.' . $kind . '@' . $mailDomain, true);
    }
    foreach (['one', 'two', 'three'] as $suffix) {
        fixtureEmail($users['duplicate_profile'], 'multiemail.' . $suffix . '@' . $mailDomain, $suffix === 'one');
    }
    $fallbackEmail = 'mail%literal@' . $mailDomain;
    fixtureEmail($users['percent'], $fallbackEmail);
    fixtureEmail($users['percent'], 'fallback.second@' . $mailDomain);
    // Simulate an imported legacy account with no email marked as default.
    $DB->update(UserEmail::getTable(), ['is_default' => 0], ['users_id' => $users['percent']]);
    fixtureEmail($users['underscore'], 'mail_literal@' . $mailDomain, true);
    fixtureEmail($users['quote'], "mail'quoted@" . $mailDomain, true);

    loginAs($respondent, $entityA);
    verify('self_service_has_no_user_read_or_form_update', !Session::haveRight(User::$rightname, READ) && !Session::haveRight(Form::$rightname, UPDATE));
    $question = Question::getById($questionId);
    $context = AccessPolicy::forQuestion($question);
    verify('scope_is_authorized_profile_intersection', $context->entityIds === [$entityA]);
    $conditionHandler = new UserConditionHandler();
    $condition = new ConditionData($question->getUUID(), ConditionType::QUESTION->value, ValueOperator::EQUALS->value, ['itemtype' => User::class, 'items_id' => $users['eligible']]);
    $conditionParameters = $conditionHandler->getTemplateParameters($condition);
    verify('condition_editor_denied_to_selfservice_respondent', !$conditionParameters['available'] && $conditionParameters['initial_user'] === null && $conditionParameters['question_id'] === 0);
    verify('approval_editor_denied_to_selfservice_respondent', validationLookup($formId, $destinationId)[0] === 403);
    verify('approval_guard_blocks_selfservice_direct_update', !FormDestination::getById($destinationId)->update(['id' => $destinationId, 'config' => approvalConfig([$questionId])]));
    verify('approval_guard_blocks_selfservice_direct_add', destinationAddIsRejected($destinationInput));
    foreach (['eligible', 'ancestor_recursive', 'duplicate_profile', 'percent', 'underscore', 'quote', 'xss', 'same_name_one', 'same_name_two'] as $kind) {
        verify('eligible_' . $kind, UserRepository::findEligible($context, $users[$kind]) !== null);
    }
    foreach (['other_group', 'inactive', 'deleted', 'future', 'expired', 'other_entity', 'ancestor_nonrecursive', 'child_group', 'no_profile', 'missing_profile'] as $kind) {
        verify('blocked_' . $kind, UserRepository::findEligible($context, $users[$kind]) === null);
    }
    $result = UserRepository::search($context, 'STSEC', 1);
    $ids = array_map('intval', array_column($result['results'], 'id'));
    verify('duplicate_profiles_do_not_duplicate_results', count(array_keys($ids, $users['duplicate_profile'], true)) === 1);
    verify('minimal_name_id_and_tooltip_payload', array_reduce($result['results'], static fn(bool $ok, array $row): bool => $ok && array_keys($row) === ['id', 'text', 'title'] && is_string($row['id']) && is_string($row['text']) && is_string($row['title']), true));
    verify('display_names_have_no_appended_ids', array_reduce($result['results'], static fn(bool $ok, array $row): bool => $ok && !str_contains($row['text'], '(#' . $row['id'] . ')'), true));
    $sameNames = UserRepository::search($context, 'Homonimo', 1)['results'];
    verify('same_names_keep_distinct_internal_ids', count($sameNames) === 2 && $sameNames[0]['text'] === $sameNames[1]['text'] && $sameNames[0]['id'] !== $sameNames[1]['id']);
    verify('name_multiple_tokens', (int) (UserRepository::search($context, 'STSEC Elegivel', 1)['results'][0]['id'] ?? 0) === $users['eligible']);
    $loginResult = UserRepository::search($context, 'special.lo', 1)['results'];
    verify('partial_login_search_works_with_real_name', array_column($loginResult, 'id') === [(string) $users['eligible']]);
    verify('login_is_not_appended_to_human_name', isset($loginResult[0]) && !str_contains($loginResult[0]['text'], 'special.login'));
    verify('selfservice_tooltip_is_only_primary_email', !Session::haveRight(User::$rightname, READ) && ($loginResult[0]['title'] ?? null) === $primaryEmail);
    verify('primary_email_partial_search', array_column(UserRepository::search($context, 'principal.em', 1)['results'], 'id') === [(string) $users['eligible']]);
    verify('alternate_email_partial_search', array_column(UserRepository::search($context, 'cundario.bu', 1)['results'], 'id') === [(string) $users['eligible']]);
    verify('alternate_match_does_not_expose_alternate_email', UserRepository::search($context, 'cundario.bu', 1)['results'] === $loginResult);
    verify('name_and_email_tokens_can_match_together', array_column(UserRepository::search($context, 'Elegivel cundario.bu', 1)['results'], 'id') === [(string) $users['eligible']]);
    verify('several_matching_emails_return_one_user', array_column(UserRepository::search($context, 'multiemail', 1)['results'], 'id') === [(string) $users['duplicate_profile']]);
    verify('no_email_has_empty_tooltip', (UserRepository::search($context, 'AncestralRecursivo', 1)['results'][0]['title'] ?? null) === '');
    verify('email_without_default_uses_first_available', (UserRepository::search($context, 'fallback.second', 1)['results'][0]['title'] ?? null) === $fallbackEmail);
    foreach (['other_group', 'inactive', 'deleted', 'future', 'expired', 'other_entity', 'ancestor_nonrecursive', 'child_group', 'no_profile', 'missing_profile'] as $kind) {
        verify('email_search_blocks_' . $kind, UserRepository::search($context, 'emailblocked.' . $kind, 1)['results'] === []);
    }
    verify('email_percent_is_literal', array_column(UserRepository::search($context, 'mail%literal', 1)['results'], 'id') === [(string) $users['percent']]);
    verify('email_underscore_is_literal', array_column(UserRepository::search($context, 'mail_literal', 1)['results'], 'id') === [(string) $users['underscore']]);
    verify('email_apostrophe_is_data', array_column(UserRepository::search($context, "mail'quoted", 1)['results'], 'id') === [(string) $users['quote']]);
    $DB->update(UserEmail::getTable(), ['email' => 'updated.primary@' . $mailDomain], ['id' => $primaryEmailId]);
    verify('tooltip_email_is_not_stale_after_update', (UserRepository::search($context, 'special.lo', 1)['results'][0]['title'] ?? null) === 'updated.primary@' . $mailDomain);
    $DB->update(UserEmail::getTable(), ['email' => $primaryEmail], ['id' => $primaryEmailId]);
    verify('percent_is_literal', array_column(UserRepository::search($context, '%E', 1)['results'], 'id') === [(string) $users['percent']]);
    verify('underscore_is_literal', array_column(UserRepository::search($context, '_E', 1)['results'], 'id') === [(string) $users['underscore']]);
    verify('apostrophe_is_data', array_column(UserRepository::search($context, "O'Neil", 1)['results'], 'id') === [(string) $users['quote']]);
    verify('sql_injection_search_returns_no_users', UserRepository::search($context, "x' OR 1=1 --", 1)['results'] === []);
    verify('empty_query_lists_only_eligible_members', UserRepository::search($context, '', 1) === $result);
    verify('one_character_query_is_accepted', UserRepository::search($context, 'S', 1) === $result);
    $modeResult = $DB->doQuery('SELECT @@SESSION.sql_mode AS mode');
    $originalMode = $DB->fetchAssoc($modeResult)['mode'];
    try {
        $DB->doQuery('SET SESSION sql_mode = ' . $DB::quoteValue($originalMode . ',NO_BACKSLASH_ESCAPES'));
        verify('literal_percent_with_no_backslash_escapes', array_column(UserRepository::search($context, '%E', 1)['results'], 'id') === [(string) $users['percent']]);
        verify('literal_underscore_with_no_backslash_escapes', array_column(UserRepository::search($context, '_E', 1)['results'], 'id') === [(string) $users['underscore']]);
        verify('quote_with_no_backslash_escapes', array_column(UserRepository::search($context, "O'Neil", 1)['results'], 'id') === [(string) $users['quote']]);
        verify('email_percent_with_no_backslash_escapes', array_column(UserRepository::search($context, 'mail%literal', 1)['results'], 'id') === [(string) $users['percent']]);
        verify('email_underscore_with_no_backslash_escapes', array_column(UserRepository::search($context, 'mail_literal', 1)['results'], 'id') === [(string) $users['underscore']]);
        verify('email_quote_with_no_backslash_escapes', array_column(UserRepository::search($context, "mail'quoted", 1)['results'], 'id') === [(string) $users['quote']]);
    } finally {
        $DB->doQuery('SET SESSION sql_mode = ' . $DB::quoteValue($originalMode));
    }
    verify('page_zero_rejected', rejects(fn() => UserRepository::search($context, 'STSEC', 0)));
    verify('page_51_rejected', rejects(fn() => UserRepository::search($context, 'STSEC', 51)));
    verify('oversized_query_rejected', rejects(fn() => UserRepository::search($context, str_repeat('á', 101), 1)));

    $type = new UserFromGroup();
    verify('valid_answer_validated', $type->validateAnswer($question, (string) $users['eligible'])->isValid());
    $saved = $type->prepareEndUserAnswer($question, (string) $users['eligible']);
    verify('server_snapshot_has_correct_reference', $saved['items_id'] === $users['eligible'] && $saved['itemtype'] === User::class && str_contains($saved['label'], 'Elegivel'));
    verify('new_snapshot_label_has_no_appended_id_or_email', !str_contains($saved['label'], '(#' . $saved['items_id'] . ')') && !str_contains($saved['label'], '@'));
    verify('answer_snapshot_does_not_store_contact_tooltip', array_keys($saved) === ['itemtype', 'items_id', 'label']);
    $legacySnapshot = $saved;
    $legacySnapshot['label'] .= ' (#' . $saved['items_id'] . ')';
    verify('legacy_snapshot_text_is_preserved', $type->formatRawAnswer($legacySnapshot, $question) === $legacySnapshot['label']);
    verify('optional_blank_normalizes_to_empty_string', $type->prepareEndUserAnswer($question, null) === '' && $type->prepareEndUserAnswer($question, '') === '');
    foreach ([0, '0', -1, false, true, 1.5, '1e2', '01', ' 1', [], [$users['eligible']], ['itemtype' => User::class, 'items_id' => $users['eligible'], 'label' => 'FORGED']] as $index => $bad) {
        verify('malformed_answer_' . $index . '_rejected', rejects(fn() => $type->prepareEndUserAnswer($question, $bad)));
    }
    verify('out_of_group_answer_rejected', !$type->validateAnswer($question, $users['other_group'])->isValid());
    $DB->delete(Group_User::getTable(), ['users_id' => $users['eligible'], 'groups_id' => $groupId]);
    verify('removed_member_disappears_without_cache', UserRepository::findEligible($context, $users['eligible']) === null);
    verify('removed_member_email_disappears_without_cache', UserRepository::search($context, 'cundario.bu', 1)['results'] === []);
    verify('removed_member_rejected_at_submission', rejects(fn() => $type->prepareEndUserAnswer($question, $users['eligible'])));
    verify('historical_snapshot_survives_membership_removal', $type->formatRawAnswer($saved, $question) === $saved['label']);
    $DB->update(User::getTable(), ['is_active' => 0], ['id' => $users['ancestor_recursive']]);
    verify('deactivation_after_lookup_rejected_at_submission', rejects(fn() => $type->prepareEndUserAnswer($question, $users['ancestor_recursive'])));

    [$status, $payload, $response] = lookup($formId, $questionId);
    verify('lookup_authenticated_selfservice_success', $status === 200 && isset($payload['results']));
    verify('lookup_no_store', str_contains((string) $response->headers->get('Cache-Control'), 'no-store'));
    verify('lookup_empty_term_success', lookup($formId, $questionId, '')[0] === 200);
    verify('lookup_one_character_success', lookup($formId, $questionId, 'S')[0] === 200);
    verify('lookup_missing_csrf_denied', lookup($formId, $questionId, csrf: false)[0] === 403);
    verify('lookup_wrong_form_binding_denied', lookup($otherForm, $questionId)[0] === 403);
    verify('lookup_native_question_denied', lookup($formId, $nativeId)[0] === 403);
    verify('lookup_forged_group_parameter_denied', lookup($formId, $questionId, overrides: ['groups_id' => $otherGroup])[0] === 400);
    verify('lookup_forged_entity_parameter_denied', lookup($formId, $questionId, overrides: ['entities_id' => $entityB])[0] === 400);
    verify('lookup_forged_scope_parameter_denied', lookup($formId, $questionId, overrides: ['entityIds' => [0, $entityA, $entityB]])[0] === 400);
    verify('lookup_array_question_id_denied', lookup($formId, $questionId, overrides: ['question_id' => [$questionId]])[0] === 400);
    verify('lookup_array_term_denied', lookup($formId, $questionId, overrides: ['term' => ['STSEC']])[0] === 400);
    verify('lookup_client_email_override_denied', lookup($formId, $questionId, overrides: ['email' => $primaryEmail])[0] === 400);
    verify('selfservice_cannot_edit_question_group', !Question::getById($questionId)->update(['id' => $questionId, 'extra_data' => ['groups_id' => $groupId]]));
    $getResponse = (new UserLookupController())(Request::create('/plugins/stusersbygroup/lookup', 'GET'));
    verify('lookup_get_explicitly_rejected', $getResponse->getStatusCode() === 405);
    $_SESSION['stusersbygroup_lookup_times'] = [];
    $statuses = [];
    for ($requestNumber = 1; $requestNumber <= 61; $requestNumber++) {
        $statuses[] = lookup($formId, $questionId)[0];
    }
    verify('lookup_sixty_requests_allowed_then_rate_limited', count(array_filter($statuses, static fn(int $status): bool => $status === 200)) === 60 && $statuses[60] === 429);
    $_SESSION['stusersbygroup_lookup_times'] = [];

    $session = $_SESSION;
    unset($_SESSION['glpiID']);
    verify('unauthenticated_lookup_denied', lookup($formId, $questionId)[0] === 403);
    verify('unauthenticated_empty_answer_denied', rejects(fn() => $type->prepareEndUserAnswer($question, '')));
    verify('unauthenticated_condition_editor_denied', !$conditionHandler->getTemplateParameters($condition)['available']);
    verify('unauthenticated_approval_editor_denied', validationLookup($formId, $destinationId)[0] === 403);
    verify('unauthenticated_approval_update_denied', !FormDestination::getById($destinationId)->update(['id' => $destinationId, 'name' => $prefix . '-UnauthorizedRename']));
    $_SESSION = $session;

    $DB->update(Form::getTable(), ['is_recursive' => 0], ['id' => $formId]);
    verify('nonrecursive_root_form_not_available_in_child', rejects(fn() => AccessPolicy::forQuestion($question)));
    $DB->update(Form::getTable(), ['is_recursive' => 1], ['id' => $formId]);
    $DB->update(Group::getTable(), ['is_recursive' => 0], ['id' => $groupId]);
    verify('nonrecursive_root_group_not_available_in_child', rejects(fn() => AccessPolicy::forQuestion($question)));
    $DB->update(Group::getTable(), ['is_recursive' => 1], ['id' => $groupId]);
    $DB->update(Form::getTable(), ['is_active' => 0], ['id' => $formId]);
    verify('inactive_form_denied_to_respondent', rejects(fn() => AccessPolicy::forQuestion($question, true)));
    $DB->update(Form::getTable(), ['is_active' => 1], ['id' => $formId]);
    $DB->update(FormAccessControl::getTable(), ['is_active' => 0], ['forms_forms_id' => $formId]);
    verify('form_without_access_policy_denied', rejects(fn() => AccessPolicy::forQuestion($question)));
    verify('lookup_form_without_access_policy_denied', lookup($formId, $questionId)[0] === 403);
    $DB->update(FormAccessControl::getTable(), ['is_active' => 1], ['forms_forms_id' => $formId]);

    // Regression 1.0.1: a visual root selection must not suppress a separate
    // child grant on the SAME profile. Other profiles must never contribute.
    loginAs(2, 0);
    $entityGrandchild = createFixture(Entity::class, ['name' => $prefix . '-A-child', 'entities_id' => $entityA]);
    $scopeGroup = createFixture(Group::class, ['name' => $prefix . '-ScopeRoot', 'entities_id' => 0, 'is_recursive' => 1]);
    Session::changeActiveEntities($entityA, false);
    $scopeLocalGroup = createFixture(Group::class, ['name' => $prefix . '-ScopeLocal', 'entities_id' => $entityA, 'is_recursive' => 1]);
    $scopeFormId = createFixture(Form::class, [
        'name' => $prefix . '-ScopeForm', 'entities_id' => $entityA,
        'is_recursive' => 1, 'is_active' => 1, '_init_destinations' => false,
    ]);
    $scopeSections = Form::getById($scopeFormId)->getSections();
    $scopeQuestionId = createFixture(Question::class, [
        'name' => $prefix . '-ScopeQuestion',
        'forms_sections_id' => (int) reset($scopeSections)->getID(),
        'type' => UserFromGroup::class,
        'extra_data' => ['groups_id' => $scopeGroup],
        'is_mandatory' => 0,
    ]);
    $scopeQuestion = Question::getById($scopeQuestionId);
    Session::changeActiveEntities(0, false);
    $scopeRespondent = fixtureUser('ScopeRespondent', 0);
    $scopeGrant = createFixture(Profile_User::class, [
        'users_id' => $scopeRespondent, 'profiles_id' => 1,
        'entities_id' => $entityA, 'is_recursive' => 0,
    ]);
    createFixture(Profile_User::class, [
        'users_id' => $scopeRespondent, 'profiles_id' => 3,
        'entities_id' => $entityGrandchild, 'is_recursive' => 1,
    ]);
    createFixture(Profile_User::class, [
        'users_id' => $scopeRespondent, 'profiles_id' => 3,
        'entities_id' => $entityB, 'is_recursive' => 1,
    ]);
    $scopeMembers = [];
    for ($memberNumber = 1; $memberNumber <= 45; ++$memberNumber) {
        $memberEntity = $memberNumber <= 25 ? $entityA : $entityGrandchild;
        $memberId = fixtureUser(sprintf('ScopePage%03d', $memberNumber), $memberEntity);
        $scopeMembers[] = $memberId;
        createFixture(Group_User::class, ['users_id' => $memberId, 'groups_id' => $scopeGroup]);
        createFixture(Group_User::class, ['users_id' => $memberId, 'groups_id' => $scopeLocalGroup]);
        fixtureEmail($memberId, 'email-page.primary.' . $memberNumber . '@' . $mailDomain, true);
        fixtureEmail($memberId, 'email-page.alternate.' . $memberNumber . '@' . $mailDomain);
    }
    createFixture(Profile_User::class, [
        'users_id' => $scopeMembers[0], 'profiles_id' => 3,
        'entities_id' => $entityA, 'is_recursive' => 0,
    ]);
    $scopeSiblingMember = fixtureUser('ScopeForbiddenSibling', $entityB);
    $scopeRootMember = fixtureUser('ScopeForbiddenRoot', 0);
    $scopeNonMember = fixtureUser('ScopeForbiddenNonMember', $entityA);
    foreach ([$scopeSiblingMember, $scopeRootMember] as $memberId) {
        createFixture(Group_User::class, ['users_id' => $memberId, 'groups_id' => $scopeGroup]);
        createFixture(Group_User::class, ['users_id' => $memberId, 'groups_id' => $scopeLocalGroup]);
    }

    loginAs($scopeRespondent, 0, 1);
    verify('root_visual_selection_is_nonrecursive', (int) Session::getActiveEntity() === 0 && array_values(Session::getActiveEntities()) === [0] && !$_SESSION['glpiactive_entity_recursive']);
    $scopeContext = AccessPolicy::forQuestion($scopeQuestion);
    verify('root_selection_allows_separately_authorized_child', $scopeContext->entityIds === [$entityA]);
    verify('policy_does_not_modify_selected_entity_or_profile', (int) Session::getActiveEntity() === 0 && (int) $_SESSION['glpiactiveprofile']['id'] === 1 && array_values(Session::getActiveEntities()) === [0]);
    verify('root_child_lookup_works_without_user_directory_right', !Session::haveRight(User::$rightname, READ) && lookup($scopeFormId, $scopeQuestionId, '')[0] === 200);
    verify('same_profile_child_member_is_eligible', UserRepository::findEligible($scopeContext, $scopeMembers[0]) !== null);
    verify('inactive_profile_child_grant_is_not_unioned', UserRepository::findEligible($scopeContext, $scopeMembers[44]) === null);
    verify('inactive_profile_sibling_grant_is_not_unioned', UserRepository::findEligible($scopeContext, $scopeSiblingMember) === null);
    verify('common_scope_excludes_root_only_member', UserRepository::findEligible($scopeContext, $scopeRootMember) === null);
    verify('eligible_entity_does_not_replace_direct_group_membership', UserRepository::findEligible($scopeContext, $scopeNonMember) === null);
    verify('child_answer_admitted_while_root_is_selected', $type->prepareEndUserAnswer($scopeQuestion, $scopeMembers[0])['items_id'] === $scopeMembers[0]);

    // Root 0 remains a real scope value, even though PHP considers it falsy.
    $DB->update(Form::getTable(), ['is_recursive' => 0], ['id' => $formId]);
    $rootContext = AccessPolicy::forQuestion($question);
    verify('root_zero_scope_is_preserved', $rootContext->entityIds === [0]);
    verify('root_zero_scope_accepts_root_member', UserRepository::findEligible($rootContext, $users['ancestor_nonrecursive']) !== null);
    verify('root_zero_scope_rejects_child_only_member', UserRepository::findEligible($rootContext, $users['duplicate_profile']) === null);
    $DB->update(Form::getTable(), ['is_recursive' => 1], ['id' => $formId]);

    // Update the actual grant without refreshing the session: authorization is
    // re-read from the database for every lookup and final answer preparation.
    $DB->update(Profile_User::getTable(), ['is_recursive' => 1], ['id' => $scopeGrant]);
    $recursiveContext = AccessPolicy::forQuestion($scopeQuestion);
    $expectedScope = [$entityA, $entityGrandchild];
    sort($expectedScope, SORT_NUMERIC);
    verify('recursive_active_profile_grant_expands_to_child', $recursiveContext->entityIds === $expectedScope);
    verify('recursive_member_becomes_eligible_without_session_rewrite', UserRepository::findEligible($recursiveContext, $scopeMembers[44]) !== null && (int) Session::getActiveEntity() === 0);
    Session::changeActiveEntities($entityA, false);
    verify('changing_visual_entity_does_not_change_authorized_scope', AccessPolicy::forQuestion($scopeQuestion)->entityIds === $expectedScope);
    Session::changeActiveEntities(0, false);

    $pages = [];
    $pagedIds = [];
    foreach ([1, 2, 3] as $pageNumber) {
        $pages[$pageNumber] = UserRepository::search($recursiveContext, '', $pageNumber);
        $pagedIds = array_merge($pagedIds, array_map('intval', array_column($pages[$pageNumber]['results'], 'id')));
    }
    verify('empty_query_pages_have_20_20_5_rows', array_map(static fn(array $page): int => count($page['results']), $pages) === [1 => 20, 2 => 20, 3 => 5]);
    verify('empty_query_pagination_more_is_accurate', $pages[1]['pagination']['more'] && $pages[2]['pagination']['more'] && !$pages[3]['pagination']['more']);
    verify('empty_query_pages_have_no_duplicate_members', count($pagedIds) === count(array_unique($pagedIds)));
    $sortedPagedIds = $pagedIds;
    $sortedExpectedIds = $scopeMembers;
    sort($sortedPagedIds, SORT_NUMERIC);
    sort($sortedExpectedIds, SORT_NUMERIC);
    verify('empty_query_pages_contain_exact_authorized_members', $sortedPagedIds === $sortedExpectedIds);
    $emailPages = [];
    foreach ([1, 2, 3] as $pageNumber) {
        $emailPages[$pageNumber] = UserRepository::search($recursiveContext, 'email-page', $pageNumber);
    }
    verify('multi_email_search_preserves_exact_unique_pages', $emailPages === $pages);
    verify('email_match_pages_keep_only_default_tooltips', array_reduce(array_merge(...array_column($emailPages, 'results')), static fn(bool $ok, array $row): bool => $ok && str_starts_with($row['title'], 'email-page.primary.'), true));
    verify('email_search_page_after_last_is_final', UserRepository::search($recursiveContext, 'email-page', 4) === ['results' => [], 'pagination' => ['more' => false]]);
    verify('one_character_search_keeps_same_scoped_first_page', UserRepository::search($recursiveContext, 'S', 1) === $pages[1]);
    verify('empty_page_after_last_page_is_final', UserRepository::search($recursiveContext, '', 4) === ['results' => [], 'pagination' => ['more' => false]]);
    [$emptyStatus, $emptyPayload] = lookup($scopeFormId, $scopeQuestionId, '');
    verify('controller_empty_query_returns_scoped_first_20', $emptyStatus === 200 && $emptyPayload === $pages[1]);
    [$oneStatus, $onePayload] = lookup($scopeFormId, $scopeQuestionId, 'S');
    verify('controller_one_character_returns_scoped_results', $oneStatus === 200 && $onePayload === $pages[1]);
    [$lastStatus, $lastPayload] = lookup($scopeFormId, $scopeQuestionId, '', ['page' => 3]);
    verify('controller_last_page_has_no_more_results', $lastStatus === 200 && $lastPayload === $pages[3]);
    verify('empty_query_still_requires_csrf', lookup($scopeFormId, $scopeQuestionId, '', csrf: false)[0] === 403);
    $savedShowAll = $_SESSION['glpishowallentities'] ?? null;
    $_SESSION['glpishowallentities'] = 1;
    verify('native_show_all_shortcut_never_broadens_explicit_scope', UserRepository::search($recursiveContext, '', 1) === $pages[1] && UserRepository::findEligible($recursiveContext, $scopeSiblingMember) === null);
    $_SESSION['glpishowallentities'] = $savedShowAll;

    $DB->update(Form::getTable(), ['is_recursive' => 0], ['id' => $scopeFormId]);
    $nonrecursiveFormContext = AccessPolicy::forQuestion($scopeQuestion);
    verify('nonrecursive_form_limits_recursive_profile_grant', $nonrecursiveFormContext->entityIds === [$entityA] && UserRepository::findEligible($nonrecursiveFormContext, $scopeMembers[44]) === null);
    $DB->update(Form::getTable(), ['is_recursive' => 1], ['id' => $scopeFormId]);
    $DB->update(Question::getTable(), ['extra_data' => json_encode(['groups_id' => $scopeLocalGroup], JSON_THROW_ON_ERROR)], ['id' => $scopeQuestionId]);
    $DB->update(Group::getTable(), ['is_recursive' => 0], ['id' => $scopeLocalGroup]);
    $nonrecursiveGroupContext = AccessPolicy::forQuestion($scopeQuestion);
    verify('nonrecursive_group_limits_recursive_form_and_profile', $nonrecursiveGroupContext->entityIds === [$entityA] && UserRepository::findEligible($nonrecursiveGroupContext, $scopeMembers[44]) === null);
    $DB->update(Question::getTable(), ['extra_data' => json_encode(['groups_id' => $scopeGroup], JSON_THROW_ON_ERROR)], ['id' => $scopeQuestionId]);
    $DB->update(Group::getTable(), ['is_recursive' => 0], ['id' => $scopeGroup]);
    verify('nonrecursive_ancestor_group_is_incompatible_with_child_form', rejects(fn() => AccessPolicy::forQuestion($scopeQuestion)));
    $DB->update(Group::getTable(), ['is_recursive' => 1], ['id' => $scopeGroup]);
    $DB->update(FormAccessControl::getTable(), ['is_active' => 0], ['forms_forms_id' => $scopeFormId]);
    verify('entity_grant_never_bypasses_native_form_acl', rejects(fn() => AccessPolicy::forQuestion($scopeQuestion)) && lookup($scopeFormId, $scopeQuestionId, '')[0] === 403);
    $DB->update(FormAccessControl::getTable(), ['is_active' => 1], ['forms_forms_id' => $scopeFormId]);

    $activeProfileId = $_SESSION['glpiactiveprofile']['id'];
    $_SESSION['glpiactiveprofile']['id'] = 2147483647;
    verify('nonexistent_active_profile_is_denied', rejects(fn() => AccessPolicy::forQuestion($scopeQuestion)));
    $_SESSION['glpiactiveprofile']['id'] = $activeProfileId;
    $DB->delete(Profile_User::getTable(), ['users_id' => $scopeMembers[0]]);
    verify('target_profile_revocation_is_immediate', UserRepository::findEligible(AccessPolicy::forQuestion($scopeQuestion), $scopeMembers[0]) === null);
    verify('target_profile_revocation_is_rechecked_at_submission', rejects(fn() => $type->prepareEndUserAnswer($scopeQuestion, $scopeMembers[0])));
    $beforeRevocation = $type->prepareEndUserAnswer($scopeQuestion, $scopeMembers[44]);
    $DB->delete(Profile_User::getTable(), ['id' => $scopeGrant]);
    verify('root_only_grant_does_not_authorize_child_form', rejects(fn() => AccessPolicy::forQuestion($scopeQuestion)));
    verify('other_profiles_cannot_rescue_revoked_active_profile_scope', lookup($scopeFormId, $scopeQuestionId, '')[0] === 403);
    verify('email_search_cannot_rescue_revoked_active_profile_scope', lookup($scopeFormId, $scopeQuestionId, 'email-page')[0] === 403);
    verify('caller_profile_revocation_is_rechecked_at_submission', rejects(fn() => $type->prepareEndUserAnswer($scopeQuestion, $scopeMembers[44])));
    verify('caller_profile_revocation_preserves_historical_snapshot', $type->formatRawAnswer($beforeRevocation, $scopeQuestion) === $beforeRevocation['label']);

    // An orphan grant and cached tree entry cannot keep a deleted entity valid.
    loginAs(2, 0);
    $deletedEntity = createFixture(Entity::class, ['name' => $prefix . '-DeletedScope', 'entities_id' => 0]);
    Session::changeActiveEntities($deletedEntity, false);
    $deletedFormId = createFixture(Form::class, ['name' => $prefix . '-DeletedScopeForm', 'entities_id' => $deletedEntity, 'is_recursive' => 1, 'is_active' => 1, '_init_destinations' => false]);
    $deletedSections = Form::getById($deletedFormId)->getSections();
    $deletedQuestionId = createFixture(Question::class, [
        'name' => $prefix . '-DeletedScopeQuestion', 'forms_sections_id' => (int) reset($deletedSections)->getID(),
        'type' => UserFromGroup::class, 'extra_data' => ['groups_id' => $scopeGroup], 'is_mandatory' => 0,
    ]);
    createFixture(Profile_User::class, ['users_id' => $scopeRespondent, 'profiles_id' => 1, 'entities_id' => $deletedEntity, 'is_recursive' => 1]);
    loginAs($scopeRespondent, 0, 1);
    $deletedQuestion = Question::getById($deletedQuestionId);
    verify('separate_entity_grant_is_read_before_deletion', AccessPolicy::forQuestion($deletedQuestion)->entityIds === [$deletedEntity]);
    $DB->delete(Entity::getTable(), ['id' => $deletedEntity]);
    verify('deleted_entity_cannot_authorize_orphan_form', rejects(fn() => AccessPolicy::forQuestion($deletedQuestion)));
    verify('deleted_entity_blocks_even_optional_empty_submission', rejects(fn() => $type->prepareEndUserAnswer($deletedQuestion, '')));

    // Native GLPI only allows updating a root-owned form while its owning entity
    // is active; recursive visibility in a child does not grant edit ownership.
    loginAs(2, 0);
    $DB->update(Form::getTable(), ['is_active' => 0], ['id' => $formId]);
    $adminProbeForm = Form::getById($formId);
    $debugContext = [
        'user' => Session::getLoginUserID(),
        'profile' => $_SESSION['glpiactiveprofile']['id'] ?? null,
        'current_entity' => Session::getActiveEntity(),
        'expected_entity' => 0,
        'active_entities' => Session::getActiveEntities(),
        'form_update_right' => Session::haveRight(Form::$rightname, UPDATE),
        'form_item_update' => $adminProbeForm->can($formId, UPDATE),
        'form_applies_to_entity' => AccessPolicy::appliesToEntity($adminProbeForm, 0),
    ];
    verify('authorized_admin_can_preview_inactive_form', AccessPolicy::forQuestion($question, true)->form->getID() === $formId);
    verify('normal_submission_never_inherits_preview_bypass', rejects(fn() => AccessPolicy::forQuestion($question, false)));
    $conditionParameters = $conditionHandler->getTemplateParameters($condition);
    verify('condition_editor_preserves_unavailable_id_without_name', $conditionParameters['available'] && ($conditionParameters['initial_user']['id'] ?? null) === $users['eligible'] && ($conditionParameters['initial_user']['text'] ?? null) === __('Selection unavailable.', 'stusersbygroup'));
    $availableCondition = new ConditionData($question->getUUID(), ConditionType::QUESTION->value, ValueOperator::EQUALS->value, ['itemtype' => User::class, 'items_id' => $users['duplicate_profile']]);
    $availableConditionParameters = $conditionHandler->getTemplateParameters($availableCondition);
    verify('condition_editor_shows_authorized_current_member', $availableConditionParameters['available'] && ($availableConditionParameters['initial_user']['id'] ?? null) === $users['duplicate_profile'] && str_contains($availableConditionParameters['initial_user']['text'] ?? '', 'PerfilDuplicado'));
    $nativeCondition = new ConditionData(Question::getById($nativeId)->getUUID(), ConditionType::QUESTION->value, ValueOperator::EQUALS->value, $users['duplicate_profile']);
    verify('custom_condition_editor_does_not_handle_native_questions', !$conditionHandler->getTemplateParameters($nativeCondition)['available']);
    $DB->update(Form::getTable(), ['is_deleted' => 1], ['id' => $formId]);
    verify('deleted_form_denied_even_to_admin_preview', rejects(fn() => AccessPolicy::forQuestion($question, true)));
    verify('deleted_form_denied_to_condition_editor', !$conditionHandler->getTemplateParameters($availableCondition)['available']);
    verify('deleted_form_denied_to_approval_editor', validationLookup($formId, $destinationId)[0] === 403);
    verify('deleted_form_denied_to_approval_update', !FormDestination::getById($destinationId)->update(['id' => $destinationId, 'name' => $prefix . '-DeletedFormRename']));
} catch (Throwable $error) {
    $failures[] = 'SUITE_EXCEPTION: ' . get_class($error) . ': ' . $error->getMessage();
} finally {
    try {
        $DB->rollBack();
        $rolledBack = true;

        // Verify each directly created record and dependent relations after rollback.
        // No cleanup DELETE is attempted: failure stays visible for investigation.
        foreach ($fixtureIds as $class => $ids) {
            $cleanupCounts[$class::getTable()] = countElementsInTable($class::getTable(), ['id' => $ids]);
        }
        if (($formIds = $fixtureIds[Form::class] ?? []) !== []) {
            $cleanupCounts['sections_by_fixture_form'] = countElementsInTable(Section::getTable(), ['forms_forms_id' => $formIds]);
            $cleanupCounts['access_controls_by_fixture_form'] = countElementsInTable(FormAccessControl::getTable(), ['forms_forms_id' => $formIds]);
            $cleanupCounts['destinations_by_fixture_form'] = countElementsInTable(FormDestination::getTable(), ['forms_forms_id' => $formIds]);
        }
        if (($userIds = $fixtureIds[User::class] ?? []) !== []) {
            $cleanupCounts['profile_links_by_fixture_user'] = countElementsInTable(Profile_User::getTable(), ['users_id' => $userIds]);
            $cleanupCounts['group_links_by_fixture_user'] = countElementsInTable(Group_User::getTable(), ['users_id' => $userIds]);
            $cleanupCounts['email_links_by_fixture_user'] = countElementsInTable(UserEmail::getTable(), ['users_id' => $userIds]);
        }
        if (array_sum($cleanupCounts) !== 0) {
            $failures[] = 'ROLLBACK_VERIFICATION_FAILED: fixture records remain in the disposable database.';
        }
    } catch (Throwable $error) {
        $failures[] = 'ROLLBACK_EXCEPTION: ' . get_class($error) . ': ' . $error->getMessage();
    }
    try {
        $GLPI_CACHE->clear();
    } catch (Throwable $error) {
        $failures[] = 'CACHE_CLEANUP_EXCEPTION: ' . get_class($error) . ': ' . $error->getMessage();
    }
}

$noise = ob_get_clean();
echo json_encode([
    'glpi' => GLPI_VERSION,
    'php' => PHP_VERSION,
    'suite' => 'Synthetic native integration security checks',
    'fixture_mode_explicitly_requested' => true,
    'checks' => count($checks),
    'passed' => count(array_filter($checks)),
    'failed' => $failures,
    'results' => $checks,
    'fixture_transaction_rolled_back' => $rolledBack,
    'remaining_fixture_rows_after_rollback' => $cleanupCounts,
    'non_transactional_effects' => ['native log entries', 'session files', 'native cache cleared', 'auto_increment gaps'],
    'bootstrap_output_bytes' => strlen($noise),
    'failure_context' => $failures === [] ? null : ($debugContext ?? null),
], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR) . "\n";
exit($failures === [] ? 0 : 1);
