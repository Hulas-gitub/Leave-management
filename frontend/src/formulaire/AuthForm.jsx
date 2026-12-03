import { useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { login } from '@/api/auth';
import { useActionToast } from '@/utils/useActionToast';

export function AuthForm() {
  const [loading, setLoading] = useState(false);
  const runAction = useActionToast();
  const navigate = useNavigate();

  async function handleSubmit(event) {
    event.preventDefault();
    const formData = new FormData(event.currentTarget);
    setLoading(true);
    const result = await runAction({
      action: () => login({ email: formData.get('email'), password: formData.get('password') }),
      success: 'Connexion réussie.',
      keys: ['profile'],
    });
    setLoading(false);
    if (result.ok) navigate('/');
  }

  return (
    <form className="auth-form" onSubmit={handleSubmit}>
      <label htmlFor="login-email">Adresse e-mail</label>
      <input id="login-email" name="email" type="email" autoComplete="username" required placeholder="nom@organisation.ga" />
      <label htmlFor="login-password">Mot de passe</label>
      <input id="login-password" name="password" type="password" autoComplete="current-password" required minLength={8} placeholder="Votre mot de passe" />
      <button className="shared-primary-button" type="submit" disabled={loading}>{loading ? 'Connexion…' : 'Se connecter'}</button>
      <p className="form-caption">L&apos;authentification est vérifiée par le serveur Laravel.</p>
      <Link className="form-back-link" to="/">Retour à l’espace LEAVE</Link>
    </form>
  );
}
