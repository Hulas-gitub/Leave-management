import { api } from '../client';

export async function fetchAdminSessions(params = {}) {
  const response = await api.get('/api/admin/sessions', { params });
  return response.data;
}

export async function revokeAdminSession(sessionId) {
  const response = await api.post(`/api/admin/sessions/${sessionId}/revoke`);
  return response.data;
}

export async function revokeAllUserSessions(userId) {
  const response = await api.post(`/api/admin/sessions/utilisateur/${userId}/revoke-all`);
  return response.data;
}
