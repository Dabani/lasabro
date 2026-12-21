import { useEffect, useState } from 'react';
import { Button, Group, Modal, Select, Stack, Textarea, TextInput } from '@mantine/core';
import { useMutation } from '@tanstack/react-query';
import { useTranslation } from 'react-i18next';
import { parseError } from '@lasabro/ui/api/client';
import { toastError } from '@lasabro/ui/lib/ui';
import { createProfile, updateProfile } from './api';
import { SYSTEM_PROFILE, type ProfileInfo, type ProfileRow } from './types';

export type ProfileModalMode = 'create' | 'duplicate' | 'edit';

export interface ProfileModalProps {
  opened: boolean;
  mode: ProfileModalMode;
  /** The profile being duplicated or edited (`null` for the system navigation, when duplicating). */
  source: ProfileRow | null;
  profiles: ProfileRow[];
  onClose: () => void;
  onDone: (profile: ProfileInfo) => void;
}

const TITLES: Record<ProfileModalMode, string> = { create: 'navstudio.new_profile', duplicate: 'navstudio.duplicate', edit: 'navstudio.edit_details' };

/** New profile, duplicate, or edit the details of one (name, description, base). */
export function ProfileModal({ opened, mode, source, profiles, onClose, onDone }: ProfileModalProps) {
  const { t } = useTranslation();
  const [name, setName] = useState('');
  const [description, setDescription] = useState('');
  const [base, setBase] = useState<string | null>(null);
  const [errors, setErrors] = useState<Record<string, string>>({});

  useEffect(() => {
    if (!opened) return;
    setErrors({});
    setName(mode === 'edit' ? source?.name ?? '' : mode === 'duplicate' ? `${source?.name ?? t('navstudio.system')} (2)` : '');
    setDescription(mode === 'create' ? '' : source?.description ?? '');
    setBase(mode === 'create' ? null : source?.base_profile_id ?? null);
  }, [opened, mode, source]);

  // A base is another profile that has no base itself; a profile that is somebody's base cannot get one (D-06).
  const isSomeonesBase = mode === 'edit' && source !== null && profiles.some((p) => p.base_profile_id === source.id);
  const bases = profiles.filter((p) => p.base_profile_id === null && p.id !== source?.id || (mode === 'duplicate' && p.id === source?.base_profile_id));

  const save = useMutation({
    mutationFn: async (): Promise<ProfileInfo> => {
      const body = { name: name.trim(), description: description.trim() === '' ? null : description.trim(), base_profile_id: base };
      if (mode === 'edit') return updateProfile(source!.id, { version: source!.version, ...body });
      return createProfile({ ...body, ...(mode === 'duplicate' ? { copy_from: source?.id ?? SYSTEM_PROFILE } : {}) });
    },
    onSuccess: (profile) => { onDone(profile); onClose(); },
    onError: (e) => { const info = parseError(e); setErrors(info.fields); if (Object.keys(info.fields).length === 0) toastError(e); },
  });

  return (
    <Modal opened={opened} onClose={onClose} title={t(TITLES[mode])}>
      <Stack gap="sm">
        <TextInput label={t('common.name')} required maxLength={120} data-autofocus value={name} onChange={(e) => setName(e.currentTarget.value)} error={errors.name} />
        <Textarea label={t('common.description')} maxLength={500} autosize minRows={2} value={description} onChange={(e) => setDescription(e.currentTarget.value)} error={errors.description} />
        <Select label={t('navstudio.base')} clearable disabled={isSomeonesBase} value={base} onChange={setBase} error={errors.base_profile_id}
          placeholder={t('navstudio.system')} data={bases.map((p) => ({ value: p.id, label: p.name }))} />
        <Group justify="flex-end" mt="xs">
          <Button variant="default" onClick={onClose}>{t('common.cancel')}</Button>
          <Button loading={save.isPending} disabled={name.trim() === ''} onClick={() => save.mutate()}>{t('common.save')}</Button>
        </Group>
      </Stack>
    </Modal>
  );
}
