import { api } from '../client';

export async function fetchAdminVueGlobale() {
  const response = await api.get('/api/admin/vue-globale');
  return response.data;
}
