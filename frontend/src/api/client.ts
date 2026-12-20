export type ValidationErrors = Record<string, string[]>;

export class ApiError extends Error {
  readonly status: number;
  readonly errors: ValidationErrors;

  constructor(message: string, status: number, errors: ValidationErrors = {}) {
    super(message);
    this.name = 'ApiError';
    this.status = status;
    this.errors = errors;
  }

  get isValidationError(): boolean {
    return this.status === 422 && Object.keys(this.errors).length > 0;
  }

  /** First validation message for a field, if any. */
  fieldError(field: string): string | undefined {
    return this.errors[field]?.[0];
  }
}

type HttpMethod = 'GET' | 'POST' | 'PATCH' | 'PUT' | 'DELETE';

interface RequestOptions {
  method?: HttpMethod;
  body?: unknown;
  query?: Record<string, string | undefined>;
  signal?: AbortSignal;
}

const BASE_URL: string = import.meta.env.VITE_API_BASE_URL ?? '/api';

const GENERIC_ERROR = 'Something went wrong. Please try again.';

function buildUrl(path: string, query?: RequestOptions['query']): string {
  const url = `${BASE_URL}${path}`;
  const params = new URLSearchParams();

  for (const [key, value] of Object.entries(query ?? {})) {
    if (value !== undefined) {
      params.set(key, value);
    }
  }

  const search = params.toString();
  return search ? `${url}?${search}` : url;
}

async function parseBody(response: Response): Promise<unknown> {
  const text = await response.text();

  if (text === '') {
    return null;
  }

  try {
    return JSON.parse(text) as unknown;
  } catch {
    return null;
  }
}

/**
 * Client errors carry messages meant for the user. So does 502, which the API returns
 * on purpose when the payment provider fails before charging. Other 5xx messages are
 * unexpected errors and aren't shown.
 */
function showsServerMessage(status: number): boolean {
  return status < 500 || status === 502;
}

function errorFrom(status: number, body: unknown): ApiError {
  if (typeof body === 'object' && body !== null) {
    const { message, errors } = body as { message?: unknown; errors?: unknown };

    return new ApiError(
      typeof message === 'string' && message !== '' && showsServerMessage(status)
        ? message
        : GENERIC_ERROR,
      status,
      typeof errors === 'object' && errors !== null ? (errors as ValidationErrors) : {},
    );
  }

  return new ApiError(GENERIC_ERROR, status);
}

export async function apiRequest<T>(path: string, options: RequestOptions = {}): Promise<T> {
  const { method = 'GET', body, query, signal } = options;

  let response: Response;

  try {
    response = await fetch(buildUrl(path, query), {
      method,
      signal,
      headers: {
        Accept: 'application/json',
        ...(body !== undefined ? { 'Content-Type': 'application/json' } : {}),
      },
      body: body !== undefined ? JSON.stringify(body) : undefined,
    });
  } catch (error) {
    if (error instanceof DOMException && error.name === 'AbortError') {
      throw error;
    }

    throw new ApiError('We couldn’t reach the server. Check your connection and try again.', 0);
  }

  const data = await parseBody(response);

  if (!response.ok) {
    throw errorFrom(response.status, data);
  }

  return data as T;
}

export function isAbortError(error: unknown): boolean {
  return error instanceof DOMException && error.name === 'AbortError';
}
