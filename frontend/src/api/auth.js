import { api, AUTH_TOKEN_KEY, AUTH_USER_KEY }
  from './client';
import { roleToUrl } from '@/utils/navigationData';

export const SGS_EMAIL_REGEX = /^[^@\s]+@sgs-gabon\.com$/i;

export const backendRoleToFrontend = {
  administrateur: 'Administrateur',
  drh: 'DRH',
  chef_service: 'Chef de service',
  gestionnaire: 'Gestionnaire des congés',
  paie: 'Paie',
  auditeur: 'Auditeur',
  direction: 'DG',
};

export function mapBackendRole(code) {
  if (!code) return 'Administrateur';
  return backendRoleToFrontend[code] || 'Administrateur';
}

export function getRoleLandingPath(frontendRole) {
  const segment = roleToUrl[frontendRole] ?? 'Admin';
  return frontendRole === 'Administrateur'
    ? '/Navigation/Admin/Vueglobal'
    : `/Navigation/${segment}/VueGlobale`;
}

export function isSgsEmail(email) {
  return SGS_EMAIL_REGEX.test(String(email || '').trim());
}

export function saveAuthSession(data) {
  if (data?.token) {
    localStorage.setItem(AUTH_TOKEN_KEY, data.token);
  }
  if (data?.user) {
    localStorage.setItem(AUTH_USER_KEY, JSON.stringify(data.user));
  }
}

export function clearAuthSession() {
  localStorage.removeItem(AUTH_TOKEN_KEY);
  localStorage.removeItem(AUTH_USER_KEY);
}

export function getStoredToken() {
  return localStorage.getItem(AUTH_TOKEN_KEY);
}

export function getStoredUser() {
  try {
    const raw = localStorage.getItem(AUTH_USER_KEY);
    return raw ? JSON.parse(raw) : null;
  } catch {
    return null;
  }
}

export function extractApiError(error, fallback = 'Une erreur est survenue.') {
  const data = error?.response?.data;
  if (data?.errors) {
    const firstField = Object.keys(data.errors)[0];
    if (firstField && Array.isArray(data.errors[firstField]) && data.errors[firstField][0]) {
      return data.errors[firstField][0];
    }
  }
  if (data?.message) {
    return data.message;
  }
  if (error?.code === 'ERR_NETWORK') {
    return 'Impossible de joindre le serveur Laravel (vérifiez qu’il tourne sur le port 8001).';
  }
  return fallback;
}

export async function login(credentials) {
  const response = await api.post('/api/auth/login', credentials);
  saveAuthSession(response.data);
  return response.data;
}

export async function fetchCurrentUser() {
  const response = await api.get('/api/auth/user');
  if (response.data?.user) {
    localStorage.setItem(AUTH_USER_KEY, JSON.stringify(response.data.user));
  }
  return response.data;
}

export async function logout() {
  try {
    if (getStoredToken()) {
      await api.post('/api/auth/logout');
    }
  } finally {
    clearAuthSession();
  }
}

export async function logoutAll() {
  try {
    if (getStoredToken()) {
      await api.post('/api/auth/logout-all');
    }
  } finally {
    clearAuthSession();
  }
}

export async function forgotPassword(email) {
  const response = await api.post('/api/auth/forgot-password', { email });
  return response.data;
}

export async function verifyCode({ email, code }) {
  const response = await api.post('/api/auth/verify-code', { email, code });
  return response.data;
}

export async function resetPassword({ email, reset_token, password, password_confirmation }) {
  const response = await api.post('/api/auth/reset-password', {
    email,
    reset_token,
    password,
    password_confirmation,
  });
  saveAuthSession(response.data);
  return response.data;
}

export async function changePassword({ current_password, password, password_confirmation }) {
  const response = await api.post('/api/auth/change-password', {
    current_password,
    password,
    password_confirmation,
  });
  return response.data;
}

export async function updateAdminProfile(payload) {
  const response = await api.put('/api/admin/profile', payload);
  if (response.data?.user) {
    localStorage.setItem(AUTH_USER_KEY, JSON.stringify(response.data.user));
  }
  return response.data;
}

export async function fetchOrganisationOptions() {
  const response = await api.get('/api/admin/organisation-options');
  return response.data;
}
