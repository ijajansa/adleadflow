import { Link, router, usePage } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import { LANGUAGES, useT } from '../i18n';

const NAV = [
    { href: '/dashboard', labelKey: 'home', icon: '🏠' },
    { href: '/campaigns/new', labelKey: 'createAd', icon: '➕', cta: true },
    { href: '/campaigns', labelKey: 'myAds', icon: '📣' },
    { href: '/leads', labelKey: 'enquiries', icon: '💬', badge: 'new_leads' },
    { href: '/automation', labelKey: 'suggestions', icon: '🤖' },
    { href: '/templates', labelKey: 'templates', icon: '🎨' },
    { href: '/ab-tests', labelKey: 'abTests', icon: '🧪' },
    { href: '/meta-connect', labelKey: 'connectFb', icon: '🔗', ownerOnly: true },
    { href: '/whatsapp-settings', labelKey: 'whatsappSettings', icon: '🟢', ownerOnly: true },
    { href: '/billing', labelKey: 'planWallet', icon: '👛', ownerOnly: true },
    { href: '/profile', labelKey: 'myBusiness', icon: '🏪' },
    { href: '/reseller', labelKey: 'reseller', icon: '🤝', resellerOnly: true },
    { href: '/appearance', labelKey: 'appearance', icon: '🎨' },
    { href: '/admin', label: 'Superadmin', icon: '🛡️', adminOnly: true },
    { href: '/admin/audit', label: 'Audit Log', icon: '🧾', adminOnly: true },
    { href: '/admin/app-review', label: 'App Review Checklist', icon: '✅', adminOnly: true },
];

function beep() {
    try {
        const ctx = new (window.AudioContext || (window as any).webkitAudioContext)();
        [880, 1174].forEach((f, i) => {
            const o = ctx.createOscillator(); const g = ctx.createGain();
            o.frequency.value = f; o.connect(g); g.connect(ctx.destination);
            g.gain.setValueAtTime(0.12, ctx.currentTime + i * 0.18);
            g.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + i * 0.18 + 0.35);
            o.start(ctx.currentTime + i * 0.18); o.stop(ctx.currentTime + i * 0.18 + 0.4);
        });
    } catch { /* sound is best-effort */ }
}

