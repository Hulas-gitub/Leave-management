'use client';
import { useCallback, useEffect, useState } from 'react';
import { ChevronLeft, ChevronRight, Eye, Fingerprint, RefreshCw, Search, ShieldCheck } from 'lucide-react';
import { Modal, PageTitle, Status } from '@/Component/ComposantsCommuns';
import { fetchAdminJournalAudit, verifyAdminJournalIntegrity } from '@/api/admin/journalAudit';
import { extractApiError } from '@/api/auth';
import { useLeave } from '@/utils/LeaveContext';
import { useDebounce } from '@/utils/useDebounce';
import { useDocumentTitle } from '@/utils/useDocumentTitle';

const LIVE_SYNC_INTERVAL_MS = 15000;

const ACTION_VERBS = {
  connexion_reussie: "s'est connecté(e) à la plateforme",
  connexion_echouee: "a échoué lors d'une tentative de connexion",
  compte_verrouille: "a vu son compte verrouillé suite à plusieurs échecs",
  deconnexion: "s'est déconnecté(e)",
  deconnexion_globale: "a révoqué toutes ses sessions actives",
  changement_mot_de_passe: "a modifié son mot de passe",
  demande_code_2fa_mdp_oublie: "a demandé un code de réinitialisation de mot de passe",
  code_2fa_mdp_oublie_verifie: "a validé le code de vérification 2FA",
  reinitialisation_mot_de_passe: "a réinitialisé son mot de passe",
  mise_a_jour_profil_admin: "a mis à jour son profil administrateur",
  creation_unite_organisation: "a ajouté une unité d'organisation",
  modification_unite_organisation: "a modifié une unité d'organisation",
  suppression_unite_organisation: "a archivé une unité d'organisation",
  creation_zone_affectation: "a ajouté une zone d'affectation",
  modification_zone_affectation: "a modifié une zone d'affectation",
  creation_poste: "a ajouté un poste",
  modification_poste: "a modifié un poste",
  demande_creee: "a ajouté une demande de congé",
  demande_modifiee: "a modifié une demande de congé",
  demande_validee: "a validé une demande de congé",
  demande_approuvee: "a approuvé une demande de congé",
  demande_refusee: "a refusé une demande de congé",
  demande_annulee: "a annulé une demande de congé",
  demande_consultee: "a consulté une demande de congé",
};

function formatActionSentence(entry) {
  const actor = entry.acteur || 'Un utilisateur';
  const rawAction = String(entry.action || '').trim();
  const verb = ACTION_VERBS[rawAction];
  const target = entry.objet_cle ? ` (${entry.objet_cle})` : '';

  if (verb) {
    return `${actor} ${verb}${target}`;
  }
  const readable = rawAction.replace(/_/g, ' ');
  return `${actor} · ${readable}${target}`;
}

function buildDiffRows(avant, apres) {
  const beforeObj = avant && typeof avant === 'object' ? avant : {};
  const afterObj = apres && typeof apres === 'object' ? apres : {};
  const keys = Array.from(new Set([...Object.keys(beforeObj), ...Object.keys(afterObj)]));

  return keys.map((key) => ({
    field: key.replace(/_/g, " "),
    before: beforeObj[key] === undefined || beforeObj[key] === null || beforeObj[key] === "" ? "—" : String(beforeObj[key]),
    after: afterObj[key] === undefined || afterObj[key] === null || afterObj[key] === "" ? "—" : String(afterObj[key]),
  }));
}

