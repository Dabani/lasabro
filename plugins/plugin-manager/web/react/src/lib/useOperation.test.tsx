// @vitest-environment jsdom
import { act, renderHook } from '@testing-library/react';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

const get = vi.fn();
vi.mock('@lasabro/ui/api/client', () => ({ api: { get: (...a: unknown[]) => get(...a) } }));
import { useOperation, type Operation } from './useOperation';

const op = (status: Operation['status'], line_count: number, lines: string[]): { data: { data: Operation } } => ({
  data: { data: { id: 'op1', kind: 'install', subject: 'lasabro/hr', status, finished: status === 'succeeded' || status === 'failed', line_count, lines } },
});
const tick = async (ms: number) => { await act(async () => { await vi.advanceTimersByTimeAsync(ms); }); };

describe('useOperation', () => {
  beforeEach(() => { vi.useFakeTimers(); get.mockReset(); });
  afterEach(() => { vi.useRealTimers(); });

  it('asks only for the lines it has not shown, collects them and stops when the operation has finished', async () => {
    get.mockResolvedValueOnce(op('running', 1, ['▶ composer require lasabro/hr']))
      .mockResolvedValueOnce(op('running', 1, []))
      .mockResolvedValueOnce(op('succeeded', 3, ['✔ composer require lasabro/hr', 'Finished: ok']));
    const finished = vi.fn();
    const { result } = renderHook(() => useOperation('op1', finished, 1000));
    await tick(0);
    expect(result.current.lines).toEqual(['▶ composer require lasabro/hr']);
    expect(get).toHaveBeenLastCalledWith('/plugins/operations/op1', { params: { after: 0 } });
    await tick(1000);
    expect(get).toHaveBeenLastCalledWith('/plugins/operations/op1', { params: { after: 1 } });
    await tick(1000);
    expect(result.current.lines).toEqual(['▶ composer require lasabro/hr', '✔ composer require lasabro/hr', 'Finished: ok']);
    expect(result.current.op?.status).toBe('succeeded');
    expect(finished).toHaveBeenCalledTimes(1);
    await tick(5000);
    expect(get).toHaveBeenCalledTimes(3);   // polling stopped
    expect(finished).toHaveBeenCalledTimes(1);
  });

  it('keeps trying through a failed request and reports an error after five in a row', async () => {
    get.mockRejectedValueOnce(new Error('network')).mockResolvedValueOnce(op('running', 0, []));
    const first = renderHook(() => useOperation('op1', undefined, 1000));
    await tick(0);
    expect(first.result.current.error).toBeNull();
    await tick(1000);
    expect(first.result.current.op?.status).toBe('running');
    first.unmount();

    get.mockReset();
    get.mockRejectedValue(new Error('server down'));
    const second = renderHook(() => useOperation('op2', undefined, 1000));
    await tick(6000);
    expect(second.result.current.error).toBe('server down');
    expect(get).toHaveBeenCalledTimes(5);
  });

  it('starts again from nothing when it is given another operation', async () => {
    get.mockResolvedValue(op('running', 1, ['one']));
    const { result, rerender } = renderHook(({ id }) => useOperation(id, undefined, 1000), { initialProps: { id: 'a' } });
    await tick(0);
    expect(result.current.lines).toEqual(['one']);
    get.mockResolvedValue(op('running', 1, ['two']));
    rerender({ id: 'b' });
    await tick(0);
    expect(result.current.lines).toEqual(['two']);
    expect(get).toHaveBeenLastCalledWith('/plugins/operations/b', { params: { after: 0 } });
  });
});