export default function PanelLayout({ title, subtitle, children }: any) {
    const { auth, business, flash, locale } = usePage<any>().props;
    const t = useT();
    const url = usePage().url;
    const [open, setOpen] = useState(false);
    const [alertLead, setAlertLead] = useState<any>(null);
    const lastId = useRef<number | null>(null);

    // Poll for new leads -> popup + sound.
    useEffect(() => {
        let stop = false;
        const poll = async () => {
            try {
                const r = await fetch(`/lead-alerts?after=${lastId.current ?? 0}`, { headers: { Accept: 'application/json' } });
                if (!r.ok) return;
                const d = await r.json();
                if (lastId.current === null) { lastId.current = d.latest_id; return; }
                if (d.leads?.length && !stop) {
                    setAlertLead(d.leads[0]); beep();
                }
                lastId.current = Math.max(lastId.current, d.latest_id);
            } catch { /* offline */ }
        };
        poll();
        const t = setInterval(poll, 15000);
        return () => { stop = true; clearInterval(t); };
    }, []);

    const nav = NAV.filter((n: any) =>
        (!n.ownerOnly || ['owner','superadmin'].includes(auth.user.role)) && (!n.adminOnly || auth.user.role === 'superadmin') && (!n.resellerOnly || ['reseller','superadmin'].includes(auth.user.role)));

    const sidebar = (
        <div className="flex h-full flex-col">
            <Link href="/dashboard" className="flex items-center gap-2.5 px-5 pb-2 pt-6">
                <span className="grid h-10 w-10 place-items-center rounded-2xl bg-white text-xl font-black text-[#1877f2]">A</span>
                <span className="leading-tight">
                    <span className="block text-lg font-black text-white">AdLeadFlow</span>
                    <span className="block text-[11px] font-bold text-blue-100/80">{t('tagline')}</span>
                </span>
            </Link>
            {business && (
                <div className="mx-4 mt-4 rounded-2xl bg-white/10 p-3.5 text-white">
                    <p className="truncate text-sm font-extrabold">{business.name}</p>
                    <p className="text-xs text-blue-100/85">{business.category_label} · {business.city}</p>
                    <p className="mt-1.5 text-xs font-bold">
                        {business.plan_slug === 'trial'
                            ? `Free trial${business.trial_ends_at ? ' till ' + business.trial_ends_at : ''}`
                            : `${business.plan_slug.toUpperCase()} plan`}
                        {' · '}Wallet ₹{Number(business.wallet_balance).toLocaleString('en-IN')}
                    </p>
                    {business.meta_status !== 'connected' && (
                        <p className="mt-1 inline-block rounded-full bg-amber-400/90 px-2 py-0.5 text-[10px] font-extrabold uppercase text-amber-950">
                            {business.meta_status === 'simulator' ? 'Demo mode' : 'Facebook not connected'}
                        </p>
                    )}
                </div>
            )}
            <nav className="mt-4 flex-1 space-y-1 overflow-y-auto px-3 pb-4">
                {nav.map((n: any) => {
                    const active = n.href === '/campaigns' ? url.startsWith('/campaigns') && !url.startsWith('/campaigns/new')
                        : url.startsWith(n.href);
                    return (
                        <Link key={n.href} href={n.href} onClick={() => setOpen(false)}
                            className={`al-navlink ${active ? 'al-navlink-active' : ''} ${n.cta && !active ? 'bg-[#25d366] font-extrabold text-[#06351f] hover:bg-[#25d366] hover:text-[#06351f]' : ''}`}>
                            <span>{n.icon}</span><span className="flex-1">{n.labelKey ? t(n.labelKey) : n.label}</span>
                            {n.badge && business?.new_leads > 0 && (
                                <span className="rounded-full bg-[#25d366] px-2 py-0.5 text-[11px] font-black text-[#06351f]">{business.new_leads}</span>
                            )}
                        </Link>
                    );
                })}
            </nav>
            <div className="border-t border-white/15 p-4">
                <p className="truncate text-sm font-bold text-white">{auth.user.name}</p>
                <p className="truncate text-xs text-blue-100/80"><span className="capitalize">{auth.user.role}</span> · {auth.user.email}</p>
                <label className="mt-3 block text-[11px] font-extrabold uppercase tracking-wide text-blue-100/80">{t('language')}</label>
                <select aria-label="Language" value={locale || 'en'} onChange={(e)=>router.post('/language',{locale:e.target.value},{preserveScroll:true})}
                    className="mt-1 w-full rounded-xl border border-white/20 bg-white px-3 py-2.5 text-sm font-extrabold text-slate-900">
                    {LANGUAGES.map(l=><option key={l.code} value={l.code}>{l.label}</option>)}
                </select>
                <button onClick={() => router.post('/logout')}
                    className="mt-2 w-full rounded-xl bg-white/10 px-4 py-2.5 text-sm font-extrabold text-white transition hover:bg-white/20">
                    {t('logout')}
                </button>
            </div>
        </div>
    );

    return (
        <div className="min-h-screen" data-theme={auth.user.theme || 'meta-blue'}>
            <aside className="al-gradient fixed inset-y-0 left-0 z-30 hidden w-[272px] lg:block">{sidebar}</aside>
            {open && (
                <div className="fixed inset-0 z-40 lg:hidden">
                    <div className="absolute inset-0 bg-slate-950/50" onClick={() => setOpen(false)} />
                    <aside className="al-gradient absolute inset-y-0 left-0 w-[272px] max-w-[85vw]">{sidebar}</aside>
                </div>
            )}
            <div className="lg:pl-[272px]">
                <header className="sticky top-0 z-20 border-b border-slate-200 bg-white/90 backdrop-blur">
                    <div className="flex w-full items-center gap-3 px-4 py-3 sm:px-6 lg:px-8">
                        <button className="rounded-xl border border-slate-300 px-3 py-2 text-lg font-black lg:hidden"
                            onClick={() => setOpen(true)} aria-label="Open menu">☰</button>
                        <div className="min-w-0 flex-1">
                            <h1 className="truncate text-xl font-black text-slate-900 sm:text-2xl">{title}</h1>
                            {subtitle && <p className="truncate text-sm text-slate-500">{subtitle}</p>}
                        </div>
                        <Link href="/campaigns/new" className="al-pbtn al-pbtn-wa hidden sm:inline-flex">➕ {t('createAd')}</Link>
                    </div>
                </header>
                <main className="w-full px-4 py-6 sm:px-6 lg:px-8">
                    {business?.meta_token_warning && auth.user.role !== 'staff' && (
                        <div className="mb-5 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-bold text-amber-900">
                            ⚠️ {business.meta_token_warning} <Link href="/meta-connect" className="underline">Connect Facebook →</Link>
                        </div>
                    )}
                    {flash?.success && <div className="mb-5 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-bold text-emerald-800">✅ {flash.success}</div>}
                    {flash?.error && <div className="mb-5 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-bold text-red-800">⚠️ {flash.error}</div>}
                    {children}
                </main>
            </div>
            {alertLead && (
                <div className="al-pop fixed bottom-5 right-5 z-50 w-[calc(100vw-2.5rem)] max-w-sm rounded-3xl border border-emerald-200 bg-white p-5 shadow-2xl">
                    <p className="text-sm font-black uppercase tracking-wide text-[#128c7e]">🔔 New customer enquiry!</p>
                    <p className="mt-1.5 text-lg font-extrabold text-slate-900">{alertLead.name} · {alertLead.phone}</p>
                    {alertLead.campaign && <p className="text-sm text-slate-500">From ad: {alertLead.campaign}</p>}
                    <div className="mt-4 flex gap-2">
                        <a href={alertLead.wa_link} target="_blank" rel="noreferrer" className="al-pbtn al-pbtn-wa flex-1">💬 Chat on WhatsApp</a>
                        <button onClick={() => setAlertLead(null)} className="al-pbtn al-pbtn-ghost">Later</button>
                    </div>
                </div>
            )}
        </div>
    );
}

export function Pagination({ page }: any) {
    if (!page?.links || page.last_page <= 1) return null;
    return (
        <div className="mt-4 flex flex-wrap items-center gap-1.5">
            {page.links.map((l: any, i: number) => (
                <button key={i} disabled={!l.url} onClick={() => l.url && router.get(l.url, {}, { preserveScroll: true })}
                    className={`rounded-lg px-3 py-1.5 text-sm font-bold ${l.active ? 'bg-[#1877f2] text-white' : 'border border-slate-300 bg-white text-slate-700 disabled:opacity-40'}`}
                    dangerouslySetInnerHTML={{ __html: l.label }} />
            ))}
            <span className="ml-2 text-xs text-slate-500">Showing {page.from}–{page.to} of {page.total}</span>
        </div>
    );
}
