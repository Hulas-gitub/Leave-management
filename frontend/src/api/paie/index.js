import { api } from '../client';

// Appels API réservés au rôle Paie (/api/paie/*)
export async function checkPaieAccess() {
  const response = await api.get('/api/paie/test');
  return response.data;
}
