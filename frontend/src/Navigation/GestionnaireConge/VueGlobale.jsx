'use client';
import { useNavigate } from 'react-router-dom';
import { Activity, AlarmClock, CalendarDays, CheckCheck, FileCheck2, FileClock, Plus, ShieldCheck, Users, XCircle, ArrowRight } from 'lucide-react';
import { PageTitle, StatCard, Status, RequestTable } from '@/Component/ComposantsCommuns';
import { useLeave } from '@/utils/LeaveContext';
import { useDocumentTitle } from '@/utils/useDocumentTitle';

// Graphique annuel intégré
function YearChart() {
    const current = [106, 132, 115, 165, 185, 158, 202, 245, 178, 196, 221, 232];
    const prior = [74, 90, 97, 116, 126, 140, 161, 177, 148, 156, 175, 181];
    return (
        <div className="year-chart-wrap">
            <div className="chart-legend">
                <span><i className="legend-current" /> 2026</span>
                <span><i className="legend-prior" /> 2025</span>
                <span className="chart-unit">JOURS OUVRABLES</span>
            </div>
            <svg viewBox="0 0 700 212" className="year-chart" role="img" aria-label="Départs par mois">
                <g className="chart-grid">
                    {[0, 1, 2, 3, 4].map((i) => (
                        <g key={i}>
                            <line x1="44" x2="690" y1={174 - i * 38} y2={174 - i * 38} />
                            <text x="0" y={178 - i * 38}>{i * 70}</text>
                        </g>
                    ))}
                </g>
                {current.map((value, index) => {
                    const x = 52 + index * 53;
                    return (
                        <g key={index}>
                            <rect x={x} y={174 - value * 0.65} width="17" height={value * 0.65} rx="6" className="bar-current" />
                            <rect x={x + 20} y={174 - prior[index] * 0.65} width="14" height={prior[index] * 0.65} rx="5" className="bar-prior" />
                            <text x={x + 13} y="199" textAnchor="middle">
                                {['Jan', 'Fév', 'Mar', 'Avr', 'Mai', 'Juin', 'Juil', 'Août', 'Sep', 'Oct', 'Nov', 'Déc'][index]}
                            </text>
                        </g>
                    );
                })}
            </svg>
        </div>
    );
}

// Graphique par direction intégré
function DepartmentBars() {
    const items = [['Exploitation', 68, 124], ['Commercial', 42, 89], ['Technique', 35, 72], ['Support', 25, 54], ['Finance', 16, 35]];
    return (
        <div className="department-bars">
            {items.map(([name, value, width], index) => (
                <div className="department-row" key={name}>
                    <div><span>{name}</span><b>{value}</b></div>
                    <div className="department-track">
                        <i style={{ width: `${width}%` }} className={index === 0 ? 'department-highlight' : ''} />
                    </div>
                </div>
            ))}
        </div>
    );
}

// Graphique départs par jour de semaine intégré
function WeeklyStartsChart({ requests, month, year }) {
    const starts = Array(7).fill(0);
    requests.forEach((req) => {
        const date = new Date(`${req.start}T12:00:00`);
        if (date.getMonth() === month && date.getFullYear() === year) {
            starts[(date.getDay() + 6) % 7] += 1;
        }
    });
    const max = Math.max(...starts, 1);
    const labels = ['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'];
    return (
        <div className="week-bars" role="img">
            {starts.map((count, index) => (
                <div className="week-bar-item" key={labels[index]}>
                    <b>{count}</b>
                    <div className="week-bar-track">
                        <i style={{ height: `${Math.max(count ? (count / max) * 100 : 4, 4)}%` }} className={count === max ? 'week-bar-highlight' : ''} />
                    </div>
                    <span>{labels[index]}</span>
                </div>
            ))}
        </div>
    );
}

// Jauge de traitement final intégrée
function DecisionGauge({ requests }) {
    const approved = requests.filter((r) => r.status === 'Approuvée').length;
    const declined = requests.filter((r) => r.status === 'Refusée').length;
    const waiting = requests.length - approved - declined;
    const rate = requests.length ? Math.round(((approved + declined) / requests.length) * 100) : 0;
    const arcLength = 251.3;
    return (
        <div className="decision-gauge">
            <div className="gauge-visual">
                <svg viewBox="0 0 200 116">
                    <path d="M 20 100 A 80 80 0 0 1 180 100" className="gauge-track" />
                    <path d="M 20 100 A 80 80 0 0 1 180 100" className="gauge-value" style={{ strokeDasharray: `${(rate / 100) * arcLength} ${arcLength}` }} />
                </svg>
                <div className="gauge-label">
                    <strong>{rate}%</strong>
                    <span>traitées</span>
                </div>
            </div>
            <div className="gauge-breakdown">
                <span><i className="gauge-approved" />Approuvées <b>{approved}</b></span>
                <span><i className="gauge-declined" />Refusées <b>{declined}</b></span>
                <span><i className="gauge-pending" />En cours <b>{waiting}</b></span>
            </div>
        </div>
    );
}

