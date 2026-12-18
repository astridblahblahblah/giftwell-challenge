import { useCallback, useEffect, useState } from 'react';
import { ApiError, isAbortError } from '../api/client';

export type RequestState<T> =
  | { status: 'idle'; data: null; error: null }
  | { status: 'loading'; data: T | null; error: null }
  | { status: 'success'; data: T; error: null }
  | { status: 'error'; data: null; error: string };

type Settled<T> = { requestId: string } & ({ ok: true; data: T } | { ok: false; error: string });

/**
 * Runs `fetcher` whenever `key` changes, aborting any request still in flight.
 * Pass a null key to skip the request.
 */
export function useRequest<T>(
  key: string | null,
  fetcher: (signal: AbortSignal) => Promise<T>,
): RequestState<T> & { retry: () => void } {
  const [attempt, setAttempt] = useState(0);
  const [settled, setSettled] = useState<Settled<T> | null>(null);
  const requestId = key === null ? null : `${key}#${attempt}`;

  useEffect(() => {
    if (requestId === null) return;

    const controller = new AbortController();

    fetcher(controller.signal)
      .then((data) => setSettled({ requestId, ok: true, data }))
      .catch((error: unknown) => {
        if (isAbortError(error)) return;
        setSettled({
          requestId,
          ok: false,
          error: error instanceof ApiError ? error.message : 'Something went wrong.',
        });
      });

    return () => controller.abort();
    // The fetcher is expected to change only when the key does.
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [requestId]);

  const retry = useCallback(() => setAttempt((count) => count + 1), []);

  if (requestId === null) {
    return { status: 'idle', data: null, error: null, retry };
  }

  if (settled?.requestId !== requestId) {
    const previous = settled?.ok ? settled.data : null;
    return { status: 'loading', data: previous, error: null, retry };
  }

  return settled.ok
    ? { status: 'success', data: settled.data, error: null, retry }
    : { status: 'error', data: null, error: settled.error, retry };
}
