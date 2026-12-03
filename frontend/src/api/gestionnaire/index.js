import { api } from '../client';

// Appels API réservés au rôle Gestionnaire des congés (/api/gestionnaire/*)
export async function checkGestionnaireAccess() {
  const response = await api.get('/api/gestionnaire/test');
  return response.data;
}
