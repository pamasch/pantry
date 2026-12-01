import { type FormEvent, useState } from 'react';
import Alert from '@mui/material/Alert';
import Box from '@mui/material/Box';
import Button from '@mui/material/Button';
import Chip, { type ChipProps } from '@mui/material/Chip';
import LinearProgress from '@mui/material/LinearProgress';
import Paper from '@mui/material/Paper';
import Stack from '@mui/material/Stack';
import TextField from '@mui/material/TextField';
import Typography from '@mui/material/Typography';
import { ApiError, apiRequest } from '../../api/client';
import { useApi, useMutation } from '../../api/useApi';
import type { AgentRun, AgentRunStatus, Recipe } from '../../api/types';
import { UNIT_LABELS } from '../../api/types';
import { AgentTimeline } from './AgentTimeline';

const EXAMPLES = [
  'Plan 3 dinners, vegetarian, max 30 minutes, use what expires first',
  'What can I cook tonight without shopping?',
];

const STATUS: Record<AgentRunStatus, { label: string; color: ChipProps['color'] }> = {
  awaiting_approval: { label: 'Waiting for your approval', color: 'warning' },
  completed: { label: 'Done', color: 'success' },
  rejected: { label: 'Rejected', color: 'default' },
  failed: { label: 'Stopped', color: 'error' },
};

export function AgentPage() {
  const recipes = useApi<{ recipes: Recipe[] }>('/recipes');
  const [prompt, setPrompt] = useState('');
  const [run, setRun] = useState<AgentRun | null>(null);
  const [error, setError] = useState<ApiError | Error | null>(null);

  const ask = useMutation((body: { prompt: string }) => apiRequest<AgentRun>('/agent/runs', { method: 'POST', body }));
  const decide = useMutation(({ id, decision }: { id: number; decision: 'approve' | 'reject' }) =>
    apiRequest<AgentRun>(`/agent/runs/${id}/${decision}`, { method: 'POST' }),
  );

  async function handleAsk(event: FormEvent) {
    event.preventDefault();
    if (!prompt.trim()) {
      return;
    }
    setError(null);
    setRun(null);
    try {
      setRun(await ask.mutate({ prompt: prompt.trim() }));
    } catch (caught) {
      setError(caught instanceof Error ? caught : new Error('Could not reach the agent.'));
    }
  }

  async function handleDecision(decision: 'approve' | 'reject') {
    if (!run) {
      return;
    }
    setError(null);
    try {
      setRun(await decide.mutate({ id: run.id, decision }));
    } catch (caught) {
      setError(caught instanceof Error ? caught : new Error('Could not save your decision.'));
    }
  }

  const titleOf = (id: number) => recipes.data?.recipes.find((r) => r.id === id)?.title ?? `Recipe #${id}`;
  const switchedOff = error instanceof ApiError && error.status === 503;

  return (
    <Stack component="section" spacing={2}>
      <Box>
        <Typography variant="h2">Ask the Pantry Agent</Typography>
        <Typography variant="body2" sx={{ color: 'text.secondary', maxWidth: '40rem', mt: 0.5 }}>
          Claude reads your pantry and recipes through the app's own tools and proposes a plan. Nothing changes until
          you approve it.
        </Typography>
      </Box>

      <Box component="form" onSubmit={handleAsk}>
        <TextField
          label="What should it plan?"
          value={prompt}
          onChange={(e) => setPrompt(e.target.value)}
          multiline
          minRows={2}
          fullWidth
          slotProps={{ htmlInput: { maxLength: 1000 } }}
        />
        <Stack direction="row" useFlexGap spacing={1} sx={{ mt: 1, flexWrap: 'wrap', alignItems: 'center' }}>
          <Button type="submit" variant="contained" disabled={ask.loading || !prompt.trim()}>
            {ask.loading ? 'Planning…' : 'Ask'}
          </Button>
          {EXAMPLES.map((example) => (
            <Chip key={example} label={example} variant="outlined" onClick={() => setPrompt(example)} />
          ))}
        </Stack>
      </Box>

      {ask.loading && (
        <Box>
          <LinearProgress />
          <Typography variant="caption" sx={{ color: 'text.secondary' }}>
            Claude is working through the tools. This can take up to a minute.
          </Typography>
        </Box>
      )}

      {switchedOff ? (
        <Alert severity="info">
          The agent is switched off. To enable it, add <code>ANTHROPIC_API_KEY=…</code> to{' '}
          <code>backend/.env.local</code>.
        </Alert>
      ) : (
        error && <Alert severity="error">{error.message}</Alert>
      )}

      {run && (
        <Stack spacing={2}>
          <Stack direction="row" spacing={1} sx={{ alignItems: 'center', flexWrap: 'wrap' }}>
            <Chip label={STATUS[run.status].label} color={STATUS[run.status].color} variant="outlined" />
            <Typography variant="caption" sx={{ color: 'text.secondary' }}>
              {run.steps.length} steps · {run.usage.inputTokens + run.usage.outputTokens} tokens
            </Typography>
          </Stack>

          {run.proposal && (
            <Paper variant="outlined" sx={{ p: 2 }} aria-label="Proposed plan">
              <Typography variant="h3">Proposed plan</Typography>
              <Typography variant="body2" sx={{ mt: 0.5 }}>
                {run.proposal.note}
              </Typography>
              <Box component="ol" sx={{ my: 1, pl: 3 }}>
                {run.proposal.recipeIds.map((id) => (
                  <li key={id}>{titleOf(id)}</li>
                ))}
              </Box>
              {run.status === 'awaiting_approval' && (
                <Stack direction="row" spacing={1}>
                  <Button variant="contained" onClick={() => handleDecision('approve')} disabled={decide.loading}>
                    Approve and make shopping list
                  </Button>
                  <Button color="inherit" onClick={() => handleDecision('reject')} disabled={decide.loading}>
                    Reject
                  </Button>
                </Stack>
              )}
              {run.shoppingList && (
                <Box sx={{ mt: 1 }}>
                  <Typography variant="body2" sx={{ fontWeight: 600 }}>
                    {run.shoppingList.name}
                  </Typography>
                  {run.shoppingList.items.length === 0 ? (
                    <Typography variant="body2">Nothing missing, you already have everything.</Typography>
                  ) : (
                    <Box component="ul" sx={{ my: 0.5, pl: 3 }}>
                      {run.shoppingList.items.map((item) => (
                        <li key={item.id}>
                          {Number(item.quantity.amount)} {UNIT_LABELS[item.quantity.unit]} {item.ingredient.name}
                        </li>
                      ))}
                    </Box>
                  )}
                </Box>
              )}
            </Paper>
          )}

          {run.summary && (
            <Alert severity={run.status === 'failed' ? 'warning' : 'info'} variant="outlined">
              {run.summary}
            </Alert>
          )}

          <Box>
            <Typography variant="h3" sx={{ mb: 1 }}>
              What it did
            </Typography>
            <AgentTimeline steps={run.steps} />
          </Box>
        </Stack>
      )}
    </Stack>
  );
}
