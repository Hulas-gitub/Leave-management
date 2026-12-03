'use client';
import { useCallback, useEffect, useState } from 'react';
import { useNavigate } from 'react-router-dom';
import {
  Activity,
  ArrowRight,
  Building2,
  Clock3,
  Fingerprint,
  RefreshCw,
  ShieldAlert,
  ShieldCheck,
  Users,
} from 'lucide-react';
import {
  Area,
  AreaChart,
  Bar,
  BarChart,
  CartesianGrid,
  Cell,
  Legend,
  Pie,
  PieChart,
  ResponsiveContainer,
  Tooltip,
  XAxis,
  YAxis,
} from 'recharts';
import { PageTitle, StatCard, Status } from '@/Component/ComposantsCommuns';
import { fetchAdminVueGlobale } from '@/api/admin/vueGlobale';
import { extractApiError } from '@/api/auth';
import { useLeave } from '@/utils/LeaveContext';
import { useDocumentTitle } from '@/utils/useDocumentTitle';

const LIVE_SYNC_INTERVAL_MS = 15000;

const tooltipStyles = {
  contentStyle: {
    background: 'var(--surface)',
    border: '1px solid var(--line)',
    borderRadius: '10px',
    color: 'var(--ink)',
    fontSize: '12px',
  },
  labelStyle: { color: 'var(--muted)', marginBottom: '4px', fontSize: '11px' },
};

