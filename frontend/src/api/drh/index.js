import { api } from '../client';

// Appels API réservés au rôle DRH (/api/drh/*)
export async function checkDrhAccess() {
  const response = await api.get('/api/drh/test');
  return response.data;
}
