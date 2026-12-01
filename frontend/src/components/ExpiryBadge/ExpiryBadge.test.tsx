import { screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';
import { renderWithTheme } from '../../test/render';
import { ExpiryBadge } from './ExpiryBadge';

describe('ExpiryBadge', () => {
  it.each([
    ['fresh', 'Fresh'],
    ['expiring_soon', 'Use soon'],
    ['expired', 'Expired'],
    ['unknown', 'No date'],
  ] as const)('renders the label for "%s" and sets data-state', (state, label) => {
    renderWithTheme(<ExpiryBadge state={state} />);

    const badge = screen.getByText(label);
    expect(badge.closest('[data-state]')).toHaveAttribute('data-state', state);
  });
});
