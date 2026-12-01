import { lazy, Suspense, type MouseEvent } from 'react';
import Container from '@mui/material/Container';
import Stack from '@mui/material/Stack';
import Tab from '@mui/material/Tab';
import Tabs from '@mui/material/Tabs';
import Typography from '@mui/material/Typography';
import { PantryPage } from './features/pantry/PantryPage';
import { ThemeToggle } from './components/ThemeToggle/ThemeToggle';
import { useView, VIEW_PATHS, type View } from './routing/useView';

// Only the first tab ships in the initial bundle; the others load on first visit.
const RecipesPage = lazy(() => import('./features/recipes/RecipesPage').then((m) => ({ default: m.RecipesPage })));
const AgentPage = lazy(() => import('./features/agent/AgentPage').then((m) => ({ default: m.AgentPage })));

const TABS: { value: View; label: string }[] = [
  { value: 'pantry', label: 'Pantry' },
  { value: 'recipes', label: 'Recipes' },
  { value: 'agent', label: 'Agent' },
];

function App() {
  const [view, navigate] = useView();

  // Tabs are real links, so middle-/Cmd-/Ctrl-click still opens a new tab;
  // a plain click navigates in place.
  function handleTabClick(event: MouseEvent, next: View) {
    if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
      return;
    }
    event.preventDefault();
    navigate(next);
  }

  return (
    <Container maxWidth="lg" sx={{ py: 2, pb: 6 }}>
      <Stack direction="row" spacing={2} sx={{ alignItems: 'center', mb: 3, flexWrap: 'wrap' }}>
        <Typography variant="h1">Pantry</Typography>
        <Tabs value={view} component="nav" sx={{ flex: 1 }}>
          {TABS.map((tab) => (
            <Tab
              key={tab.value}
              value={tab.value}
              label={tab.label}
              href={VIEW_PATHS[tab.value]}
              onClick={(event) => handleTabClick(event, tab.value)}
            />
          ))}
        </Tabs>
        <ThemeToggle />
      </Stack>

      <main>
        <Suspense fallback={null}>
          {view === 'pantry' && <PantryPage />}
          {view === 'recipes' && <RecipesPage />}
          {view === 'agent' && <AgentPage />}
        </Suspense>
      </main>
    </Container>
  );
}

export default App;
