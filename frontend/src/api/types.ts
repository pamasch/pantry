/**
 * Mirrors the shapes produced by the backend's App\Presentation\ApiPresenter.
 * Kept as plain types (not generated) since the API surface is small and
 * stable; a larger project would generate these from an OpenAPI schema.
 */

export type Unit = 'g' | 'kg' | 'ml' | 'l' | 'pcs';

export const UNIT_LABELS: Record<Unit, string> = {
  g: 'g',
  kg: 'kg',
  ml: 'ml',
  l: 'l',
  pcs: 'pcs',
};

export type Diet = 'omnivore' | 'vegetarian' | 'vegan';

export const DIET_LABELS: Record<Diet, string> = {
  omnivore: 'Any diet',
  vegetarian: 'Vegetarian',
  vegan: 'Vegan',
};

export type ExpiryState = 'unknown' | 'fresh' | 'expiring_soon' | 'expired';

export interface Quantity {
  amount: string;
  unit: Unit;
}

export interface Ingredient {
  id: number;
  name: string;
  category: string | null;
}

export interface PantryItem {
  id: number;
  ingredient: Ingredient;
  quantity: Quantity;
  bestBeforeDate: string | null;
  purchasedAt: string;
  expiryState: ExpiryState;
}

export interface RecipeIngredientLine {
  ingredient: Ingredient;
  quantity: Quantity;
}

export interface Recipe {
  id: number;
  title: string;
  servings: number;
  cookingMinutes: number | null;
  diet: Diet;
  instructions: string | null;
  ingredients: RecipeIngredientLine[];
}

export interface RecipeIngredientCoverage {
  ingredient: Ingredient;
  required: Quantity;
  available: Quantity;
  coverageRatio: number;
  isSatisfied: boolean;
}

export interface RecipeRanking {
  recipe: Recipe;
  score: number;
  overallCoverage: number;
  isFullyAvailable: boolean;
  soonestExpiry: string | null;
  ingredients: RecipeIngredientCoverage[];
}

export interface ShoppingListItem {
  id: number;
  ingredient: Ingredient;
  quantity: Quantity;
  checked: boolean;
}

export interface ShoppingList {
  id: number;
  name: string;
  createdAt: string;
  items: ShoppingListItem[];
}

export interface ApiViolation {
  field: string;
  message: string;
}

export interface ApiErrorBody {
  error: {
    message: string;
    violations?: ApiViolation[];
  };
}
