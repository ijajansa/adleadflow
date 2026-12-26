import { Link, usePage } from '@inertiajs/react';
import { useState } from 'react';

export default function PublicLayout({ children }: any) {
    const { auth } = usePage<any>().props;
    const [open, setOpen] = useState(false);
    const links = [
        { href: '/#how', label: 'How it works' },
        { href: '/#features', label: 'Features' },
        { href: '/pricing', label: 'Pricing' },
    ];
    return (
        <div className="min-h-screen bg-white">
            <header className="sticky top-0 z-40 border-b border-slate-100 bg-white/95 backdrop-blur">
                <div className="al-wrap flex items-center gap-3 py-3">
                    <Link href="/" className="flex items-center gap-2.5">
                        <span className="al-gradient grid h-10 w-10 place-items-center rounded-2xl text-xl font-black text-white">A</span>
                        <span className="leading-tight">
                            <span className="block text-lg font-black text-slate-900">AdLeadFlow</span>
                            <span className="block text-[11px] font-bold text-slate-500">Ads → WhatsApp customers</span>
                        </span>
                    </Link>
                    <nav className="ml-auto hidden items-center gap-6 md:flex">
                        {links.map((l) => <Link key={l.href} href={l.href} className="text-sm font-bold text-slate-700 hover:text-[#1877f2]">{l.label}</Link>)}
                        {auth?.user
                            ? <Link href="/dashboard" className="al-btn al-btn-meta !px-5 !py-2.5">Open Dashboard</Link>
                            : <>
                                <Link href="/login" className="text-sm font-extrabold text-[#0f52a8]">Login</Link>
                                <Link href="/register" className="al-btn al-btn-wa !px-5 !py-2.5">Start Free Trial</Link>
                              </>}
                    </nav>
                    <button className="ml-auto rounded-xl border border-slate-300 px-3 py-2 text-lg font-black md:hidden"
                        onClick={() => setOpen(!open)} aria-label="Open menu">☰</button>
                </div>
                {open && (
                    <nav className="space-y-1 border-t border-slate-100 px-4 py-3 md:hidden">
                        {links.map((l) => <Link key={l.href} href={l.href} onClick={() => setOpen(false)} className="block rounded-xl px-3 py-2.5 font-bold text-slate-800 hover:bg-[#eef5ff]">{l.label}</Link>)}
                        {auth?.user
                            ? <Link href="/dashboard" className="al-btn al-btn-meta w-full">Open Dashboard</Link>
                            : <>
                                <Link href="/login" className="block rounded-xl px-3 py-2.5 font-extrabold text-[#0f52a8]">Login</Link>
                                <Link href="/register" className="al-btn al-btn-wa w-full">Start Free Trial</Link>
                              </>}
                    </nav>
                )}
            </header>
            {children}
            <footer className="al-gradient text-blue-50">
                <div className="al-wrap grid gap-8 py-12 sm:grid-cols-3">
                    <div>
                        <p className="text-lg font-black text-white">AdLeadFlow</p>
                        <p className="mt-2 text-sm text-blue-100/85">Facebook & Instagram ads made simple for small business owners. Customer enquiries come directly to your WhatsApp.</p>
                    </div>
                    <div>
                        <p className="font-extrabold text-white">Quick links</p>
                        <ul className="mt-3 space-y-2 text-sm">
                            <li><Link href="/#how" className="hover:text-white">How it works</Link></li>
                            <li><Link href="/pricing" className="hover:text-white">Pricing</Link></li>
                            <li><Link href="/register" className="hover:text-white">Start free trial</Link></li>
                            <li><Link href="/login" className="hover:text-white">Login</Link></li>
                        </ul>
                    </div>
                    <div>
                        <p className="font-extrabold text-white">Help</p>
                        <ul className="mt-3 space-y-2 text-sm">
                            <li><Link href="/privacy" className="hover:text-white">Privacy Policy</Link></li>
                            <li><a href="https://wa.me/919000000001?text=Namaste%2C%20I%20need%20help%20with%20AdLeadFlow" target="_blank" rel="noreferrer" className="hover:text-white">Chat with support on WhatsApp</a></li>
                        </ul>
                    </div>
                </div>
                <div className="border-t border-white/15 py-4 text-center text-xs text-blue-100/75">
                    © {new Date().getFullYear()} AdLeadFlow by Techuslab Technologies · Made for small businesses in India
                </div>
            </footer>
        </div>
    );
}
