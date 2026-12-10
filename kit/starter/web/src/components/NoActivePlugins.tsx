import { Alert, Center, Code, Stack, Text } from '@mantine/core';
import { IconPlugConnected } from '@tabler/icons-react';
import { useTranslation } from 'react-i18next';

/** Shown instead of an empty application when the server reports no active plugin (for example right after a fresh install). */
export function NoActivePlugins() {
  const { t } = useTranslation();
  return (
    <Center h="100dvh" p="md">
      <Alert maw={560} icon={<IconPlugConnected size={20} />} title={t('shell.no_plugins.title')} color="orange">
        <Stack gap="xs">
          <Text size="sm">{t('shell.no_plugins.body')}</Text>
          <Code block>php artisan lasabro:plugin:activate --all --adopt</Code>
        </Stack>
      </Alert>
    </Center>
  );
}
