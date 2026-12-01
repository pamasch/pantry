import { act, renderHook } from '@testing-library/react';
import { beforeEach, describe, expect, it } from 'vitest';
import { useView, viewFromPath } from './useView';

describe('viewFromPath', () => {
  it.each([
    ['/recipes', 'recipes'],
    ['/recipes/5', 'recipes'],
    ['/agent', 'agent'],
    ['/pantry', 'pantry'],
    ['/', 'pantry'],
    ['/recipesbook', 'pantry'],
  ] as const)('maps %s to %s', (path, view) => {
    expect(viewFromPath(path)).toBe(view);
  });
});

describe('useView', () => {
  beforeEach(() => {
    window.history.replaceState(null, '', '/');
  });

  it('starts on the pantry view and canonicalizes "/" to /pantry', () => {
    const { result } = renderHook(() => useView());

    expect(result.current[0]).toBe('pantry');
    expect(window.location.pathname).toBe('/pantry');
  });

  it('reads the view from the URL on load', () => {
    window.history.replaceState(null, '', '/recipes');

    const { result } = renderHook(() => useView());

    expect(result.current[0]).toBe('recipes');
    expect(document.title).toBe('Recipes · Pantry');
  });

  it('navigating pushes a history entry, and the back button restores the view', () => {
    const { result } = renderHook(() => useView());
    const lengthBefore = window.history.length;

    act(() => result.current[1]('recipes'));
    expect(result.current[0]).toBe('recipes');
    expect(window.location.pathname).toBe('/recipes');
    expect(window.history.length).toBe(lengthBefore + 1);

    act(() => {
      window.history.replaceState(null, '', '/pantry');
      window.dispatchEvent(new PopStateEvent('popstate'));
    });
    expect(result.current[0]).toBe('pantry');
  });
});
