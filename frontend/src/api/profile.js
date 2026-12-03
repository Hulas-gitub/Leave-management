import { api } from './client';

export function getProfile() {
  return api.get('/api/auth/user');
}

export function updateProfile(profile) {
  return api.patch('/api/profile', profile);
}

export function updatePassword(passwords) {
  return api.post('/api/auth/change-password', passwords);
}
