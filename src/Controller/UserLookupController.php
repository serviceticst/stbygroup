<?php

/** ST Users by Group — Service TIC. SPDX-License-Identifier: GPL-3.0-or-later */

namespace GlpiPlugin\Stusersbygroup\Controller;

use DomainException;
use Glpi\Controller\AbstractController;
use Glpi\Form\Question;
use Glpi\Http\Firewall;
use Glpi\Security\Attribute\SecurityStrategy;
use GlpiPlugin\Stusersbygroup\AccessPolicy;
use GlpiPlugin\Stusersbygroup\Audit;
use GlpiPlugin\Stusersbygroup\Compatibility;
use GlpiPlugin\Stusersbygroup\Input;
use GlpiPlugin\Stusersbygroup\RateLimiter;
use GlpiPlugin\Stusersbygroup\UserRepository;
use Plugin;
use Session;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Throwable;

final class UserLookupController extends AbstractController
{
    // GLPI 11.0.x plugin routing does not consistently handle Symfony's
    // MethodNotAllowedException. Enforce POST inside the controller instead.
    #[Route('/lookup', name: 'stusersbygroup_lookup')]
    #[SecurityStrategy(Firewall::STRATEGY_AUTHENTICATED)]
    public function __invoke(Request $request): Response
    {
        if (!$request->isMethod('POST')) {
            $response = $this->error(__('Method not allowed.', 'stusersbygroup'), 405);
            $response->headers->set('Allow', 'POST');
            return $response;
        }
        if (!Session::isAuthenticated() || !Plugin::isPluginActive('stusersbygroup') || !Compatibility::isSupported()) {
            return $this->error(__('You do not have permission to look up these users.', 'stusersbygroup'), 403);
        }

        // The GLPI kernel already checks CSRF. Preserve the token here too,
        // keeping the controller safe when invoked directly in integration tests.
        $token = $request->headers->get('X-Glpi-Csrf-Token');
        if (!is_string($token) || strlen($token) > 128 || !Session::validateCSRF(['_glpi_csrf_token' => $token], true)) {
            Audit::event('lookup_csrf_denied');
            return $this->error(__('Your session has expired. Reload the form.', 'stusersbygroup'), 403);
        }

        if (!RateLimiter::consume()) {
            $response = $this->error(__('Too many searches. Wait one minute and try again.', 'stusersbygroup'), 429);
            $response->headers->set('Retry-After', '60');
            return $response;
        }

        $data = $request->request->all();
        if (array_diff(array_keys($data), ['form_id', 'question_id', 'term', 'page']) !== []) {
            return $this->error(__('Invalid search parameters.', 'stusersbygroup'), 400);
        }
        $formId = Input::positiveId($data['form_id'] ?? null);
        $questionId = Input::positiveId($data['question_id'] ?? null);
        $page = Input::positiveId($data['page'] ?? 1);
        $term = $data['term'] ?? '';
        if (
            $formId === null || $questionId === null || $page === null || $page > UserRepository::MAX_PAGE
            || !is_string($term) || strlen($term) > 400 || !mb_check_encoding($term, 'UTF-8')
            || mb_strlen($term, 'UTF-8') > UserRepository::MAX_TERM_LENGTH
        ) {
            return $this->error(__('Invalid search parameters.', 'stusersbygroup'), 400);
        }

        try {
            $question = Question::getById($questionId);
            if (!$question instanceof Question || (int) $question->getForm()->getID() !== $formId) {
                throw new DomainException(__('Invalid question binding.', 'stusersbygroup'));
            }

            $context = AccessPolicy::forQuestion($question, true);
            // The empty term opens the first page; every page uses the same
            // server-resolved form, group and authorized entity restrictions.
            $result = UserRepository::search($context, $term, $page);

            return $this->json($result);
        } catch (DomainException) {
            Audit::event('lookup_denied', ['form_id' => $formId, 'question_id' => $questionId]);
            return $this->error(__('You do not have permission to look up these users, or the configured group is unavailable.', 'stusersbygroup'), 403);
        } catch (Throwable) {
            Audit::event('lookup_failed', ['form_id' => $formId, 'question_id' => $questionId]);
            return $this->error(__('Unable to load users. Try again.', 'stusersbygroup'), 503);
        }
    }

    private function error(string $message, int $status): JsonResponse
    {
        return $this->json(['results' => [], 'pagination' => ['more' => false], 'error' => $message], $status);
    }

    private function json(array $data, int $status = 200): JsonResponse
    {
        return new JsonResponse($data, $status, [
            'Cache-Control' => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
