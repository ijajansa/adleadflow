import PanelLayout, { Pagination } from '../../layouts/panel-layout';
import { inr } from '../../lib';
import { Head, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
export default function Billing({ plans, payments, wallet_txns, razorpay_ready, razorpay_key, billing_profile, wallet_debits }: any) {
    const { business } = usePage<any>().props;
    const [amount, setAmount] = useState(1000);
    const [gstin, setGstin] = useState(billing_profile?.gstin || '');
    const [threshold, setThreshold] = useState(billing_profile?.low_balance_threshold ?? 500);
    const [paying, setPaying] = useState(false);
    const payNow = async (purpose: string, plan_slug?: string) => {
        if (!razorpay_ready) {
            router.post('/billing/pay', { purpose, plan_slug, amount }, { preserveScroll: true });
            return;
        }
        setPaying(true);
        try {
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const r = await fetch('/billing/order', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
                body: JSON.stringify({ purpose, plan_slug, amount }),
            });
            const order = await r.json();
            if (!r.ok) throw new Error(order.error || 'Order nahi bana');
            const loadScript = () => new Promise((resolve) => {
                if ((window as any).Razorpay) return resolve(true);
                const sc = document.createElement('script');
                sc.src = 'https://checkout.razorpay.com/v1/checkout.js';
                sc.onload = () => resolve(true); sc.onerror = () => resolve(false);
                document.body.appendChild(sc);
            });
            if (!(await loadScript())) throw new Error('Razorpay checkout load nahi hua. Internet check karo.');
            const rzp = new (window as any).Razorpay({
                key: razorpay_key, amount: Math.round(order.amount * 100), currency: 'INR',
                name: 'AdLeadFlow', description: purpose === 'plan' ? 'Plan payment' : 'Wallet recharge',
                order_id: order.order_id,
                handler: (resp: any) => router.post('/billing/verify', {
                    payment_id: order.payment_id, razorpay_order_id: resp.razorpay_order_id,
                    razorpay_payment_id: resp.razorpay_payment_id, razorpay_signature: resp.razorpay_signature,
                }, { preserveScroll: true, onFinish: () => setPaying(false) }),
                modal: { ondismiss: () => setPaying(false) },
            });
            rzp.open();
        } catch (e: any) {
            setPaying(false);
            alert(e.message || 'Payment start nahi hua');
        }
    };
    return (
        <PanelLayout title="Plan & Wallet 👛" subtitle="Chhota sa monthly plan. Ad budget wallet se jaata hai.">
            <Head title="Plan & Wallet" />
            {!razorpay_ready && <p className="mb-5 rounded-2xl border border-violet-200 bg-violet-50 px-4 py-3 text-sm font-bold text-violet-900">🧪 Test mode: payment demo hai, real paisa nahi katega. Razorpay keys lagte hi UPI/card live ho jayega.</p>}
            <div className="grid gap-5 md:grid-cols-3">
                {plans.map((p: any) => (
                    <div key={p.slug} className={`al-card p-6 ${business.plan_slug === p.slug ? 'ring-2 ring-[#25d366]' : ''}`}>
                        {business.plan_slug === p.slug && <span className="al-badge bg-emerald-600 text-white">Aapka plan</span>}
                        <p className="mt-2 font-extrabold text-slate-900">{p.name}</p>
                        <p className="mt-1 text-3xl font-black text-[#0f52a8]">{Number(p.price_monthly) === 0 ? 'Free' : inr(p.price_monthly)}<span className="text-sm font-bold text-slate-500">{Number(p.price_monthly) > 0 ? ' /month' : ''}</span></p>
                        <ul className="mt-3 space-y-1.5 text-sm text-slate-700">
                                                        {(p.features || []).map((f: string) => <li key={f}>✓ {f}</li>)}
                        </ul>
                        {Number(p.price_monthly) > 0 && (
                            <button className="al-pbtn al-pbtn-meta mt-5 w-full"
                                onClick={() => payNow('plan', p.slug)} disabled={paying}>
                                {business.plan_slug === p.slug ? '1 month aur badhao' : 'Ye plan lo'}
                            </button>
                        )}
                    </div>
                ))}
            </div>
            <div className="mt-5 grid gap-5 xl:grid-cols-2">
                <div className="al-card p-6">
                    <h2 className="text-lg font-extrabold text-slate-900">Wallet recharge</h2>
                    <p className="mt-1 text-slate-600">Balance: <b className="text-2xl text-slate-900">{inr(business.wallet_balance)}</b></p>
                    <div className="mt-4 flex flex-wrap gap-2">
                        {[500, 1000, 2000, 5000].map((v) => (
                            <button key={v} onClick={() => setAmount(v)}
                                className={`al-chip border ${amount === v ? 'border-[#128c7e] bg-[#128c7e] text-white' : 'border-slate-300 bg-white'}`}>{inr(v)}</button>
                        ))}
                        <input type="number" min={100} className="al-input !w-32" value={amount} onChange={(e) => setAmount(Number(e.target.value))} />
                    </div>
                    <button className="al-pbtn al-pbtn-wa mt-4 w-full !py-3 text-base"
                        onClick={() => payNow('wallet')} disabled={paying}>
                        💳 {paying ? 'Payment khul raha hai…' : `${inr(amount)} wallet me daalo`}
                    </button>
                    <ul className="mt-5 space-y-1.5 text-sm text-slate-700">
                        {wallet_txns.map((t: any) => (
                            <li key={t.id} className="flex justify-between rounded-xl bg-slate-50 px-3 py-2">
                                <span>{t.reason}</span><b className={t.type === 'credit' ? 'text-emerald-700' : 'text-red-600'}>{t.type === 'credit' ? '+' : '−'}{inr(t.amount)}</b>
                            </li>
                        ))}
                    </ul>
                </div>
                <div className="al-card p-6">
                    <h2 className="text-lg font-extrabold text-slate-900">Payment history</h2>
                    <div className="al-table-wrap mt-3">
                        <table className="al-table !min-w-[420px]">
                            <thead><tr><th className="al-th">Kis liye</th><th className="al-th">Amount</th><th className="al-th">Gateway</th><th className="al-th">Status</th></tr></thead>
                            <tbody>
                                {payments.data.map((p: any) => (
                                    <tr key={p.id}>
                                        <td className="al-td">{p.purpose === 'plan' ? `${p.plan_slug} plan` : 'Wallet recharge'}<br /><span className="text-xs text-slate-400">{new Date(p.created_at).toLocaleDateString('en-IN')}</span></td>
                                        <td className="al-td font-bold">{inr(p.amount)}</td>
                                        <td className="al-td capitalize">{p.gateway}</td>
                                        <td className="al-td"><span className="al-badge bg-emerald-100 text-emerald-800">{p.status}</span>
                                            {p.invoice_number && <a href={`/billing/invoice/${p.id}`} className="ml-2 font-extrabold text-[#0f52a8] underline">🧾 {p.invoice_number}</a>}
                                        </td>
                                    </tr>
                                ))}
                                {payments.data.length === 0 && <tr><td className="al-td text-center text-slate-500" colSpan={4}>Abhi koi payment nahi.</td></tr>}
                            </tbody>
                        </table>
                    </div>
                    <Pagination page={payments} />
                </div>
            </div>
            <div className="mt-5 grid gap-5 xl:grid-cols-2">
                <div className="al-card p-6">
                    <h2 className="text-lg font-extrabold text-slate-900">GST invoice details</h2>
                    <p className="mt-1 text-sm text-slate-600">Har payment par 18% GST invoice banta hai. Apna GSTIN daalo to invoice par aayega.</p>
                    <label className="al-label mt-4">Aapka GSTIN (optional)</label>
                    <input className="al-input" value={gstin} onChange={(e) => setGstin(e.target.value.toUpperCase())} placeholder="23ABCDE1234F1Z5" maxLength={20} />
                    <label className="al-label mt-4">Low balance alert / auto-pause limit (₹)</label>
                    <input type="number" min={0} className="al-input" value={threshold} onChange={(e) => setThreshold(Number(e.target.value))} />
                    <p className="mt-1 text-xs text-slate-500">Wallet isse kam hote hi ads auto-pause honge aur WhatsApp alert aayega. Roz ka ad spend wallet se auto katega.</p>
                    <button className="al-pbtn al-pbtn-meta mt-4"
                        onClick={() => router.post('/billing/profile', { gstin: gstin || null, low_balance_threshold: threshold }, { preserveScroll: true })}>
                        Save karo
                    </button>
                </div>
                <div className="al-card p-6">
                    <h2 className="text-lg font-extrabold text-slate-900">Roz ka ad spend (wallet se kata)</h2>
                    <ul className="mt-3 space-y-1.5 text-sm text-slate-700">
                        {(wallet_debits || []).map((t: any) => (
                            <li key={t.id} className="flex justify-between rounded-xl bg-slate-50 px-3 py-2">
                                <span>{t.reason}</span><b className="text-red-600">−{inr(t.amount)}</b>
                            </li>
                        ))}
                        {(!wallet_debits || wallet_debits.length === 0) && <li className="text-slate-500">Abhi koi ad spend wallet se nahi kata. Sync ke baad roz ka spend yahan dikhega.</li>}
                    </ul>
                </div>
            </div>
        </PanelLayout>
    );
}
