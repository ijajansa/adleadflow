import PanelLayout from '../../layouts/panel-layout';
import { inr, num, statusBadge } from '../../lib';
import { Head, Link, router } from '@inertiajs/react';
import { useT } from '../../i18n';

export default function Dashboard({ stats, best_ad, recent_leads, chart, suggestions }: any) {
    const t = useT();
    const maxLeads = Math.max(1, ...chart.map((c: any) => c.leads));
    return (
        <PanelLayout title={t('dashboardTitle')} subtitle={t('dashboardSub')}>
            <Head title="Dashboard" />
            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                {[
                    [t('totalSpend'), inr(stats.spend), `${stats.active_ads} ad(s) running now`],
                    [t('totalEnquiries'), num(stats.leads), `${stats.new_leads} new — reply fast!`],
                    [t('costPerCustomer'), stats.avg_cpl ? inr(stats.avg_cpl) : '—', 'Average of all your ads'],
                    [t('walletBalance'), inr(stats.wallet), 'For your daily ad budget'],
                ].map(([label, value, sub]) => (
                    <div key={label} className="al-card p-5">
                        <p className="text-[13px] font-extrabold uppercase tracking-wide text-slate-500">{label}</p>
                        <p className="mt-1.5 text-3xl font-black text-slate-900">{value}</p>
                        <p className="mt-1 text-sm font-semibold text-slate-500">{sub}</p>
                    </div>
                ))}
            </div>

            <div className="mt-5 grid gap-5 xl:grid-cols-3">
                <div className="al-card p-5 xl:col-span-2">
                    <div className="flex flex-wrap items-center justify-between gap-2">
                        <h2 className="text-lg font-extrabold text-slate-900">{t('enquiries7')}</h2>
                        <Link href="/leads" className="text-sm font-extrabold text-[#0f52a8]">{t('seeAll')}</Link>
                    </div>
                    {chart.length === 0
                        ? <p className="py-10 text-center text-slate-500">No ad data yet. <Link className="font-extrabold text-[#0f52a8]" href="/campaigns/new">Create your first ad</Link></p>
                        : <div className="mt-6 flex h-44 items-end gap-2 sm:gap-3">
                            {chart.map((c: any) => (
                                <div key={c.date} className="flex flex-1 flex-col items-center gap-1.5">
                                    <span className="text-xs font-black text-[#0f52a8]">{c.leads}</span>
                                    <div className="w-full max-w-12 rounded-t-xl bg-gradient-to-t from-[#1877f2] to-[#25d366]"
                                        style={{ height: `${Math.max(6, (c.leads / maxLeads) * 120)}px` }} title={`${c.date}: ${c.leads} enquiries, ${inr(c.spend)} spent`} />
                                    <span className="text-[11px] font-bold text-slate-500">{c.date}</span>
                                </div>
                            ))}
                        </div>}
                    {best_ad && (
                        <div className="mt-5 rounded-2xl bg-emerald-50 p-4">
                            <p className="text-sm font-black uppercase tracking-wide text-emerald-700">{t('bestAd')}</p>
                            <p className="mt-1 text-lg font-extrabold text-slate-900">{best_ad.headline}</p>
                            <p className="text-sm text-slate-600">{num(best_ad.leads_count)} enquiries · {inr(best_ad.spend)} spent · only <b>{inr(best_ad.cpl)}</b> per customer</p>
                        </div>
                    )}
                </div>

                <div className="space-y-5">
                    <div className="al-card p-5">
                        <h2 className="text-lg font-extrabold text-slate-900">{t('smartSuggestions')}</h2>
                        {suggestions.length === 0
                            ? <p className="mt-2 text-sm text-slate-500">No suggestions right now. Your ads look fine.</p>
                            : suggestions.map((s: any) => (
                                <div key={s.id} className="mt-3 rounded-2xl bg-[#eef5ff] p-3.5">
                                    <p className="text-sm font-extrabold text-slate-900">{s.title}</p>
                                    <p className="mt-1 line-clamp-3 text-sm text-slate-600">{s.message}</p>
                                </div>
                            ))}
                        <Link href="/automation" className="al-pbtn al-pbtn-meta mt-4 w-full">See suggestions</Link>
                    </div>
                    <div className="al-gradient-wa rounded-[20px] p-5 text-white">
                        <p className="text-lg font-extrabold">New offer to promote?</p>
                        <p className="mt-1 text-sm text-emerald-50/90">Create an ad in 2 minutes — photo, area, budget, done.</p>
                        <Link href="/campaigns/new" className="al-btn al-btn-white mt-4 w-full">➕ Create New Ad</Link>
                    </div>
                </div>
            </div>

            <div className="al-card mt-5 p-5">
                <div className="flex flex-wrap items-center justify-between gap-2">
                    <h2 className="text-lg font-extrabold text-slate-900">{t('latestEnquiries')}</h2>
                    <span className="text-sm font-semibold text-slate-500">{stats.converted} converted to customers 🎉</span>
                </div>
                <div className="al-table-wrap mt-3">
                    <table className="al-table">
                        <thead><tr><th className="al-th">{t('customer')}</th><th className="al-th">{t('fromAd')}</th><th className="al-th">{t('when')}</th><th className="al-th">{t('status')}</th><th className="al-th">{t('chat')}</th></tr></thead>
                        <tbody>
                            {recent_leads.map((l: any) => (
                                <tr key={l.id}>
                                    <td className="al-td"><b className="text-slate-900">{l.name}</b><br /><span className="text-slate-500">{l.phone} · {l.city}</span></td>
                                    <td className="al-td">{l.campaign || '—'}</td>
                                    <td className="al-td whitespace-nowrap">{l.created_at}</td>
                                    <td className="al-td"><span className={`al-badge ${statusBadge(l.status)}`}>{l.status}</span></td>
                                    <td className="al-td"><a href={l.wa_link} target="_blank" rel="noreferrer" className="al-pbtn al-pbtn-wa !px-3 !py-1.5 text-xs">💬 WhatsApp</a></td>
                                </tr>
                            ))}
                            {recent_leads.length === 0 && <tr><td className="al-td text-center text-slate-500" colSpan={5}>No enquiries yet. Your first ad will bring them here.</td></tr>}
                        </tbody>
                    </table>
                </div>
            </div>
        </PanelLayout>
    );
}
