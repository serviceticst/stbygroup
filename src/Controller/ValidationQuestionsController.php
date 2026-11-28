<?php

/** ST Users by Group — Service TIC. SPDX-License-Identifier: GPL-3.0-or-later */

declare(strict_types=1);

namespace GlpiPlugin\Stusersbygroup\Controller;

use DomainException;
use Glpi\Controller\AbstractController;
use Glpi\Form\Destination\AbstractCommonITILFormDestination;
use Glpi\Form\Destination\CommonITILField\ValidationField;
use Glpi\Form\Destination\FormDestination;
use Glpi\Form\Form;
use Glpi\Http\Firewall;
use Glpi\Security\Attribute\SecurityStrategy;
use GlpiPlugin\Stusersbygroup\Audit;
use GlpiPlugin\Stusersbygroup\Compatibility;
use GlpiPlugin\Stusersbygroup\Input;
use GlpiPlugin\Stusersbygroup\QuestionType\UserFromGroup;
use GlpiPlugin\Stusersbygroup\Validation\QuestionReferences;
use Plugin;
use Session;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Throwable;

final class ValidationQuestionsController extends AbstractController
{
    #[Route('/validation-questions', name: 'stusersbygroup_validation_questions')]
    #[SecurityStrategy(Firewall::STRATEGY_AUTHENTICATED)]
    public function __invoke(Request $request): Response
    {
        if (!$request->isMethod('POST')) {
            $response = $this->error(__('Method not allowed.', 'stusersbygroup'), 405);
            $response->headers->set('Allow', 'POST');
            return $response;
        }
        if (!Session::isAuthenticated() || !Plugin::isPluginActive('stusersbygroup') || !Compatibility::isSupported()) {
            return $this->error(__('You do not have permission to edit this form.', 'stusersbygroup'), 403);
        }

        $token = $request->headers->get('X-Glpi-Csrf-Token');
        if (!is_string($token) || strlen($token) > 128 || !Session::validateCSRF(['_glpi_csrf_token' => $token], true)) {
            return $this->error(__('Your session has expired. Reload the form.', 'stusersbygroup'), 403);
        }
        $data = $request->request->all();
        $formId = Input::positiveId($data['form_id'] ?? null);
        $destinationId = Input::positiveId($data['destination_id'] ?? null);
        if ($formId === null || $destinationId === null || array_diff(array_keys($data), ['form_id', 'destination_id']) !== []) {
            return $this->error(__('Invalid search parameters.', 'stusersbygroup'), 400);
        }

        try {
            $form = Form::getById($formId);
            $destination = FormDestination::getById($destinationId);
            if (
                !$form instanceof Form || $form->isDeleted() || !$form->can($formId, UPDATE)
                || !$destination instanceof FormDestination
                || (int) $destination->fields[Form::getForeignKeyField()] !== $formId
            ) {
                throw new DomainException(__('Destination is not editable.', 'stusersbygroup'));
            }
            $type = $destination->getConcreteDestinationItem();
            if (!$type instanceof AbstractCommonITILFormDestination || !$type->getConfigurableFieldByKey(ValidationField::getKey()) instanceof ValidationField) {
                throw new DomainException(__('Unsupported approval configuration.', 'stusersbygroup'));
            }

            $questions = [];
            $allowed = [];
            foreach ($form->getQuestionsByType(UserFromGroup::class) as $question) {
                $id = (int) $question->getID();
                $allowed[$id] = true;
                $questions[] = ['id' => (string) $id, 'text' => (string) $question->fields['name']];
            }

            $selected = [];
            foreach (QuestionReferences::rows($destination->getConfig()) as $row) {
                $ids = [];
                foreach ($row['ids'] as $rawId) {
                    $id = Input::positiveId($rawId);
                    if ($id !== null && isset($allowed[$id])) {
                        $ids[] = (string) $id;
                    }
                }
                $selected[(string) $row['index']] = array_values(array_unique($ids));
            }

            return $this->json([
                'questions' => $questions,
                'selected_by_index' => (object) $selected,
            ]);
        } catch (DomainException) {
            Audit::event('validation_editor_denied', ['form_id' => $formId]);
            return $this->error(__('You do not have permission to edit this form.', 'stusersbygroup'), 403);
        } catch (Throwable) {
            Audit::event('validation_editor_failed', ['form_id' => $formId]);
            return $this->error(__('Unable to load approval questions. Reload the page before saving.', 'stusersbygroup'), 503);
        }
    }

    private function error(string $message, int $status): JsonResponse
    {
        return $this->json(['questions' => [], 'selected_by_index' => (object) [], 'error' => $message], $status);
    }

    private function json(array $data, int $status = 200): JsonResponse
    {
        return new JsonResponse($data, $status, [
            'Cache-Control' => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
