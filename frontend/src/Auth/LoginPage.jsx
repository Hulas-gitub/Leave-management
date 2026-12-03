import { ShieldCheck } from 'lucide-react';
import { AuthForm } from '@/formulaire/AuthForm';

export default function LoginPage() {
  return (
    <main className="auth-screen">
      <section className="auth-card" aria-labelledby="auth-title">
        <a className="auth-brand" href="/" aria-label="LEAVE, accueil"><img src="/leav-logo.png" alt="LEAVE" /></a>
        <span className="shared-header-overline">ESPACE RH · ACCÈS SÉCURISÉ</span>
        <h1 id="auth-title">Bienvenue sur LEAVE</h1>
        <p className="auth-description">Connectez-vous avec les identifiants fournis par votre organisation.</p>
        <AuthForm />
        <div className="auth-security-note"><ShieldCheck size={16} aria-hidden="true" /><span>Connexion sécurisée par votre serveur Laravel</span></div>
      </section>
      <p className="auth-footer">Gestion des congés, simplement.</p>
    </main>
  );
}
