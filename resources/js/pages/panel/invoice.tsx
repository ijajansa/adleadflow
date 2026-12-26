import PanelLayout from '../../layouts/panel-layout';
import { inr } from '../../lib';
import { Head, Link } from '@inertiajs/react';

export default function Invoice({ payment, seller, buyer, gst_rate }: any) {
    return (
        <PanelLayout title="GST Invoice 🧾" subtitle={payment.invoice_number}>
            <Head title={`Invoice ${payment.invoice_number}`} />
            <div className="al-card mx-auto max-w-3xl p-6 sm:p-8 print:shadow-none">
                <div className="flex flex-wrap justify-between gap-4 border-b border-slate-200 pb-5">
                    <div>
                        <p className="text-2xl font-black text-[#0f52a8]">{seller.name}</p>
                        {seller.gstin && <p className="text-sm text-slate-600">GSTIN: {seller.gstin}</p>}
                        <p className="text-sm text-slate-600">AdLeadFlow — Meta ads, WhatsApp leads</p>
                    </div>
                    <div className="text-right">
                        <p className="font-extrabold text-slate-900">Tax Invoice</p>
                        <p className="text-sm text-slate-600">{payment.invoice_number}</p>
                        <p className="text-sm text-slate-600">{payment.issued_at}</p>
                    </div>
                </div>
                <div className="mt-5">
                    <p className="text-xs font-extrabold uppercase tracking-wide text-slate-500">Billed to</p>
                    <p className="font-extrabold text-slate-900">{buyer.name}</p>
                    <p className="text-sm text-slate-600">{buyer.city}{buyer.gstin ? ` · GSTIN: ${buyer.gstin}` : ''}</p>
                </div>
                <div className="al-table-wrap mt-5">
                    <table className="al-table !min-w-[420px]">
                        <thead><tr><th className="al-th">Description</th><th className="al-th">Taxable</th><th className="al-th">GST {gst_rate}%</th><th className="al-th">Total</th></tr></thead>
                        <tbody><tr>
                            <td className="al-td">{payment.purpose === 'plan' ? `AdLeadFlow ${payment.plan_slug} plan (1 month)` : 'AdLeadFlow wallet recharge'}<br />
                                <span className="text-xs capitalize text-slate-400">Paid via {payment.gateway}</span></td>
                            <td className="al-td">{inr(payment.taxable_amount)}</td>
                            <td className="al-td">{inr(payment.gst_amount)}</td>
                            <td className="al-td font-black text-slate-900">{inr(payment.amount)}</td>
                        </tr></tbody>
                    </table>
                </div>
                <p className="mt-4 text-right text-lg font-black text-slate-900">Total paid: {inr(payment.amount)}</p>
                <div className="mt-6 flex flex-wrap gap-3 print:hidden">
                    <button onClick={() => window.print()} className="al-pbtn al-pbtn-meta">🖨️ Print / Save PDF</button>
                    <Link href="/billing" className="al-pbtn al-pbtn-ghost">← Plan & Wallet</Link>
                </div>
            </div>
        </PanelLayout>
    );
}
