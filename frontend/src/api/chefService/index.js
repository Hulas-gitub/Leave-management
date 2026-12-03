import { api } from '../client';

// Appels API réservés au rôle Chef de service (/api/chef-service/*)
export async function checkChefServiceAccess() {
  const response = await api.get('/api/chef-service/test');
  return response.data;
}
