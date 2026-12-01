import { useCallback, useEffect, useState } from 'react';

export type View = 'pantry' | 'recipes';

export const VIEW_PATHS: Record<View, string> = {
  pantry: '/pantry',
  recipes: '/recipes',
};

const VIEW_TITLES: Record<View, string> = {
  pantry: 'Pantry',
  recipes: 'Recipes · Pantry',
};

/** Unknown paths (including "/") fall back to the pantry view. */
export function viewFromPath(path: string): View {
  return path === VIEW_PATHS.recipes || path.startsWith(`${VIEW_PATHS.recipes}/`) ? 'recipes' : 'pantry';
}

/**
 * The current top-level view, kept in the URL via the History API: each
 * view has a real, shareable path and the back/forward buttons work.
 *
 * Deliberately not a router library: two fixed paths don't need one (see
 * "Keep it lean" in AGENTS.md). Once routes take parameters (e.g.
 * /recipes/:id), switch to React Router or TanStack Router.
 */
export function useView(): [View, (next: View) => void] {
  const [view, setView] = useState<View>(() => viewFromPath(window.location.pathname));

  useEffect(() => {
    // Canonicalize "/" and unknown paths without adding a history entry.
    if (window.location.pathname !== VIEW_PATHS[view]) {
      window.history.replaceState(null, '', VIEW_PATHS[view]);
    }
    document.title = VIEW_TITLES[view];
  }, [view]);

  useEffect(() => {
    const onPopState = () => setView(viewFromPath(window.location.pathname));
    window.addEventListener('popstate', onPopState);
    return () => window.removeEventListener('popstate', onPopState);
  }, []);

  const navigate = useCallback((next: View) => {
    if (window.location.pathname !== VIEW_PATHS[next]) {
      window.history.pushState(null, '', VIEW_PATHS[next]);
    }
    setView(next);
  }, []);

  return [view, navigate];
}
