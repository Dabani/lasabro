import { useEffect, useRef, useState } from 'react';
import { Alert, Badge, Button, Code, Drawer, Group, Loader, Stack, Text } from '@mantine/core';
import { useTranslation } from 'react-i18next';
import { useOperation } from '../lib/useOperation';

const COLOR = { queued: 'gray', running: 'blue', succeeded: 'green', failed: 'red' } as const;

/** Shows the log of a package operation while it runs. Nothing has started if the queue has no worker: the drawer says so after a few seconds. */
export function OperationDrawer({ id, onClose, onFinished }: { id: string; onClose: () => void; onFinished: () => void }) {
  const { t } = useTranslation();
  const { op, lines, error } = useOperation(id, onFinished);
  const box = useRef<HTMLPreElement | null>(null);
  const [waited, setWaited] = useState(false);

  useEffect(() => { const timer = setTimeout(() => setWaited(true), 8000); return () => clearTimeout(timer); }, [id]);
  useEffect(() => { if (box.current) box.current.scrollTop = box.current.scrollHeight; }, [lines.length]);

  const status = op?.status ?? 'queued';
  const stuck = waited && status === 'queued';

  return (
    <Drawer opened onClose={onClose} position="right" size="lg" title={t('plugins.operation.title')}>
      <Stack gap="sm">
        <Group gap="xs">
          <Badge color={COLOR[status]}>{t(`plugins.operation.status.${status}`)}</Badge>
          {op && <Text size="sm" c="dimmed">{t(`plugins.operation.kind.${op.kind}`)}: <Code>{op.subject}</Code></Text>}
          {!op?.finished && !error && <Loader size="xs" />}
        </Group>
        {stuck && <Alert color="orange">{t('plugins.operation.no_worker')} <Code>php artisan queue:work</Code></Alert>}
        {error && <Alert color="red">{error}</Alert>}
        <Code block ref={box} style={{ maxHeight: 420, overflow: 'auto', whiteSpace: 'pre-wrap' }} aria-label={t('plugins.operation.log')}>{lines.join('\n') || ' '}</Code>
        <Group justify="flex-end"><Button variant="default" onClick={onClose}>{t('plugins.operation.close')}</Button></Group>
      </Stack>
    </Drawer>
  );
}
