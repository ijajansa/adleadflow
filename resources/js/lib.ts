export const inr = (n: any) => '₹' + Number(n || 0).toLocaleString('en-IN', { maximumFractionDigits: 0 });
export const inrExact = (n: any) => '₹' + Number(n || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
export const num = (n: any) => Number(n || 0).toLocaleString('en-IN');
export const statusBadge = (s: string) => ({
    active: 'bg-emerald-100 text-emerald-800', paused: 'bg-amber-100 text-amber-800',
    draft: 'bg-slate-200 text-slate-700', ended: 'bg-slate-200 text-slate-600',
    new: 'bg-[#25d366]/20 text-[#075e54]', contacted: 'bg-blue-100 text-blue-800',
    converted: 'bg-emerald-600 text-white', lost: 'bg-red-100 text-red-700',
    pending: 'bg-amber-100 text-amber-800', applied: 'bg-emerald-100 text-emerald-800',
    dismissed: 'bg-slate-200 text-slate-600', simulator: 'bg-violet-100 text-violet-800',
    live: 'bg-emerald-100 text-emerald-800', connected: 'bg-emerald-100 text-emerald-800',
    not_connected: 'bg-red-100 text-red-700', sent: 'bg-emerald-100 text-emerald-800',
    failed: 'bg-red-100 text-red-700',
} as any)[s] || 'bg-slate-100 text-slate-700';
