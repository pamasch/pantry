import { createTheme } from '@mui/material/styles';

/**
 * One MUI theme with a light and a dark color scheme, emitted as CSS
 * variables. MUI switches schemes via `data-theme="light" | "dark"` on
 * <html> and persists the choice under `pantry:theme` (see main.tsx), so
 * components never branch on the mode themselves — they read
 * `theme.vars.palette.*` and the right value comes from CSS.
 */
export const theme = createTheme({
  cssVariables: { colorSchemeSelector: 'data-theme' },
  colorSchemes: {
    light: {
      palette: {
        primary: { main: '#2f6f4f', contrastText: '#ffffff' },
        success: { main: '#1e6b3a' },
        warning: { main: '#8a6300' },
        error: { main: '#b3261e' },
        background: { default: '#f7f7f5', paper: '#ffffff' },
        text: { primary: '#1f1e1c', secondary: '#6b6a66' },
        divider: '#dcdbd6',
      },
    },
    dark: {
      palette: {
        primary: { main: '#6fcf97', contrastText: '#0c1a12' },
        success: { main: '#8fe3ab' },
        warning: { main: '#f2cc5c' },
        error: { main: '#ff8a80' },
        background: { default: '#15171a', paper: '#1d2023' },
        text: { primary: '#eceae6', secondary: '#9b9a96' },
        divider: '#32363b',
      },
    },
  },
  // Deliberately light: no shadows anywhere, hairline borders, small
  // controls, and modest type weights. Material's default elevation and
  // chunky buttons are dialled out here once instead of per component.
  shape: { borderRadius: 6 },
  shadows: Array(25).fill('none') as never,
  typography: {
    fontFamily: "system-ui, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif",
    fontSize: 14,
    h1: { fontSize: '1.25rem', fontWeight: 600, letterSpacing: '-0.01em' },
    h2: { fontSize: '1.05rem', fontWeight: 600 },
    h3: { fontSize: '0.95rem', fontWeight: 600 },
    button: { textTransform: 'none', fontWeight: 500 },
  },
  components: {
    MuiPaper: { defaultProps: { elevation: 0 } },
    MuiCard: { defaultProps: { variant: 'outlined' } },
    MuiButton: { defaultProps: { disableElevation: true, size: 'small' } },
    MuiIconButton: { defaultProps: { size: 'small' } },
    MuiTextField: { defaultProps: { size: 'small' } },
    MuiCheckbox: { defaultProps: { size: 'small' } },
    MuiChip: { defaultProps: { size: 'small' } },
    MuiTabs: {
      styleOverrides: {
        root: { minHeight: 36 },
        indicator: { height: 2 },
      },
    },
    MuiTab: {
      styleOverrides: { root: { minHeight: 36, padding: '6px 12px', minWidth: 0 } },
    },
    MuiTableCell: {
      styleOverrides: { root: { borderColor: 'var(--mui-palette-divider)' } },
    },
  },
});
