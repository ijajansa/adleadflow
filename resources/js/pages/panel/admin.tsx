import PanelLayout, { Pagination } from '../../layouts/panel-layout';
import { inr, num } from '../../lib';
import { Head, router } from '@inertiajs/react';
export default function Admin({ businesses, totals, plans }: any) {
    return (
        <PanelLayout title="Superadmin 🛡️" subtitle="Sab businesses, plans aur revenue. Kisi business ko kholkar owner jaisa sab kar sakte ho.">
            <Head title="Superadmin" />
            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                {[['🏪 Businesses', num(totals.businesses)], ['📣 Total ads', num(totals.campaigns)], ['💬 Total enquiries', num(totals.leads)], ['💰 Revenue (paid)', inr(totals.revenue)]].map(([k, v]) => (
                    <div key={k} className="al-card p-5">
                        <p className="text-[13px] font-extrabold uppercase tracking-wide text-slate-500">{k}</p>
                        <p className="mt-1.5 text-3xl font-black text-slate-900">{v}</p>
                    </div>
                ))}
            </div>
            <div className="al-card mt-5">
                <div className="al-table-wrap">
                    <table className="al-table">
                        <thead><tr><th className="al-th">Business</th><th className="al-th">Owner</th><th className="al-th">Plan</th><th className="al-th">Wallet</th><th className="al-th">Ads / Leads</th><th className="al-th">Action</th></tr></thead>
                        <tbody>
                            {businesses.data.map((b: any) => (
                                <tr key={b.id}>
                                    <td className="al-td"><b className="text-slate-900">{b.name}</b><br /><span className="text-slate-500">{b.category} · {b.city} · {b.whatsapp_number}</span></td>
                                    <td className="al-td">{b.owner || '—'}</td>
                                    <td className="al-td"><span className={`al-badge ${b.plan_active ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-700'}`}>{b.plan_slug}{b.plan_active ? '' : ' (ended)'}</span></td>
                                    <td className="al-td font-bold">{inr(b.wallet_balance)}</td>
                                    <td className="al-td">{b.campaigns_count} / {b.leads_count}</td>
                                    <td className="al-td">
                                        <button className="al-pbtn al-pbtn-meta !px-3 !py-1.5 text-xs"
                                            onClick={() => router.post(`/admin/act-as/${b.id}`)}>Open as owner →</button>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </div>
            <Pagination page={businesses} />
            <div className="al-card mt-5 p-5">
                <h2 className="font-extrabold text-slate-900">Platform plans</h2>
                <div className="mt-3 grid gap-3 sm:grid-cols-3">
                    {plans.map((p: any) => (
                        <div key={p.slug} className="rounded-2xl bg-slate-50 p-4">
                            <b className="text-slate-900">{p.name}</b>
                            <p className="text-sm text-slate-600">{inr(p.price_monthly)}/month · {p.max_active_campaigns} ads · {p.max_leads_month} leads</p>
                        </div>
                    ))}
                </div>
            </div>
        </PanelLayout>
    );
}
