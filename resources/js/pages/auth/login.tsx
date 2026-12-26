import { Head, Link, useForm } from '@inertiajs/react';
export default function Login() {
    const form = useForm({ email: '', password: '', remember: true });
    return (
        <div className="grid min-h-screen lg:grid-cols-2">
            <Head title="Login" />
            <div className="al-gradient hidden flex-col justify-center p-12 text-white lg:flex">
                <p className="text-4xl font-black leading-tight">Namaste! 🙏<br />Your customers are waiting on WhatsApp.</p>
                <p className="mt-4 max-w-md text-blue-50/90">Login to see new enquiries, check your best ad and create new offers in 2 minutes.</p>
                <div className="mt-8 rounded-3xl bg-white/10 p-5 text-sm">
                    <p className="font-extrabold">Demo login (fictional data)</p>
                    <p className="mt-1">owner@adleadflow.test / password</p>
                    <p>admin@adleadflow.test / password</p>
                </div>
            </div>
            <div className="flex items-center justify-center bg-[#f4f7fc] px-4 py-12">
                <form className="al-card w-full max-w-md p-7" onSubmit={(e) => { e.preventDefault(); form.post('/login'); }}>
                    <Link href="/" className="flex items-center gap-2.5">
                        <span className="al-gradient grid h-10 w-10 place-items-center rounded-2xl text-xl font-black text-white">A</span>
                        <span className="text-lg font-black text-slate-900">AdLeadFlow</span>
                    </Link>
                    <h1 className="mt-6 text-2xl font-black text-slate-900">Welcome back</h1>
                    <p className="text-sm text-slate-500">Login with your email and password.</p>
                    <label className="al-label mt-6">Email</label>
                    <input className="al-input" type="email" value={form.data.email} onChange={(e) => form.setData('email', e.target.value)} placeholder="you@example.com" required />
                    {form.errors.email && <span className="al-error">{form.errors.email}</span>}
                    <label className="al-label mt-4">Password</label>
                    <input className="al-input" type="password" value={form.data.password} onChange={(e) => form.setData('password', e.target.value)} placeholder="Your password" required />
                    {form.errors.password && <span className="al-error">{form.errors.password}</span>}
                    <button className="al-btn al-btn-meta mt-6 w-full text-base" disabled={form.processing}>Login →</button>
                    <p className="mt-5 text-center text-sm text-slate-600">New here? <Link href="/register" className="font-extrabold text-[#0f52a8]">Start free trial</Link></p>
                    <p className="mt-3 rounded-xl bg-[#eef5ff] p-3 text-center text-xs font-semibold text-slate-600 lg:hidden">Demo: owner@adleadflow.test / password</p>
                </form>
            </div>
        </div>
    );
}
