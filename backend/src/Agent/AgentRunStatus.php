<?php

declare(strict_types=1);

namespace App\Agent;

enum AgentRunStatus: string
{
    /** The model proposed a plan; waiting for a person to approve or reject it. */
    case AWAITING_APPROVAL = 'awaiting_approval';
    /** Finished: either answered without proposing, or the proposal was approved. */
    case COMPLETED = 'completed';
    case REJECTED = 'rejected';
    /** Stopped by a guardrail (step limit, token budget), a refusal or an API error. */
    case FAILED = 'failed';
}
