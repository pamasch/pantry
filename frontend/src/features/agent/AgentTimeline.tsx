import Box from '@mui/material/Box';
import Stack from '@mui/material/Stack';
import Typography from '@mui/material/Typography';
import type { AgentStep } from '../../api/types';

const TOOL_LABELS: Record<string, string> = {
  list_pantry_items: 'Read the pantry',
  rank_recipes: 'Ranked recipes',
  get_recipe: 'Read a recipe',
  propose_plan: 'Proposed a plan',
};

function stepTitle(step: AgentStep): string {
  return step.kind === 'model' ? 'Claude' : (TOOL_LABELS[step.tool] ?? step.tool);
}

function stepSummary(step: AgentStep): string | null {
  if (step.kind === 'model') {
    if (step.output.toolCalls.length > 0) {
      return `Asked for: ${step.output.toolCalls.join(', ')}`;
    }
    return step.output.text;
  }
  if (typeof step.output.error === 'string') {
    return step.output.error;
  }
  if (step.tool === 'rank_recipes' && Array.isArray(step.output.recipes)) {
    return `${step.output.recipes.length} matching recipe(s)`;
  }
  if (step.tool === 'list_pantry_items' && Array.isArray(step.output.items)) {
    return `${step.output.items.length} item(s)`;
  }
  return null;
}

function stepMeta(step: AgentStep): string {
  const parts = [step.latencyMs >= 1000 ? `${(step.latencyMs / 1000).toFixed(1)} s` : `${step.latencyMs} ms`];
  if (step.kind === 'model') {
    parts.push(`${step.inputTokens + step.outputTokens} tokens`);
  }
  return parts.join(' · ');
}

export interface AgentTimelineProps {
  steps: AgentStep[];
}

/**
 * Every model call and tool call of a run, in order: the audit log from
 * AgentStep, made readable. Raw input/output stays one click away.
 */
export function AgentTimeline({ steps }: AgentTimelineProps) {
  return (
    <Box component="ol" sx={{ listStyle: 'none', m: 0, p: 0 }} aria-label="Agent steps">
      {steps.map((step) => {
        const isError = step.kind === 'tool' && typeof step.output.error === 'string';
        const summary = stepSummary(step);
        return (
          <Box
            component="li"
            key={step.position}
            data-kind={step.kind}
            sx={{ position: 'relative', pl: 3, pb: 1.5, borderLeft: 1, borderColor: 'divider', ml: 0.75 }}
          >
            <Box
              aria-hidden
              sx={{
                position: 'absolute',
                left: -5,
                top: 6,
                width: 9,
                height: 9,
                borderRadius: '50%',
                bgcolor: isError ? 'error.main' : step.kind === 'model' ? 'primary.main' : 'text.secondary',
              }}
            />
            <Stack direction="row" spacing={1} sx={{ alignItems: 'baseline', flexWrap: 'wrap' }}>
              <Typography variant="body2" sx={{ fontWeight: 600 }}>
                {stepTitle(step)}
              </Typography>
              <Typography variant="caption" sx={{ color: 'text.secondary' }}>
                {stepMeta(step)}
              </Typography>
            </Stack>
            {summary && (
              <Typography
                variant="body2"
                sx={{ color: isError ? 'error.main' : 'text.secondary', whiteSpace: 'pre-wrap' }}
              >
                {summary}
              </Typography>
            )}
            {step.kind === 'tool' && (
              <Box component="details" sx={{ mt: 0.5, typography: 'caption', color: 'text.secondary' }}>
                <summary>Details</summary>
                <Box
                  component="pre"
                  sx={{
                    m: 0,
                    mt: 0.5,
                    p: 1,
                    bgcolor: 'action.hover',
                    borderRadius: 1,
                    overflowX: 'auto',
                    fontSize: 12,
                  }}
                >
                  {JSON.stringify({ input: step.input, output: step.output }, null, 2)}
                </Box>
              </Box>
            )}
          </Box>
        );
      })}
    </Box>
  );
}
