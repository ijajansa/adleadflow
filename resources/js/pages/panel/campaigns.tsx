import PanelLayout, { Pagination } from '../../layouts/panel-layout';
import { inr, num, statusBadge } from '../../lib';
import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';

export default function Campaigns({ campaigns, filters }: any) {
    const [q, setQ] = useState(filters.q || '');
    const filter = (status: string) => router.get('/campaigns', { status: status || undefined, q: q || undefined }, { preserveState: true });
    return (
        <PanelLayout title="My Ads 📣" subtitle="Pause, budget change ya copy — sab yahin se.">
            <Head title="My Ads" />
            <div className="flex flex-wrap items-center gap-2">
                {[['', 'All ads'], ['active', '▶ Running'], ['paused', '⏸ Paused'], ['draft', 'Draft']].map(([v, l]) => (
                    <button key={v} onClick={() => filter(v)}
                        className={`al-chip border ${(filters.status || '') === v ? 'border-[#1877f2] bg-[#1877f2] text-white' : 'border-slate-300 bg-white text-slate-700'}`}>{l}</button>
                ))}
                <form className="ml-auto flex gap-2" onSubmit={(e) => { e.preventDefault(); filter(filters.status || ''); }}>
                    <input className="al-input !w-52" placeholder="Search ad…" value={q} onChange={(e) => setQ(e.target.value)} />
                    <button className="al-pbtn al-pbtn-ghost">Search</button>
                </form>
                <Link href="/campaigns/new" className="al-pbtn al-pbtn-wa">➕ New Ad</Link>
            </div>

            <div className="mt-5 grid gap-4 xl:grid-cols-2">
                {campaigns.data.map((c: any) => (
                    <CampaignCard key={c.id} c={c} />
                ))}
                {campaigns.data.length === 0 && (
                    <div className="al-card p-10 text-center xl:col-span-2">
                        <p className="text-4xl">📣</p>
                        <p className="mt-2 font-extrabold text-slate-900">Abhi koi ad nahi hai</p>
                        <p className="text-sm text-slate-500">Pehla ad 2 minute me banta hai.</p>
                        <Link href="/campaigns/new" className="al-btn al-btn-wa mt-4">➕ Create First Ad</Link>
                    </div>
                )}
            </div>
            <Pagination page={campaigns} />
        </PanelLayout>
    );
}

function CampaignCard({ c }: any) {
    const [budget, setBudget] = useState(c.daily_budget);
    return (
        <div className="al-card p-5">
            <div className="flex flex-wrap items-start gap-2">
                <div className="min-w-0 flex-1">
                    <h3 className="truncate text-lg font-extrabold text-slate-900">{c.headline}</h3>
                    <p className="text-sm text-slate-500">{c.name} · {c.city} {c.radius_km}km · {c.age_min}–{c.age_max} age · {c.created_at}</p>
                </div>
                <span className={`al-badge ${statusBadge(c.status)}`}>{c.status === 'active' ? '▶ Running' : c.status}</span>
                <span className={`al-badge ${statusBadge(c.mode)}`}>{c.mode === 'simulator' ? '🧪 Demo' : 'Live'}</span>
            </div>
            <div className="mt-4 grid grid-cols-2 gap-3 text-center sm:grid-cols-4">
                {[
                    ['Spent', inr(c.spend)], ['Enquiries', num(c.leads_count)],
                    ['Per customer', c.cpl ? inr(c.cpl) : '—'], ['People saw', num(c.impressions)],
                ].map(([k, v]) => (
                    <div key={k} className="rounded-2xl bg-slate-50 p-3">
                        <p className="text-[11px] font-extrabold uppercase tracking-wide text-slate-500">{k}</p>
                        <p className="mt-0.5 text-lg font-black text-slate-900">{v}</p>
                    </div>
                ))}
            </div>
            <p className="mt-3 text-sm text-slate-600">
                Budget <b>{inr(c.daily_budget)}/day</b> × {c.days} days = {inr(c.total_budget)} · Expected {c.est_leads_min}–{c.est_leads_max} enquiries
                {c.clicks > 0 && <> · {num(c.clicks)} clicks ({c.ctr}%)</>}
            </p>
            <div className="mt-4 flex flex-wrap items-center gap-2">
                <button className={`al-pbtn ${c.status === 'active' ? 'al-pbtn-danger' : 'al-pbtn-wa'}`}
                    onClick={() => router.post(`/campaigns/${c.id}/toggle`, {}, { preserveScroll: true })}>
                    {c.status === 'active' ? '⏸ Pause ad' : '▶ Start ad'}
                </button>
                <button className="al-pbtn al-pbtn-ghost" onClick={() => router.post(`/campaigns/${c.id}/duplicate`, {}, { preserveScroll: true })}>📋 Copy</button>
                {c.mode === 'simulator' && c.status === 'active' && (
                    <button className="al-pbtn al-pbtn-ghost" title="Demo: pretend one day passed"
                        onClick={() => router.post(`/campaigns/${c.id}/simulate`, {}, { preserveScroll: true })}>🧪 Demo 1 day</button>
                )}
                <form className="ml-auto flex items-center gap-1.5" onSubmit={(e) => {
                    e.preventDefault();
                    router.post(`/campaigns/${c.id}/budget`, { daily_budget: budget }, { preserveScroll: true });
                }}>
                    <span className="text-sm font-bold text-slate-600">₹</span>
                    <input type="number" min={100} className="al-input !w-24 !py-2" value={budget} onChange={(e) => setBudget(e.target.value)} />
                    <button className="al-pbtn al-pbtn-meta !py-2">Set /day</button>
                </form>
            </div>
        </div>
    );
}
