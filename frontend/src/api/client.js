import axios from 'axios';

export const AUTH_TOKEN_KEY = 'leave_auth_token';
export const AUTH_USER_KEY = 'leave_auth_user';

export const api = axios.create({
  baseURL: import.meta.env.VITE_API_BASE_URL || 'http://localhost:8001',
  withCredentials: true,
  withXSRFToken: true,
  headers: {
    Accept: 'application/json',
    'Content-Type': 'application/json',
  },
});

api.interceptors.request.use((config) => {
  const token = localStorage.getItem(AUTH_TOKEN_KEY);
  if (token) {
    config.headers.Authorization = `Bearer ${token}`;
  }
  return config;
});

api.interceptors.response.use(
  (response) => response,
  (error) => {
    const status = error?.response?.status;
    const url = error?.config?.url || '';
    // Ne plus supprimer automatiquement le token sur 401
    // Cela causait des déconnexions intempestives au rafraîchissement de page
    // La déconnexion est gérée manuellement par l'utilisateur via le bouton logout
    // if (status === 401 && !url.includes('/api/auth/login')) {
    //   localStorage.removeItem(AUTH_TOKEN_KEY);
    //   localStorage.removeItem(AUTH_USER_KEY);
    // }
    return Promise.reject(error);
  }
);
