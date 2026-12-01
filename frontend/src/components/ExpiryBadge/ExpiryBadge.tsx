import Chip, { type ChipProps } from '@mui/material/Chip';
import type { ExpiryState } from '../../api/types';

const LABELS: Record<ExpiryState, string> = {
  fresh: 'Fresh',
  expiring_soon: 'Use soon',
  expired: 'Expired',
  unknown: 'No date',
};

const COLORS: Record<ExpiryState, ChipProps['color']> = {
  fresh: 'success',
  expiring_soon: 'warning',
  expired: 'error',
  unknown: 'default',
};

export interface ExpiryBadgeProps {
  state: ExpiryState;
}

/**
 * The expiry "traffic light": one lookup maps each state to a theme color,
 * so adding a state is a table entry, not a branch. data-state stays on
 * the element for tests and styling hooks.
 */
export function ExpiryBadge({ state }: ExpiryBadgeProps) {
  return (
    <Chip
      size="small"
      variant="outlined"
      color={COLORS[state]}
      label={LABELS[state]}
      data-state={state}
      sx={{ fontWeight: 600 }}
    />
  );
}