export default function VueGlobaleGestionnaire() {
    useDocumentTitle('Vue d’ensemble · Gestionnaire des congés');
    const { requests, agents, month, year, setModal, setSelected } = useLeave();
    const navigate = useNavigate();

    const waiting = requests.filter((r) => r.status.includes('niveau 1') || r.status.includes('attente'));
    const approvedCount = requests.filter((r) => r.status === 'Approuvée').length;
    const declinedCount = requests.filter((r) => r.status === 'Refusée').length;
    const lowBalanceCount = agents.filter((a) => a.balance <= 5).length;
    const monthDepartures = requests.filter((r) => {
        const d = new Date(`${r.start}T12:00:00`);
        return d.getMonth() === month && d.getFullYear() === year;
    }).length;

    return (
        <>
            <PageTitle
                eyebrow="ESPACE GESTIONNAIRE"
                title="La gestion des congés, en un coup d’œil"
                subtitle="Suivez les demandes, les soldes et les départs planifiés de vos équipes."
                action={
                    <button className="button button-primary" onClick={() => setModal('request')}>
                        <Plus size={17} /> Nouvelle demande
                    </button>
                }
            />

            <div className="stats-grid role-kpi-grid">
                <StatCard label="Dossiers à instruire" value={String(waiting.length).padStart(2, '0')} note="À vérifier avant instruction" icon={<FileClock size={18} />} tone="green" />
                <StatCard label="Agents suivis" value={agents.length.toLocaleString('fr-FR')} note="Effectif sous votre gestion" icon={<Users size={18} />} tone="lavender" />
                <StatCard label={`Départs en ${new Date(year, month, 1).toLocaleDateString('fr-FR', { month: 'long' })}`} value={String(monthDepartures).padStart(2, '0')} note="Départs prévus ce mois" icon={<CalendarDays size={18} />} tone="amber" />
                <StatCard label="Demandes refusées" value={String(declinedCount).padStart(2, '0')} note="Dossiers refusés" icon={<XCircle size={18} />} tone="rose" />
                <StatCard label="Demandes approuvées" value={String(approvedCount).padStart(2, '0')} note="Dossiers validés" icon={<CheckCheck size={18} />} tone="green" />
                <StatCard label="Soldes bas" value={String(lowBalanceCount).padStart(2, '0')} note="Agents avec 5 jours ou moins" icon={<AlarmClock size={18} />} tone="amber" />
            </div>

            <div className="dashboard-grid">
                <section className="card chart-card">
                    <div className="section-head">
                        <div>
                            <span className="card-kicker">TENDANCE ANNUELLE</span>
                            <h2>Départs en congé</h2>
                            <p>Volume de jours ouvrables · 2026</p>
                        </div>
                    </div>
                    <YearChart />
                </section>

                <section className="card department-card">
                    <div className="section-head">
                        <div>
                            <span className="card-kicker">VUE D’ENSEMBLE</span>
                            <h2>Congés par direction</h2>
                            <p>Jours planifiés cette année</p>
                        </div>
                    </div>
                    <DepartmentBars />
                </section>

                <section className="card requests-card">
                    <div className="section-head">
                        <div>
                            <span className="card-kicker">À SUIVRE</span>
                            <h2>Demandes récentes</h2>
                            <p>Derniers dossiers enregistrés</p>
                        </div>
                        <button className="text-button" onClick={() => navigate('/Navigation/GestionnaireConge/DemandesConge')}>
                            Toutes les demandes <ArrowRight size={15} />
                        </button>
                    </div>
                    <RequestTable requests={requests.slice(0, 4)} onSelect={(req) => { setSelected(req); setModal('details'); }} />
                </section>

                <section className="card attention-card">
                    <div className="section-head">
                        <div>
                            <span className="card-kicker">VOTRE ATTENTION</span>
                            <h2>À ne pas oublier</h2>
                        </div>
                        <span className="attention-count">3</span>
                    </div>
                    <div className="attention-item">
                        <span className="attention-symbol amber"><AlarmClock size={16} /></span>
                        <div><b>Reprises à confirmer</b><small>Vérification du retour attendue.</small></div>
                        <button aria-label="Voir les reprises" onClick={() => navigate('/Navigation/GestionnaireConge/SuiviReprises')}><ArrowRight size={15} /></button>
                    </div>
                    <div className="attention-item">
                        <span className="attention-symbol green"><FileCheck2 size={16} /></span>
                        <div><b>Préparation paie</b><small>Lots mensuels à vérifier.</small></div>
                        <button aria-label="Ouvrir la préparation paie" onClick={() => navigate('/Navigation/GestionnaireConge/PreparationPaie')}><ArrowRight size={15} /></button>
                    </div>
                    <div className="attention-item">
                        <span className="attention-symbol lavender"><Users size={16} /></span>
                        <div><b>Soldes à contrôler</b><small>Dossiers sous le seuil minimum.</small></div>
                        <button aria-label="Voir les soldes" onClick={() => navigate('/Navigation/GestionnaireConge/Agents')}><ArrowRight size={15} /></button>
                    </div>
                </section>
            </div>

            <div className="chart-insights">
                <section className="card insight-chart-card">
                    <div className="section-head">
                        <div>
                            <span className="card-kicker">RYTHME DES ABSENCES</span>
                            <h2>Départs par jour de semaine</h2>
                        </div>
                    </div>
                    <WeeklyStartsChart requests={requests} month={month} year={year} />
                </section>
                <section className="card insight-chart-card">
                    <div className="section-head">
                        <div>
                            <span className="card-kicker">SUIVI DES DÉCISIONS</span>
                            <h2>Taux de traitement final</h2>
                        </div>
                    </div>
                    <DecisionGauge requests={requests} />
                </section>
            </div>
        </>
    );
}
