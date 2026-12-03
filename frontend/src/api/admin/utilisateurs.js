import { api } from '../client';

export async function fetchAdminUtilisateurs(params = {}) {
  const response = await api.get('/api/admin/utilisateurs', { params });
  return response.data;
}

export async function createAdminUtilisateur(payload) {
  const response = await api.post('/api/admin/utilisateurs', payload);
  return response.data;
}

export async function updateAdminUtilisateur(id, payload) {
  const response = await api.put(`/api/admin/utilisateurs/${id}`, payload);
  return response.data;
}

export async function toggleAdminUtilisateurStatus(id) {
  const response = await api.patch(`/api/admin/utilisateurs/${id}/statut`);
  return response.data;
}

export async function deleteAdminUtilisateur(id) {
  const response = await api.delete(`/api/admin/utilisateurs/${id}`);
  return response.data;
}
