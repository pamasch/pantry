import IconButton from '@mui/material/IconButton';
import SvgIcon from '@mui/material/SvgIcon';
import { useColorScheme } from '@mui/material/styles';

// Two inline Material Symbols paths instead of depending on the whole
// @mui/icons-material package (tens of MB installed) for two icons.
const MoonIcon = () => (
  <SvgIcon fontSize="small">
    <path d="M12 21q-3.75 0-6.37-2.63T3 12t2.63-6.37T12 3q.35 0 .69.03t.66.07q-1.02.73-1.64 1.9T11.1 7.5q0 2.25 1.58 3.82t3.82 1.58q1.38 0 2.54-.61t1.88-1.64q.05.33.07.66T21 12q0 3.75-2.63 6.37T12 21" />
  </SvgIcon>
);

const SunIcon = () => (
  <SvgIcon fontSize="small">
    <path d="M12 17q-2.08 0-3.54-1.46T7 12t1.46-3.54T12 7t3.54 1.46T17 12t-1.46 3.54T12 17M2 13q-.42 0-.71-.29T1 12t.29-.71T2 11h2q.43 0 .71.29T5 12t-.29.71T4 13zm18 0q-.42 0-.71-.29T19 12t.29-.71T20 11h2q.43 0 .71.29T23 12t-.29.71T22 13zm-8-8q-.42 0-.71-.29T11 4V2q0-.42.29-.71T12 1t.71.29T13 2v2q0 .43-.29.71T12 5m0 18q-.42 0-.71-.29T11 22v-2q0-.42.29-.71T12 19t.71.29T13 20v2q0 .43-.29.71T12 23M5.65 7.05 4.58 6q-.3-.27-.29-.7t.29-.72q.3-.3.72-.3t.7.3L7.05 5.65q.27.3.27.7t-.27.7q-.28.3-.69.29t-.71-.29M18 19.43l-1.05-1.08q-.27-.3-.27-.71t.27-.69q.28-.3.69-.29t.71.29L19.43 18q.3.27.29.7t-.29.72q-.3.3-.72.3t-.7-.3M16.95 7.05q-.3-.28-.29-.69t.29-.71L18 4.58q.27-.3.7-.29t.72.29q.3.3.3.72t-.3.7L18.35 7.05q-.3.27-.7.27t-.7-.27M4.58 19.43q-.3-.3-.3-.72t.3-.7l1.07-1.06q.3-.27.71-.27t.69.27q.3.28.29.69t-.29.71L6 19.43q-.27.3-.7.29t-.72-.29" />
  </SvgIcon>
);

/**
 * Flips between light and dark. MUI's color-scheme state does the rest:
 * it sets data-theme on <html>, persists the choice, and with no stored
 * choice follows the OS preference (`mode: 'system'`).
 */
export function ThemeToggle() {
  const { mode, systemMode, setMode } = useColorScheme();
  // `mode` is undefined until MUI has read storage on mount.
  if (!mode) {
    return null;
  }

  const current = mode === 'system' ? systemMode : mode;
  const next = current === 'dark' ? 'light' : 'dark';

  return (
    <IconButton onClick={() => setMode(next)} aria-label={`Switch to ${next} theme`}>
      {current === 'dark' ? <SunIcon /> : <MoonIcon />}
    </IconButton>
  );
}