export default function VueGlobaleAdmin() {
  useDocumentTitle('Santé du système · Administration');
  const { notify } = useLeave();
  const navigate = useNavigate();

  const [loading, setLoading] = useState(true);
  const [syncing, setSyncing] = useState(false);
  const [lastSyncedAt, setLastSyncedAt] = useState(null);
  const [dashboard, setDashboard] = useState({
    kpis: {
      db_connected: true,
      db_latency_ms: 0,
      utilisateurs_total: 0,
      utilisateurs_actifs: 0,
      utilisateurs_verrouilles: 0,
      utilisateurs_desactives: 0,
      utilisateurs_mdp_expire: 0,
      sessions_actives: 0,
      echecs_24h: 0,
      sauvegarde_statut: 'aucune',
      sauvegarde_date: null,
    },
    organisation: { directions: 0, agences: 0, services: 0, zones: 0 },
    statistiques_annee: { annee: new Date().getFullYear(), agents_total: 0, demandes_annee: 0, agents_en_conge: 0 },
    agents_repartition: { direction: 0, service: 0, zone: 0 },
    disponibilite_7j: [],
    connexions_7j: [],
    repartition_roles: [],
    taches_planifiees: [],
    derniers_audits: [],
  });

  const loadDashboard = useCallback(async ({ silent = false } = {}) => {
    if (silent) setSyncing(true);
    else setLoading(true);

    try {
      const res = await fetchAdminVueGlobale();
      setDashboard({
        kpis: res.kpis || {},
        organisation: res.organisation || { directions: 0, agences: 0, services: 0, zones: 0 },
        statistiques_annee: res.statistiques_annee || { annee: new Date().getFullYear(), agents_total: 0, demandes_annee: 0, agents_en_conge: 0 },
        agents_repartition: res.agents_repartition || { direction: 0, service: 0, zone: 0 },
        disponibilite_7j: res.disponibilite_7j || [],
        connexions_7j: res.connexions_7j || [],
        repartition_roles: res.repartition_roles || [],
        taches_planifiees: res.taches_planifiees || [],
        derniers_audits: res.derniers_audits || [],
      });
      setLastSyncedAt(new Date());
    } catch (err) {
      if (!silent) {
        notify(extractApiError(err, 'Impossible de charger les indicateurs système.'), 'error');
      }
    } finally {
      setLoading(false);
      setSyncing(false);
    }
  }, [notify]);

  useEffect(() => {
    loadDashboard();
    const timer = setInterval(() => loadDashboard({ silent: true }), LIVE_SYNC_INTERVAL_MS);
    const onFocus = () => loadDashboard({ silent: true });
    window.addEventListener('focus', onFocus);
    return () => {
      clearInterval(timer);
      window.removeEventListener('focus', onFocus);
    };
  }, [loadDashboard]);

  const {
    kpis,
    organisation,
    statistiques_annee: statsAnnee,
    agents_repartition: agentsRepartition,
    disponibilite_7j: disponibilite7j,
    repartition_roles: rolesData,
    taches_planifiees: tasks,
    derniers_audits: audits,
  } = dashboard;

  const pieData = [
    { name: 'Agents dans la plateforme', value: statsAnnee?.agents_total ?? 0, color: '#ec4899' },
    { name: `Demandes de congé (${statsAnnee?.annee ?? new Date().getFullYear()})`, value: statsAnnee?.demandes_annee ?? 0, color: '#0284c7' },
    { name: `Agents en congé (${statsAnnee?.annee ?? new Date().getFullYear()})`, value: statsAnnee?.agents_en_conge ?? 0, color: '#d97706' },
  ];

  const repartitionPieData = [
    { name: 'Direction', value: agentsRepartition?.direction ?? 0, color: '#087a3b' },
    { name: 'Service', value: agentsRepartition?.service ?? 0, color: '#0284c7' },
    { name: 'Zone', value: agentsRepartition?.zone ?? 0, color: '#d97706' },
  ];

  return (
    <>
      <PageTitle
        eyebrow="SUPERVISION TECHNIQUE · TEMPS RÉEL"
        title="Santé du système"
        subtitle="Indicateurs réels d’accès, de sécurité, de disponibilité et de référentiels."
        action={
          <button
            type="button"
            className="button button-quiet button-small"
            onClick={() => loadDashboard({ silent: true })}
          >
            <RefreshCw size={14} className={syncing ? 'spin' : ''} /> Actualiser
          </button>
        }
      />

      <div className="system-banner">
        <span><Activity size={19} /></span>
        <div>
          <b>
            {kpis.db_connected
              ? 'Tous les services Laravel & MariaDB sont opérationnels'
              : 'Connexion à la base de données dégradée'}
          </b>
          <small>
            Latence base de données : {kpis.db_latency_ms ?? 0} ms
            {lastSyncedAt
              ? ` · Synchronisé à ${lastSyncedAt.toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit', second: '2-digit' })}`
              : ''}
          </small>
        </div>
      </div>

      {/* 4 KPI principaux connectés à Laravel */}
      <div className="stats-grid">
        <StatCard
          label="Utilisateurs actifs"
          value={loading ? '—' : `${kpis.utilisateurs_actifs ?? 0} / ${kpis.utilisateurs_total ?? 0}`}
          note={`${kpis.utilisateurs_verrouilles ?? 0} verrouillé(s) · ${kpis.utilisateurs_mdp_expire ?? 0} mdp expiré(s)`}
          icon={<Users size={18} />}
          tone="green"
        />
        <StatCard
          label="Sessions actives"
          value={loading ? '—' : String(kpis.sessions_actives ?? 0)}
          note="Jetons Sanctum en cours"
          icon={<Clock3 size={18} />}
          tone="lavender"
        />
        <StatCard
          label="Échecs connexion (24h)"
          value={loading ? '—' : String(kpis.echecs_24h ?? 0)}
          note="Tentatives erronées ou bloquées"
          icon={<ShieldAlert size={18} />}
          tone="rose"
        />
        <StatCard
          label="Latence Base de données"
          value={loading ? '—' : `${kpis.db_latency_ms ?? 0} ms`}
          note={kpis.sauvegarde_statut === 'reussie' ? 'Dernière sauvegarde réussie' : 'Surveillance temps réel'}
          icon={<Activity size={18} />}
          tone="amber"
        />
      </div>

      {/* Graphique 1 : Diagramme circulaire + Agents par direction/service/zone sur la même carte */}
      <section className="card admin-health-card" aria-labelledby="admin-pie-title">
        <div
          style={{
            display: 'grid',
            gridTemplateColumns: 'repeat(auto-fit, minmax(300px, 1fr))',
            gap: 24,
            alignItems: 'start',
          }}
        >
          {/* Colonne gauche : Diagramme circulaire (année en cours) */}
          <div>
            <div className="admin-health-header" style={{ marginBottom: 10 }}>
              <div>
                <span className="card-kicker">SYNTHÈSE PLATEFORME · ANNÉE {statsAnnee?.annee ?? new Date().getFullYear()}</span>
                <h2 id="admin-pie-title">Agents, demandes & congés</h2>
                <p>Année en cours · données temps réel.</p>
              </div>
            </div>

            <div className="stats-inline" style={{ marginBottom: 8 }}>
              <span><b>{statsAnnee?.agents_total ?? 0}</b> agent(s)</span>
              <span><b>{statsAnnee?.demandes_annee ?? 0}</b> demande(s)</span>
              <span><b>{statsAnnee?.agents_en_conge ?? 0}</b> en congé</span>
            </div>

            <ResponsiveContainer width="100%" height={225} className="admin-health-plot">
              <PieChart>
                <Pie
                  data={pieData}
                  dataKey="value"
                  nameKey="name"
                  cx="50%"
                  cy="50%"
                  innerRadius={52}
                  outerRadius={82}
                  paddingAngle={3}
                >
                  {pieData.map((entry) => (
                    <Cell key={entry.name} fill={entry.color} />
                  ))}
                </Pie>
                <Tooltip {...tooltipStyles} />
                <Legend wrapperStyle={{ fontSize: '11px' }} />
              </PieChart>
            </ResponsiveContainer>
          </div>

          {/* Colonne droite : Agents par direction, service et zone */}
          <div>
            <div className="admin-health-header" style={{ marginBottom: 10 }}>
              <div>
                <span className="card-kicker">RÉPARTITION DES EFFECTIFS</span>
                <h2>Agents par direction, service & zone</h2>
                <p>Répartition des effectifs actifs · données temps réel.</p>
              </div>
            </div>

            <div className="stats-inline" style={{ marginBottom: 8 }}>
              <span><b>{agentsRepartition?.direction ?? 0}</b> direction</span>
              <span><b>{agentsRepartition?.service ?? 0}</b> service</span>
              <span><b>{agentsRepartition?.zone ?? 0}</b> zone</span>
            </div>

            <ResponsiveContainer width="100%" height={225} className="admin-health-plot">
              <PieChart>
                <Pie
                  data={repartitionPieData}
                  dataKey="value"
                  nameKey="name"
                  cx="50%"
                  cy="50%"
                  innerRadius={52}
                  outerRadius={82}
                  paddingAngle={3}
                >
                  {repartitionPieData.map((entry) => (
                    <Cell key={entry.name} fill={entry.color} />
                  ))}
                </Pie>
                <Tooltip {...tooltipStyles} />
                <Legend wrapperStyle={{ fontSize: '11px' }} />
              </PieChart>
            </ResponsiveContainer>
          </div>
        </div>
      </section>

      {/* Graphique 2 : Répartition par rôle + Référentiels organisationnels */}
      <div className="planning-lower">
        <section className="card" style={{ padding: 20 }}>
          <div className="section-head">
            <div>
              <h2>Répartition des comptes par rôle</h2>
              <p>Nombre d’utilisateurs actifs par profil d’accès</p>
            </div>
            <button
              type="button"
              className="button button-quiet button-small"
              onClick={() => navigate('/Navigation/Admin/Utilisateurs')}
            >
              Utilisateurs <ArrowRight size={14} />
            </button>
          </div>

          <ResponsiveContainer width="100%" height={220} className="admin-health-plot">
            <BarChart data={rolesData} margin={{ top: 8, right: 8, left: -16, bottom: 0 }}>
              <CartesianGrid vertical={false} strokeDasharray="4 4" />
              <XAxis dataKey="code" axisLine={false} tickLine={false} tickMargin={8} />
              <YAxis allowDecimals={false} axisLine={false} tickLine={false} />
              <Tooltip
                {...tooltipStyles}
                labelFormatter={(code) => rolesData.find((r) => r.code === code)?.libelle || code}
              />
              <Bar dataKey="total" name="Comptes" fill="var(--color-availability)" radius={[5, 5, 0, 0]} />
            </BarChart>
          </ResponsiveContainer>
        </section>

        <section className="card" style={{ padding: 20 }}>
          <div className="section-head">
            <div>
              <h2>Structure organisationnelle</h2>
              <p>Référentiels actifs disponibles pour les affectations</p>
            </div>
            <button
              type="button"
              className="button button-quiet button-small"
              onClick={() => navigate('/Navigation/Admin/Organisation')}
            >
              Gérer <ArrowRight size={14} />
            </button>
          </div>

          {[
            ['Directions actives', organisation.directions ?? 0],
            ['Agences actives', organisation.agences ?? 0],
            ['Services actifs', organisation.services ?? 0],
            ['Zones d’affectation actives', organisation.zones ?? 0],
          ].map(([label, count]) => (
            <div className="history-row" key={label}>
              <Building2 size={16} style={{ color: 'var(--color-availability)' }} />
              <span><b>{label}</b><small>Référentiel actif</small></span>
              <strong style={{ fontSize: 16 }}>{count}</strong>
            </div>
          ))}
        </section>
      </div>

      {/* Tâches planifiées & Derniers événements d'audit */}
      <div className="planning-lower" style={{ marginTop: 16 }}>
        <section className="card">
          <div className="section-head">
            <div>
              <h2>Tâches planifiées</h2>
              <p>Automatisations système configurées en base</p>
            </div>
          </div>
          {tasks.length === 0 ? (
            <p className="muted">Aucune tâche planifiée enregistrée.</p>
          ) : (
            tasks.slice(0, 6).map((task) => (
              <div className="history-row" key={task.code}>
                <span className="service-live" />
                <span>
                  <b>{task.libelle}</b>
                  <small>Fréquence : {task.frequence}</small>
                </span>
                <Status status={task.actif ? 'Opérationnel' : 'Inactif'} />
              </div>
            ))
          )}
        </section>

        <section className="card">
          <div className="section-head">
            <div>
              <h2>Derniers événements d’audit</h2>
              <p>Journalisation des opérations sensibles</p>
            </div>
            <button
              type="button"
              className="button button-quiet button-small"
              onClick={() => navigate('/Navigation/Admin/JournalAudit')}
            >
              Journal complet <ArrowRight size={14} />
            </button>
          </div>
          {audits.length === 0 ? (
            <p className="muted">Aucun événement enregistré pour le moment.</p>
          ) : (
            audits.map((entry) => (
              <div className="history-row" key={entry.id}>
                <Fingerprint size={15} style={{ color: 'var(--muted)' }} />
                <span>
                  <b>{entry.action}</b>
                  <small>
                    {entry.acteur} ({entry.role})
                    {entry.horodatage
                      ? ` · ${new Date(entry.horodatage).toLocaleString('fr-FR', { day: '2-digit', month: '2-digit', hour: '2-digit', minute: '2-digit' })}`
                      : ''}
                  </small>
                </span>
              </div>
            ))
          )}
        </section>
      </div>

      {/* Graphique en dernier en bas : Disponibilité de la plateforme */}
      <section className="card admin-health-card" style={{ marginTop: 16 }} aria-labelledby="admin-health-title">
        <div className="admin-health-header">
          <div>
            <span className="card-kicker">SURVEILLANCE · 7 DERNIERS JOURS</span>
            <h2 id="admin-health-title">Disponibilité de la plateforme</h2>
            <p>Contrôles quotidiens · calculés en temps réel depuis la base Laravel.</p>
          </div>
          <div className="admin-health-latency" aria-label={`Temps de réponse médian : ${kpis.db_latency_ms ?? 0} millisecondes`}>
            <strong>{kpis.db_latency_ms ?? 0} <span>ms</span></strong>
            <small>temps de réponse DB</small>
          </div>
        </div>

        <ResponsiveContainer
          width="100%"
          height={180}
          className="admin-health-plot"
          role="group"
          aria-label="Graphique de disponibilité de la plateforme sur les sept derniers jours"
        >
          <AreaChart data={disponibilite7j} accessibilityLayer margin={{ top: 10, right: 12, left: 8, bottom: 0 }}>
            <defs>
              <linearGradient id="admin-availability-fill" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0%" stopColor="var(--color-availability)" stopOpacity={0.28} />
                <stop offset="100%" stopColor="var(--color-availability)" stopOpacity={0.02} />
              </linearGradient>
            </defs>
            <CartesianGrid vertical={false} strokeDasharray="4 4" />
            <XAxis dataKey="day" axisLine={false} tickLine={false} tickMargin={10} interval={0} />
            <YAxis domain={[99.85, 100]} hide />
            <Tooltip
              cursor={{ stroke: 'var(--border)', strokeWidth: 1 }}
              {...tooltipStyles}
              itemStyle={{ color: 'var(--color-availability)', fontWeight: 600 }}
              labelFormatter={(_, payload) => payload?.[0]?.payload?.label || ''}
              formatter={(val) => [
                <span style={{ fontWeight: 600 }}>{Number(val).toFixed(2)} %</span>,
                'Disponibilité',
              ]}
            />
            <Area
              type="monotone"
              dataKey="availability"
              stroke="var(--color-availability)"
              strokeWidth={2.4}
              fill="url(#admin-availability-fill)"
              dot={{ r: 3.5, fill: 'var(--color-availability)', stroke: 'var(--surface)', strokeWidth: 1.5 }}
              activeDot={{ r: 5.5, fill: 'var(--color-availability)', stroke: 'var(--surface)', strokeWidth: 2 }}
            />
          </AreaChart>
        </ResponsiveContainer>
      </section>

      <div className="bottom-insight">
        <span className="insight-icon"><ShieldCheck size={17} /></span>
        <div>
          <b>Accès strictement limité à l’administration technique.</b>
          <span>Aucun accès aux pièces RH, aux dossiers médicaux ou aux décisions de congé.</span>
        </div>
        <button className="text-button" onClick={() => navigate('/Navigation/Admin/JournalAudit')}>
          Journal technique <ArrowRight size={15} />
        </button>
      </div>
    </>
  );
}
