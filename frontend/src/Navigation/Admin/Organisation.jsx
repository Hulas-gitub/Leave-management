'use client';
import { useCallback, useEffect, useMemo, useState } from 'react';
import { Building2, ChevronLeft, ChevronRight, MapPin, Plus, CheckCircle2, Ban, Trash2, Pencil, Search, RefreshCw } from 'lucide-react';
import { Modal, PageTitle, Status } from '@/Component/ComposantsCommuns';
import { useLeave } from '@/utils/LeaveContext';
import { useDocumentTitle } from '@/utils/useDocumentTitle';
import { extractApiError } from '@/api/auth';
import {
  createUnite,
  createZone,
  deleteUnite,
  fetchAdminOrganisation,
  updateUnite,
  updateZone,
} from '@/api/admin/organisation';

const TABS = [
  { id: 'direction', label: 'Directions', singular: 'une direction', icon: Building2 },
  { id: 'agence', label: 'Agences', singular: 'une agence', icon: Building2 },
  { id: 'service', label: 'Services', singular: 'un service', icon: Building2 },
  { id: 'zone', label: 'Zones d’affectation', singular: 'une zone', icon: MapPin },
];

const LIVE_SYNC_INTERVAL_MS = 15000;
const ITEMS_PER_PAGE = 10;

