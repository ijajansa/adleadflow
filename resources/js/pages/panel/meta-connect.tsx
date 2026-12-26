import PanelLayout from '../../layouts/panel-layout';
import { statusBadge } from '../../lib';
import { Head, router, useForm } from '@inertiajs/react';

export default function MetaConnect({ connection, simulator_global, oauth_configured, oauth_redirect, scopes_required, sync_logs }: any) {
    const form = useForm({
        mode: connection.mode || 'own', page_id: connection.page_id || '', page_name: connection.page_name || '',
        instagram_username: connection.instagram_username || '', ad_account_id: connection.ad_account_id || '',
        access_token: '', use_simulator: connection.status === 'simulator',
    });
    const assets = useForm({
        mode: connection.mode || 'own', page_id: connection.page_id || '',
        ad_account_id: connection.ad_account_id || '', instagram_id: connection.instagram_id || '',
    });
    const F = ({ label, field, hint, ...p }: any) => (
        <div>
            <label className="al-label">{label}</label>
            <input className="al-input" value={(form.data as any)[field]} onChange={(e) => form.setData(field, e.target.value)} {...p} />
            {hint && <p className="mt-1 text-xs text-slate-500">{hint}</p>}
            {(form.errors as any)[field] && <span className="al-error">{(form.errors as any)[field]}</span>}
        </div>
    );
    const hasAssets = (connection.available_pages?.length || connection.available_ad_accounts?.length);
    return (
        <PanelLayout title="Connect Facebook 🔗" subtitle="Ek click me Facebook login karo — Page, Instagram aur ad account apne aap aa jayega.">
            <Head title="Connect Facebook" />
            <div className="grid gap-5 xl:grid-cols-3">
                <div className="space-y-5 xl:col-span-2">
                    <div className="al-card p-5 sm:p-6">
                        <div className="flex flex-wrap items-center gap-2">
                            <h2 className="flex-1 text-lg font-extrabold text-slate-900">Connection status</h2>
                            <span className={`al-badge ${statusBadge(connection.status)}`}>
                                {connection.status === 'connected' ? '✅ Connected' : connection.status === 'simulator' ? '🧪 Demo mode' : '❌ Not connected'}
                            </span>
                        </div>
                        {connection.meta_user_name && <p className="mt-2 text-sm font-semibold text-slate-700">Facebook user: <b>{connection.meta_user_name}</b>
                            {connection.token_expires_at && <> · login valid till {connection.token_expires_at}</>}</p>}
                        {connection.token_warning && <p className="mt-3 rounded-2xl border border-amber-200 bg-amber-50 p-3 text-sm font-bold text-amber-900">⚠️ {connection.token_warning}</p>}
                        {connection.status !== 'connected' && (
                            <p className="mt-3 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm font-semibold text-amber-900">
                                Sach ye hai: abhi real Facebook ad nahi chal raha. Demo mode me sab test hota hai, paisa nahi katata.
                                Real ad ke liye Meta app approval ({scopes_required?.slice(0, 2).join(' + ')}) chahiye.
                                {simulator_global && ' Abhi poora system simulator mode me hai.'}
                            </p>
                        )}
                        <div className="mt-4 flex flex-wrap gap-3">
                            {oauth_configured
                                ? <a href="/meta-connect/oauth/start" className="al-pbtn al-pbtn-meta !px-6 !py-3 text-base">🔵 Facebook se login karo</a>
                                : <button className="al-pbtn al-pbtn-ghost !px-6 !py-3" disabled title="META_APP_ID / SECRET set nahi hai">
                                    🔵 Facebook login (app set nahi hai)</button>}
                            {connection.has_token && (
                                <button className="al-pbtn al-pbtn-danger !py-3"
                                    onClick={() => router.post('/meta-connect/disconnect', {}, { preserveScroll: true })}>Disconnect</button>
                            )}
                            <button className="al-pbtn al-pbtn-wa !py-3"
                                onClick={() => router.post('/meta-connect/sync', {}, { preserveScroll: true })}>🔄 Abhi sync karo</button>
                        </div>
                        {!oauth_configured && <p className="mt-2 text-xs text-slate-500">Admin: .env me META_APP_ID + META_APP_SECRET daalo, Meta app me redirect URI add karo: <span className="break-all font-mono">{oauth_redirect}</span></p>}
                        {connection.last_sync_at && <p className="mt-3 text-sm text-slate-600">Last sync: <b>{connection.last_sync_at}</b> · {connection.last_sync_status}
                            {connection.last_sync_error && <span className="block font-semibold text-red-600">{connection.last_sync_error}</span>}</p>}
                    </div>

                    {hasAssets ? (
                        <form className="al-card space-y-4 p-5 sm:p-6"
                            onSubmit={(e) => { e.preventDefault(); assets.post('/meta-connect/assets', { preserveScroll: true }); }}>
                            <h2 className="text-lg font-extrabold text-slate-900">Page aur ad account chuno</h2>
                            <div className="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <label className="al-label">Facebook Page</label>
                                    <select className="al-input" value={assets.data.page_id} onChange={(e) => assets.setData('page_id', e.target.value)}>
                                        <option value="">— Page chuno —</option>
                                        {connection.available_pages.map((p: any) => <option key={p.id} value={p.id}>{p.name} ({p.id})</option>)}
                                    </select>
                                </div>
                                <div>
                                    <label className="al-label">Ad account</label>
                                    <select className="al-input" value={assets.data.ad_account_id} onChange={(e) => assets.setData('ad_account_id', e.target.value)}>
                                        <option value="">— Ad account chuno —</option>
                                        {connection.available_ad_accounts.map((a: any) => <option key={a.id} value={a.id}>{a.name} ({a.id}){a.currency ? ` · ${a.currency}` : ''}</option>)}
                                    </select>
                                </div>
                                <div>
                                    <label className="al-label">Instagram account</label>
                                    <select className="al-input" value={assets.data.instagram_id} onChange={(e) => assets.setData('instagram_id', e.target.value)}>
                                        <option value="">— Instagram chuno —</option>
                                        {(connection.available_instagram || []).map((i: any) => <option key={i.id} value={i.id}>@{i.username || i.id}</option>)}
                                    </select>
                                </div>
                                <div>
                                    <label className="al-label">Ad kis account se chalega?</label>
                                    <select className="al-input" value={assets.data.mode} onChange={(e) => assets.setData('mode', e.target.value)}>
                                        <option value="own">🙋 Mera apna ad account</option>
                                        <option value="agency">🏢 Agency account (AdLeadFlow)</option>
                                    </select>
                                </div>
                            </div>
                            <button className="al-pbtn al-pbtn-meta !px-6 !py-3" disabled={assets.processing}>Select save karo</button>
                        </form>
                    ) : null}

                    <form className="al-card space-y-4 p-5 sm:p-6" onSubmit={(e) => { e.preventDefault(); form.post('/meta-connect', { preserveScroll: true }); }}>
                        <h2 className="text-lg font-extrabold text-slate-900">Manual details (ya demo mode)</h2>
                        <div className="grid gap-4 sm:grid-cols-2">
                            <F label="Facebook Page name" field="page_name" placeholder="Glow Studio Salon Satna" />
                            <F label="Facebook Page ID" field="page_id" placeholder="1234567890" />
                            <F label="Instagram username" field="instagram_username" placeholder="@glowstudio.satna" />
                            <F label="Ad account ID" field="ad_account_id" placeholder="act_1234567890" />
                        </div>
                        <F label="Access token" field="access_token" type="password"
                            placeholder={connection.has_token ? '•••••••• (saved — badalna ho to naya daalo)' : 'EAAB…'}
                            hint="Token encrypted save hota hai, kabhi screen par nahi dikhta." />
                        <label className="flex cursor-pointer items-center gap-3 rounded-2xl bg-violet-50 p-4">
                            <input type="checkbox" className="h-5 w-5 accent-[#1877f2]" checked={form.data.use_simulator}
                                onChange={(e) => form.setData('use_simulator', e.target.checked)} />
                            <span className="text-sm font-bold text-violet-900">🧪 Demo (simulator) mode — bina real ad ke sab test karo</span>
                        </label>
                        <button className="al-pbtn al-pbtn-meta !px-6 !py-3" disabled={form.processing}>Save karo</button>
                    </form>
                </div>
                <div className="space-y-5">
                    <div className="al-card h-fit p-5">
                        <h2 className="text-lg font-extrabold text-slate-900">Real ad live karne ke steps</h2>
                        <ol className="mt-3 list-decimal space-y-2.5 pl-5 text-sm leading-relaxed text-slate-700">
                            <li>Meta Business account + Facebook Page banao</li>
                            <li>Meta developer app banao, <b>ads_management</b> + <b>leads_retrieval</b> app review bhejo</li>
                            <li>Upar <b>Facebook se login karo</b> dabao, Page + ad account chuno</li>
                            <li>Ad account me payment method jodo, wallet recharge karo</li>
                            <li>Admin <b>META_SIMULATOR=false</b> karega — phir ad real chalega, data roz sync hoga</li>
                        </ol>
                        <p className="mt-3 text-xs text-slate-500">Permissions: {(scopes_required || []).join(', ')}</p>
                    </div>
                    <div className="al-card p-5">
                        <h2 className="font-extrabold text-slate-900">Sync history</h2>
                        <ul className="mt-3 space-y-2.5 text-sm">
                            {(sync_logs || []).map((l: any) => (
                                <li key={l.id} className="rounded-xl bg-slate-50 p-3">
                                    <b className="text-slate-900">{l.type} · {l.status}</b>
                                    <span className="block text-slate-600">{l.message}</span>
                                    <span className="text-xs text-slate-400">{l.created_at}</span>
                                </li>
                            ))}
                            {(!sync_logs || sync_logs.length === 0) && <li className="text-slate-500">Abhi koi sync nahi hua. “Abhi sync karo” dabao.</li>}
                        </ul>
                    </div>
                </div>
            </div>
        </PanelLayout>
    );
}
