import { api } from '../client';

// Appels API réservés au rôle Auditeur (/api/auditeur/*)
export async function checkAuditeurAccess() {
  const response = await api.get('/api/auditeur/test');
  return response.data;
}
