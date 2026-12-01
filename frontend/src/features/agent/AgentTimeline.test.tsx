import { screen, within } from '@testing-library/react';
import { describe, expect, it } from 'vitest';
import type { AgentStep } from '../../api/types';
import { renderWithTheme } from '../../test/render';
import { AgentTimeline } from './AgentTimeline';

const steps: AgentStep[] = [
  {
    position: 1,
    kind: 'model',
    tool: null,
    input: {},
    output: { stopReason: 'tool_use', text: null, toolCalls: ['rank_recipes'] },
    inputTokens: 900,
    outputTokens: 100,
    latencyMs: 1500,
  },
  {
    position: 2,
    kind: 'tool',
    tool: 'rank_recipes',
    input: { diet: 'vegetarian' },
    output: { recipes: [{ id: 1 }, { id: 2 }] },
    inputTokens: 0,
    outputTokens: 0,
    latencyMs: 12,
  },
  {
    position: 3,
    kind: 'tool',
    tool: 'delete_everything',
    input: {},
    output: { error: 'Unknown tool "delete_everything".' },
    inputTokens: 0,
    outputTokens: 0,
    latencyMs: 1,
  },
];

describe('AgentTimeline', () => {
  it('shows one entry per step, in order, with readable titles and meta', () => {
    renderWithTheme(<AgentTimeline steps={steps} />);

    const items = within(screen.getByRole('list', { name: 'Agent steps' })).getAllByRole('listitem');
    expect(items).toHaveLength(3);
    expect(items[0]).toHaveTextContent('Claude');
    expect(items[0]).toHaveTextContent('1.5 s · 1000 tokens');
    expect(items[0]).toHaveTextContent('Asked for: rank_recipes');
    expect(items[1]).toHaveTextContent('Ranked recipes');
    expect(items[1]).toHaveTextContent('2 matching recipe(s)');
  });

  it('shows tool errors, and unknown tools by their raw name', () => {
    renderWithTheme(<AgentTimeline steps={steps} />);

    expect(screen.getByText('delete_everything')).toBeInTheDocument();
    expect(screen.getByText('Unknown tool "delete_everything".')).toBeInTheDocument();
  });

  it('keeps raw tool input and output behind a details toggle', () => {
    renderWithTheme(<AgentTimeline steps={steps} />);

    expect(screen.getAllByText('Details')).toHaveLength(2);
    expect(screen.getByText(/"diet": "vegetarian"/)).toBeInTheDocument();
  });
});