export default function JournalAuditAdmin() {
  useDocumentTitle("Journal d'audit · Administration");
  const { notify } = useLeave();

  const [items, setItems] = useState([]);
  const [stats, setStats] = useState({ total: 0, aujourd_hui: 0, mois_en_cours: '', roles_disponibles: [] });
  const [meta, setMeta] = useState({ current_page: 1, last_page: 1, per_page: 10, total: 0 });
  const [roleFilter, setRoleFilter] = useState(() => {
    if (typeof window !== 'undefined') {
      return localStorage.getItem('admin_audit_roleFilter') || 'Tous';
    }
    return 'Tous';
  });
  const [query, setQuery] = useState(() => {
    if (typeof window !== 'undefined') {
      return localStorage.getItem('admin_audit_query') || '';
    }
    return '';
  });
  const debouncedQuery = useDebounce(query, 150);
  const [page, setPage] = useState(() => {
    if (typeof window !== 'undefined') {
      return parseInt(localStorage.getItem('admin_audit_page') || '1', 10);
    }
    return 1;
  });
  const [loading, setLoading] = useState(true);
  const [syncing, setSyncing] = useState(false);
  const [verifying, setVerifying] = useState(false);
  const [integrityStatus, setIntegrityStatus] = useState('Conforme');
  const [selectedEntry, setSelectedEntry] = useState(null);

  const loadAudit = useCallback(async ({ silent = false } = {}) => {
    if (silent) {
      // Mode silencieux : on ne montre aucun loader, on met juste à jour les données
      try {
        const res = await fetchAdminJournalAudit({
          q: debouncedQuery.trim() || undefined,
          role: roleFilter !== 'Tous' ? roleFilter : undefined,
          page,
          per_page: 10,
        });
        setItems(res.items || []);
        setMeta(res.meta || { current_page: 1, last_page: 1, per_page: 10, total: 0 });
        setStats(res.stats || { total: 0, aujourd_hui: 0, mois_en_cours: '', roles_disponibles: [] });
      } catch (err) {
        notify(extractApiError(err, "Impossible de charger le journal d'audit."), "error");
      }
    } else {
      // Mode normal : on montre le loader
      setLoading(true);
      try {
        const res = await fetchAdminJournalAudit({
          q: debouncedQuery.trim() || undefined,
          role: roleFilter !== 'Tous' ? roleFilter : undefined,
          page,
          per_page: 10,
        });
        setItems(res.items || []);
        setMeta(res.meta || { current_page: 1, last_page: 1, per_page: 10, total: 0 });
        setStats(res.stats || { total: 0, aujourd_hui: 0, mois_en_cours: '', roles_disponibles: [] });
      } catch (err) {
        notify(extractApiError(err, "Impossible de charger le journal d'audit."), "error");
      } finally {
        setLoading(false);
      }
    }
  }, [debouncedQuery, roleFilter, page, notify]);

  // Persistance des filtres dans localStorage
  useEffect(() => {
    if (typeof window !== 'undefined') {
      localStorage.setItem('admin_audit_query', query);
    }
  }, [query]);

  useEffect(() => {
    if (typeof window !== 'undefined') {
      localStorage.setItem('admin_audit_roleFilter', roleFilter);
    }
  }, [roleFilter]);

  useEffect(() => {
    if (typeof window !== 'undefined') {
      localStorage.setItem('admin_audit_page', String(page));
    }
  }, [page]);

  // Chargement initial + rechargement quand la recherche/filtres changent (silencieux pour la recherche)
  useEffect(() => {
    const isSearch = debouncedQuery.trim() !== '';
    loadAudit({ silent: isSearch });
  }, [debouncedQuery, roleFilter, page]);

  // Synchronisation temps réel
  useEffect(() => {
    const timer = setInterval(() => loadAudit({ silent: true }), LIVE_SYNC_INTERVAL_MS);
    const onFocus = () => loadAudit({ silent: true });
    window.addEventListener('focus', onFocus);
    return () => {
      clearInterval(timer);
      window.removeEventListener('focus', onFocus);
    };
  }, [loadAudit]);

  const onVerify = async () => {
    setVerifying(true);
    try {
      const res = await verifyAdminJournalIntegrity();
      setIntegrityStatus(res.intact ? "Conforme" : "Alerte");
      notify(res.message, res.intact ? "success" : "error");
    } catch (err) {
      notify(extractApiError(err, "Impossible de vérifier la chaîne d'intégrité."), "error");
    } finally {
      setVerifying(false);
    }
  };

  const diffRows = selectedEntry ? buildDiffRows(selectedEntry.avant, selectedEntry.apres) : [];

  return (
    <>
      <PageTitle
        eyebrow="TRAÇABILITÉ · ADMINISTRATION"
        title="Journal d'audit"
        subtitle="Traçabilité en temps réel des actions effectuées sur la plateforme."
        action={
          <button className="button button-primary" type="button" onClick={onVerify} disabled={verifying}>
            <ShieldCheck size={16} /> {verifying ? "Vérification..." : "Vérifier l'intégrité"}
          </button>
        }
      />

      <div className="stats-grid">
        <div className="card stat-card">
          <div className="stat-top"><span>Événements du mois</span><span className="stat-icon green"><Fingerprint size={18} /></span></div>
          <strong>{stats.total ?? 0}</strong>
          <span className="stat-note">{stats.aujourd_hui ?? 0} aujourd'hui{stats.mois_en_cours ? ` · ${stats.mois_en_cours}` : ""}</span>
        </div>
        <div className="card stat-card">
          <div className="stat-top"><span>Intégrité</span><span className="stat-icon lavender"><ShieldCheck size={18} /></span></div>
          <strong>{integrityStatus}</strong>
          <span className="stat-note">Chaînage SHA-256 vérifiable</span>
        </div>
      </div>

      <section className="card list-card">
        <div className="list-controls">
          <div>
            <h2>Historique du mois en cours</h2>
            <p className="muted">{meta.total} événement(s) · 10 par page</p>
          </div>
          <div className="list-tools">
            <div className="password-input-wrap" style={{ minWidth: 230 }}>
              <Search size={14} className="input-icon-left" />
              <input
                type="search"
                value={query}
                onChange={(e) => {
                  setQuery(e.target.value);
                  setPage(1);
                }}
                placeholder="Rechercher acteur, action, objet..."
                aria-label="Rechercher dans le journal d'audit"
                style={{ minHeight: 35, fontSize: 11 }}
              />
            </div>

            <select
              value={roleFilter}
              onChange={(e) => {
                setRoleFilter(e.target.value);
                setPage(1);
              }}
              aria-label="Filtrer par rôle"
              style={{ minHeight: 35, borderRadius: 9, border: "1px solid var(--line)", padding: "0 10px", background: "var(--surface)", color: "var(--ink)", fontSize: 11 }}
            >
              <option value="Tous">Tous les rôles</option>
              {(stats.roles_disponibles || []).map((r) => (
                <option key={r} value={r}>{r}</option>
              ))}
            </select>

            <button
              type="button"
              className="button button-quiet button-small"
              onClick={() => loadAudit({ silent: true })}
              title="Actualiser maintenant"
            >
              <RefreshCw size={14} className={syncing ? "spin" : ""} /> Actualiser
            </button>
          </div>
        </div>

        <div className="table-scroll">
          {loading ? (
            <p className="muted" style={{ padding: 16 }}>Chargement du journal d'audit...</p>
          ) : items.length === 0 ? (
            <p className="muted" style={{ padding: 16 }}>Aucun événement trouvé pour le mois en cours.</p>
          ) : (
            <table className="data-table">
              <thead>
                <tr>
                  <th>HORODATAGE</th>
                  <th>ACTEUR</th>
                  <th>RÔLE</th>
                  <th>DESCRIPTION DE L'ACTION</th>
                  <th>OBJET</th>
                  <th style={{ textAlign: 'right' }}>DÉTAILS</th>
                </tr>
              </thead>
              <tbody>
                {items.map((evt) => (
                  <tr key={evt.id} onClick={() => setSelectedEntry(evt)}>
                    <td>
                      <small>
                        {evt.horodatage
                          ? new Date(evt.horodatage).toLocaleString('fr-FR', {
                              day: '2-digit',
                              month: '2-digit',
                              year: 'numeric',
                              hour: '2-digit',
                              minute: '2-digit',
                              second: '2-digit',
                            })
                          : '—'}
                      </small>
                    </td>
                    <td>
                      <b>{evt.acteur}</b>
                      {evt.email && <small style={{ display: "block", color: "var(--muted)" }}>{evt.email}</small>}
                    </td>
                    <td><span className="pill">{evt.role}</span></td>
                    <td>{formatActionSentence(evt)}</td>
                    <td>
                      {evt.objet_type ? `${evt.objet_type}${evt.objet_cle ? ` · ${evt.objet_cle}` : ""}` : "—"}
                    </td>
                    <td style={{ textAlign: 'right' }}>
                      <button
                        type="button"
                        className="button button-quiet button-small"
                        onClick={(e) => {
                          e.stopPropagation();
                          setSelectedEntry(evt);
                        }}
                        title="Voir les détails"
                      >
                        <Eye size={13} />
                      </button>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          )}
        </div>

        {meta.last_page > 1 && (
          <div style={{ display: "flex", justifyContent: "space-between", alignItems: "center", padding: "12px 16px", borderTop: "1px solid var(--line)" }}>
            <span className="muted" style={{ fontSize: 11 }}>
              Page {meta.current_page} sur {meta.last_page}
            </span>
            <div style={{ display: 'flex', gap: 8 }}>
              <button
                type="button"
                className="button button-quiet button-small"
                disabled={meta.current_page <= 1}
                onClick={() => setPage((p) => Math.max(1, p - 1))}
              >
                <ChevronLeft size={14} /> Précédent
              </button>
              <button
                type="button"
                className="button button-quiet button-small"
                disabled={meta.current_page >= meta.last_page}
                onClick={() => setPage((p) => Math.min(meta.last_page, p + 1))}
              >
                Suivant <ChevronRight size={14} />
              </button>
            </div>
          </div>
        )}
      </section>

      {selectedEntry && (
        <Modal title="Détails de l'événement d'audit" onClose={() => setSelectedEntry(null)}>
          <div className="notice notice-info" style={{ marginBottom: 14 }}>
            <Fingerprint size={16} />
            <span><b>{formatActionSentence(selectedEntry)}</b></span>
          </div>

          <div className="detail-grid">
            <div><span>ACTEUR</span><b>{selectedEntry.acteur}</b></div>
            <div><span>RÔLE</span><b>{selectedEntry.role}</b></div>
            <div><span>ACTION</span><b>{selectedEntry.action}</b></div>
            <div><span>POSTE / IP</span><b>{selectedEntry.poste || "—"}</b></div>
            <div><span>OBJET</span><b>{selectedEntry.objet_type || "—"}{selectedEntry.objet_cle ? ` (${selectedEntry.objet_cle})` : ""}</b></div>
            <div><span>HORODATAGE</span><b>{selectedEntry.horodatage ? new Date(selectedEntry.horodatage).toLocaleString("fr-FR") : "—"}</b></div>
          </div>

          {diffRows.length > 0 && (
            <div style={{ marginTop: 16 }}>
              <span className="card-kicker" style={{ display: 'block', marginBottom: 8 }}>
                VALEURS MODIFIÉES (ANCIENNE / NOUVELLE VALEUR)
              </span>
              <div className="table-scroll">
                <table className="data-table">
                  <thead>
                    <tr>
                      <th>CHAMP</th>
                      <th>ANCIENNE VALEUR</th>
                      <th>NOUVELLE VALEUR</th>
                    </tr>
                  </thead>
                  <tbody>
                    {diffRows.map((row) => (
                      <tr key={row.field}>
                        <td><b style={{ textTransform: 'capitalize' }}>{row.field}</b></td>
                        <td className="muted">{row.before}</td>
                        <td><Status status={row.after} /></td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
            </div>
          )}

          <div style={{ marginTop: 14 }}>
            <span className="card-kicker">EMPREINTE SHA-256</span>
            <code style={{ display: "block", marginTop: 4, fontSize: 11, wordBreak: "break-all" }}>{selectedEntry.empreinte}</code>
          </div>

          <div className="modal-actions" style={{ marginTop: 18 }}>
            <button type="button" className="button button-quiet" onClick={() => setSelectedEntry(null)}>
              Fermer
            </button>
          </div>
        </Modal>
      )}
    </>
  );
}
