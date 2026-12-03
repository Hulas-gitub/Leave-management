'use client';
import { useNavigate } from 'react-router-dom';
import { Activity, AlarmClock, CalendarDays, Check, FileClock, ShieldCheck, Users, ArrowRight } from 'lucide-react';
import { PageTitle, StatCard } from '@/Component/ComposantsCommuns';
import { useLeave } from '@/utils/LeaveContext';
import { useDocumentTitle } from '@/utils/useDocumentTitle';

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

export default function VueGlobaleDG() {
    useDocumentTitle('Indicateurs de pilotage · Direction Générale');
    const { agents } = useLeave();
    const navigate = useNavigate();

    return (
        <>
            <PageTitle
                eyebrow="DIRECTION GÉNÉRALE"
                title="Indicateurs de pilotage"
                subtitle="Consultez les indicateurs agrégés, la charge prévisionnelle et les tendances par direction."
            />

            <div className="stats-grid">
                <StatCard label="Jours planifiés en 2026" value="8 426" note="Toutes les directions" icon={<CalendarDays size={18} />} tone="green" />
                <StatCard label="Départs à venir" value="24" note="Dans les 30 prochains jours" icon={<FileClock size={18} />} tone="lavender" />
                <StatCard label="Continuité de service" value="93 %" note="Seuil respecté dans 4/5 directions" icon={<Activity size={18} />} tone="amber" />
                <StatCard label="Équipes concernées" value={String(agents.length)} note="Vue agrégée, sans données nominatives" icon={<Users size={18} />} tone="rose" />
            </div>

            <div className="dashboard-grid">
                <section className="card chart-card">
                    <div className="section-head">
                        <div>
                            <span className="card-kicker">PRÉVISION ANNUELLE</span>
                            <h2>Charge des absences</h2>
                            <p>Départs mensuels agrégés</p>
                        </div>
                    </div>
                    <YearChart />
                </section>

                <section className="card department-card">
                    <div className="section-head">
                        <div>
                            <span className="card-kicker">RÉPARTITION</span>
                            <h2>Jours prévus par direction</h2>
                        </div>
                    </div>
                    <DepartmentBars />
                </section>

                <section className="card wide-card">
                    <div className="section-head">
                        <div>
                            <h2>À retenir pour la planification</h2>
                            <p>Indicateurs anonymisés pour le pilotage global</p>
                        </div>
                        <button className="text-button" onClick={() => navigate('/Navigation/DirectionGenerale/ChargePrevisionnelle')}>
                            Plan pluriannuel <ArrowRight size={15} />
                        </button>
                    </div>
                    <div className="executive-insights">
                        <div><span className="insight-icon"><Check size={17} /></span><b>4 directions sur 5</b><small>respectent le seuil d’effectif prévu</small></div>
                        <div><span className="insight-icon amber-insight"><AlarmClock size={17} /></span><b>4 périodes</b><small>à surveiller au prochain trimestre</small></div>
                        <div><span className="insight-icon"><Activity size={17} /></span><b>+ 4,2 %</b><small>de jours consommés vs. 2025</small></div>
                    </div>
                </section>
            </div>

            <div className="notice notice-info">
                <ShieldCheck size={17} />
                <span>Votre espace n’affiche aucun nom, solde individuel ou donnée personnelle.</span>
            </div>
        </>
    );
}
