import { api } from '../client';

export async function fetchAdminOrganisation() {
  const response = await api.get('/api/admin/organisation');
  return response.data;
}

export async function createUnite(payload) {
  const response = await api.post('/api/admin/organisation/unites', payload);
  return response.data;
}

export async function updateUnite(code, payload) {
  const response = await api.put(`/api/admin/organisation/unites/${encodeURIComponent(code)}`, payload);
  return response.data;
}

export async function deleteUnite(code) {
  const response = await api.delete(`/api/admin/organisation/unites/${encodeURIComponent(code)}`);
  return response.data;
}

export async function createZone(payload) {
  const response = await api.post('/api/admin/organisation/zones', payload);
  return response.data;
}

export async function updateZone(code, payload) {
  const response = await api.put(`/api/admin/organisation/zones/${encodeURIComponent(code)}`, payload);
  return response.data;
}

export async function createPoste(payload) {
  const response = await api.post('/api/admin/organisation/postes', payload);
  return response.data;
}

export async function updatePoste(id, payload) {
  const response = await api.put(`/api/admin/organisation/postes/${id}`, payload);
  return response.data;
}
