import { lazy, Suspense, useState } from 'react';
import Container from '@mui/material/Container';
import Stack from '@mui/material/Stack';
import Tab from '@mui/material/Tab';
import Tabs from '@mui/material/Tabs';
import Typography from '@mui/material/Typography';
import { PantryPage } from './features/pantry/PantryPage';
import { ThemeToggle } from './components/ThemeToggle/ThemeToggle';

// Only the first tab ships in the initial bundle; Recipes loads on first visit.
const RecipesPage = lazy(() => import('./features/recipes/RecipesPage').then((m) => ({ default: m.RecipesPage })));

type View = 'pantry' | 'recipes';

function App() {
  const [view, setView] = useState<View>('pantry');

  return (
    <Container maxWidth="lg" sx={{ py: 2, pb: 6 }}>
      <Stack direction="row" spacing={2} sx={{ alignItems: 'center', mb: 3, flexWrap: 'wrap' }}>
        <Typography variant="h1">Pantry</Typography>
        <Tabs value={view} onChange={(_, next: View) => setView(next)} sx={{ flex: 1 }}>
          <Tab value="pantry" label="Pantry" />
          <Tab value="recipes" label="Recipes" />
        </Tabs>
        <ThemeToggle />
      </Stack>

      <main>
        <Suspense fallback={null}>{view === 'pantry' ? <PantryPage /> : <RecipesPage />}</Suspense>
      </main>
    </Container>
  );
}

export default App;
