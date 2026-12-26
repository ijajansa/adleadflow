import PanelLayout, { Pagination } from '../../layouts/panel-layout';
import { statusBadge } from '../../lib';
import { Head, router } from '@inertiajs/react';
import { useState } from 'react';
import { useT } from '../../i18n';

const TABS = [['', 'all', 'all'], ['new', 'new', 'new'], ['contacted', 'contacted', 'contacted'], ['converted', 'converted', 'converted'], ['lost', 'lost', 'lost']];

export default function Leads({ leads, filters, counts, notifications, staff }: any) {
    const t = useT();
    const [q, setQ] = useState(filters.q || '');
    const [selected, setSelected] = useState<any>(null);
    const filter = (status: string) => router.get('/leads', { status: status || undefined, q: q || undefined }, { preserveState: true });
    const setStatus = (lead: any, status: string) => {
        router.post(`/leads/${lead.id}/status`, { status }, { preserveScroll: true, onSuccess: () => setSelected({ ...lead, status }) });
    };
    return (
        <PanelLayout title={t('leadsTitle')} subtitle={t('leadsSub')}>
            <Head title="Customer Enquiries" />
            <div className="flex flex-wrap items-center gap-2">
                {TABS.map(([v, l, key]) => (
                    <button key={v} onClick={() => filter(v)}
                        className={`al-chip border ${(filters.status || '') === v ? 'border-[#128c7e] bg-[#128c7e] text-white' : 'border-slate-300 bg-white text-slate-700'}`}>
                        {t(l)} <span className="rounded-full bg-black/10 px-1.5 text-xs font-black">{counts[key]}</span>
                    </button>
                ))}
                <form className="ml-auto flex gap-2" onSubmit={(e) => { e.preventDefault(); filter(filters.status || ''); }}>
                    <input className="al-input !w-52" placeholder="Name ya mobile search…" value={q} onChange={(e) => setQ(e.target.value)} />
                    <button className="al-pbtn al-pbtn-ghost">{t('search')}</button>
                </form>
            </div>

            <div className="al-card mt-5">
                <div className="al-table-wrap">
                    <table className="al-table">
                        <thead><tr>
                            <th className="al-th">Customer</th><th className="al-th">Kya chahiye</th>
                            <th className="al-th">From ad</th><th className="al-th">When</th>
                            <th className="al-th">Status</th><th className="al-th">Action</th>
                        </tr></thead>
                        <tbody>
                            {leads.data.map((l: any) => (
                                <tr key={l.id} className="cursor-pointer" onClick={() => setSelected(l)}>
                                    <td className="al-td"><b className="text-slate-900">{l.name}</b> <span className={`al-badge ${l.score_label==='hot'?'bg-red-100 text-red-700':l.score_label==='warm'?'bg-amber-100 text-amber-800':'bg-slate-100 text-slate-600'}`}>{l.score_label==='hot'?'🔥':l.score_label==='warm'?'⭐':'❄️'} {l.score}/100</span>{l.is_duplicate && <span className="al-badge ml-1 bg-purple-100 text-purple-700">Duplicate</span>}<br /><span className="text-slate-500">{l.phone} · {l.city}</span></td>
                                    <td className="al-td max-w-56"><span className="line-clamp-2">{l.answers?.[0]?.answer || '—'}</span></td>
                                    <td className="al-td max-w-48"><span className="line-clamp-2">{l.campaign || '—'}</span></td>
                                    <td className="al-td whitespace-nowrap">{l.created_at}</td>
                                    <td className="al-td"><span className={`al-badge ${statusBadge(l.status)}`}>{l.status}</span></td>
                                    <td className="al-td" onClick={(e) => e.stopPropagation()}>
                                        <div className="flex flex-wrap items-center gap-2">
                                            <a href={l.wa_link} target="_blank" rel="noreferrer" className="al-pbtn al-pbtn-wa !px-3 !py-1.5 text-xs">💬 WhatsApp</a>
                                            <select className="al-input !w-40 !px-2 !py-1.5 text-xs" value={l.assigned_to || ''}
                                                aria-label={t('assign')}
                                                onChange={(e) => router.post(`/leads/${l.id}/assign`, { assigned_to: e.target.value || null }, { preserveScroll: true })}>
                                                <option value="">{t('unassigned')}</option>
                                                {(staff || []).map((u: any) => <option key={u.id} value={u.id}>{u.name} ({u.role})</option>)}
                                            </select>
                                        </div>
                                        {l.assignee && <p className="mt-1 text-xs font-bold text-[#128c7e]">👤 {l.assignee}</p>}
                                    </td>
                                </tr>
                            ))}
                            {leads.data.length === 0 && <tr><td className="al-td py-10 text-center text-slate-500" colSpan={6}>Is list me koi enquiry nahi hai.</td></tr>}
                        </tbody>
                    </table>
                </div>
            </div>
            <Pagination page={leads} />

            <div className="al-card mt-5 p-5">
                <h2 className="font-extrabold text-slate-900">📲 WhatsApp alerts sent to you</h2>
                <p className="mt-1 text-sm text-slate-500">Har nayi enquiry par aapke WhatsApp par alert jaata hai. Demo mode me alert yahan log hota hai.</p>
                <ul className="mt-3 space-y-1.5 text-sm text-slate-700">
                    {notifications.map((n: any) => (
                        <li key={n.id} className="flex flex-wrap items-center gap-2">
                            <span className={`al-badge ${statusBadge(n.status)}`}>{n.status}</span>
                            <span>to {n.to}{n.delivery_status ? ` · ${n.delivery_status}` : ''}</span><span className="text-slate-400">{n.created_at}</span>
                        </li>
                    ))}
                    {notifications.length === 0 && <li className="text-slate-500">Abhi koi alert nahi gaya.</li>}
                </ul>
            </div>

            {selected && (
                <div className="fixed inset-0 z-50 grid place-items-end bg-slate-950/50 p-0 sm:place-items-center sm:p-4" onClick={() => setSelected(null)}>
                    <div className="al-pop w-full max-w-lg rounded-t-3xl bg-white p-6 sm:rounded-3xl" onClick={(e) => e.stopPropagation()}>
                        <div className="flex items-start justify-between gap-3">
                            <div>
                                <h3 className="text-2xl font-black text-slate-900">{selected.name}</h3>
                                <p className="font-semibold text-slate-600">{selected.phone} · {selected.city} · {selected.created_at}</p>
                            </div>
                            <span className={`al-badge ${statusBadge(selected.status)}`}>{selected.status}</span>
                        </div>
                        {selected.campaign && <p className="mt-3 rounded-2xl bg-[#eef5ff] p-3 text-sm font-bold text-slate-800">From ad: {selected.campaign}</p>}
                        <dl className="mt-4 space-y-2.5">
                            {(selected.answers || []).map((a: any, i: number) => (
                                <div key={i} className="rounded-2xl bg-slate-50 p-3">
                                    <dt className="text-xs font-extrabold uppercase tracking-wide text-slate-500">{a.question}</dt>
                                    <dd className="font-bold text-slate-900">{a.answer}</dd>
                                </div>
                            ))}
                        </dl>
                        <a href={selected.wa_link} target="_blank" rel="noreferrer" className="al-btn al-btn-wa mt-5 w-full text-base">💬 WhatsApp par chat karo</a>
                        <div className="mt-3 grid grid-cols-3 gap-2">
                            {[['contacted', '📞 Baat ho gayi'], ['converted', '🎉 Customer!'], ['lost', '❌ Nahi chahiye']].map(([v, l]) => (
                                <button key={v} onClick={() => setStatus(selected, v)}
                                    className={`al-pbtn ${selected.status === v ? 'al-pbtn-meta' : 'al-pbtn-ghost'} !px-2 text-[13px]`}>{l}</button>
                            ))}
                        </div>
                        <button onClick={() => setSelected(null)} className="al-pbtn al-pbtn-ghost mt-3 w-full">Band karo</button>
                    </div>
                </div>
            )}
        </PanelLayout>
    );
}
