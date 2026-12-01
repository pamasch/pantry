<?php

declare(strict_types=1);

namespace App\Controller;

use App\Agent\AgentPlanApprover;
use App\Agent\AgentService;
use App\Dto\Request\CreateAgentRunRequest;
use App\Entity\AgentRun;
use App\Presentation\ApiPresenter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;
use Symfony\Component\Routing\Attribute\Route;

/**
 * The Pantry Agent (docs/adr/0007-pantry-agent.md). A run executes within
 * its POST request (PHP's built-in server can't stream); the response is
 * the finished run with its full step timeline.
 */
#[Route('/api/agent/runs')]
final class AgentController
{
    #[Route('', methods: ['POST'])]
    public function create(
        #[MapRequestPayload] CreateAgentRunRequest $payload,
        AgentService $agent,
        EntityManagerInterface $entityManager,
    ): JsonResponse {
        if (!$agent->isAvailable()) {
            throw new ServiceUnavailableHttpException(message: 'The Pantry Agent is switched off: set ANTHROPIC_API_KEY to enable it.');
        }

        $run = $agent->run(trim($payload->prompt));
        $entityManager->persist($run);
        $entityManager->flush();

        return new JsonResponse(ApiPresenter::agentRun($run), 201);
    }

    #[Route('/{id}', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(int $id, EntityManagerInterface $entityManager): JsonResponse
    {
        return new JsonResponse(ApiPresenter::agentRun($this->findRun($entityManager, $id)));
    }

    #[Route('/{id}/approve', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function approve(int $id, AgentPlanApprover $approver, EntityManagerInterface $entityManager): JsonResponse
    {
        $run = $this->findRun($entityManager, $id);
        try {
            $approver->approve($run);
        } catch (\DomainException $e) {
            throw new ConflictHttpException($e->getMessage(), $e);
        }
        $entityManager->flush();

        return new JsonResponse(ApiPresenter::agentRun($run));
    }

    #[Route('/{id}/reject', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function reject(int $id, EntityManagerInterface $entityManager): JsonResponse
    {
        $run = $this->findRun($entityManager, $id);
        try {
            $run->reject();
        } catch (\DomainException $e) {
            throw new ConflictHttpException($e->getMessage(), $e);
        }
        $entityManager->flush();

        return new JsonResponse(ApiPresenter::agentRun($run));
    }

    private function findRun(EntityManagerInterface $entityManager, int $id): AgentRun
    {
        return $entityManager->find(AgentRun::class, $id) ?? throw new NotFoundHttpException(sprintf('Agent run %d not found.', $id));
    }
}
