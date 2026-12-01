<?php

declare(strict_types=1);

namespace App\EventListener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\Validator\ConstraintViolationListInterface;
use Symfony\Component\Validator\Exception\ValidationFailedException;

/**
 * Renders every exception under /api as consistent JSON instead of
 * Symfony's HTML error page, and turns validation failures from
 * #[MapRequestPayload] into a field -> message list the frontend can show
 * inline, rather than a bare 422 with no detail.
 */
#[AsEventListener(event: 'kernel.exception')]
final class ApiExceptionListener
{
    public function __invoke(ExceptionEvent $event): void
    {
        $request = $event->getRequest();
        if (!str_starts_with($request->getPathInfo(), '/api/')) {
            return;
        }

        $exception = $event->getThrowable();

        $violations = $this->extractViolations($exception);
        if (null !== $violations) {
            $event->setResponse(new JsonResponse([
                'error' => [
                    'message' => 'Validation failed.',
                    'violations' => $violations,
                ],
            ], 422));

            return;
        }

        $status = $exception instanceof HttpExceptionInterface ? $exception->getStatusCode() : 500;
        $message = $exception instanceof HttpExceptionInterface ? $exception->getMessage() : 'Internal server error.';

        $event->setResponse(new JsonResponse(['error' => ['message' => $message]], $status));
    }

    /**
     * @return array<int, array{field: string, message: string}>|null
     */
    private function extractViolations(\Throwable $exception): ?array
    {
        $violationList = null;

        if ($exception instanceof ValidationFailedException) {
            $violationList = $exception->getViolations();
        } elseif ($exception instanceof UnprocessableEntityHttpException && $exception->getPrevious() instanceof ValidationFailedException) {
            $violationList = $exception->getPrevious()->getViolations();
        }

        if (!$violationList instanceof ConstraintViolationListInterface) {
            return null;
        }

        $violations = [];
        foreach ($violationList as $violation) {
            $violations[] = [
                'field' => (string) $violation->getPropertyPath(),
                'message' => (string) $violation->getMessage(),
            ];
        }

        return $violations;
    }
}
