import Box from '@mui/material/Box';
import Card from '@mui/material/Card';
import CardContent from '@mui/material/CardContent';
import Checkbox from '@mui/material/Checkbox';
import FormControlLabel from '@mui/material/FormControlLabel';
import Stack from '@mui/material/Stack';
import Typography from '@mui/material/Typography';
import type { RecipeRanking } from '../../api/types';
import { DIET_LABELS, UNIT_LABELS } from '../../api/types';

export interface RecipeCardProps {
  ranking: RecipeRanking;
  selected: boolean;
  onToggleSelected: () => void;
}

type CardState = 'ready' | 'partial' | 'missing';

const STATE_COLOR: Record<CardState, string> = {
  ready: 'success.main',
  partial: 'warning.main',
  missing: 'error.main',
};

/**
 * One ranked recipe: the data-state here communicates the same "can I cook
 * this" signal the pantry's traffic light does, just at the recipe level
 * rather than the single-ingredient level (fully available / partially /
 * not at all).
 */
export function RecipeCard({ ranking, selected, onToggleSelected }: RecipeCardProps) {
  const state: CardState = ranking.isFullyAvailable ? 'ready' : ranking.overallCoverage > 0 ? 'partial' : 'missing';

  return (
    <Card
      component="article"
      variant="outlined"
      data-state={state}
      sx={{ borderLeft: 4, borderLeftColor: STATE_COLOR[state] }}
    >
      <CardContent>
        <Stack direction="row" sx={{ justifyContent: 'space-between', alignItems: 'center', gap: 1 }}>
          <FormControlLabel
            control={<Checkbox size="small" checked={selected} onChange={onToggleSelected} />}
            label={<Typography variant="h3">{ranking.recipe.title}</Typography>}
          />
          <Typography variant="caption" sx={{ color: 'text.secondary', whiteSpace: 'nowrap' }}>
            {Math.round(Math.min(1, ranking.overallCoverage) * 100)}% covered
          </Typography>
        </Stack>

        <Typography variant="body2" sx={{ color: 'text.secondary', mb: 1 }}>
          Serves {ranking.recipe.servings}
          {ranking.recipe.cookingMinutes !== null && <> · {ranking.recipe.cookingMinutes} min</>}
          {ranking.recipe.diet !== 'omnivore' && <> · {DIET_LABELS[ranking.recipe.diet]}</>}
          {ranking.soonestExpiry && <> · uses something expiring {ranking.soonestExpiry}</>}
        </Typography>

        <Box component="ul" sx={{ listStyle: 'none', m: 0, p: 0, display: 'flex', flexDirection: 'column', gap: 0.25 }}>
          {ranking.ingredients.map((coverage) => (
            <Box
              component="li"
              key={coverage.ingredient.id}
              data-satisfied={coverage.isSatisfied}
              sx={{
                display: 'flex',
                justifyContent: 'space-between',
                gap: 1,
                typography: 'body2',
                color: coverage.isSatisfied ? 'text.primary' : 'error.main',
              }}
            >
              <span>{coverage.ingredient.name}</span>
              <Box
                component="span"
                sx={{ fontVariantNumeric: 'tabular-nums', color: coverage.isSatisfied ? 'text.secondary' : 'inherit' }}
              >
                {Number(coverage.available.amount)}/{Number(coverage.required.amount)}{' '}
                {UNIT_LABELS[coverage.required.unit]}
              </Box>
            </Box>
          ))}
        </Box>
      </CardContent>
    </Card>
  );
}
