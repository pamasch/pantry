<?php

declare(strict_types=1);

namespace App\Entity;

use App\Agent\AgentRunStatus;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

/**
 * One request to the Pantry Agent and everything it did, for the timeline
 * UI and as an audit log (see docs/adr/0007-pantry-agent.md).
 */
#[ORM\Entity]
#[ORM\Table(name: 'agent_run')]
class AgentRun
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(type: 'text')]
    private string $prompt;

    #[ORM\Column(length: 30, enumType: AgentRunStatus::class)]
    private AgentRunStatus $status = AgentRunStatus::COMPLETED;

    /** The model's closing message, or why the run failed. */
    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $summary = null;

    /**
     * @var array{recipeIds: list<int>, note: string}|null
     */
    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $proposal = null;

    #[ORM\ManyToOne(targetEntity: ShoppingList::class)]
    private ?ShoppingList $shoppingList = null;

    #[ORM\Column(type: 'integer')]
    private int $inputTokens = 0;

    #[ORM\Column(type: 'integer')]
    private int $outputTokens = 0;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    /** @var Collection<int, AgentStep> */
    #[ORM\OneToMany(mappedBy: 'run', targetEntity: AgentStep::class, cascade: ['persist'], orphanRemoval: true)]
    #[ORM\OrderBy(['position' => 'ASC'])]
    private Collection $steps;

    public function __construct(string $prompt)
    {
        $this->prompt = $prompt;
        $this->createdAt = new \DateTimeImmutable();
        $this->steps = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getPrompt(): string
    {
        return $this->prompt;
    }

    public function getStatus(): AgentRunStatus
    {
        return $this->status;
    }

    public function getSummary(): ?string
    {
        return $this->summary;
    }

    /** @return array{recipeIds: list<int>, note: string}|null */
    public function getProposal(): ?array
    {
        return $this->proposal;
    }

    public function getShoppingList(): ?ShoppingList
    {
        return $this->shoppingList;
    }

    public function getInputTokens(): int
    {
        return $this->inputTokens;
    }

    public function getOutputTokens(): int
    {
        return $this->outputTokens;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    /** @return Collection<int, AgentStep> */
    public function getSteps(): Collection
    {
        return $this->steps;
    }

    /**
     * @param array<string, mixed> $input
     * @param array<string, mixed> $output
     */
    public function recordStep(string $kind, ?string $tool, array $input, array $output, int $inputTokens, int $outputTokens, int $latencyMs): void
    {
        $this->steps->add(new AgentStep($this, $this->steps->count() + 1, $kind, $tool, $input, $output, $inputTokens, $outputTokens, $latencyMs));
        $this->inputTokens += $inputTokens;
        $this->outputTokens += $outputTokens;
    }

    public function totalTokens(): int
    {
        return $this->inputTokens + $this->outputTokens;
    }

    /** @param list<int> $recipeIds */
    public function propose(array $recipeIds, string $note): void
    {
        $this->proposal = ['recipeIds' => $recipeIds, 'note' => $note];
        $this->status = AgentRunStatus::AWAITING_APPROVAL;
    }

    public function complete(?string $summary): void
    {
        $this->summary = $summary;
        if (null === $this->proposal) {
            $this->status = AgentRunStatus::COMPLETED;
        }
    }

    public function approve(ShoppingList $shoppingList): void
    {
        $this->assertAwaitingApproval();
        $this->shoppingList = $shoppingList;
        $this->status = AgentRunStatus::COMPLETED;
    }

    public function reject(): void
    {
        $this->assertAwaitingApproval();
        $this->status = AgentRunStatus::REJECTED;
    }

    public function fail(string $reason): void
    {
        $this->summary = $reason;
        $this->status = AgentRunStatus::FAILED;
    }

    private function assertAwaitingApproval(): void
    {
        if (AgentRunStatus::AWAITING_APPROVAL !== $this->status) {
            throw new \DomainException(sprintf('This run is "%s", so there is nothing to approve or reject.', $this->status->value));
        }
    }
}
