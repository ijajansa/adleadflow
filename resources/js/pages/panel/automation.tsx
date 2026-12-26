import PanelLayout, { Pagination } from '../../layouts/panel-layout';
import { inr, num, statusBadge } from '../../lib';
import { Head, router, useForm, usePage } from '@inertiajs/react';

export default function Automation({ ranked, best_id, weakest_id, avg_cpl, total_spend, total_leads, suggestions, rules, settings, weekly_reports, hot_leads, duplicate_leads }: any) {
    const { auth } = usePage<any>().props;
    const ruleForm = useForm({ type: 'pause_high_cpl', threshold: 150, action_value: 20, auto_apply: false, cooldown_hours: 24 });
    const setForm = useForm(settings || {auto_apply_enabled:false,weekly_report_enabled:true,followup_reminders_enabled:true,followup_after_hours:4});
    const maxCpl = Math.max(1, ...ranked.map((c: any) => c.cpl || 0));
    return (
        <PanelLayout title="Smart Suggestions 🤖" subtitle="Which ad is best, which is weak, and what to do next — in simple words.">
            <Head title="Smart Suggestions" />
            <div className="flex flex-wrap items-center gap-3">
                <p className="text-slate-700">Total <b>{inr(total_spend)}</b> spent · <b>{num(total_leads)}</b> enquiries · average <b>{avg_cpl ? inr(avg_cpl) : '—'}</b> per customer</p>
                <button className="al-pbtn al-pbtn-meta ml-auto" onClick={() => router.post('/automation/run', {}, { preserveScroll: true })}>
                    🔍 Check now
                </button>
            </div>

            <div className="al-card mt-5 p-5">
                <div className="flex flex-wrap items-start gap-3">
                    <div className="min-w-0 flex-1"><h2 className="text-lg font-extrabold text-slate-900">Automation controls</h2>
                    <p className="mt-1 text-sm text-slate-500">Auto-apply works only when the master switch and the rule switch are both ON. Cooldown prevents repeated changes. Hot leads: <b>{hot_leads ?? 0}</b> · Duplicates blocked: <b>{duplicate_leads ?? 0}</b></p></div>
                    <div className="flex flex-wrap gap-2">
                        <button className="al-pbtn al-pbtn-ghost" onClick={()=>router.post('/automation/followups',{},{preserveScroll:true})}>⏰ Send follow-up reminders</button>
                        <button className="al-pbtn al-pbtn-wa" onClick={()=>router.post('/automation/weekly-report',{},{preserveScroll:true})}>📊 Send weekly report</button>
                    </div>
                </div>
                {auth.user.role !== 'staff' && <form className="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-4" onSubmit={(e)=>{e.preventDefault();setForm.post('/automation/settings',{preserveScroll:true});}}>
                    {[['auto_apply_enabled','Auto-apply rules'],['weekly_report_enabled','Weekly WhatsApp + email report'],['followup_reminders_enabled','Lead follow-up reminders']].map(([k,label]:any)=>(
                        <label key={k} className="flex items-center gap-2 rounded-2xl bg-slate-50 p-3 text-sm font-bold text-slate-800">
                            <input type="checkbox" checked={!!setForm.data[k]} onChange={(e)=>setForm.setData(k,e.target.checked)} /> {label}
                        </label>))}
                    <label className="rounded-2xl bg-slate-50 p-3 text-sm font-bold text-slate-800">Remind after (hours)
                        <input type="number" min="1" max="72" className="al-input mt-1" value={setForm.data.followup_after_hours} onChange={(e)=>setForm.setData('followup_after_hours',Number(e.target.value))} />
                    </label>
                    <button className="al-pbtn al-pbtn-meta sm:col-span-2 xl:col-span-4" disabled={setForm.processing}>Save automation settings</button>
                </form>}
                {weekly_reports?.length>0 && <p className="mt-3 text-xs text-slate-500">Latest weekly report: {weekly_reports[0].week_start} · WhatsApp {weekly_reports[0].whatsapp_status} · Email {weekly_reports[0].email_status}</p>}
            </div>

            <div className="al-card mt-5 p-5">
                <h2 className="text-lg font-extrabold text-slate-900">Ad ranking — lowest cost per customer is best 🏆</h2>
                <div className="mt-4 space-y-3">
                    {ranked.map((c: any, i: number) => (
                        <div key={c.id} className={`rounded-2xl border p-4 ${c.id === best_id ? 'border-emerald-300 bg-emerald-50' : c.id === weakest_id ? 'border-red-200 bg-red-50' : 'border-slate-200 bg-white'}`}>
                            <div className="flex flex-wrap items-center gap-2">
                                <span className="text-lg">{i === 0 ? '🏆' : c.id === weakest_id ? '⚠️' : `${i + 1}.`}</span>
                                <b className="flex-1 text-slate-900">{c.headline}</b>
                                {c.id === best_id && <span className="al-badge bg-emerald-600 text-white">Best ad</span>}
                                {c.id === weakest_id && <span className="al-badge bg-red-600 text-white">Weakest ad</span>}
                                <span className={`al-badge ${statusBadge(c.status)}`}>{c.status}</span>
                            </div>
                            <div className="mt-2.5 h-3 overflow-hidden rounded-full bg-slate-200/70">
                                <div className={`h-full rounded-full ${c.id === best_id ? 'bg-emerald-500' : c.id === weakest_id ? 'bg-red-500' : 'bg-[#1877f2]'}`}
                                    style={{ width: `${Math.max(6, ((c.cpl || 0) / maxCpl) * 100)}%` }} />
                            </div>
                            <p className="mt-2 text-sm text-slate-700">
                                <b>{inr(c.cpl)}</b> per customer · {num(c.leads_count)} enquiries · {inr(c.spend)} spent · budget {inr(c.daily_budget)}/day
                            </p>
                        </div>
                    ))}
                    {ranked.length === 0 && <p className="py-8 text-center text-slate-500">Ranking will appear after your ads get enquiries.</p>}
                </div>
            </div>

            <div className="mt-5 grid gap-5 xl:grid-cols-3">
                <div className="al-card p-5 xl:col-span-2">
                    <h2 className="text-lg font-extrabold text-slate-900">Suggestions — applied only with your permission, unless auto-apply is enabled</h2>
                    <div className="mt-4 space-y-3">
                        {suggestions.data.map((s: any) => (
                            <div key={s.id} className="rounded-2xl border border-slate-200 p-4">
                                <div className="flex flex-wrap items-center gap-2">
                                    <b className="flex-1 text-slate-900">{s.title}</b>
                                    <span className={`al-badge ${statusBadge(s.status)}`}>{s.status}</span>
                                </div>
                                <p className="mt-1.5 text-sm leading-relaxed text-slate-600">{s.message}</p>
                                {s.status === 'pending' && (
                                    <div className="mt-3 flex gap-2">
                                        <button className="al-pbtn al-pbtn-wa" onClick={() => router.post(`/automation/suggestions/${s.id}/decide`, { decision: 'approve' }, { preserveScroll: true })}>✅ Yes, apply it</button>
                                        <button className="al-pbtn al-pbtn-ghost" onClick={() => router.post(`/automation/suggestions/${s.id}/decide`, { decision: 'dismiss' }, { preserveScroll: true })}>Not now</button>
                                    </div>
                                )}
                            </div>
                        ))}
                        {suggestions.data.length === 0 && <p className="py-6 text-center text-slate-500">No suggestions yet. Press "Check now".</p>}
                    </div>
                    <Pagination page={suggestions} />
                </div>

                <div className="al-card h-fit p-5">
                    <h2 className="text-lg font-extrabold text-slate-900">Auto rules</h2>
                    <p className="mt-1 text-sm text-slate-500">Rules create suggestions. They auto-apply only when you enable auto-apply below and on the rule.</p>
                    <ul className="mt-4 space-y-2.5">
                        {rules.map((r: any) => (
                            <li key={r.id} className="flex items-center gap-2 rounded-2xl bg-slate-50 p-3">
                                <span className="flex-1 text-sm font-bold text-slate-800">{r.name}</span>
                                {auth.user.role !== 'staff' && (<>
                                    <button title="Auto-apply this rule" onClick={() => router.post(`/automation/rules/${r.id}/auto-apply`, {}, { preserveScroll: true })}
                                        className={`al-badge ${r.auto_apply ? 'bg-blue-100 text-blue-800' : 'bg-slate-100 text-slate-500'}`}>AUTO {r.auto_apply ? 'ON' : 'OFF'}</button>
                                    <button onClick={() => router.post(`/automation/rules/${r.id}/toggle`, {}, { preserveScroll: true })}
                                        className={`al-badge ${r.enabled ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600'}`}>
                                        {r.enabled ? 'ON' : 'OFF'}
                                    </button>
                                </>)}
                            </li>
                        ))}
                        {rules.length === 0 && <li className="text-sm text-slate-500">No rules yet.</li>}
                    </ul>
                    {auth.user.role !== 'staff' && (
                        <form className="mt-5 space-y-3 border-t border-slate-100 pt-4" onSubmit={(e) => { e.preventDefault(); ruleForm.post('/automation/rules', { preserveScroll: true }); }}>
                            <label className="al-label">Create a new rule</label>
                            <select className="al-input" value={ruleForm.data.type} onChange={(e) => ruleForm.setData('type', e.target.value)}>
                                <option value="pause_high_cpl">Pause ad if cost per customer is too high</option>
                                <option value="scale_winner">Increase budget for the best ad</option>
                            </select>
                            {ruleForm.data.type === 'pause_high_cpl'
                                ? <div><label className="al-label">Pause above cost per customer (₹)</label>
                                    <input type="number" className="al-input" value={ruleForm.data.threshold} onChange={(e) => ruleForm.setData('threshold', Number(e.target.value))} /></div>
                                : <div><label className="al-label">Increase budget by what %?</label>
                                    <input type="number" className="al-input" value={ruleForm.data.action_value} onChange={(e) => ruleForm.setData('action_value', Number(e.target.value))} /></div>}
                            <label className="flex items-center gap-2 text-sm font-bold text-slate-700"><input type="checkbox" checked={ruleForm.data.auto_apply} onChange={(e)=>ruleForm.setData('auto_apply',e.target.checked)} /> Auto-apply this rule (owner master switch required)</label>
                            <button className="al-pbtn al-pbtn-meta w-full" disabled={ruleForm.processing}>Save rule</button>
                        </form>
                    )}
                </div>
            </div>
        </PanelLayout>
    );
}
