import PanelLayout from '../../layouts/panel-layout';
import { statusBadge } from '../../lib';
import { Head, router, useForm } from '@inertiajs/react';

export default function WhatsappSettings({ settings, platform_ready, webhook_url, logs }: any) {
    const form = useForm({
        phone_number_id: settings.phone_number_id || '', waba_id: settings.waba_id || '',
        display_phone: settings.display_phone || '', verified_name: settings.verified_name || '',
        access_token: '', template_name: settings.template_name || 'new_lead_alert',
        template_language: settings.template_language || 'en',
    });
    const test = useForm({ to_number: '' });
    const F = ({ label, field, hint, ...p }: any) => (
        <div>
            <label className="al-label">{label}</label>
            <input className="al-input" value={(form.data as any)[field]} onChange={(e) => form.setData(field, e.target.value)} {...p} />
            {hint && <p className="mt-1 text-xs text-slate-500">{hint}</p>}
            {(form.errors as any)[field] && <span className="al-error">{(form.errors as any)[field]}</span>}
        </div>
    );
    return (
        <PanelLayout title="WhatsApp Settings 🟢" subtitle="Har nayi enquiry ka alert seedha aapke WhatsApp par — template message ke saath.">
            <Head title="WhatsApp Settings" />
            <div className="grid gap-5 xl:grid-cols-3">
                <form className="al-card space-y-4 p-5 sm:p-6 xl:col-span-2"
                    onSubmit={(e) => { e.preventDefault(); form.post('/whatsapp-settings', { preserveScroll: true }); }}>
                    <div className="flex flex-wrap items-center gap-2">
                        <h2 className="flex-1 text-lg font-extrabold text-slate-900">WhatsApp Business Cloud API</h2>
                        <span className={`al-badge ${statusBadge(settings.status === 'connected' ? 'connected' : 'not_connected')}`}>
                            {settings.status === 'connected' ? '✅ Connected' : platform_ready ? '🟢 Platform ready' : '❌ Not configured'}
                        </span>
                    </div>
                    {!settings.has_token && !platform_ready && (
                        <p className="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm font-semibold text-amber-900">
                            Sach ye hai: abhi real WhatsApp alert nahi ja raha. Alert log hota hai aur wa.me link milta hai.
                            Live alert ke liye WhatsApp Business account + approved template <b>new_lead_alert</b> chahiye.
                        </p>
                    )}
                    {settings.last_error && <p className="rounded-2xl bg-red-50 p-3 text-sm font-bold text-red-700">Last error: {settings.last_error}</p>}
                    <div className="grid gap-4 sm:grid-cols-2">
                        <F label="Phone Number ID" field="phone_number_id" placeholder="123456789012345" hint="Meta WhatsApp Manager → API Setup me milta hai." />
                        <F label="WhatsApp Business Account ID (WABA)" field="waba_id" placeholder="123456789012345" />
                        <F label="Display phone" field="display_phone" placeholder="+91 98765 43210" />
                        <F label="Verified business name" field="verified_name" placeholder="Glow Studio Salon" />
                        <F label="Template name" field="template_name" hint="Approved template: {{1}} name, {{2}} phone, {{3}} city, {{4}} ad headline." />
                        <F label="Template language" field="template_language" placeholder="en" />
                    </div>
                    <F label="Access token" field="access_token" type="password"
                        placeholder={settings.has_token ? '•••••••• (saved — badalna ho to naya daalo)' : 'EAAB…'}
                        hint="Token encrypted save hota hai, screen par kabhi nahi dikhta. Permanent token System User se banao." />
                    <button className="al-pbtn al-pbtn-wa !px-6 !py-3" disabled={form.processing}>Save karo</button>
                    <div className="rounded-2xl bg-slate-50 p-4 text-sm text-slate-700">
                        <p className="font-extrabold text-slate-900">Delivery status webhook</p>
                        <p className="mt-1 break-all font-mono text-xs">{webhook_url}</p>
                        <p className="mt-1">Meta app me WhatsApp webhook subscribe karo — sent / delivered / read status yahan update hoga.</p>
                    </div>
                </form>
                <div className="space-y-5">
                    <form className="al-card p-5" onSubmit={(e) => { e.preventDefault(); test.post('/whatsapp-settings/test', { preserveScroll: true }); }}>
                        <h2 className="text-lg font-extrabold text-slate-900">Test message bhejo</h2>
                        <p className="mt-1 text-sm text-slate-600">Apna 10-digit WhatsApp number daalo.</p>
                        <input className="al-input mt-3" inputMode="numeric" maxLength={10} placeholder="9876543210"
                            value={test.data.to_number} onChange={(e) => test.setData('to_number', e.target.value.replace(/\D/g, '').slice(0, 10))} />
                        {test.errors.to_number && <span className="al-error">{test.errors.to_number}</span>}
                        <button className="al-pbtn al-pbtn-wa mt-3 w-full !py-3" disabled={test.processing}>📲 Test WhatsApp bhejo</button>
                        {settings.last_test_at && <p className="mt-2 text-xs text-slate-500">Last test: {settings.last_test_at}</p>}
                    </form>
                    <div className="al-card p-5">
                        <h2 className="font-extrabold text-slate-900">Recent WhatsApp alerts</h2>
                        <ul className="mt-3 space-y-2 text-sm">
                            {logs.map((n: any) => (
                                <li key={n.id} className="flex flex-wrap items-center gap-2">
                                    <span className={`al-badge ${statusBadge(n.delivery_status || n.status)}`}>{n.delivery_status || n.status}</span>
                                    <span className="text-slate-700">to {n.to}</span>
                                    <span className="text-xs text-slate-400">{n.created_at}</span>
                                    {n.error && <span className="w-full text-xs font-semibold text-red-600">{n.error}</span>}
                                </li>
                            ))}
                            {logs.length === 0 && <li className="text-slate-500">Abhi koi alert nahi gaya.</li>}
                        </ul>
                    </div>
                </div>
            </div>
        </PanelLayout>
    );
}
