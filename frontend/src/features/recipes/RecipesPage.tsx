import { type FormEvent, useMemo, useState } from 'react';
import Alert from '@mui/material/Alert';
import Box from '@mui/material/Box';
import Button from '@mui/material/Button';
import Divider from '@mui/material/Divider';
import List from '@mui/material/List';
import ListItem from '@mui/material/ListItem';
import MenuItem from '@mui/material/MenuItem';
import Paper from '@mui/material/Paper';
import Stack from '@mui/material/Stack';
import TextField from '@mui/material/TextField';
import Typography from '@mui/material/Typography';
import { apiRequest } from '../../api/client';
import { useApi, useMutation } from '../../api/useApi';
import type { Diet, Ingredient, Recipe, RecipeRanking, ShoppingList, Unit } from '../../api/types';
import { DIET_LABELS, UNIT_LABELS } from '../../api/types';
import { RecipeCard } from './RecipeCard';

const UNITS: Unit[] = ['g', 'kg', 'ml', 'l', 'pcs'];
const DIETS: Diet[] = ['omnivore', 'vegetarian', 'vegan'];

interface IngredientRow {
  ingredientId: string;
  amount: string;
  unit: Unit;
}

function emptyRow(): IngredientRow {
  return { ingredientId: '', amount: '', unit: 'pcs' };
}

