import PanelLayout from '../../layouts/panel-layout';
import { Head, useForm, usePage } from '@inertiajs/react';
export default function Profile({ categories, staff }: any) {
    const { auth, business } = usePage<any>().props;
    const form = useForm({ name: business.name, category: business.category, city: business.city, whatsapp_number: business.whatsapp_number });
    const staffForm = useForm({ name: '', email: '', password: '' });
    return (
        <PanelLayout title="My Business 🏪" subtitle="Business ki jaankari aur staff login.">
            <Head title="My Business" />
            <div className="grid gap-5 xl:grid-cols-2">
                <form className="al-card space-y-4 p-6" onSubmit={(e) => { e.preventDefault(); form.post('/profile', { preserveScroll: true }); }}>
                    <h2 className="text-lg font-extrabold text-slate-900">Business details</h2>
                    <div><label className="al-label">Business name</label>
                        <input className="al-input" value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} disabled={auth.user.role === 'staff'} /></div>
                    <div><label className="al-label">Business type</label>
                        <select className="al-input" value={form.data.category} onChange={(e) => form.setData('category', e.target.value)} disabled={auth.user.role === 'staff'}>
                            {categories.map((c: any) => <option key={c.value} value={c.value}>{c.label}</option>)}
                        </select></div>
                    <div className="grid gap-4 sm:grid-cols-2">
                        <div><label className="al-label">City</label>
                            <input className="al-input" value={form.data.city} onChange={(e) => form.setData('city', e.target.value)} disabled={auth.user.role === 'staff'} /></div>
                        <div><label className="al-label">WhatsApp number</label>
                            <input className="al-input" value={form.data.whatsapp_number} maxLength={10} inputMode="numeric"
                                onChange={(e) => form.setData('whatsapp_number', e.target.value.replace(/\D/g, '').slice(0, 10))} disabled={auth.user.role === 'staff'} />
                            {form.errors.whatsapp_number && <span className="al-error">{form.errors.whatsapp_number}</span>}</div>
                    </div>
                    {auth.user.role !== 'staff' && <button className="al-pbtn al-pbtn-meta" disabled={form.processing}>Save karo</button>}
                </form>
                <div className="al-card h-fit p-6">
                    <h2 className="text-lg font-extrabold text-slate-900">Team / Staff</h2>
                    <ul className="mt-3 space-y-2">
                        {staff.map((s: any) => (
                            <li key={s.id} className="flex items-center gap-3 rounded-2xl bg-slate-50 p-3">
                                <span className="grid h-10 w-10 place-items-center rounded-full bg-[#eef5ff] font-black text-[#0f52a8]">{s.name[0]}</span>
                                <span className="flex-1"><b className="block text-slate-900">{s.name}</b><span className="text-sm text-slate-500">{s.email}</span></span>
                                <span className="al-badge bg-slate-200 text-slate-700">{s.role}</span>
                            </li>
                        ))}
                    </ul>
                    {auth.user.role !== 'staff' && (
                        <form className="mt-5 space-y-3 border-t border-slate-100 pt-4" onSubmit={(e) => { e.preventDefault(); staffForm.post('/profile/staff', { preserveScroll: true, onSuccess: () => staffForm.reset() }); }}>
                            <p className="font-extrabold text-slate-900">Staff login banao</p>
                            <p className="text-sm text-slate-500">Staff ads aur enquiries dekh sakta hai, billing nahi.</p>
                            <input className="al-input" placeholder="Staff name" value={staffForm.data.name} onChange={(e) => staffForm.setData('name', e.target.value)} required />
                            <input className="al-input" type="email" placeholder="Staff email" value={staffForm.data.email} onChange={(e) => staffForm.setData('email', e.target.value)} required />
                            {staffForm.errors.email && <span className="al-error">{staffForm.errors.email}</span>}
                            <input className="al-input" type="password" placeholder="Password (min 6)" value={staffForm.data.password} onChange={(e) => staffForm.setData('password', e.target.value)} required />
                            <button className="al-pbtn al-pbtn-meta w-full" disabled={staffForm.processing}>Staff add karo</button>
                        </form>
                    )}
                </div>
            </div>
        </PanelLayout>
    );
}
