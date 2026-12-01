import { screen } from '@testing-library/react';
import { describe, expect, it, vi } from 'vitest';
import type { RecipeRanking } from '../../api/types';
import { renderWithTheme } from '../../test/render';
import { RecipeCard } from './RecipeCard';

function ranking(overrides: Partial<RecipeRanking> = {}): RecipeRanking {
  return {
    recipe: {
      id: 1,
      title: 'Pancakes',
      servings: 4,
      cookingMinutes: null,
      diet: 'omnivore',
      instructions: null,
      ingredients: [],
    },
    score: 1,
    overallCoverage: 1,
    isFullyAvailable: true,
    soonestExpiry: null,
    ingredients: [
      {
        ingredient: { id: 1, name: 'Flour', category: null },
        required: { amount: '300.000', unit: 'g' },
        available: { amount: '1000.000', unit: 'g' },
        coverageRatio: 3.33,
        isSatisfied: true,
      },
    ],
    ...overrides,
  };
}

describe('RecipeCard', () => {
  it('marks a fully available recipe as "ready"', () => {
    renderWithTheme(<RecipeCard ranking={ranking()} selected={false} onToggleSelected={vi.fn()} />);

    expect(screen.getByRole('article')).toHaveAttribute('data-state', 'ready');
    expect(screen.getByText('100% covered')).toBeInTheDocument();
  });

  it('marks a partially covered recipe as "partial" and flags the missing ingredient', () => {
    const partial = ranking({
      isFullyAvailable: false,
      overallCoverage: 0.5,
      ingredients: [
        {
          ingredient: { id: 1, name: 'Flour', category: null },
          required: { amount: '2000.000', unit: 'g' },
          available: { amount: '1000.000', unit: 'g' },
          coverageRatio: 0.5,
          isSatisfied: false,
        },
      ],
    });

    renderWithTheme(<RecipeCard ranking={partial} selected={false} onToggleSelected={vi.fn()} />);

    expect(screen.getByRole('article')).toHaveAttribute('data-state', 'partial');
    expect(screen.getByText('Flour').closest('li')).toHaveAttribute('data-satisfied', 'false');
  });

  it('calls onToggleSelected when the checkbox is clicked', async () => {
    const onToggleSelected = vi.fn();
    renderWithTheme(<RecipeCard ranking={ranking()} selected={false} onToggleSelected={onToggleSelected} />);

    screen.getByRole('checkbox').click();

    expect(onToggleSelected).toHaveBeenCalledOnce();
  });

  it('shows cooking time and a non-default diet in the meta line', () => {
    const quick = ranking();
    quick.recipe = { ...quick.recipe, cookingMinutes: 25, diet: 'vegetarian' };

    renderWithTheme(<RecipeCard ranking={quick} selected={false} onToggleSelected={vi.fn()} />);

    expect(screen.getByText(/25 min · Vegetarian/)).toBeInTheDocument();
  });
});
