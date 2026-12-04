'use client';
import { useCallback, useEffect, useState } from 'react';
import {
  Ban,
  CheckCircle2,
  ChevronLeft,
  ChevronRight,
  Eye,
  EyeOff,
  Pencil,
  Plus,
  RefreshCw,
  Search,
  ShieldCheck,
  Trash2,
  Users,
} from 'lucide-react';
import { Modal, PageTitle, Status } from '@/Component/ComposantsCommuns';
import {
  createAdminUtilisateur,
  deleteAdminUtilisateur,
  fetchAdminUtilisateurs,
  toggleAdminUtilisateurStatus,
  updateAdminUtilisateur,
} from '@/api/admin/utilisateurs';
import { extractApiError, isSgsEmail } from '@/api/auth';
import { useLeave } from '@/utils/LeaveContext';
import { useDebounce } from '@/utils/useDebounce';
import { useDocumentTitle } from '@/utils/useDocumentTitle';

const LIVE_SYNC_INTERVAL_MS = 15000;

const EMPTY_FORM = {
  nom: '',
  email: '',
  matricule: '',
  role_code: '',
  direction_code: '',
  agence_code: '',
  service_code: '',
  zone_code: '',
  poste_libelle: '',
  password: '',
};

const STATUT_LABELS = {
  actif: 'Actif',
  verrouille: 'Verrouillé',
  desactive: 'Désactivé',
  expire: 'Expiré',
};

function generateStrongPassword() {
  const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789+*@_!';
  let pwd = 'Sgs@';
  for (let i = 0; i < 8; i++) {
    pwd += chars[Math.floor(Math.random() * chars.length)];
  }
  return `${pwd}9!`;
}

