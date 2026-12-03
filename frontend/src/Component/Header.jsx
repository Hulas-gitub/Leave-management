import { Link } from 'react-router-dom';
import { CircleUserRound, Clock3 } from 'lucide-react';
import { useLeave } from '@/utils/LeaveContext';
import { useLibrevilleClock } from '@/utils/useLibrevilleClock';

export function Header({ title = 'Espace de gestion' }) {
  const { authUser, currentRole } = useLeave();
  const { dateLabel, timeLabel } = useLibrevilleClock();
  const displayName = authUser?.nom || authUser?.identifiant || 'Mon profil';
  const overline = currentRole ? `LEAVE · ${currentRole.toUpperCase()}` : 'LEAVE · ESPACE RH';

  return (
    <header className="shared-header">
      <div>
        <span className="shared-header-overline">{overline}</span>
        <h1>{title}</h1>
      </div>
      <div style={{ display: 'flex', alignItems: 'center', gap: 10 }}>
        <span className="secure-pill" title="Fuseau horaire : Africa/Libreville">
          <Clock3 size={13} aria-hidden="true" />
          <span>{dateLabel} · <b>{timeLabel}</b></span>
        </span>
        <Link
          className="shared-header-profile"
          to="/Navigation/Profil"
          aria-label={`Ouvrir le profil de ${displayName}`}
          title={authUser?.email ? `${displayName} (${authUser.email})` : displayName}
        >
          <CircleUserRound size={17} aria-hidden="true" />
          <span>{displayName}</span>
        </Link>
      </div>
    </header>
  );
}
