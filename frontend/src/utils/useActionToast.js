import { useSWRConfig } from 'swr';
import { useToast } from '@/Component/ToastProvider';

export function useActionToast() {
  const showToast = useToast();
  const { mutate } = useSWRConfig();

  return async function runAction({ action, success, keys = [] }) {
    try {
      const result = await action();
      showToast(success, 'success');
      for (const key of keys) void mutate(key);
      return { ok: true, result };
    } catch (error) {
      const message = error.response?.data?.message || error.message || 'Une erreur est survenue. Réessayez.';
      showToast(message, 'error');
      return { ok: false, error };
    }
  };
}
