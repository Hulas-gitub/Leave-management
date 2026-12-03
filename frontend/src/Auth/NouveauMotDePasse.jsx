'use client';
import { useState } from 'react';
import { useLocation, useNavigate } from 'react-router-dom';
import { ArrowLeft, ArrowRight, Check, Eye, EyeOff, Lock, Moon, ShieldAlert, ShieldCheck, Sun, X } from 'lucide-react';
import { MiniChart } from '@/Component/ComposantsCommuns';
import { extractApiError, resetPassword } from '@/api/auth';
import { useDocumentTitle } from '@/utils/useDocumentTitle';
import { useLeave } from '@/utils/LeaveContext';

export default function NouveauMotDePasse() {
    useDocumentTitle('Nouveau mot de passe · LEAVE');
    const { dark, setDark, applyAuthSession, notify } = useLeave();
    const navigate = useNavigate();
    const location = useLocation();

    const email = location.state?.email || '';
    const resetToken = location.state?.reset_token || '';
    const hasValidSession = Boolean(email && resetToken);

    const [password, setPassword] = useState('');
    const [confirmPassword, setConfirmPassword] = useState('');
    const [showPassword, setShowPassword] = useState(false);
    const [showConfirm, setShowConfirm] = useState(false);
    const [error, setError] = useState('');
    const [isSubmitting, setIsSubmitting] = useState(false);

    // Critères alignés avec ResetPasswordRequest côté Laravel
    const criteria = [
        { label: 'Au moins 8 caractères', valid: password.length >= 8 },
        { label: 'Au moins une majuscule', valid: /[A-Z]/.test(password) },
        { label: 'Au moins une minuscule', valid: /[a-z]/.test(password) },
        { label: 'Au moins un chiffre (0-9)', valid: /\d/.test(password) },
        { label: 'Mots de passe identiques', valid: password.length > 0 && password === confirmPassword },
    ];

    const isFormValid = hasValidSession && criteria.every((c) => c.valid);

    const handleSubmit = async (e) => {
        e.preventDefault();
        setError('');

        if (!hasValidSession) {
            setError('Session de réinitialisation expirée ou manquante. Veuillez recommencer.');
            return;
        }

        if (!criteria.every((c) => c.valid)) {
            setError('Veuillez respecter tous les critères de sécurité du mot de passe.');
            return;
        }

        setIsSubmitting(true);
        try {
            const data = await resetPassword({
                email,
                reset_token: resetToken,
                password,
                password_confirmation: confirmPassword,
            });
            notify(data?.message || 'Nouveau mot de passe enregistré ! Redirection en cours...');
            applyAuthSession(data);
        } catch (err) {
            const msg = extractApiError(err, 'Impossible de réinitialiser le mot de passe.');
            setError(msg);
            notify(msg, 'error');
        } finally {
            setIsSubmitting(false);
        }
    };

    return (
        <div className={`login-page ${dark ? 'theme-dark' : ''}`}>
            <button
                className="theme-toggle login-theme"
                aria-label={dark ? 'Activer le thème clair' : 'Activer le thème sombre'}
                onClick={() => setDark(!dark)}
            >
                {dark ? <Sun size={17} /> : <Moon size={17} />}
            </button>

            <div className="login-art">
                <div className="login-brand">
                    <img src="/leav-logo.png" alt="LEAVE — Gestion de congé, simplement" />
                </div>
                <div className="login-story">
                    <div className="eyebrow"><span className="live-dot" /> ESPACE RH · RÉSEAU INTERNE</div>
                    <h1>Les congés,<br />en toute <span>clarté.</span></h1>
                    <p>Une vision partagée, des décisions sereines. Retrouvez votre espace de gestion des congés.</p>
                    <div className="login-chart">
                        <div className="chart-head">
                            <div>
                                <span className="muted-label">ABSENCES PLANIFIÉES</span>
                                <b>Une organisation qui respire.</b>
                            </div>
                            <span className="chart-pill">2026</span>
                        </div>
                        <MiniChart />
                    </div>
                </div>
                <div className="login-footer">Environnement professionnel · Données sécurisées</div>
            </div>

            <div className="login-form-wrap">
                <form className="login-form" onSubmit={handleSubmit}>
                    <button
                        type="button"
                        className="back-to-login-btn"
                        onClick={() => navigate('/connexion')}
                    >
                        <ArrowLeft size={14} />
                        <span>Retour à la connexion</span>
                    </button>

                    <div className="login-mobile-brand">
                        <img src="/leav-logo.png" alt="LEAVE" />
                    </div>

                    <div className="eyebrow green-eyebrow">SÉCURITÉ & ACCÈS</div>
                    <h2>Nouveau mot de passe</h2>
                    <p className="muted intro">
                        {hasValidSession
                            ? 'Votre code 2FA a été vérifié. Définissez votre nouveau mot de passe sécurisé pour accéder à votre espace.'
                            : 'Aucune vérification 2FA active. Repassez par la connexion et cliquez sur « Mot de passe oublié ? ».'}
                    </p>

                    {hasValidSession ? (
                        <div className="login-persona" style={{ marginTop: 0, marginBottom: 16 }}>
                            <span className="avatar avatar-green">
                                {email.slice(0, 2).toUpperCase()}
                            </span>
                            <div>
                                <strong>Compte vérifié (2FA)</strong>
                                <span>{email}</span>
                            </div>
                            <ShieldCheck size={18} />
                        </div>
                    ) : (
                        <div className="password-error-alert" role="alert">
                            <ShieldAlert size={15} />
                            <span>Accès non autorisé sans validation du code à 8 chiffres.</span>
                        </div>
                    )}

                    {error && (
                        <div className="password-error-alert" role="alert">
                            <X size={15} />
                            <span>{error}</span>
                        </div>
                    )}

                    {/* Champ 1 : Nouveau mot de passe */}
                    <div className="login-password-field" style={{ marginTop: 0 }}>
                        <label htmlFor="new-password" style={{ display: 'block', color: 'var(--muted)', fontSize: 10, fontWeight: 600, marginBottom: 7 }}>
                            Nouveau mot de passe
                        </label>
                        <div className="password-input-wrap">
                            <Lock size={15} className="input-icon-left" />
                            <input
                                id="new-password"
                                type={showPassword ? 'text' : 'password'}
                                value={password}
                                onChange={(e) => setPassword(e.target.value)}
                                placeholder="Entrez au moins 8 caractères"
                                disabled={!hasValidSession}
                                autoFocus={hasValidSession}
                                required
                            />
                            <button
                                type="button"
                                className="password-toggle-btn"
                                onClick={() => setShowPassword(!showPassword)}
                                aria-label="Afficher ou masquer le mot de passe"
                            >
                                {showPassword ? <EyeOff size={16} /> : <Eye size={16} />}
                            </button>
                        </div>
                    </div>

                    {/* Champ 2 : Confirmation */}
                    <div className="login-password-field">
                        <label htmlFor="confirm-password" style={{ display: 'block', color: 'var(--muted)', fontSize: 10, fontWeight: 600, marginBottom: 7 }}>
                            Confirmer le nouveau mot de passe
                        </label>
                        <div className="password-input-wrap">
                            <Lock size={15} className="input-icon-left" />
                            <input
                                id="confirm-password"
                                type={showConfirm ? 'text' : 'password'}
                                value={confirmPassword}
                                onChange={(e) => setConfirmPassword(e.target.value)}
                                placeholder="Confirmez votre mot de passe"
                                disabled={!hasValidSession}
                                required
                            />
                            <button
                                type="button"
                                className="password-toggle-btn"
                                onClick={() => setShowConfirm(!showConfirm)}
                                aria-label="Afficher ou masquer la confirmation"
                            >
                                {showConfirm ? <EyeOff size={16} /> : <Eye size={16} />}
                            </button>
                        </div>
                    </div>

                    {/* Checklist des critères de sécurité */}
                    <div className="password-criteria-list">
                        {criteria.map((item, idx) => (
                            <div key={idx} className={`criteria-item ${item.valid ? 'valid' : ''}`}>
                                <span className="criteria-icon">
                                    {item.valid ? <Check size={12} /> : <span className="criteria-bullet" />}
                                </span>
                                <span>{item.label}</span>
                            </div>
                        ))}
                    </div>

                    <button
                        className="button button-primary login-submit"
                        type="submit"
                        disabled={!isFormValid || isSubmitting}
                        style={{ marginTop: 20 }}
                    >
                        {isSubmitting ? (
                            'Enregistrement...'
                        ) : (
                            <>
                                Enregistrer et accéder à mon espace <ArrowRight size={17} />
                            </>
                        )}
                    </button>

                    <div className="demo-note">
                        <ShieldCheck size={16} />
                        <span>Vous serez automatiquement redirigé vers votre espace selon votre rôle après validation.</span>
                    </div>
                </form>
            </div>
        </div>
    );
}
