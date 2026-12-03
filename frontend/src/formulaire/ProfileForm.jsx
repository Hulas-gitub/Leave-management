import { Lock } from 'lucide-react';

export function ProfileForm({ user, currentRole }) {
  const roleLabels = user?.roles?.length
    ? user.roles.map((r) => r.libelle || r.code).join(', ')
    : currentRole || '—';

  return (
    <div className="profile-form">
      <div className="profile-form-heading">
        <div>
          <span className="shared-header-overline">INFORMATIONS PERSONNELLES & AFFECTATION</span>
          <h2>Mon profil</h2>
          <p>Toutes les informations de votre compte sont verrouillées en lecture seule.</p>
        </div>
      </div>

      <div className="profile-fields">
        <label htmlFor="profile-name">
          Nom complet
          <input
            id="profile-name"
            value={user?.nom || 'Non renseigné'}
            disabled
            readOnly
          />
        </label>

        <label htmlFor="profile-email">
          Adresse e-mail
          <input
            id="profile-email"
            type="email"
            value={user?.email || 'Non renseignée'}
            disabled
            readOnly
          />
        </label>

        <label htmlFor="profile-matricule">
          Matricule
          <input
            id="profile-matricule"
            value={user?.matricule || 'Non renseigné'}
            disabled
            readOnly
          />
        </label>

        <label htmlFor="profile-role">
          Rôle(s)
          <input
            id="profile-role"
            value={roleLabels}
            disabled
            readOnly
          />
        </label>

        <label htmlFor="profile-direction">
          Direction
          <input
            id="profile-direction"
            value={user?.direction_libelle || 'Non renseignée'}
            disabled
            readOnly
          />
        </label>

        <label htmlFor="profile-agence">
          Agence
          <input
            id="profile-agence"
            value={user?.agence_libelle || 'Non renseignée'}
            disabled
            readOnly
          />
        </label>

        <label htmlFor="profile-service">
          Service
          <input
            id="profile-service"
            value={user?.service_libelle || 'Non renseigné'}
            disabled
            readOnly
          />
        </label>

        <label htmlFor="profile-zone">
          Zone d’affectation
          <input
            id="profile-zone"
            value={user?.zone_libelle || 'Non renseignée'}
            disabled
            readOnly
          />
        </label>

        <label htmlFor="profile-poste">
          Poste
          <input
            id="profile-poste"
            value={user?.poste_libelle || 'Non renseigné'}
            disabled
            readOnly
          />
        </label>
      </div>

      <div className="profile-form-actions">
        <span style={{ display: 'inline-flex', alignItems: 'center', gap: 6 }}>
          <Lock size={14} />
          Informations verrouillées : toute modification s’effectue uniquement depuis « Utilisateurs & droits ».
        </span>
      </div>
    </div>
  );
}