export default function UtilisateursAdmin() {
  useDocumentTitle('Utilisateurs & droits · Administration');
  const { authUser, notify, confirmAction } = useLeave();

  const [items, setItems] = useState([]);
  const [meta, setMeta] = useState({ current_page: 1, last_page: 1, per_page: 10, total: 0 });
  const [options, setOptions] = useState({
    roles: [],
    directions: [],
    agences: [],
    services: [],
    zones: [],
  });
  const [query, setQuery] = useState(() => {
    if (typeof window !== 'undefined') {
      return localStorage.getItem('admin_utilisateurs_query') || '';
    }
    return '';
  });
  const debouncedQuery = useDebounce(query, 150);
  const [roleFilter, setRoleFilter] = useState(() => {
    if (typeof window !== 'undefined') {
      return localStorage.getItem('admin_utilisateurs_roleFilter') || 'Tous';
    }
    return 'Tous';
  });
  const [statusFilter, setStatusFilter] = useState(() => {
    if (typeof window !== 'undefined') {
      return localStorage.getItem('admin_utilisateurs_statusFilter') || 'Tous';
    }
    return 'Tous';
  });
  const [page, setPage] = useState(() => {
    if (typeof window !== 'undefined') {
      return parseInt(localStorage.getItem('admin_utilisateurs_page') || '1', 10);
    }
    return 1;
  });
  const [loading, setLoading] = useState(true);
  const [syncing, setSyncing] = useState(false);
  const [saving, setSaving] = useState(false);

  const [modalOpen, setModalOpen] = useState(false);
  const [editingUser, setEditingUser] = useState(null);
  const [formState, setFormState] = useState(EMPTY_FORM);
  const [showPassword, setShowPassword] = useState(false);
  const [selectedUser, setSelectedUser] = useState(null);

  const loadUsers = useCallback(async ({ silent = false } = {}) => {
    if (silent) {
      // Mode silencieux : on ne montre aucun loader, on met juste à jour les données
      try {
        const res = await fetchAdminUtilisateurs({
          q: debouncedQuery.trim() || undefined,
          role: roleFilter !== 'Tous' ? roleFilter : undefined,
          statut: statusFilter !== 'Tous' ? statusFilter : undefined,
          page,
          per_page: 10,
        });
        setItems(res.items || []);
        setMeta(res.meta || { current_page: 1, last_page: 1, per_page: 10, total: 0 });
        if (res.options) {
          setOptions(res.options);
        }
      } catch (err) {
        // En mode silencieux, on notifie quand même en cas d'erreur
        notify(extractApiError(err, 'Impossible de charger les utilisateurs.'), 'error');
      }
    } else {
      // Mode normal : on montre le loader
      setLoading(true);
      try {
        const res = await fetchAdminUtilisateurs({
          q: debouncedQuery.trim() || undefined,
          role: roleFilter !== 'Tous' ? roleFilter : undefined,
          statut: statusFilter !== 'Tous' ? statusFilter : undefined,
          page,
          per_page: 10,
        });
        setItems(res.items || []);
        setMeta(res.meta || { current_page: 1, last_page: 1, per_page: 10, total: 0 });
        if (res.options) {
          setOptions(res.options);
        }
      } catch (err) {
        notify(extractApiError(err, 'Impossible de charger les utilisateurs.'), 'error');
      } finally {
        setLoading(false);
      }
    }
  }, [debouncedQuery, roleFilter, statusFilter, page, notify]);

  // Persistance des filtres dans localStorage
  useEffect(() => {
    if (typeof window !== 'undefined') {
      localStorage.setItem('admin_utilisateurs_query', query);
    }
  }, [query]);

  useEffect(() => {
    if (typeof window !== 'undefined') {
      localStorage.setItem('admin_utilisateurs_roleFilter', roleFilter);
    }
  }, [roleFilter]);

  useEffect(() => {
    if (typeof window !== 'undefined') {
      localStorage.setItem('admin_utilisateurs_statusFilter', statusFilter);
    }
  }, [statusFilter]);

  useEffect(() => {
    if (typeof window !== 'undefined') {
      localStorage.setItem('admin_utilisateurs_page', String(page));
    }
  }, [page]);

  // Chargement initial + rechargement quand la recherche/filtres changent (silencieux pour la recherche)
  useEffect(() => {
    // Si c'est une recherche (query non vide), on charge en silence
    const isSearch = debouncedQuery.trim() !== '';
    loadUsers({ silent: isSearch });
  }, [debouncedQuery, roleFilter, statusFilter, page]);

  // Synchronisation temps réel
  useEffect(() => {
    const timer = setInterval(() => loadUsers({ silent: true }), LIVE_SYNC_INTERVAL_MS);
    const onFocus = () => loadUsers({ silent: true });
    window.addEventListener('focus', onFocus);
    return () => {
      clearInterval(timer);
      window.removeEventListener('focus', onFocus);
    };
  }, [loadUsers]);

  const openCreateModal = () => {
    setEditingUser(null);
    setShowPassword(false);
    setFormState({
      ...EMPTY_FORM,
      role_code: options.roles?.[0]?.code || 'gestionnaire',
      password: generateStrongPassword(), // Génère automatiquement un mot de passe fort
    });
    setModalOpen(true);
  };

  const openEditModal = (user) => {
    setEditingUser(user);
    setShowPassword(false);
    setFormState({
      nom: user.nom || '',
      email: user.email || '',
      matricule: user.matricule || '',
      role_code: user.role_code || '',
      direction_code: user.direction_code || '',
      agence_code: user.agence_code || '',
      service_code: user.service_code || '',
      zone_code: user.zone_code || '',
      poste_libelle: user.poste_libelle || '',
      password: '',
    });
    setModalOpen(true);
  };

  const closeModal = () => {
    setModalOpen(false);
    setEditingUser(null);
  };

  const handleSubmit = async (e) => {
    e.preventDefault();
    const cleanEmail = formState.email.trim().toLowerCase();
    if (!isSgsEmail(cleanEmail)) {
      notify('Seule une adresse professionnelle @sgs-gabon.com est autorisée.', 'error');
      return;
    }

    setSaving(true);
    try {
      const payload = {
        nom: formState.nom.trim(),
        email: cleanEmail,
        matricule: formState.matricule.trim() || null,
        role_code: formState.role_code,
        direction_code: formState.direction_code || null,
        agence_code: formState.agence_code || null,
        service_code: formState.service_code || null,
        zone_code: formState.zone_code || null,
        poste_libelle: formState.poste_libelle.trim() || null,
      };
      if (formState.password) {
        payload.password = formState.password;
      }

      if (editingUser) {
        const res = await updateAdminUtilisateur(editingUser.id, payload);
        notify(res?.message || 'Compte mis à jour avec succès.', 'success');
      } else {
        const res = await createAdminUtilisateur(payload);
        notify(res?.message || 'Compte créé avec succès. Un email avec les identifiants a été envoyé à l\'utilisateur.', 'success');
      }

      closeModal();
      await loadUsers({ silent: true });
    } catch (err) {
      notify(extractApiError(err, 'Erreur lors de l’enregistrement du compte.'), 'error');
    } finally {
      setSaving(false);
    }
  };

  const handleToggle = async (user) => {
    const isDeactivating = user.statut === 'actif';
    const ok = await confirmAction({
      message: isDeactivating
        ? `Êtes-vous sûr de vouloir bloquer / désactiver le compte « ${user.nom} » ?`
        : `Êtes-vous sûr de vouloir débloquer / activer le compte « ${user.nom} » ?`,
      confirmLabel: isDeactivating ? 'Bloquer' : 'Débloquer',
      tone: isDeactivating ? 'danger' : 'warning',
    });
    if (!ok) return;

    try {
      const res = await toggleAdminUtilisateurStatus(user.id);
      notify(res?.message || 'Statut du compte mis à jour.', 'success');
      await loadUsers({ silent: true });
    } catch (err) {
      notify(extractApiError(err, 'Impossible de modifier le statut.'), 'error');
    }
  };

  const handleDelete = async (user) => {
    const ok = await confirmAction({
      message: `Êtes-vous sûr de vouloir supprimer le compte « ${user.nom} » (${user.email}) ?`,
      confirmLabel: 'Supprimer',
      tone: 'danger',
    });
    if (!ok) return;

    try {
      const res = await deleteAdminUtilisateur(user.id);
      notify(res?.message || 'Compte supprimé avec succès.', 'success');
      await loadUsers({ silent: true });
    } catch (err) {
      notify(extractApiError(err, 'Suppression impossible.'), 'error');
    }
  };

  return (
    <>
      <PageTitle
        eyebrow="CONTRÔLE DES ACCÈS"
        title="Utilisateurs & droits"
        subtitle="Créez et gérez les comptes (@sgs-gabon.com), les rôles et les affectations."
        action={
          <button className="button button-primary" type="button" onClick={openCreateModal}>
            <Plus size={17} /> Créer un compte
          </button>
        }
      />

      <div className="notice notice-warning">
        <ShieldCheck size={18} />
        <span><b>Principe du moindre privilège.</b> L’administration technique ne peut ni consulter les pièces médicales ni prendre de décision de congé.</span>
      </div>

      <section className="card list-card">
        <div className="list-controls">
          <div>
            <h2>Comptes applicatifs</h2>
            <p className="muted">{meta.total} compte(s) · 10 par page · authentification @sgs-gabon.com</p>
          </div>
          <div className="list-tools">
            <div className="password-input-wrap" style={{ minWidth: 220 }}>
              <Search size={14} className="input-icon-left" />
              <input
                type="search"
                value={query}
                onChange={(e) => {
                  setQuery(e.target.value);
                  setPage(1);
                }}
                placeholder="Nom, email, matricule..."
                aria-label="Rechercher un utilisateur"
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
              style={{ minHeight: 35, borderRadius: 9, border: '1px solid var(--line)', padding: '0 10px', background: 'var(--surface)', color: 'var(--ink)', fontSize: 11 }}
            >
              <option value="Tous">Tous les rôles</option>
              {(options.roles || []).map((r) => (
                <option key={r.code} value={r.code}>{r.libelle}</option>
              ))}
            </select>

            <select
              value={statusFilter}
              onChange={(e) => {
                setStatusFilter(e.target.value);
                setPage(1);
              }}
              aria-label="Filtrer par statut"
              style={{ minHeight: 35, borderRadius: 9, border: '1px solid var(--line)', padding: '0 10px', background: 'var(--surface)', color: 'var(--ink)', fontSize: 11 }}
            >
              <option value="Tous">Tous les statuts</option>
              <option value="actif">Actif</option>
              <option value="verrouille">Verrouillé</option>
              <option value="desactive">Désactivé</option>
              <option value="expire">Expiré</option>
            </select>

            <button
              type="button"
              className="button button-quiet button-small"
              onClick={() => loadUsers({ silent: true })}
              title="Actualiser maintenant"
            >
              <RefreshCw size={14} className={syncing ? 'spin' : ''} /> Actualiser
            </button>
          </div>
        </div>

        <div className="table-scroll">
          {loading ? (
            <p className="muted" style={{ padding: 16 }}>Chargement des comptes...</p>
          ) : items.length === 0 ? (
            <div className="empty-state">
              <Users size={22} />
              <b>Aucun compte applicatif</b>
              <span>Créez un compte ou modifiez vos filtres.</span>
            </div>
          ) : (
            <table className="data-table">
              <thead>
                <tr>
                  <th>UTILISATEUR</th>
                  <th>MATRICULE</th>
                  <th>RÔLE</th>
                  <th>DIRECTION / SERVICE</th>
                  <th>STATUT</th>
                  <th style={{ textAlign: 'right' }}>GESTION</th>
                </tr>
              </thead>
              <tbody>
                {items.map((account) => {
                  const isSelf = authUser?.id === account.id;
                  const initials = String(account.nom || 'U')
                    .split(/\s+/)
                    .map((p) => p[0])
                    .join('')
                    .slice(0, 2)
                    .toUpperCase();

                  return (
                    <tr key={account.id} onClick={() => setSelectedUser(account)}>
                      <td>
                        <div className="person-cell">
                          <span className="avatar avatar-soft">{initials}</span>
                          <span>
                            <b>{account.nom}</b>
                            <small>{account.email}</small>
                          </span>
                        </div>
                      </td>
                      <td>{account.matricule || '—'}</td>
                      <td><span className="pill">{account.role_libelle || '—'}</span></td>
                      <td>
                        <span>{account.direction_libelle || '—'}</span>
                        {account.service_libelle && (
                          <small style={{ display: 'block', color: 'var(--muted)' }}>{account.service_libelle}</small>
                        )}
                      </td>
                      <td>
                        <Status status={account.statut === 'actif' ? 'Approuvée' : account.statut === 'verrouille' ? 'En attente' : 'Refusée'} label={STATUT_LABELS[account.statut] || account.statut} />
                      </td>
                      <td style={{ textAlign: 'right', whiteSpace: 'nowrap' }}>
                        <button
                          type="button"
                          className="button button-quiet button-small"
                          onClick={(e) => { e.stopPropagation(); openEditModal(account); }}
                          title="Modifier"
                          style={{ marginRight: 6 }}
                        >
                          <Pencil size={13} />
                        </button>
                        <button
                          type="button"
                          className="button button-quiet button-small"
                          disabled={isSelf}
                          onClick={(e) => { e.stopPropagation(); handleToggle(account); }}
                          title={account.statut === 'actif' ? 'Désactiver' : 'Activer / Déverrouiller'}
                          style={{ marginRight: 6 }}
                        >
                          {account.statut === 'actif' ? <Ban size={13} /> : <CheckCircle2 size={13} />}
                        </button>
                        <button
                          type="button"
                          className="button button-quiet button-small"
                          disabled={isSelf}
                          onClick={(e) => { e.stopPropagation(); handleDelete(account); }}
                          title="Supprimer"
                        >
                          <Trash2 size={13} />
                        </button>
                      </td>
                    </tr>
                  );
                })}
              </tbody>
            </table>
          )}
        </div>

        {meta.last_page > 1 && (
          <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', padding: '12px 16px', borderTop: '1px solid var(--line)' }}>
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

      {/* Modale Création / Modification Utilisateur */}
      {modalOpen && (
        <Modal
          title={editingUser ? `Modifier le compte · ${editingUser.nom}` : 'Créer un compte utilisateur'}
          onClose={closeModal}
        >
          <form className="form-stack" onSubmit={handleSubmit}>
            <div className="form-row">
              <div>
                <label htmlFor="u-nom">Nom complet</label>
                <input
                  id="u-nom"
                  value={formState.nom}
                  onChange={(e) => setFormState((p) => ({ ...p, nom: e.target.value }))}
                  placeholder="Prénom Nom"
                  required
                  minLength={2}
                />
              </div>
              <div>
                <label htmlFor="u-email">Adresse e-mail (@sgs-gabon.com)</label>
                <input
                  id="u-email"
                  type="email"
                  value={formState.email}
                  onChange={(e) => setFormState((p) => ({ ...p, email: e.target.value }))}
                  placeholder="prenom.nom@sgs-gabon.com"
                  required
                />
              </div>
            </div>

            <div className="form-row">
              <div>
                <label htmlFor="u-matricule">Matricule</label>
                <input
                  id="u-matricule"
                  value={formState.matricule}
                  onChange={(e) => setFormState((p) => ({ ...p, matricule: e.target.value }))}
                  placeholder="Matricule agent"
                />
              </div>
              <div>
                <label htmlFor="u-role">Rôle</label>
                <select
                  id="u-role"
                  value={formState.role_code}
                  onChange={(e) => setFormState((p) => ({ ...p, role_code: e.target.value }))}
                  required
                >
                  {(options.roles || []).map((r) => (
                    <option key={r.code} value={r.code}>{r.libelle}</option>
                  ))}
                </select>
              </div>
            </div>

            <div className="form-row">
              <div>
                <label htmlFor="u-direction">Direction</label>
                <select
                  id="u-direction"
                  value={formState.direction_code}
                  onChange={(e) => setFormState((p) => ({ ...p, direction_code: e.target.value }))}
                >
                  <option value="">— Aucune direction —</option>
                  {(options.directions || []).map((d) => (
                    <option key={d.code} value={d.code}>{d.libelle}</option>
                  ))}
                </select>
              </div>
              <div>
                <label htmlFor="u-agence">Agence</label>
                <select
                  id="u-agence"
                  value={formState.agence_code}
                  onChange={(e) => setFormState((p) => ({ ...p, agence_code: e.target.value }))}
                >
                  <option value="">— Aucune agence —</option>
                  {(options.agences || []).map((a) => (
                    <option key={a.code} value={a.code}>{a.libelle}</option>
                  ))}
                </select>
              </div>
            </div>

            <div className="form-row">
              <div>
                <label htmlFor="u-service">Service</label>
                <select
                  id="u-service"
                  value={formState.service_code}
                  onChange={(e) => setFormState((p) => ({ ...p, service_code: e.target.value }))}
                >
                  <option value="">— Aucun service —</option>
                  {(options.services || []).map((s) => (
                    <option key={s.code} value={s.code}>{s.libelle}</option>
                  ))}
                </select>
              </div>
              <div>
                <label htmlFor="u-zone">Zone d’affectation</label>
                <select
                  id="u-zone"
                  value={formState.zone_code}
                  onChange={(e) => setFormState((p) => ({ ...p, zone_code: e.target.value }))}
                >
                  <option value="">— Aucune zone —</option>
                  {(options.zones || []).map((z) => (
                    <option key={z.code} value={z.code}>{z.libelle}</option>
                  ))}
                </select>
              </div>
            </div>

            <div className="form-row">
              <div>
                <label htmlFor="u-poste">Poste</label>
                <input
                  id="u-poste"
                  value={formState.poste_libelle}
                  onChange={(e) => setFormState((p) => ({ ...p, poste_libelle: e.target.value }))}
                  placeholder="Intitulé du poste"
                />
              </div>
              <div>
                <label htmlFor="u-password">
                  {editingUser ? 'Nouveau mot de passe (optionnel)' : 'Mot de passe initial'}
                </label>
                <div className="password-input-wrap">
                  <input
                    id="u-password"
                    type={showPassword ? 'text' : 'password'}
                    value={formState.password}
                    onChange={(e) => setFormState((p) => ({ ...p, password: e.target.value }))}
                    placeholder={editingUser ? 'Laisser vide pour ne pas modifier' : 'Min. 8 car., maj, chiffre, spécial'}
                    required={!editingUser}
                    style={{ paddingLeft: 12 }}
                  />
                  <button
                    type="button"
                    className="password-toggle-btn"
                    onClick={() => setShowPassword((v) => !v)}
                    aria-label="Afficher ou masquer"
                  >
                    {showPassword ? <EyeOff size={15} /> : <Eye size={15} />}
                  </button>
                </div>
                <button
                  type="button"
                  className="forgot-password-link"
                  style={{ marginTop: 4 }}
                  onClick={() => {
                    setFormState((p) => ({ ...p, password: generateStrongPassword() }));
                    setShowPassword(true);
                  }}
                >
                  Générer un mot de passe sécurisé
                </button>
              </div>
            </div>

            <div className="modal-actions" style={{ marginTop: 18 }}>
              <button type="button" className="button button-quiet" onClick={closeModal}>
                Annuler
              </button>
              <button type="submit" className="button button-primary" disabled={saving}>
                {saving ? 'Enregistrement...' : editingUser ? 'Mettre à jour' : 'Créer le compte'}
              </button>
            </div>
          </form>
        </Modal>
      )}

      {/* Modale Fiche Utilisateur */}
      {selectedUser && (
        <Modal title={`Fiche utilisateur · ${selectedUser.nom}`} onClose={() => setSelectedUser(null)}>
          <div className="detail-grid">
            <div><span>NOM COMPLET</span><b>{selectedUser.nom}</b></div>
            <div><span>E-MAIL</span><b>{selectedUser.email}</b></div>
            <div><span>MATRICULE</span><b>{selectedUser.matricule || '—'}</b></div>
            <div><span>RÔLE</span><b>{selectedUser.role_libelle || '—'}</b></div>
            <div><span>DIRECTION</span><b>{selectedUser.direction_libelle || '—'}</b></div>
            <div><span>AGENCE</span><b>{selectedUser.agence_libelle || '—'}</b></div>
            <div><span>SERVICE</span><b>{selectedUser.service_libelle || '—'}</b></div>
            <div><span>ZONE</span><b>{selectedUser.zone_libelle || '—'}</b></div>
            <div><span>POSTE</span><b>{selectedUser.poste_libelle || '—'}</b></div>
            <div><span>STATUT</span><b>{STATUT_LABELS[selectedUser.statut] || selectedUser.statut}</b></div>
            <div>
              <span>DERNIER ACCÈS</span>
              <b>{selectedUser.dernier_acces ? new Date(selectedUser.dernier_acces).toLocaleString('fr-FR') : 'Jamais connecté'}</b>
            </div>
          </div>
          <div className="modal-actions" style={{ marginTop: 18 }}>
            <button type="button" className="button button-quiet" onClick={() => setSelectedUser(null)}>
              Fermer
            </button>
            <button
              type="button"
              className="button button-primary"
              onClick={() => {
                const u = selectedUser;
                setSelectedUser(null);
                openEditModal(u);
              }}
            >
              <Pencil size={14} /> Modifier ce compte
            </button>
          </div>
        </Modal>
      )}
    </>
  );
}
