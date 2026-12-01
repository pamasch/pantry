import { act, renderHook, waitFor } from '@testing-library/react';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { useApi, useMutation } from './useApi';

function jsonResponse(body: unknown, status = 200): Response {
  return new Response(JSON.stringify(body), { status, headers: { 'Content-Type': 'application/json' } });
}

describe('useApi', () => {
  beforeEach(() => {
    vi.stubGlobal('fetch', vi.fn());
  });

  afterEach(() => {
    vi.unstubAllGlobals();
  });

  it('starts loading, then resolves with the decoded data', async () => {
    vi.mocked(fetch).mockResolvedValue(jsonResponse({ ingredients: [{ id: 1, name: 'Flour', category: null }] }));

    const { result } = renderHook(() => useApi<{ ingredients: { id: number; name: string }[] }>('/ingredients'));

    expect(result.current.loading).toBe(true);

    await waitFor(() => expect(result.current.loading).toBe(false));

    expect(result.current.data?.ingredients).toHaveLength(1);
    expect(result.current.error).toBeNull();
  });

  it('exposes an ApiError with the backend message on a non-2xx response', async () => {
    vi.mocked(fetch).mockResolvedValue(jsonResponse({ error: { message: 'Ingredient 1 not found.' } }, 404));

    const { result } = renderHook(() => useApi<unknown>('/ingredients/1'));

    await waitFor(() => expect(result.current.loading).toBe(false));

    expect(result.current.data).toBeNull();
    expect(result.current.error?.message).toBe('Ingredient 1 not found.');
  });

  it('does nothing when path is null', () => {
    const { result } = renderHook(() => useApi<unknown>(null));

    expect(result.current.loading).toBe(false);
    expect(fetch).not.toHaveBeenCalled();
  });

  it('refetch() issues a new request', async () => {
    vi.mocked(fetch).mockResolvedValue(jsonResponse({ ok: true }));

    const { result } = renderHook(() => useApi<{ ok: boolean }>('/ingredients'));
    await waitFor(() => expect(result.current.loading).toBe(false));

    act(() => result.current.refetch());
    await waitFor(() => expect(fetch).toHaveBeenCalledTimes(2));
  });
});

describe('useMutation', () => {
  it('tracks loading around the call and returns its result', async () => {
    const perform = vi.fn().mockResolvedValue({ id: 1 });
    const { result } = renderHook(() => useMutation(perform));

    let returned: unknown;
    await act(async () => {
      returned = await result.current.mutate({ name: 'Flour' });
    });

    expect(perform).toHaveBeenCalledWith({ name: 'Flour' });
    expect(returned).toEqual({ id: 1 });
    expect(result.current.loading).toBe(false);
    expect(result.current.error).toBeNull();
  });

  it('captures and rethrows an error from the underlying call', async () => {
    const perform = vi.fn().mockRejectedValue(new Error('boom'));
    const { result } = renderHook(() => useMutation(perform));

    await act(async () => {
      await expect(result.current.mutate({})).rejects.toThrow('boom');
    });

    expect(result.current.error?.message).toBe('boom');
    expect(result.current.loading).toBe(false);
  });
});
