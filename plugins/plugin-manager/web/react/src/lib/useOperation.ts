import { useEffect, useRef, useState } from 'react';
import { api } from '@lasabro/ui/api/client';

export interface Operation {
  id: string;
  kind: 'install' | 'remove' | 'audit';
  subject: string;
  status: 'queued' | 'running' | 'succeeded' | 'failed';
  finished: boolean;
  line_count: number;
  lines: string[];
}

export interface FollowedOperation { op: Operation | null; lines: string[]; error: string | null }

/**
 * Follows a package operation: asks the server for the lines it has not shown yet once a second until the operation has finished.
 * `onFinished` is called once, when the last lines have arrived. A few failed requests in a row stop the polling and report an error.
 */
export function useOperation(id: string, onFinished?: () => void, intervalMs = 1000): FollowedOperation {
  const [state, setState] = useState<FollowedOperation>({ op: null, lines: [], error: null });
  const finished = useRef(onFinished);
  finished.current = onFinished;

  useEffect(() => {
    let stopped = false;
    let timer: ReturnType<typeof setTimeout> | undefined;
    let after = 0;
    let failures = 0;
    setState({ op: null, lines: [], error: null });

    const tick = async () => {
      try {
        const res = await api.get<{ data: Operation }>(`/plugins/operations/${id}`, { params: { after } });
        if (stopped) return;
        failures = 0;
        const op = res.data.data;
        after = op.line_count;
        setState((s) => ({ op, lines: [...s.lines, ...op.lines], error: null }));
        if (op.finished) { finished.current?.(); return; }
      } catch (e) {
        if (stopped) return;
        failures += 1;
        if (failures >= 5) { setState((s) => ({ ...s, error: e instanceof Error ? e.message : 'error' })); return; }
      }
      timer = setTimeout(() => { void tick(); }, intervalMs);
    };
    void tick();

    return () => { stopped = true; if (timer) clearTimeout(timer); };
  }, [id, intervalMs]);

  return state;
}
