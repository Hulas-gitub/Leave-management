import { api } from '../client';

export async function fetchAdminJournalAudit(params = {}) {
  const response = await api.get('/api/admin/journal-audit', { params });
  return response.data;
}

export async function verifyAdminJournalIntegrity() {
  const response = await api.get('/api/admin/journal-audit/integrite');
  return response.data;
}
