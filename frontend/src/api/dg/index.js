import { api } from '../client';

// Appels API réservés au rôle Direction Générale (/api/dg/*)
export async function checkDgAccess() {
  const response = await api.get('/api/dg/test');
  return response.data;
}
