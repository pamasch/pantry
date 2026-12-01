import { type FormEvent, useMemo, useState } from 'react';
import Alert from '@mui/material/Alert';
import Box from '@mui/material/Box';
import Button from '@mui/material/Button';
import Divider from '@mui/material/Divider';
import MenuItem from '@mui/material/MenuItem';
import Stack from '@mui/material/Stack';
import TextField from '@mui/material/TextField';
import Typography from '@mui/material/Typography';
import { apiRequest } from '../../api/client';
import { useApi, useMutation } from '../../api/useApi';
import type { Ingredient, PantryItem, Unit } from '../../api/types';
import { UNIT_LABELS } from '../../api/types';
import { DataTable, type DataTableColumn } from '../../components/DataTable/DataTable';
import { ExpiryBadge } from '../../components/ExpiryBadge/ExpiryBadge';

const UNITS: Unit[] = ['g', 'kg', 'ml', 'l', 'pcs'];
const NEW_INGREDIENT = '';

interface NewPantryItemForm {
  ingredientId: string;
  newIngredientName: string;
  amount: string;
  unit: Unit;
  bestBeforeDate: string;
}

const EMPTY_FORM: NewPantryItemForm = {
  ingredientId: NEW_INGREDIENT,
  newIngredientName: '',
  amount: '',
  unit: 'pcs',
  bestBeforeDate: '',
};

export function PantryPage() {
  const ingredients = useApi<{ ingredients: Ingredient[] }>('/ingredients');
  const pantryItems = useApi<{ pantryItems: PantryItem[] }>('/pantry-items');

  const [form, setForm] = useState<NewPantryItemForm>(EMPTY_FORM);
  const [formError, setFormError] = useState<string | null>(null);

  const createPantryItem = useMutation(
    async (payload: { ingredientId: number; amount: string; unit: Unit; bestBeforeDate: string | null }) =>
      apiRequest<PantryItem>('/pantry-items', { method: 'POST', body: payload }),
  );
  const deletePantryItem = useMutation(async (id: number) =>
    apiRequest<void>(`/pantry-items/${id}`, { method: 'DELETE' }),
  );

  const sortedIngredients = useMemo(
    () => [...(ingredients.data?.ingredients ?? [])].sort((a, b) => a.name.localeCompare(b.name)),
    [ingredients.data],
  );

  async function handleSubmit(event: FormEvent) {
    event.preventDefault();
    setFormError(null);

    try {
      let ingredientId = form.ingredientId ? Number(form.ingredientId) : null;

      if (!ingredientId) {
        if (!form.newIngredientName.trim()) {
          setFormError('Pick an ingredient or type a new one.');
          return;
        }
        const created = await apiRequest<Ingredient>('/ingredients', {
          method: 'POST',
          body: { name: form.newIngredientName.trim() },
        });
        ingredientId = created.id;
        ingredients.refetch();
      }

      await createPantryItem.mutate({
        ingredientId,
        amount: form.amount,
        unit: form.unit,
        bestBeforeDate: form.bestBeforeDate || null,
      });

      setForm(EMPTY_FORM);
      pantryItems.refetch();
    } catch (error) {
      setFormError(error instanceof Error ? error.message : 'Could not add that item.');
    }
  }

  async function handleDelete(id: number) {
    await deletePantryItem.mutate(id);
    pantryItems.refetch();
  }

  const columns: DataTableColumn<PantryItem>[] = [
    {
      key: 'ingredient',
      header: 'Ingredient',
      render: (item) => (
        <>
          {item.ingredient.name}
          {item.ingredient.category && (
            <Typography component="span" variant="body2" sx={{ color: 'text.secondary' }}>
              {' '}
              · {item.ingredient.category}
            </Typography>
          )}
        </>
      ),
    },
    {
      key: 'quantity',
      header: 'Quantity',
      align: 'end',
      render: (item) => `${Number(item.quantity.amount)} ${UNIT_LABELS[item.quantity.unit]}`,
    },
    {
      key: 'bestBeforeDate',
      header: 'Best before',
      render: (item) => item.bestBeforeDate ?? '—',
    },
    {
      key: 'expiry',
      header: 'Status',
      render: (item) => <ExpiryBadge state={item.expiryState} />,
    },
    {
      key: 'actions',
      header: '',
      align: 'end',
      render: (item) => (
        <Button color="error" onClick={() => handleDelete(item.id)}>
          Remove
        </Button>
      ),
    },
  ];

  return (
    <Stack component="section" spacing={2}>
      <Typography variant="h2">Pantry</Typography>

      {pantryItems.error && <Alert severity="error">Could not load pantry items: {pantryItems.error.message}</Alert>}
      {pantryItems.loading && !pantryItems.data ? (
        <Typography sx={{ color: 'text.secondary' }}>Loading…</Typography>
      ) : (
        <DataTable
          columns={columns}
          rows={pantryItems.data?.pantryItems ?? []}
          rowKey={(item) => item.id}
          rowState={(item) => item.expiryState}
          emptyMessage="Your pantry is empty. Add something below."
        />
      )}

      <Divider />

      <Box component="form" onSubmit={handleSubmit}>
        <Typography variant="h3" sx={{ mb: 1.5 }}>
          Add to pantry
        </Typography>
        <Stack direction="row" useFlexGap spacing={1.5} sx={{ flexWrap: 'wrap', alignItems: 'flex-start' }}>
          <TextField
            select
            label="Ingredient"
            value={form.ingredientId}
            onChange={(e) => setForm((f) => ({ ...f, ingredientId: e.target.value, newIngredientName: '' }))}
            sx={{ minWidth: 180 }}
            slotProps={{ select: { displayEmpty: true }, inputLabel: { shrink: true } }}
          >
            <MenuItem value={NEW_INGREDIENT} sx={{ color: 'text.secondary' }}>
              New ingredient…
            </MenuItem>
            {sortedIngredients.map((ingredient) => (
              <MenuItem key={ingredient.id} value={String(ingredient.id)}>
                {ingredient.name}
              </MenuItem>
            ))}
          </TextField>

          {!form.ingredientId && (
            <TextField
              label="New ingredient name"
              value={form.newIngredientName}
              onChange={(e) => setForm((f) => ({ ...f, newIngredientName: e.target.value }))}
              placeholder="e.g. Flour"
            />
          )}

          <TextField
            label="Amount"
            required
            value={form.amount}
            onChange={(e) => setForm((f) => ({ ...f, amount: e.target.value }))}
            placeholder="e.g. 500"
            sx={{ width: 110 }}
            slotProps={{ htmlInput: { inputMode: 'decimal' } }}
          />

          <TextField
            select
            label="Unit"
            value={form.unit}
            onChange={(e) => setForm((f) => ({ ...f, unit: e.target.value as Unit }))}
            sx={{ width: 90 }}
          >
            {UNITS.map((unit) => (
              <MenuItem key={unit} value={unit}>
                {UNIT_LABELS[unit]}
              </MenuItem>
            ))}
          </TextField>

          <TextField
            label="Best before"
            type="date"
            value={form.bestBeforeDate}
            onChange={(e) => setForm((f) => ({ ...f, bestBeforeDate: e.target.value }))}
            slotProps={{ inputLabel: { shrink: true } }}
          />
        </Stack>

        {formError && (
          <Alert severity="error" sx={{ mt: 1.5 }}>
            {formError}
          </Alert>
        )}

        <Button type="submit" variant="contained" sx={{ mt: 1.5 }} disabled={createPantryItem.loading}>
          {createPantryItem.loading ? 'Adding…' : 'Add to pantry'}
        </Button>
      </Box>
    </Stack>
  );
}
