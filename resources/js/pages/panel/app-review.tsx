import PanelLayout from '../../layouts/panel-layout';
import { Head, router } from '@inertiajs/react';
import { useState } from 'react';

export default function AppReview({ items, env_status, scopes, sync_logs }: any) {
    const [state, setState] = useState<any>(Object.fromEntries(items.map((i: any) => [i.key, i.done])));
    const done = items.filter((i: any) => state[i.key]).length;
    const toggle = (key: string) => {
        const next = { ...state, [key]: !state[key] };
        setState(next);
        router.post('/admin/app-review', { items: next }, { preserveScroll: true });
    };
    return (
        <PanelLayout title="Meta App Review Checklist ✅" subtitle="Live ads aur WhatsApp alerts ke liye ye sab green hona chahiye.">
            <Head title="App Review Checklist" />
            <div className="grid gap-5 xl:grid-cols-3">
                <div className="al-card p-5 sm:p-6 xl:col-span-2">
                    <div className="flex flex-wrap items-center gap-3">
                        <h2 className="flex-1 text-lg font-extrabold text-slate-900">Progress: {done}/{items.length}</h2>
                        <div className="h-3 w-48 overflow-hidden rounded-full bg-slate-200">
                            <div className="h-full bg-gradient-to-r from-[#1877f2] to-[#25d366]" style={{ width: `${items.length ? done / items.length * 100 : 0}%` }} />
                        </div>
                    </div>
                    <ul className="mt-5 space-y-2.5">
                        {items.map((i: any) => (
                            <li key={i.key}>
                                <label className={`flex cursor-pointer items-start gap-3 rounded-2xl border p-4 ${state[i.key] ? 'border-emerald-200 bg-emerald-50' : 'border-slate-200 bg-white'}`}>
                                    <input type="checkbox" className="mt-0.5 h-5 w-5 accent-[#128c7e]" checked={!!state[i.key]} onChange={() => toggle(i.key)} />
                                    <span>
                                        <b className="text-slate-900">{i.label}</b>
                                        <span className="block break-all text-sm text-slate-500">{i.hint}</span>
                                    </span>
                                </label>
                            </li>
                        ))}
                    </ul>
                    <p className="mt-4 text-sm font-semibold text-slate-600">OAuth scopes maange jaate hain: {scopes.join(', ')}</p>
                </div>
                <div className="space-y-5">
                    <div className="al-card p-5">
                        <h2 className="font-extrabold text-slate-900">Server (.env) status</h2>
                        <ul className="mt-3 space-y-2 text-sm font-semibold">
                            {[['Meta app ID/secret', env_status.meta_app], ['WhatsApp Cloud API keys', env_status.whatsapp],
                              ['Razorpay keys', env_status.razorpay], ['Simulator mode ON (live band)', env_status.simulator]].map(([l, v]: any) => (
                                <li key={l} className="flex justify-between rounded-xl bg-slate-50 px-3 py-2">
                                    <span>{l}</span><span>{v ? '✅' : '❌'}</span>
                                </li>
                            ))}
                        </ul>
                    </div>
                    <div className="al-card p-5">
                        <h2 className="font-extrabold text-slate-900">Recent sync logs</h2>
                        <ul className="mt-3 space-y-2.5 text-sm">
                            {sync_logs.map((l: any) => (
                                <li key={l.id} className="rounded-xl bg-slate-50 p-3">
                                    <b className="text-slate-900">{l.type} · {l.status}</b>
                                    <span className="block text-slate-600">{l.business}: {l.message}</span>
                                    <span className="text-xs text-slate-400">{l.created_at}</span>
                                </li>
                            ))}
                            {sync_logs.length === 0 && <li className="text-slate-500">Abhi koi sync nahi hua.</li>}
                        </ul>
                    </div>
                </div>
            </div>
        </PanelLayout>
    );
}