export function RecipesPage() {
  const ranking = useApi<{ recipes: RecipeRanking[] }>('/recipes/ranked');
  const ingredients = useApi<{ ingredients: Ingredient[] }>('/ingredients');

  const [selectedRecipeIds, setSelectedRecipeIds] = useState<Set<number>>(new Set());
  const [generatedList, setGeneratedList] = useState<ShoppingList | null>(null);
  const [listError, setListError] = useState<string | null>(null);

  const [title, setTitle] = useState('');
  const [servings, setServings] = useState('4');
  const [cookingMinutes, setCookingMinutes] = useState('');
  const [diet, setDiet] = useState<Diet>('omnivore');
  const [rows, setRows] = useState<IngredientRow[]>([emptyRow()]);
  const [formError, setFormError] = useState<string | null>(null);

  const createRecipe = useMutation(
    async (payload: {
      title: string;
      servings: number;
      cookingMinutes: number | null;
      diet: Diet;
      ingredients: { ingredientId: number; amount: string; unit: Unit }[];
    }) => apiRequest<Recipe>('/recipes', { method: 'POST', body: payload }),
  );

  const generateShoppingList = useMutation(async (recipeIds: number[]) =>
    apiRequest<ShoppingList>('/shopping-lists/generate', { method: 'POST', body: { recipeIds } }),
  );

  const sortedIngredients = useMemo(
    () => [...(ingredients.data?.ingredients ?? [])].sort((a, b) => a.name.localeCompare(b.name)),
    [ingredients.data],
  );

  function toggleSelected(recipeId: number) {
    setSelectedRecipeIds((current) => {
      const next = new Set(current);
      if (next.has(recipeId)) {
        next.delete(recipeId);
      } else {
        next.add(recipeId);
      }
      return next;
    });
  }

  async function handleGenerateShoppingList() {
    setListError(null);
    setGeneratedList(null);
    try {
      const list = await generateShoppingList.mutate(Array.from(selectedRecipeIds));
      setGeneratedList(list);
    } catch (error) {
      setListError(error instanceof Error ? error.message : 'Could not generate a shopping list.');
    }
  }

  function updateRow(index: number, patch: Partial<IngredientRow>) {
    setRows((current) => current.map((row, i) => (i === index ? { ...row, ...patch } : row)));
  }

  async function handleCreateRecipe(event: FormEvent) {
    event.preventDefault();
    setFormError(null);

    const validRows = rows.filter((row) => row.ingredientId && row.amount);
    if (!title.trim() || validRows.length === 0) {
      setFormError('A recipe needs a title and at least one ingredient.');
      return;
    }

    try {
      await createRecipe.mutate({
        title: title.trim(),
        servings: Number(servings) || 1,
        cookingMinutes: cookingMinutes ? Number(cookingMinutes) : null,
        diet,
        ingredients: validRows.map((row) => ({
          ingredientId: Number(row.ingredientId),
          amount: row.amount,
          unit: row.unit,
        })),
      });

      setTitle('');
      setServings('4');
      setCookingMinutes('');
      setDiet('omnivore');
      setRows([emptyRow()]);
      ranking.refetch();
    } catch (error) {
      setFormError(error instanceof Error ? error.message : 'Could not save that recipe.');
    }
  }

  return (
    <Stack component="section" spacing={2}>
      <Box>
        <Typography variant="h2">Recipes, ranked by what you can cook right now</Typography>
        <Typography variant="body2" sx={{ color: 'text.secondary', maxWidth: '40rem', mt: 0.5 }}>
          Ranked by how much of each recipe is already covered by your pantry, boosted when that means using up
          ingredients that are about to expire.
        </Typography>
      </Box>

      {ranking.error && <Alert severity="error">Could not load recipes: {ranking.error.message}</Alert>}
      {ranking.loading && !ranking.data && <Typography sx={{ color: 'text.secondary' }}>Loading…</Typography>}

      {ranking.data && ranking.data.recipes.length === 0 && (
        <Typography sx={{ color: 'text.secondary', fontStyle: 'italic' }}>No recipes yet. Add one below.</Typography>
      )}

      <Box sx={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fill, minmax(16rem, 1fr))', gap: 1.5 }}>
        {ranking.data?.recipes.map((entry) => (
          <RecipeCard
            key={entry.recipe.id}
            ranking={entry}
            selected={selectedRecipeIds.has(entry.recipe.id)}
            onToggleSelected={() => toggleSelected(entry.recipe.id)}
          />
        ))}
      </Box>

      {selectedRecipeIds.size > 0 && (
        <Box>
          <Button variant="contained" onClick={handleGenerateShoppingList} disabled={generateShoppingList.loading}>
            {generateShoppingList.loading
              ? 'Generating…'
              : `Generate shopping list for ${selectedRecipeIds.size} recipe${selectedRecipeIds.size > 1 ? 's' : ''}`}
          </Button>
          {listError && (
            <Alert severity="error" sx={{ mt: 1.5 }}>
              {listError}
            </Alert>
          )}
        </Box>
      )}

      {generatedList && (
        <Paper variant="outlined" sx={{ p: 2 }}>
          <Typography variant="h3">{generatedList.name}</Typography>
          {generatedList.items.length === 0 ? (
            <Typography variant="body2" sx={{ mt: 1 }}>
              Nothing missing — you already have everything.
            </Typography>
          ) : (
            <List dense disablePadding>
              {generatedList.items.map((item) => (
                <ListItem key={item.id} disableGutters>
                  {Number(item.quantity.amount)} {UNIT_LABELS[item.quantity.unit]} {item.ingredient.name}
                </ListItem>
              ))}
            </List>
          )}
        </Paper>
      )}

      <Divider />

      <Box component="form" onSubmit={handleCreateRecipe}>
        <Typography variant="h3" sx={{ mb: 1.5 }}>
          Add a recipe
        </Typography>

        <Stack direction="row" useFlexGap spacing={1.5} sx={{ flexWrap: 'wrap', mb: 1.5 }}>
          <TextField
            label="Title"
            value={title}
            onChange={(e) => setTitle(e.target.value)}
            placeholder="e.g. Pancakes"
          />
          <TextField
            label="Servings"
            type="number"
            value={servings}
            onChange={(e) => setServings(e.target.value)}
            sx={{ width: 100 }}
            slotProps={{ htmlInput: { min: 1 } }}
          />
          <TextField
            label="Minutes"
            type="number"
            value={cookingMinutes}
            onChange={(e) => setCookingMinutes(e.target.value)}
            sx={{ width: 100 }}
            slotProps={{ htmlInput: { min: 1 } }}
          />
          <TextField
            select
            label="Diet"
            value={diet}
            onChange={(e) => setDiet(e.target.value as Diet)}
            sx={{ width: 140 }}
          >
            {DIETS.map((option) => (
              <MenuItem key={option} value={option}>
                {DIET_LABELS[option]}
              </MenuItem>
            ))}
          </TextField>
        </Stack>

        <Stack spacing={1.5}>
          {rows.map((row, index) => (
            <Stack direction="row" useFlexGap spacing={1.5} key={index} sx={{ flexWrap: 'wrap', alignItems: 'center' }}>
              <TextField
                select
                label="Ingredient"
                value={row.ingredientId}
                onChange={(e) => updateRow(index, { ingredientId: e.target.value })}
                sx={{ minWidth: 180 }}
              >
                {sortedIngredients.map((ingredient) => (
                  <MenuItem key={ingredient.id} value={String(ingredient.id)}>
                    {ingredient.name}
                  </MenuItem>
                ))}
              </TextField>
              <TextField
                label="Amount"
                value={row.amount}
                onChange={(e) => updateRow(index, { amount: e.target.value })}
                sx={{ width: 110 }}
                slotProps={{ htmlInput: { inputMode: 'decimal' } }}
              />
              <TextField
                select
                label="Unit"
                value={row.unit}
                onChange={(e) => updateRow(index, { unit: e.target.value as Unit })}
                sx={{ width: 90 }}
              >
                {UNITS.map((unit) => (
                  <MenuItem key={unit} value={unit}>
                    {UNIT_LABELS[unit]}
                  </MenuItem>
                ))}
              </TextField>
              {rows.length > 1 && (
                <Button color="inherit" onClick={() => setRows((r) => r.filter((_, i) => i !== index))}>
                  Remove
                </Button>
              )}
            </Stack>
          ))}
          <Box>
            <Button onClick={() => setRows((r) => [...r, emptyRow()])}>+ Add ingredient</Button>
          </Box>
        </Stack>

        {formError && (
          <Alert severity="error" sx={{ mt: 1.5 }}>
            {formError}
          </Alert>
        )}

        <Button type="submit" variant="contained" sx={{ mt: 1.5 }} disabled={createRecipe.loading}>
          {createRecipe.loading ? 'Saving…' : 'Save recipe'}
        </Button>
      </Box>
    </Stack>
  );
}
