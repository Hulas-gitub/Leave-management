'use client';
import { useState, useRef, useEffect } from 'react';
import { useNavigate } from 'react-router-dom';
import { ArrowLeft, ArrowRight, CheckCircle2, Eye, EyeOff, KeyRound, Lock, Mail, Moon, RefreshCw, ShieldAlert, ShieldCheck, Sun, X } from 'lucide-react';
import { MiniChart } from '@/Component/ComposantsCommuns';
import {
    extractApiError,
    forgotPassword,
    isSgsEmail,
    login,
    verifyCode,
} from '@/api/auth';
import { useDocumentTitle } from '@/utils/useDocumentTitle';
import { useLeave } from '@/utils/LeaveContext';

export default function Connexion() {
    useDocumentTitle('Connexion · LEAVE');
    const { dark, setDark, applyAuthSession, notify } = useLeave();
    const navigate = useNavigate();

    // Formulaire principal de connexion réelle
    const [loginEmail, setLoginEmail] = useState('');
    const [password, setPassword] = useState('');
    const [showPassword, setShowPassword] = useState(false);
    const [loginError, setLoginError] = useState('');
    const [isLoggingIn, setIsLoggingIn] = useState(false);

    // États pour le modal "Mot de passe oublié" / 2FA (code à 8 chiffres)
    const [forgotModalOpen, setForgotModalOpen] = useState(false);
    const [forgotStep, setForgotStep] = useState(1); // 1 = Email, 2 = 8-digit Code
    const [recoveryEmail, setRecoveryEmail] = useState('');
    const [codeDigits, setCodeDigits] = useState(['', '', '', '', '', '', '', '']);
    const [debugCode, setDebugCode] = useState('');
    const [forgotError, setForgotError] = useState('');
    const [isSendingCode, setIsSendingCode] = useState(false);
    const [isVerifying, setIsVerifying] = useState(false);
    const [resendCooldown, setResendCooldown] = useState(0);

    const codeInputRefs = useRef([]);

    const handleOpenForgotPassword = () => {
        setRecoveryEmail(loginEmail.trim());
        setForgotStep(1);
        setCodeDigits(['', '', '', '', '', '', '', '']);
        setDebugCode('');
        setForgotError('');
        setForgotModalOpen(true);
    };

    const handleCloseForgotPassword = () => {
        setForgotModalOpen(false);
        setForgotStep(1);
        setForgotError('');
        setDebugCode('');
    };

    // Étape 1 : Envoi du code à 8 chiffres via Laravel
    const handleSendCode = async (e) => {
        if (e) e.preventDefault();
        setForgotError('');

        const cleanEmail = recoveryEmail.trim().toLowerCase();
        if (!isSgsEmail(cleanEmail)) {
            setForgotError('Seule une adresse professionnelle @sgs-gabon.com est autorisée.');
            return;
        }

        setIsSendingCode(true);
        try {
            const data = await forgotPassword(cleanEmail);
            setRecoveryEmail(cleanEmail);
            setDebugCode(data?.debug_code || '');
            setCodeDigits(['', '', '', '', '', '', '', '']);
            setForgotStep(2);
            setResendCooldown(30);
            notify(data?.message || `Code à 8 chiffres envoyé à ${cleanEmail}.`);
        } catch (err) {
            const msg = extractApiError(err, 'Impossible d’envoyer le code de vérification.');
            setForgotError(msg);
            notify(msg, 'error');
        } finally {
            setIsSendingCode(false);
        }
    };

    // Compte à rebours de renvoi
    useEffect(() => {
        if (resendCooldown <= 0) return;
        const timer = setTimeout(() => setResendCooldown((prev) => prev - 1), 1000);
        return () => clearTimeout(timer);
    }, [resendCooldown]);

    // Focus automatique sur la 1ère case à l'ouverture de l'étape 2
    useEffect(() => {
        if (forgotModalOpen && forgotStep === 2) {
            setTimeout(() => {
                codeInputRefs.current[0]?.focus();
            }, 100);
        }
    }, [forgotModalOpen, forgotStep]);

    // Gestion des 8 cases OTP
    const handleDigitChange = (index, value) => {
        const cleaned = value.replace(/\D/g, '');
        setForgotError('');

        if (cleaned.length === 0) {
            const next = [...codeDigits];
            next[index] = '';
            setCodeDigits(next);
            return;
        }

        if (cleaned.length > 1) {
            const digits = cleaned.slice(0, 8).split('');
            const next = [...codeDigits];
            for (let i = 0; i < 8; i++) {
                next[i] = digits[i] || '';
            }
            setCodeDigits(next);
            const nextFocus = Math.min(digits.length, 7);
            codeInputRefs.current[nextFocus]?.focus();
            return;
        }

        const next = [...codeDigits];
        next[index] = cleaned[0];
        setCodeDigits(next);

        if (index < 7 && cleaned[0]) {
            codeInputRefs.current[index + 1]?.focus();
        }
    };

    const handleDigitKeyDown = (index, e) => {
        if (e.key === 'Backspace') {
            if (!codeDigits[index] && index > 0) {
                codeInputRefs.current[index - 1]?.focus();
            }
        } else if (e.key === 'ArrowLeft' && index > 0) {
            e.preventDefault();
            codeInputRefs.current[index - 1]?.focus();
        } else if (e.key === 'ArrowRight' && index < 7) {
            e.preventDefault();
            codeInputRefs.current[index + 1]?.focus();
        }
    };

    const handleDigitPaste = (e) => {
        e.preventDefault();
        const pasted = e.clipboardData.getData('text').replace(/\D/g, '').slice(0, 8);
        if (!pasted) return;

        const next = [...codeDigits];
        for (let i = 0; i < 8; i++) {
            next[i] = pasted[i] || '';
        }
        setCodeDigits(next);
        const focusIdx = Math.min(pasted.length, 7);
        codeInputRefs.current[focusIdx]?.focus();
    };

    // Étape 2 : Vérification du code à 8 chiffres auprès de Laravel
    const handleVerifyCode = async (e) => {
        if (e) e.preventDefault();
        const fullCode = codeDigits.join('');

        if (fullCode.length < 8) {
            setForgotError('Veuillez saisir les 8 chiffres du code reçu par email.');
            return;
        }

        setForgotError('');
        setIsVerifying(true);
        try {
            const data = await verifyCode({
                email: recoveryEmail.trim().toLowerCase(),
                code: fullCode,
            });
            notify(data?.message || 'Code à 8 chiffres validé avec succès.');
            handleCloseForgotPassword();
            navigate('/NouveauMotDePasse', {
                state: {
                    email: recoveryEmail.trim().toLowerCase(),
                    reset_token: data.reset_token,
                },
            });
        } catch (err) {
            const msg = extractApiError(err, 'Code incorrect ou expiré.');
            setForgotError(msg);
        } finally {
            setIsVerifying(false);
        }
    };

    // Connexion réelle via POST /api/auth/login
    const handleSubmit = async (e) => {
        e.preventDefault();
        setLoginError('');

        const cleanEmail = loginEmail.trim().toLowerCase();
        if (!isSgsEmail(cleanEmail)) {
            setLoginError('Accès refusé : seule une adresse @sgs-gabon.com est autorisée.');
            return;
        }

        if (!password) {
            setLoginError('Veuillez saisir votre mot de passe.');
            return;
        }

        setIsLoggingIn(true);
        try {
            const data = await login({ email: cleanEmail, password });
            notify('Vous êtes connecté.');
            applyAuthSession(data);
        } catch (err) {
            const msg = extractApiError(err, 'Identifiants invalides.');
            setLoginError(msg);
            notify(msg, 'error');
        } finally {
            setIsLoggingIn(false);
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
                    <div className="login-mobile-brand">
                        <img src="/leav-logo.png" alt="LEAVE" />
                    </div>
                    <div className="eyebrow green-eyebrow">VOTRE ESPACE PROFESSIONNEL</div>
                    <h2>Bienvenue sur LEAVE</h2>
                    <p className="muted intro">
                        Connectez-vous avec votre adresse professionnelle <b>@sgs-gabon.com</b> pour accéder à votre espace.
                    </p>

                    {loginError && (
                        <div className="password-error-alert" role="alert">
                            <ShieldAlert size={15} />
                            <span>{loginError}</span>
                        </div>
                    )}

                    {/* Email professionnel @sgs-gabon.com */}
                    <div className="login-password-field" style={{ marginTop: 0 }}>
                        <div className="login-password-label-row">
                            <label htmlFor="login-email-input">Adresse email professionnelle</label>
                        </div>
                        <div className="password-input-wrap">
                            <Mail size={15} className="input-icon-left" />
                            <input
                                id="login-email-input"
                                type="email"
                                value={loginEmail}
                                onChange={(e) => {
                                    setLoginEmail(e.target.value);
                                    setLoginError('');
                                }}
                                placeholder="prenom.nom@sgs-gabon.com"
                                autoComplete="email"
                                required
                                autoFocus
                            />
                        </div>
                    </div>

                    {/* Champ Mot de passe avec bouton "Mot de passe oublié" */}
                    <div className="login-password-field">
                        <div className="login-password-label-row">
                            <label htmlFor="login-password-input">Mot de passe</label>
                            <button
                                type="button"
                                className="forgot-password-link"
                                onClick={handleOpenForgotPassword}
                            >
                                Mot de passe oublié ?
                            </button>
                        </div>
                        <div className="password-input-wrap">
                            <Lock size={15} className="input-icon-left" />
                            <input
                                id="login-password-input"
                                type={showPassword ? 'text' : 'password'}
                                value={password}
                                onChange={(e) => {
                                    setPassword(e.target.value);
                                    setLoginError('');
                                }}
                                placeholder="Entrez votre mot de passe"
                                autoComplete="current-password"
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

                    <button
                        className="button button-primary login-submit"
                        type="submit"
                        disabled={isLoggingIn}
                    >
                        {isLoggingIn ? (
                            'Connexion en cours...'
                        ) : (
                            <>
                                Se connecter <ArrowRight size={17} />
                            </>
                        )}
                    </button>

                    <div className="demo-note">
                        <ShieldCheck size={16} />
                        <span>Accès réservé aux comptes autorisés (@sgs-gabon.com). Session sécurisée de 2h.</span>
                    </div>
                </form>
            </div>

            {/* POPUP / MODAL RÉCUPÉRATION MOT DE PASSE (AUTHENTIFICATION 2FA) */}
            {forgotModalOpen && (
                <div className="modal-backdrop" onClick={handleCloseForgotPassword}>
                    <div className="modal forgot-password-modal" onClick={(e) => e.stopPropagation()}>
                        <div className="modal-heading">
                            <div className="modal-title-with-icon">
                                <div className="modal-icon-badge">
                                    <KeyRound size={20} />
                                </div>
                                <div>
                                    <h2>
                                        {forgotStep === 1
                                            ? 'Récupération de compte'
                                            : 'Authentification à deux facteurs (2FA)'}
                                    </h2>
                                    <p className="muted" style={{ margin: 0, fontSize: 11 }}>
                                        {forgotStep === 1
                                            ? 'Étape 1/2 · Vérification de votre identité par email'
                                            : 'Étape 2/2 · Saisie du code de sécurité à 8 chiffres'}
                                    </p>
                                </div>
                            </div>
                            <button
                                type="button"
                                className="icon-button"
                                onClick={handleCloseForgotPassword}
                                aria-label="Fermer"
                            >
                                <X size={18} />
                            </button>
                        </div>

                        {/* ÉTAPE 1 : Saisie de l'adresse email */}
                        {forgotStep === 1 && (
                            <form onSubmit={handleSendCode} className="forgot-step-form">
                                <p className="forgot-step-desc">
                                    Indiquez votre adresse email professionnelle <b>@sgs-gabon.com</b>. Un code de sécurité unique à 8 chiffres vous sera transmis.
                                </p>

                                {forgotError && (
                                    <div className="password-error-alert" role="alert">
                                        <ShieldAlert size={15} />
                                        <span>{forgotError}</span>
                                    </div>
                                )}

                                <div className="form-field-group">
                                    <label htmlFor="recovery-email">Adresse email professionnelle</label>
                                    <div className="password-input-wrap">
                                        <Mail size={16} className="input-icon-left" />
                                        <input
                                            id="recovery-email"
                                            type="email"
                                            value={recoveryEmail}
                                            onChange={(e) => {
                                                setRecoveryEmail(e.target.value);
                                                setForgotError('');
                                            }}
                                            placeholder="prenom.nom@sgs-gabon.com"
                                            required
                                            autoFocus
                                        />
                                    </div>
                                </div>

                                <div className="recovery-security-tip">
                                    <ShieldCheck size={16} />
                                    <span>Ce code à 8 chiffres sera valide pendant 10 minutes pour réinitialiser votre accès.</span>
                                </div>

                                <div className="modal-actions" style={{ marginTop: 22 }}>
                                    <button
                                        type="button"
                                        className="button button-quiet"
                                        onClick={handleCloseForgotPassword}
                                    >
                                        Annuler
                                    </button>
                                    <button
                                        type="submit"
                                        className="button button-primary"
                                        disabled={isSendingCode}
                                    >
                                        {isSendingCode ? 'Envoi en cours...' : (
                                            <>
                                                Envoyer le code à 8 chiffres <ArrowRight size={16} />
                                            </>
                                        )}
                                    </button>
                                </div>
                            </form>
                        )}

                        {/* ÉTAPE 2 : Saisie du code à 8 chiffres dans 8 cases individuelles */}
                        {forgotStep === 2 && (
                            <div className="forgot-step-form">
                                <p className="forgot-step-desc">
                                    Saisissez le code à 8 chiffres envoyé à l’adresse <b>{recoveryEmail}</b>. Chaque chiffre s’insère dans sa case correspondante.
                                </p>

                                {/* Affiché uniquement si le backend local retourne debug_code en mode développement */}
                                {debugCode && (
                                    <div className="demo-code-banner">
                                        <div className="demo-code-badge">CODE LOCAL</div>
                                        <span className="demo-code-number">{debugCode}</span>
                                        <small>(Mode développement local)</small>
                                    </div>
                                )}

                                {forgotError && (
                                    <div className="password-error-alert" style={{ marginBottom: 14 }} role="alert">
                                        <ShieldAlert size={15} />
                                        <span>{forgotError}</span>
                                    </div>
                                )}

                                {/* GRILLE DES 8 CASES DE CODE */}
                                <div className="otp-container" onPaste={handleDigitPaste}>
                                    <label className="otp-label">Code de vérification (8 chiffres) :</label>
                                    <div className="otp-boxes-grid">
                                        {codeDigits.map((digit, idx) => (
                                            <input
                                                key={idx}
                                                ref={(el) => (codeInputRefs.current[idx] = el)}
                                                type="text"
                                                inputMode="numeric"
                                                pattern="[0-9]*"
                                                maxLength={1}
                                                value={digit}
                                                onChange={(e) => handleDigitChange(idx, e.target.value)}
                                                onKeyDown={(e) => handleDigitKeyDown(idx, e)}
                                                className={`otp-digit-box ${digit ? 'filled' : ''} ${forgotError ? 'has-error' : ''}`}
                                                aria-label={`Chiffre ${idx + 1}`}
                                                autoComplete="off"
                                            />
                                        ))}
                                    </div>
                                    <small className="otp-help-text">
                                        Vous pouvez également coller directement le code complet à 8 chiffres (Ctrl+V).
                                    </small>
                                </div>

                                <div className="resend-code-row">
                                    <button
                                        type="button"
                                        className="resend-code-btn"
                                        disabled={resendCooldown > 0 || isSendingCode}
                                        onClick={() => handleSendCode()}
                                    >
                                        <RefreshCw size={13} className={resendCooldown > 0 ? '' : 'spin-on-hover'} />
                                        <span>
                                            {resendCooldown > 0
                                                ? `Renvoyer un code dans ${resendCooldown}s`
                                                : 'Renvoyer un nouveau code'}
                                        </span>
                                    </button>

                                    <button
                                        type="button"
                                        className="change-email-btn"
                                        onClick={() => {
                                            setForgotError('');
                                            setForgotStep(1);
                                        }}
                                    >
                                        Changer d'email
                                    </button>
                                </div>

                                <div className="modal-actions" style={{ marginTop: 24 }}>
                                    <button
                                        type="button"
                                        className="button button-quiet"
                                        onClick={() => {
                                            setForgotError('');
                                            setForgotStep(1);
                                        }}
                                    >
                                        <ArrowLeft size={15} /> Précédent
                                    </button>
                                    <button
                                        type="button"
                                        className="button button-primary"
                                        onClick={handleVerifyCode}
                                        disabled={codeDigits.join('').length !== 8 || isVerifying}
                                    >
                                        {isVerifying ? (
                                            'Vérification...'
                                        ) : (
                                            <>
                                                Vérifier le code <CheckCircle2 size={16} />
                                            </>
                                        )}
                                    </button>
                                </div>
                            </div>
                        )}
                    </div>
                </div>
            )}
        </div>
    );
}
