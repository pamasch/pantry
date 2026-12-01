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

export type AgentRunStatus = 'awaiting_approval' | 'completed' | 'rejected' | 'failed';

interface AgentStepBase {
  position: number;
  inputTokens: number;
  outputTokens: number;
  latencyMs: number;
}

/** A call to the model: what it said and which tools it asked for. */
export interface AgentModelStep extends AgentStepBase {
  kind: 'model';
  tool: null;
  input: Record<string, never>;
  output: { stopReason: string; text: string | null; toolCalls: string[] };
}

/** A tool the model called, with its input and result (or `{ error }`). */
export interface AgentToolStep extends AgentStepBase {
  kind: 'tool';
  tool: string;
  input: Record<string, unknown>;
  output: Record<string, unknown>;
}

/** Discriminated on `kind`: a tool step always has a tool name. */
export type AgentStep = AgentModelStep | AgentToolStep;

export interface AgentRun {
  id: number;
  prompt: string;
  status: AgentRunStatus;
  summary: string | null;
  proposal: { recipeIds: number[]; note: string } | null;
  shoppingList: ShoppingList | null;
  usage: { inputTokens: number; outputTokens: number };
  createdAt: string;
  steps: AgentStep[];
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
