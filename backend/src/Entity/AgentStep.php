<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

/**
 * One entry in a run's timeline: a model call ("model") or a tool call
 * ("tool"), with what went in and out, tokens and latency.
 */
#[ORM\Entity]
#[ORM\Table(name: 'agent_step')]
class AgentStep
{
    public const string KIND_MODEL = 'model';
    public const string KIND_TOOL = 'tool';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    /**
     * @param array<string, mixed> $input
     * @param array<string, mixed> $output
     */
    public function __construct(
        #[ORM\ManyToOne(targetEntity: AgentRun::class, inversedBy: 'steps')]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        private AgentRun $run,
        #[ORM\Column(type: 'smallint')]
        private int $position,
        #[ORM\Column(length: 10)]
        private string $kind,
        #[ORM\Column(length: 60, nullable: true)]
        private ?string $tool,
        #[ORM\Column(type: 'json')]
        private array $input,
        #[ORM\Column(type: 'json')]
        private array $output,
        #[ORM\Column(type: 'integer')]
        private int $inputTokens,
        #[ORM\Column(type: 'integer')]
        private int $outputTokens,
        #[ORM\Column(type: 'integer')]
        private int $latencyMs,
    ) {
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getPosition(): int
    {
        return $this->position;
    }

    public function getKind(): string
    {
        return $this->kind;
    }

    public function getTool(): ?string
    {
        return $this->tool;
    }

    /** @return array<string, mixed> */
    public function getInput(): array
    {
        return $this->input;
    }

    /** @return array<string, mixed> */
    public function getOutput(): array
    {
        return $this->output;
    }

    public function getInputTokens(): int
    {
        return $this->inputTokens;
    }

    public function getOutputTokens(): int
    {
        return $this->outputTokens;
    }

    public function getLatencyMs(): int
    {
        return $this->latencyMs;
    }
}
