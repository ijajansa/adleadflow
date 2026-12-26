import PublicLayout from '../../layouts/public-layout';
import { inr } from '../../lib';
import { Head, Link } from '@inertiajs/react';
export default function Pricing({ plans }: any) {
    return (
        <PublicLayout>
            <Head title="Pricing" />
            <section className="al-wrap py-16">
                <h1 className="text-center text-4xl font-black text-slate-900">Pricing — simple and small</h1>
                <p className="mx-auto mt-3 max-w-2xl text-center text-slate-600">This is our platform fee. Your ad budget (from ₹100/day) is separate and goes to Meta from your wallet. Start with a 14-day free trial — no card needed.</p>
                <div className="mx-auto mt-10 grid max-w-5xl gap-5 md:grid-cols-3">
                    {plans.map((p: any) => (
                        <div key={p.slug} className={`al-card p-6 ${p.slug === 'basic' ? 'ring-2 ring-[#1877f2]' : ''}`}>
                            {p.slug === 'basic' && <span className="al-badge bg-[#1877f2] text-white">Most popular</span>}
                            <p className="mt-2 font-extrabold text-slate-900">{p.name}</p>
                            <p className="mt-2 text-4xl font-black text-[#0f52a8]">{Number(p.price_monthly) === 0 ? 'Free' : inr(p.price_monthly)}<span className="text-sm font-bold text-slate-500">{Number(p.price_monthly) > 0 ? ' /month' : ''}</span></p>
                            <ul className="mt-4 space-y-2 text-sm text-slate-700">
                                <li>✓ {p.max_active_campaigns} running ad{p.max_active_campaigns > 1 ? 's' : ''} at a time</li>
                                <li>✓ Up to {p.max_leads_month} enquiries/month</li>
                                {(p.features || []).map((f: string) => <li key={f}>✓ {f}</li>)}
                            </ul>
                            <Link href="/register" className="al-btn al-btn-meta mt-6 w-full">Start free trial</Link>
                        </div>
                    ))}
                </div>
                <div className="mx-auto mt-8 grid max-w-5xl gap-4 md:grid-cols-3">
                    {[['Do I need Meta knowledge?','No. AdLeadFlow asks simple questions — photo, area, budget and WhatsApp number — and prepares the Meta ad for you.'],
                      ['Where do leads come?','Every enquiry is saved in your leads inbox and sent to your WhatsApp. Hot leads are scored so you follow up the right people first.'],
                      ['Can an agency manage my ads?','Yes. Agencies and resellers get their own panel to manage client businesses and track commission on plan/platform fees and payouts. Wallet recharge for Meta ad spend earns no commission.']].map(([q,a])=>(
                      <div key={q} className="al-card p-5"><b className="text-slate-900">{q}</b><p className="mt-1.5 text-sm leading-relaxed text-slate-600">{a}</p></div>))}
                </div>
                <div className="al-card mx-auto mt-8 max-w-5xl p-6 text-sm leading-relaxed text-slate-600">
                    <b className="text-slate-900">Wallet:</b> recharge any amount (₹500, ₹1,000…) and your daily ad budget is used from it.
                    <b className="text-slate-900"> Payment:</b> UPI / card via Razorpay. In demo mode, payments are test-mode and no real money moves.
                </div>
            </section>
        </PublicLayout>
    );
}
