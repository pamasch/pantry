import { useCallback, useEffect, useRef, useState } from 'react';
import { ApiError, apiRequest } from './client';

export interface UseApiState<T> {
  data: T | null;
  loading: boolean;
  error: ApiError | Error | null;
}

export interface UseApiResult<T> extends UseApiState<T> {
  /** Re-run the GET request, e.g. after a mutation elsewhere changed the data. */
  refetch: () => void;
}

/**
 * Typed GET hook: fetches `path` on mount and whenever `path` changes,
 * exposing the same {data, loading, error} shape every page uses. T is the
 * decoded response type (see api/types.ts), inferred at the call site:
 *
 *   const { data, loading, error, refetch } = useApi<{ ingredients: Ingredient[] }>('/ingredients');
 */
export function useApi<T>(path: string | null): UseApiResult<T> {
  const [state, setState] = useState<UseApiState<T>>({ data: null, loading: path !== null, error: null });
  const [version, setVersion] = useState(0);
  const requestIdRef = useRef(0);

  const refetch = useCallback(() => setVersion((v) => v + 1), []);

  useEffect(() => {
    if (path === null) {
      setState({ data: null, loading: false, error: null });
      return;
    }

    const requestId = ++requestIdRef.current;
    // Flipping to the loading state is what kicks off this effect's fetch
    // (an external system) - there's no render-time value to derive it
    // from instead, so the project disables react/set-state-in-effect for
    // this pattern (see .oxlintrc.json) rather than scatter inline
    // suppressions across every data-fetching hook.
    setState((previous) => ({ ...previous, loading: true, error: null }));

    apiRequest<T>(path)
      .then((data) => {
        if (requestIdRef.current === requestId) {
          setState({ data, loading: false, error: null });
        }
      })
      .catch((error: unknown) => {
        if (requestIdRef.current === requestId) {
          setState({
            data: null,
            loading: false,
            error: error instanceof ApiError || error instanceof Error ? error : new Error('Unknown error'),
          });
        }
      });
  }, [path, version]);

  return { ...state, refetch };
}

export interface UseMutationResult<TArgs, TResult> {
  mutate: (args: TArgs) => Promise<TResult>;
  loading: boolean;
  error: ApiError | Error | null;
}

/**
 * Typed POST/DELETE hook for a single mutation. `perform` describes how to
 * turn the call's arguments into a request; the hook just tracks
 * loading/error state around it and re-throws so callers can still
 * `await mutate(...)` and handle the result locally (e.g. to show a new
 * shopping list inline).
 */
export function useMutation<TArgs, TResult>(
  perform: (args: TArgs) => Promise<TResult>,
): UseMutationResult<TArgs, TResult> {
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<ApiError | Error | null>(null);

  const mutate = useCallback(
    async (args: TArgs): Promise<TResult> => {
      setLoading(true);
      setError(null);
      try {
        const result = await perform(args);
        setLoading(false);
        return result;
      } catch (caught) {
        const normalized = caught instanceof ApiError || caught instanceof Error ? caught : new Error('Unknown error');
        setError(normalized);
        setLoading(false);
        throw normalized;
      }
    },
    [perform],
  );

  return { mutate, loading, error };
}
