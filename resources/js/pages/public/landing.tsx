import PublicLayout from '../../layouts/public-layout';
import { inr } from '../../lib';
import { Head, Link } from '@inertiajs/react';

export default function Landing({ plans, categories }: any) {
    return (
        <PublicLayout>
            <Head title="Facebook Ads Made Simple — Leads on WhatsApp" />
            <section className="al-gradient overflow-hidden text-white">
                <div className="al-wrap grid items-center gap-10 pb-20 pt-14 lg:grid-cols-2 lg:pb-24 lg:pt-20">
                    <div>
                        <span className="al-eyebrow bg-white/15 text-white">📣 For salon, coaching, clinic, shop owners</span>
                        <h1 className="mt-5 text-4xl font-black leading-[1.08] sm:text-5xl">
                            Run Facebook ads easily.<br />
                            <span className="text-[#25d366]">Customers come to your WhatsApp.</span>
                        </h1>
                        <p className="mt-5 max-w-xl text-lg text-blue-50/90">
                            No computer knowledge needed. Choose your photo, your area and your daily budget —
                            we show your ad on Facebook & Instagram and send every enquiry to your WhatsApp.
                        </p>
                        <div className="mt-8 flex flex-wrap gap-3">
                            <Link href="/register" className="al-btn al-btn-wa text-base">Start 14-Day Free Trial →</Link>
                            <Link href="/pricing" className="al-btn al-btn-white text-base">See Plans from ₹499</Link>
                        </div>
                        <p className="mt-4 text-sm font-semibold text-blue-100/85">✓ No card needed for trial &nbsp; ✓ Available in English, Hindi, Marathi, Tamil, Telugu & Kannada &nbsp; ✓ Cancel anytime</p>
                    </div>
                    <div className="relative mx-auto w-full max-w-md">
                        <div className="rounded-[28px] bg-white p-5 text-slate-900 shadow-2xl">
                            <div className="flex items-center gap-3">
                                <span className="grid h-11 w-11 place-items-center rounded-full bg-pink-100 text-xl">💇‍♀️</span>
                                <div><p className="font-extrabold">Glow Studio Salon</p><p className="text-xs text-slate-500">Sponsored · Satna</p></div>
                            </div>
                            <div className="mt-4 grid h-44 place-items-center rounded-2xl bg-gradient-to-br from-pink-400 via-rose-400 to-amber-300 text-center text-white">
                                <div><p className="text-3xl font-black drop-shadow">Bridal Makeup ₹4,999</p><p className="font-bold drop-shadow">Free hair styling this month!</p></div>
                            </div>
                            <p className="mt-4 font-bold">Bridal Makeup only ₹4,999 — Book your date!</p>
                            <div className="al-btn al-btn-wa mt-3 w-full">💬 Send WhatsApp Message</div>
                        </div>
                        <div className="absolute -bottom-12 -left-2 w-72 max-w-[85%] lg:-left-20 rounded-3xl border border-emerald-100 bg-white p-4 text-slate-900 shadow-2xl sm:-left-10">
                            <p className="text-xs font-black uppercase tracking-wide text-[#128c7e]">🔔 New customer enquiry!</p>
                            <p className="mt-1 font-extrabold">Priya Sharma · 98XXXXXXXX</p>
                            <p className="text-sm text-slate-500">"I want bridal makeup for my December wedding"</p>
                        </div>
                    </div>
                </div>
            </section>

            <section className="al-wrap py-14">
                <div className="flex flex-wrap items-center justify-center gap-2.5">
                    {categories.map((c: any) => (
                        <span key={c.value} className="al-chip border border-slate-200 bg-white text-slate-700">{c.label}</span>
                    ))}
                </div>
            </section>

            <section id="how" className="bg-[#f4f7fc] py-16">
                <div className="al-wrap">
                    <h2 className="text-center text-3xl font-black text-slate-900">Create an ad in 4 easy steps</h2>
                    <p className="mx-auto mt-3 max-w-2xl text-center text-slate-600">Making an ad takes 2 minutes. Everything is in simple words — no technical tension.</p>
                    <div className="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                        {[
                            ['1️⃣', 'Photo + Offer', 'Upload your shop photo and write your offer, like "Haircut only ₹199".'],
                            ['2️⃣', 'Your Area', 'Choose your city and how far (5 km, 10 km). Only nearby people see your ad.'],
                            ['3️⃣', 'Daily Budget', 'Start from ₹100/day. We tell you how many customers you may get.'],
                            ['4️⃣', 'WhatsApp Leads', 'Every enquiry comes to your WhatsApp with name and mobile number.'],
                        ].map(([icon, t, d]) => (
                            <div key={t} className="al-card p-6">
                                <p className="text-3xl">{icon}</p>
                                <h3 className="mt-3 text-lg font-extrabold text-slate-900">{t}</h3>
                                <p className="mt-1.5 text-sm leading-relaxed text-slate-600">{d}</p>
                            </div>
                        ))}
                    </div>
                </div>
            </section>

            <section id="features" className="al-wrap py-16">
                <h2 className="text-center text-3xl font-black text-slate-900">We also tell you what to do next 🤖</h2>
                <div className="mt-10 grid gap-5 md:grid-cols-3">
                    {[
                        ['🏆 Best ad, weak ad — clear report', 'See which ad brings customers cheaply and which ad is wasting money. In simple words, not graphs.'],
                        ['💡 Smart suggestions', '"Increase budget of your best ad by 20%" or "Pause this weak ad" — one tap to apply, only with your permission.'],
                        ['💬 Lead inbox + WhatsApp alert', 'Every enquiry saved in one place with name, number and answers. Popup + sound the moment a lead comes.'],
                        ['🎨 Ready-made templates + A/B tests', 'Pick a category template with a ready headline, or test two ads and let AdLeadFlow declare the winner.'],
                        ['🤖 Auto-apply automation', 'Enable it once and weak ads pause while winning ads grow — with cooldown protection. Weekly reports on WhatsApp and email.'],
                        ['🤝 Agency / reseller panel', 'Agencies manage many client businesses, share a referral link and earn commission on client plan/platform fees (wallet ad-budget recharge earns no commission).'],
                    ].map(([t, d]) => (
                        <div key={t} className="al-card p-6">
                            <h3 className="text-lg font-extrabold text-slate-900">{t}</h3>
                            <p className="mt-2 text-sm leading-relaxed text-slate-600">{d}</p>
                        </div>
                    ))}
                </div>
                <div className="al-card mt-8 grid items-center gap-6 p-6 sm:p-8 lg:grid-cols-[1fr_auto]">
                    <div>
                        <h3 className="text-2xl font-black text-slate-900">Example: salon owner in Satna</h3>
                        <p className="mt-2 text-slate-600">Spent ₹11,620 in 7 days on 4 ads → <b>177 enquiries</b> → average <b>₹66 per customer</b>. Best ad (Nail Art) only ₹40 per customer. Weak ad (Facial) ₹140 — AdLeadFlow suggested pausing it.</p>
                    </div>
                    <Link href="/register" className="al-btn al-btn-meta">Try it free →</Link>
                </div>
            </section>

            <section className="bg-[#f4f7fc] py-16">
                <div className="al-wrap">
                    <h2 className="text-center text-3xl font-black text-slate-900">Simple, small plans</h2>
                    <p className="mt-3 text-center text-slate-600">Platform fee only. Your ad budget goes to Meta separately, from your wallet.</p>
                    <div className="mx-auto mt-10 grid max-w-5xl gap-5 md:grid-cols-3">
                        {plans.map((p: any) => (
                            <div key={p.slug} className={`al-card p-6 ${p.slug === 'basic' ? 'ring-2 ring-[#1877f2]' : ''}`}>
                                <p className="font-extrabold text-slate-900">{p.name}</p>
                                <p className="mt-2 text-4xl font-black text-[#0f52a8]">{Number(p.price_monthly) === 0 ? 'Free' : inr(p.price_monthly)}<span className="text-sm font-bold text-slate-500">{Number(p.price_monthly) > 0 ? ' /month' : ''}</span></p>
                                <ul className="mt-4 space-y-2 text-sm text-slate-700">
                                    {(p.features || []).map((f: string) => <li key={f}>✓ {f}</li>)}
                                </ul>
                                <Link href="/register" className={`al-btn mt-6 w-full ${p.slug === 'basic' ? 'al-btn-meta' : 'al-btn-outline'}`}>Start now</Link>
                            </div>
                        ))}
                    </div>
                </div>
            </section>
        </PublicLayout>
    );
}
