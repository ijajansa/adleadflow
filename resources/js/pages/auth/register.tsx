import { Head, Link, useForm } from '@inertiajs/react';
export default function Register({ categories, ref }: any) {
    const form = useForm({ name: '', email: '', password: '', password_confirmation: '', business_name: '', category: 'salon', city: '', whatsapp_number: '', ref: ref || '' });
    const F = ({ label, field, ...p }: any) => (
        <div>
            <label className="al-label">{label}</label>
            <input className="al-input" value={(form.data as any)[field]} onChange={(e) => form.setData(field, e.target.value)} {...p} />
            {(form.errors as any)[field] && <span className="al-error">{(form.errors as any)[field]}</span>}
        </div>
    );
    return (
        <div className="min-h-screen bg-[#f4f7fc] px-4 py-10">
            <Head title="Start Free Trial" />
            <form className="al-card mx-auto w-full max-w-2xl p-7" onSubmit={(e) => { e.preventDefault(); form.post('/register'); }}>
                <Link href="/" className="flex items-center gap-2.5">
                    <span className="al-gradient grid h-10 w-10 place-items-center rounded-2xl text-xl font-black text-white">A</span>
                    <span className="text-lg font-black text-slate-900">AdLeadFlow</span>
                </Link>
                <h1 className="mt-6 text-3xl font-black text-slate-900">Start your 14-day free trial 🎉</h1>
                <p className="mt-1 text-slate-600">Tell us about your business. Leads will come to your WhatsApp number.</p>
                <div className="mt-6 grid gap-4 sm:grid-cols-2">
                    <F label="Your name" field="name" placeholder="Priya Sharma" required />
                    <F label="Business / shop name" field="business_name" placeholder="Glow Studio Salon" required />
                    <div>
                        <label className="al-label">Business type</label>
                        <select className="al-input" value={form.data.category} onChange={(e) => form.setData('category', e.target.value)}>
                            {categories.map((c: any) => <option key={c.value} value={c.value}>{c.label}</option>)}
                        </select>
                    </div>
                    <F label="Your city" field="city" placeholder="Satna" required />
                    <F label="WhatsApp number (10 digit)" field="whatsapp_number" placeholder="9876543210" inputMode="numeric" maxLength={10} required />
                    <F label="Email (for login)" field="email" type="email" placeholder="you@example.com" required />
                    <F label="Password" field="password" type="password" placeholder="Minimum 6 characters" required />
                    <F label="Password again" field="password_confirmation" type="password" placeholder="Same password" required />
                </div>
                <button className="al-btn al-btn-wa mt-7 w-full text-base" disabled={form.processing}>Create Free Account →</button>
                <p className="mt-4 text-center text-sm text-slate-600">Already have an account? <Link href="/login" className="font-extrabold text-[#0f52a8]">Login</Link></p>
            </form>
        </div>
    );
}
