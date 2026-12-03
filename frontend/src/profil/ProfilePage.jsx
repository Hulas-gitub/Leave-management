import { useState } from 'react';
import { ProfileForm } from '@/formulaire/ProfileForm';
import { SecurityForm } from '@/formulaire/SecurityForm';
import { useLeave } from '@/utils/LeaveContext';

export default function ProfilePage() {
  const { authUser, currentRole } = useLeave();
  const [tab, setTab] = useState('profile');

  const displayName = authUser?.nom || authUser?.identifiant || 'Utilisateur';
  const initials = String(displayName)
    .split(/\s+/)
    .map((part) => part[0])
    .join('')
    .slice(0, 2)
    .toUpperCase();

  return (
    <main className="shared-content profile-settings">
      <div className="profile-intro">
        <div>
          <span className="shared-header-overline">VOTRE COMPTE · {currentRole}</span>
          <h2>Profil & sécurité</h2>
          <p>Consultez vos informations personnelles (lecture seule) et gérez votre mot de passe.</p>
        </div>
        <div className="profile-avatar" aria-hidden="true">{initials}</div>
      </div>

      <div className="profile-tabs" role="tablist" aria-label="Paramètres du compte">
        <button
          id="profile-tab"
          className={tab === 'profile' ? 'active' : ''}
          type="button"
          role="tab"
          aria-selected={tab === 'profile'}
          aria-controls="profile-panel"
          onClick={() => setTab('profile')}
        >
          Informations personnelles
        </button>
        <button
          id="security-tab"
          className={tab === 'security' ? 'active' : ''}
          type="button"
          role="tab"
          aria-selected={tab === 'security'}
          aria-controls="security-panel"
          onClick={() => setTab('security')}
        >
          Sécurité
        </button>
      </div>

      <section
        id={tab === 'profile' ? 'profile-panel' : 'security-panel'}
        role="tabpanel"
        aria-labelledby={tab === 'profile' ? 'profile-tab' : 'security-tab'}
        key={tab}
      >
        {tab === 'profile' ? (
          <ProfileForm user={authUser} currentRole={currentRole} />
        ) : (
          <SecurityForm />
        )}
      </section>
    </main>
  );
}
