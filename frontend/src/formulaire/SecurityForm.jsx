import { useMemo, useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { Check, Eye, EyeOff, ShieldCheck } from 'lucide-react';
import { useToast } from '@/Component/ToastProvider';
import { useLeave } from '@/utils/LeaveContext';
import { changePassword, clearAuthSession, extractApiError } from '@/api/auth';

const SPECIAL_CHAR_REGEX = /[^A-Za-z0-9]/;

export function SecurityForm() {
  const showToast = useToast();
  const navigate = useNavigate();
  const { authUser, setAuthUser } = useLeave();

  const [currentPassword, setCurrentPassword] = useState('');
  const [password, setPassword] = useState('');
  const [confirmation, setConfirmation] = useState('');
  const [showCurrent, setShowCurrent] = useState(false);
  const [showNew, setShowNew] = useState(false);
  const [showConfirm, setShowConfirm] = useState(false);
  const [isSaving, setIsSaving] = useState(false);

  const criteria = useMemo(() => ([
    { label: '8 caractères minimum', valid: password.length >= 8 },
    { label: 'Au moins une lettre majuscule (A-Z)', valid: /[A-Z]/.test(password) },
    { label: 'Au moins une lettre minuscule (a-z)', valid: /[a-z]/.test(password) },
    { label: 'Au moins un chiffre (0-9)', valid: /\d/.test(password) },
    { label: 'Au moins un caractère spécial (+, *, @, _, ...)', valid: SPECIAL_CHAR_REGEX.test(password) },
    { label: 'Différent du mot de passe actuel', valid: password.length > 0 && password !== currentPassword },
    { label: 'Confirmation identique', valid: password.length > 0 && password === confirmation },
  ]), [password, confirmation, currentPassword]);

  const strength = useMemo(() => {
    if (!password) {
      return { score: 0, label: 'Aucun', color: '#94a3b8', percent: 0 };
    }
    let points = 0;
    if (password.length >= 8) points += 1;
    if (password.length >= 12) points += 1;
    if (/[A-Z]/.test(password) && /[a-z]/.test(password)) points += 1;
    if (/\d/.test(password)) points += 1;
    if (SPECIAL_CHAR_REGEX.test(password)) points += 1;

    if (points <= 2) return { score: points, label: 'Faible', color: '#dc2626', percent: 30 };
    if (points === 3) return { score: points, label: 'Moyen', color: '#d97706', percent: 58 };
    if (points === 4) return { score: points, label: 'Bon', color: '#0284c7', percent: 80 };
    return { score: points, label: 'Fort', color: '#087a3b', percent: 100 };
  }, [password]);

  const allValid = Boolean(currentPassword) && criteria.every((c) => c.valid);

  const expiryFormatted = authUser?.mot_de_passe_expire_le
    ? new Date(authUser.mot_de_passe_expire_le).toLocaleDateString('fr-FR', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
      })
    : null;

  async function handleSubmit(event) {
    event.preventDefault();

    if (password !== confirmation) {
      showToast('Les deux nouveaux mots de passe ne correspondent pas.', 'error');
      return;
    }
    if (password === currentPassword) {
      showToast('Le nouveau mot de passe doit être différent de l’actuel.', 'error');
      return;
    }
    if (!allValid) {
      showToast('Veuillez respecter toutes les règles de sécurité du mot de passe.', 'error');
      return;
    }

    setIsSaving(true);
    try {
      const res = await changePassword({
        current_password: currentPassword,
        password,
        password_confirmation: confirmation,
      });

      showToast(
        res?.message || 'Mot de passe mis à jour. Reconnectez-vous avec votre nouveau mot de passe.',
        'success'
      );

      clearAuthSession();
      setAuthUser(null);
      navigate('/', { replace: true });
    } catch (err) {
      showToast(extractApiError(err, 'Impossible de mettre à jour le mot de passe.'), 'error');
    } finally {
      setIsSaving(false);
    }
  }

  return (
    <form className="profile-form" onSubmit={handleSubmit}>
      <div className="profile-form-heading">
        <div>
          <span className="shared-header-overline">SÉCURITÉ DU COMPTE</span>
          <h2>Changer de mot de passe</h2>
          <p>
            Durée de validité d’un mot de passe : <strong>6 mois</strong>.
            {expiryFormatted ? ` Prochaine expiration : ${expiryFormatted}.` : ''}
          </p>
        </div>
      </div>

      <div className="profile-fields security-fields">
        <label htmlFor="current-password">
          Mot de passe actuel
          <div className="password-input-wrap">
            <input
              id="current-password"
              name="current_password"
              type={showCurrent ? 'text' : 'password'}
              value={currentPassword}
              onChange={(e) => setCurrentPassword(e.target.value)}
              autoComplete="current-password"
              style={{ paddingLeft: 12 }}
              required
            />
            <button
              type="button"
              className="password-toggle-btn"
              onClick={() => setShowCurrent((v) => !v)}
              aria-label="Afficher ou masquer le mot de passe actuel"
            >
              {showCurrent ? <EyeOff size={16} /> : <Eye size={16} />}
            </button>
          </div>
        </label>

        <label htmlFor="new-password">
          Nouveau mot de passe
          <div className="password-input-wrap">
            <input
              id="new-password"
              name="password"
              type={showNew ? 'text' : 'password'}
              value={password}
              onChange={(e) => setPassword(e.target.value)}
              autoComplete="new-password"
              style={{ paddingLeft: 12 }}
              required
              minLength={8}
            />
            <button
              type="button"
              className="password-toggle-btn"
              onClick={() => setShowNew((v) => !v)}
              aria-label="Afficher ou masquer le nouveau mot de passe"
            >
              {showNew ? <EyeOff size={16} /> : <Eye size={16} />}
            </button>
          </div>
        </label>

        <label htmlFor="confirm-password">
          Confirmer le nouveau mot de passe
          <div className="password-input-wrap">
            <input
              id="confirm-password"
              name="password_confirmation"
              type={showConfirm ? 'text' : 'password'}
              value={confirmation}
              onChange={(e) => setConfirmation(e.target.value)}
              autoComplete="new-password"
              style={{ paddingLeft: 12 }}
              required
              minLength={8}
            />
            <button
              type="button"
              className="password-toggle-btn"
              onClick={() => setShowConfirm((v) => !v)}
              aria-label="Afficher ou masquer la confirmation"
            >
              {showConfirm ? <EyeOff size={16} /> : <Eye size={16} />}
            </button>
          </div>
        </label>
      </div>

      {/* Bande de puissance du mot de passe */}
      <div style={{ marginTop: 14 }}>
        <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', fontSize: 11, marginBottom: 6 }}>
          <span className="muted">Niveau de puissance du mot de passe :</span>
          <strong style={{ color: strength.color }}>{strength.label}</strong>
        </div>
        <div
          role="progressbar"
          aria-valuenow={strength.percent}
          aria-valuemin={0}
          aria-valuemax={100}
          aria-label="Puissance du mot de passe"
          style={{
            height: 8,
            width: '100%',
            borderRadius: 999,
            background: 'var(--line)',
            overflow: 'hidden',
          }}
        >
          <div
            style={{
              height: '100%',
              width: `${strength.percent}%`,
              background: strength.color,
              borderRadius: 999,
              transition: 'width 0.2s ease, background-color 0.2s ease',
            }}
          />
        </div>
      </div>

      {/* Règles de sécurité explicites */}
      <div className="password-criteria-list" style={{ marginTop: 14 }}>
        {criteria.map((item, idx) => (
          <div key={idx} className={`criteria-item ${item.valid ? 'valid' : ''}`}>
            <span className="criteria-icon">
              {item.valid ? <Check size={12} /> : <span className="criteria-bullet" />}
            </span>
            <span>{item.label}</span>
          </div>
        ))}
      </div>

      <div className="recovery-security-tip" style={{ marginTop: 12 }}>
        <ShieldCheck size={16} />
        <span>
          Après validation, vous serez automatiquement déconnecté afin de vous reconnecter avec votre nouveau mot de passe (valable 6 mois).
        </span>
      </div>

      <div className="profile-form-actions">
        <span>Politique SGS : 8 caractères min., majuscule, minuscule, chiffre et caractère spécial (+ * @ _ ...).</span>
        <button className="shared-primary-button" type="submit" disabled={!allValid || isSaving}>
          {isSaving ? 'Mise à jour...' : 'Mettre à jour le mot de passe'}
        </button>
      </div>
    </form>
  );
}
