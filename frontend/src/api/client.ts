import type { ApiErrorBody } from './types';

const BASE_URL = import.meta.env.VITE_API_BASE_URL ?? '/api';

export class ApiError extends Error {
  readonly status: number;
  readonly violations: ApiErrorBody['error']['violations'];

  constructor(message: string, status: number, violations: ApiErrorBody['error']['violations'] = []) {
    super(message);
    this.name = 'ApiError';
    this.status = status;
    this.violations = violations;
  }
}

async function parseErrorBody(response: Response): Promise<ApiErrorBody['error']> {
  try {
    const body = (await response.json()) as ApiErrorBody;
    return body.error;
  } catch {
    return { message: response.statusText || `Request failed with ${response.status}` };
  }
}

/**
 * Thin fetch wrapper: resolves relative to the API base URL, sends/expects
 * JSON, and turns a non-2xx response into an ApiError carrying the
 * backend's structured violations (see ApiExceptionListener) instead of a
 * bare HTTP status.
 */
export async function apiRequest<T>(
  path: string,
  init: Omit<RequestInit, 'body'> & { body?: unknown } = {},
): Promise<T> {
  const { body, headers, ...rest } = init;

  const response = await fetch(`${BASE_URL}${path}`, {
    ...rest,
    headers: {
      ...(body !== undefined ? { 'Content-Type': 'application/json' } : {}),
      Accept: 'application/json',
      ...headers,
    },
    body: body !== undefined ? JSON.stringify(body) : undefined,
  });

  if (!response.ok) {
    const error = await parseErrorBody(response);
    throw new ApiError(error.message, response.status, error.violations ?? []);
  }

  if (response.status === 204) {
    return undefined as T;
  }

  return (await response.json()) as T;
}
