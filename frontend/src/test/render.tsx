import type { ReactElement } from 'react';
import { ThemeProvider } from '@mui/material/styles';
import { render } from '@testing-library/react';
import { theme } from '../theme';

/** Renders inside the app's MUI theme, as main.tsx does. */
export function renderWithTheme(ui: ReactElement) {
  return render(
    <ThemeProvider theme={theme} defaultMode="system" modeStorageKey="pantry:theme">
      {ui}
    </ThemeProvider>,
  );
}