export default function OrganisationAdmin() {
  useDocumentTitle('Directions, agences, services & zones · Administration');
  const { notify, confirmAction } = useLeave();

  const [activeTab, setActiveTab] = useState('direction');
  const [loading, setLoading] = useState(true);
  const [syncing, setSyncing] = useState(false);
  const [saving, setSaving] = useState(false);
  const [search, setSearch] = useState('');
  const [page, setPage] = useState(1);
  const [lastSyncedAt, setLastSyncedAt] = useState(null);

  const [data, setData] = useState({
    directions: [],
    agences: [],
    services: [],
    zones: [],
  });

  // Modale création / modification
  const [modalOpen, setModalOpen] = useState(false);
  const [editingItem, setEditingItem] = useState(null);
  const [uniteForm, setUniteForm] = useState({ code: '', libelle: '', parent_code: '', ordre_affichage: 0 });
  const [zoneForm, setZoneForm] = useState({ code: '', libelle: '', ordre_affichage: 0 });

  const currentTabMeta = TABS.find((t) => t.id === activeTab) || TABS[0];
  const isUniteTab = ['direction', 'agence', 'service'].includes(activeTab);
  const needsUniteCode = activeTab === 'direction';

  const loadData = useCallback(async ({ silent = false } = {}) => {
    if (silent) {
      setSyncing(true);
    } else {
      setLoading(true);
    }
    try {
      const res = await fetchAdminOrganisation();
      setData({
        directions: res.directions || [],
        agences: res.agences || [],
        services: res.services || [],
        zones: res.zones || [],
      });
      setLastSyncedAt(new Date());
    } catch (err) {
      if (!silent) {
        notify(extractApiError(err, 'Impossible de charger les référentiels organisationnels.'), 'error');
      }
    } finally {
      setLoading(false);
      setSyncing(false);
    }
  }, [notify]);

  // Chargement initial + synchronisation temps réel côté frontend (polling + focus fenêtre)
  useEffect(() => {
    loadData();
    const timer = setInterval(() => {
      loadData({ silent: true });
    }, LIVE_SYNC_INTERVAL_MS);

    const handleFocus = () => loadData({ silent: true });
    window.addEventListener('focus', handleFocus);

    return () => {
      clearInterval(timer);
      window.removeEventListener('focus', handleFocus);
    };
  }, [loadData]);

  const openCreateModal = () => {
    setEditingItem(null);
    setUniteForm({ code: '', libelle: '', parent_code: '', ordre_affichage: 0 });
    setZoneForm({ code: '', libelle: '', ordre_affichage: 0 });
    setModalOpen(true);
  };

  const openEditModal = (item) => {
    setEditingItem(item);
    if (isUniteTab) {
      setUniteForm({
        code: item.code,
        libelle: item.libelle,
        parent_code: item.parent_code || '',
        ordre_affichage: item.ordre_affichage ?? 0,
      });
    } else {
      setZoneForm({
        code: item.code,
        libelle: item.libelle,
        ordre_affichage: item.ordre_affichage ?? 0,
      });
    }
    setModalOpen(true);
  };

  const closeModal = () => {
    setModalOpen(false);
    setEditingItem(null);
  };

  const handleTabChange = (tabId) => {
    setActiveTab(tabId);
    setSearch('');
    setPage(1);
    closeModal();
  };

  const handleSubmitModal = async (e) => {
    e.preventDefault();
    setSaving(true);
    try {
      if (isUniteTab) {
        if (editingItem) {
          const payload = {
            libelle: uniteForm.libelle.trim(),
            parent_code: uniteForm.parent_code || null,
            ordre_affichage: editingItem.ordre_affichage ?? 0,
            actif: editingItem.actif,
          };
          if (needsUniteCode) {
            payload.code = uniteForm.code.trim().toUpperCase();
          }
          const res = await updateUnite(editingItem.code, payload);
          notify(res?.message || 'Unité mise à jour avec succès.', 'success');
        } else {
          const payload = {
            type: activeTab,
            libelle: uniteForm.libelle.trim(),
            parent_code: uniteForm.parent_code || null,
          };
          if (needsUniteCode) {
            payload.code = uniteForm.code.trim().toUpperCase();
          }
          const res = await createUnite(payload);
          notify(res?.message || 'Unité créée avec succès.', 'success');
        }
      } else {
        if (editingItem) {
          const res = await updateZone(editingItem.code, {
            code: zoneForm.code.trim().toUpperCase(),
            libelle: zoneForm.libelle.trim(),
            ordre_affichage: editingItem.ordre_affichage ?? 0,
            actif: editingItem.actif,
          });
          notify(res?.message || 'Zone d’affectation mise à jour avec succès.', 'success');
        } else {
          const res = await createZone({
            code: zoneForm.code.trim().toUpperCase(),
            libelle: zoneForm.libelle.trim(),
          });
          notify(res?.message || 'Zone d’affectation créée avec succès.', 'success');
        }
      }
      closeModal();
      await loadData({ silent: true });
    } catch (err) {
      notify(extractApiError(err, 'Erreur lors de l’enregistrement.'), 'error');
    } finally {
      setSaving(false);
    }
  };

  const handleToggleUnite = async (item) => {
    const ok = await confirmAction({
      message: item.actif
        ? `Êtes-vous sûr de vouloir désactiver « ${item.libelle} » ?`
        : `Êtes-vous sûr de vouloir activer « ${item.libelle} » ?`,
      confirmLabel: item.actif ? 'Désactiver' : 'Activer',
      tone: 'warning',
    });
    if (!ok) return;

    try {
      const res = await updateUnite(item.code, {
        libelle: item.libelle,
        parent_code: item.parent_code,
        ordre_affichage: item.ordre_affichage,
        actif: !item.actif,
      });
      notify(res?.message || `Statut de « ${item.libelle} » mis à jour.`, 'success');
      await loadData({ silent: true });
    } catch (err) {
      notify(extractApiError(err, 'Impossible de modifier le statut.'), 'error');
    }
  };

  const handleDeleteUnite = async (item) => {
    const ok = await confirmAction({
      message: `Êtes-vous sûr de vouloir supprimer / archiver « ${item.libelle} » ?`,
      confirmLabel: 'Supprimer',
      tone: 'danger',
    });
    if (!ok) return;

    try {
      const res = await deleteUnite(item.code);
      notify(res?.message || 'Unité archivée avec succès.', 'success');
      await loadData({ silent: true });
    } catch (err) {
      notify(extractApiError(err, 'Suppression impossible.'), 'error');
    }
  };

  const handleToggleZone = async (zone) => {
    const ok = await confirmAction({
      message: zone.actif
        ? `Êtes-vous sûr de vouloir désactiver la zone « ${zone.libelle} » ?`
        : `Êtes-vous sûr de vouloir activer la zone « ${zone.libelle} » ?`,
      confirmLabel: zone.actif ? 'Désactiver' : 'Activer',
      tone: 'warning',
    });
    if (!ok) return;

    try {
      const res = await updateZone(zone.code, {
        libelle: zone.libelle,
        ordre_affichage: zone.ordre_affichage,
        actif: !zone.actif,
      });
      notify(res?.message || `Zone « ${zone.libelle} » mise à jour.`, 'success');
      await loadData({ silent: true });
    } catch (err) {
      notify(extractApiError(err, 'Impossible de modifier la zone.'), 'error');
    }
  };

  const filteredUnites = useMemo(() => {
    const list = activeTab === 'direction'
      ? data.directions
      : activeTab === 'agence'
        ? data.agences
        : data.services;
    const q = search.trim().toLowerCase();
    if (!q) return list;
    return list.filter((u) => u.code.toLowerCase().includes(q) || u.libelle.toLowerCase().includes(q));
  }, [activeTab, data, search]);

  const filteredZones = useMemo(() => {
    const q = search.trim().toLowerCase();
    if (!q) return data.zones;
    return data.zones.filter((z) => z.code.toLowerCase().includes(q) || z.libelle.toLowerCase().includes(q));
  }, [data.zones, search]);

  const activeList = isUniteTab ? filteredUnites : filteredZones;
  const totalPages = Math.max(1, Math.ceil(activeList.length / ITEMS_PER_PAGE));
  const safePage = Math.min(page, totalPages);
  const pagedUnites = filteredUnites.slice((safePage - 1) * ITEMS_PER_PAGE, safePage * ITEMS_PER_PAGE);
  const pagedZones = filteredZones.slice((safePage - 1) * ITEMS_PER_PAGE, safePage * ITEMS_PER_PAGE);

  const parentChoices = activeTab === 'agence'
    ? data.directions
    : activeTab === 'service'
      ? [...data.directions, ...data.agences]
      : [];

  return (
    <>
      <PageTitle
        eyebrow="ADMINISTRATION · RÉFÉRENTIELS"
        title="Directions, agences, services & zones"
        subtitle="Créez et administrez la structure organisationnelle en temps réel."
        action={
          <button className="button button-primary" type="button" onClick={openCreateModal}>
            <Plus size={16} /> Ajouter {currentTabMeta.singular}
          </button>
        }
      />

      <div className="stats-inline">
        <span><b>{data.directions.length}</b> direction(s)</span>
        <span><b>{data.agences.length}</b> agence(s)</span>
        <span><b>{data.services.length}</b> service(s)</span>
        <span><b>{data.zones.length}</b> zone(s)</span>
        <span style={{ marginLeft: 'auto', display: 'inline-flex', alignItems: 'center', gap: 6 }}>
          <RefreshCw size={12} className={syncing ? 'spin' : ''} />
          {lastSyncedAt
            ? `Temps réel · ${lastSyncedAt.toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit', second: '2-digit' })}`
            : 'Synchronisation...'}
        </span>
      </div>

      <div className="profile-tabs" role="tablist" aria-label="Catégories organisationnelles" style={{ marginBottom: 16 }}>
        {TABS.map((t) => {
          const Icon = t.icon;
          return (
            <button
              key={t.id}
              type="button"
              role="tab"
              aria-selected={activeTab === t.id}
              className={activeTab === t.id ? 'active' : ''}
              onClick={() => handleTabChange(t.id)}
              style={{ display: 'inline-flex', alignItems: 'center', gap: 6 }}
            >
              <Icon size={14} />
              <span>{t.label}</span>
            </button>
          );
        })}
      </div>

      <section className="card list-card">
        <div className="list-controls">
          <div>
            <h2>{currentTabMeta.label}</h2>
            <p className="muted">Données synchronisées automatiquement avec le serveur.</p>
          </div>
          <div className="list-tools">
            <div className="password-input-wrap" style={{ minWidth: 230 }}>
              <Search size={14} className="input-icon-left" />
              <input
                type="search"
                value={search}
                onChange={(e) => {
                  setSearch(e.target.value);
                  setPage(1);
                }}
                placeholder={needsUniteCode || activeTab === 'zone' ? 'Rechercher par code ou libellé...' : 'Rechercher par libellé...'}
                aria-label="Rechercher dans le tableau"
                style={{ minHeight: 35, fontSize: 11 }}
              />
            </div>
            <button
              type="button"
              className="button button-quiet button-small"
              onClick={() => loadData({ silent: true })}
              title="Actualiser maintenant"
            >
              <RefreshCw size={14} /> Actualiser
            </button>
            <button className="button button-primary button-small" type="button" onClick={openCreateModal}>
              <Plus size={14} /> Ajouter
            </button>
          </div>
        </div>

        <div className="table-scroll">
          {loading ? (
            <p className="muted" style={{ padding: 16 }}>Chargement des données...</p>
          ) : isUniteTab ? (
            filteredUnites.length === 0 ? (
              <p className="muted" style={{ padding: 16 }}>Aucun élément trouvé.</p>
            ) : (
              <table className="data-table">
                <thead>
                  <tr>
                    {needsUniteCode && <th>Code</th>}
                    <th>Libellé</th>
                    {activeTab !== 'direction' && <th>Rattachement</th>}
                    <th>Statut</th>
                    <th style={{ textAlign: 'right' }}>Actions</th>
                  </tr>
                </thead>
                <tbody>
                  {pagedUnites.map((item) => (
                    <tr key={item.code}>
                      {needsUniteCode && <td><code>{item.code}</code></td>}
                      <td><b>{item.libelle}</b></td>
                      {activeTab !== 'direction' && <td>{item.parent_code || '—'}</td>}
                      <td><Status status={item.actif ? 'Approuvée' : 'Refusée'} label={item.actif ? 'Actif' : 'Inactif'} /></td>
                      <td style={{ textAlign: 'right', whiteSpace: 'nowrap' }}>
                        <button
                          type="button"
                          className="button button-quiet button-small"
                          onClick={() => openEditModal(item)}
                          title="Modifier"
                          style={{ marginRight: 6 }}
                        >
                          <Pencil size={13} />
                        </button>
                        <button
                          type="button"
                          className="button button-quiet button-small"
                          onClick={() => handleToggleUnite(item)}
                          title={item.actif ? 'Désactiver' : 'Activer'}
                          style={{ marginRight: 6 }}
                        >
                          {item.actif ? <Ban size={13} /> : <CheckCircle2 size={13} />}
                        </button>
                        <button
                          type="button"
                          className="button button-quiet button-small"
                          onClick={() => handleDeleteUnite(item)}
                          title="Archiver"
                        >
                          <Trash2 size={13} />
                        </button>
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            )
          ) : filteredZones.length === 0 ? (
            <p className="muted" style={{ padding: 16 }}>Aucune zone trouvée.</p>
          ) : (
            <table className="data-table">
              <thead>
                <tr>
                  <th>Code</th>
                  <th>Libellé</th>
                  <th>Statut</th>
                  <th style={{ textAlign: 'right' }}>Actions</th>
                </tr>
              </thead>
              <tbody>
                {pagedZones.map((z) => (
                  <tr key={z.code}>
                    <td><code>{z.code}</code></td>
                    <td><b>{z.libelle}</b></td>
                    <td><Status status={z.actif ? 'Approuvée' : 'Refusée'} label={z.actif ? 'Active' : 'Inactive'} /></td>
                    <td style={{ textAlign: 'right', whiteSpace: 'nowrap' }}>
                      <button
                        type="button"
                        className="button button-quiet button-small"
                        onClick={() => openEditModal(z)}
                        title="Modifier"
                        style={{ marginRight: 6 }}
                      >
                        <Pencil size={13} />
                      </button>
                      <button
                        type="button"
                        className="button button-quiet button-small"
                        onClick={() => handleToggleZone(z)}
                        title={z.actif ? 'Désactiver' : 'Activer'}
                      >
                        {z.actif ? <Ban size={13} /> : <CheckCircle2 size={13} />}
                      </button>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          )}
        </div>

        {totalPages > 1 && (
          <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', padding: '12px 16px', borderTop: '1px solid var(--line)' }}>
            <span className="muted" style={{ fontSize: 11 }}>
              Page {safePage} sur {totalPages} · {activeList.length} élément(s) (10 par page)
            </span>
            <div style={{ display: 'flex', gap: 8 }}>
              <button
                type="button"
                className="button button-quiet button-small"
                disabled={safePage <= 1}
                onClick={() => setPage((p) => Math.max(1, p - 1))}
              >
                <ChevronLeft size={14} /> Précédent
              </button>
              <button
                type="button"
                className="button button-quiet button-small"
                disabled={safePage >= totalPages}
                onClick={() => setPage((p) => Math.min(totalPages, p + 1))}
              >
                Suivant <ChevronRight size={14} />
              </button>
            </div>
          </div>
        )}
      </section>

      {modalOpen && (
        <Modal
          title={editingItem ? `Modifier ${currentTabMeta.singular}` : `Ajouter ${currentTabMeta.singular}`}
          onClose={closeModal}
        >
          <form className="form-stack" onSubmit={handleSubmitModal}>
            {isUniteTab ? (
              <>
                {needsUniteCode && (
                  <>
                    <label htmlFor="modal-unite-code">Code (unique)</label>
                    <input
                      id="modal-unite-code"
                      value={uniteForm.code}
                      onChange={(e) => setUniteForm((p) => ({ ...p, code: e.target.value }))}
                      placeholder="Ex : DRH, DSI"
                      maxLength={30}
                      required
                    />
                  </>
                )}

                <label htmlFor="modal-unite-libelle">Libellé</label>
                <input
                  id="modal-unite-libelle"
                  value={uniteForm.libelle}
                  onChange={(e) => setUniteForm((p) => ({ ...p, libelle: e.target.value }))}
                  placeholder={activeTab === 'agence' ? 'Ex : Agence de Libreville' : activeTab === 'service' ? 'Ex : Service Informatique' : 'Nom complet'}
                  maxLength={150}
                  required
                  autoFocus
                />

                {parentChoices.length > 0 && (
                  <>
                    <label htmlFor="modal-unite-parent">Rattachement (optionnel)</label>
                    <select
                      id="modal-unite-parent"
                      value={uniteForm.parent_code}
                      onChange={(e) => setUniteForm((p) => ({ ...p, parent_code: e.target.value }))}
                    >
                      <option value="">— Aucun rattachement —</option>
                      {parentChoices
                        .filter((p) => p.code !== editingItem?.code)
                        .map((p) => (
                          <option key={p.code} value={p.code}>
                            {p.libelle} ({p.code})
                          </option>
                        ))}
                    </select>
                  </>
                )}
              </>
            ) : (
              <>
                <label htmlFor="modal-zone-code">Code zone</label>
                <input
                  id="modal-zone-code"
                  value={zoneForm.code}
                  onChange={(e) => setZoneForm((p) => ({ ...p, code: e.target.value }))}
                  placeholder="Ex : Z5"
                  maxLength={20}
                  required
                />

                <label htmlFor="modal-zone-libelle">Libellé</label>
                <input
                  id="modal-zone-libelle"
                  value={zoneForm.libelle}
                  onChange={(e) => setZoneForm((p) => ({ ...p, libelle: e.target.value }))}
                  placeholder="Ex : Zone Estuaire"
                  maxLength={100}
                  required
                  autoFocus
                />
              </>
            )}

            <div className="modal-actions" style={{ marginTop: 18 }}>
              <button type="button" className="button button-quiet" onClick={closeModal}>
                Annuler
              </button>
              <button type="submit" className="button button-primary" disabled={saving}>
                {saving ? 'Enregistrement...' : editingItem ? 'Mettre à jour' : 'Enregistrer'}
              </button>
            </div>
          </form>
        </Modal>
      )}
    </>
  );
}
