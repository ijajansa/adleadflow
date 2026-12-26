import PanelLayout,{Pagination} from '../../layouts/panel-layout';
import {Head,router,useForm} from '@inertiajs/react';
import {inr,inrExact,num} from '../../lib';
import {useT} from '../../i18n';
export default function Reseller({is_admin,resellers,selected,businesses,earnings,payouts,all_businesses,categories}:any){
 const t=useT();
 const resellerForm=useForm<any>({name:'',email:'',phone:'',commission_percent:20,password:'password'});
 const clientForm=useForm<any>({owner_name:'',owner_email:'',business_name:'',category:'salon',city:'',whatsapp_number:'',password:'password'});
 const assignForm=useForm<any>({business_id:all_businesses?.[0]?.id||'',reseller_id:selected?.id||'',commission_percent:''});
 const payoutForm=useForm<any>({reseller_id:selected?.id||'',amount:selected?.pending||0,method:'bank',reference:''});
 return <PanelLayout title={`${t('reseller')} 🤝`} subtitle="Manage client businesses, earn commission on plan/platform fees only, and track payouts.">
  <Head title="Reseller"/>
  {is_admin&&<div className="mb-5 flex gap-2 overflow-x-auto pb-1 no-scrollbar">{resellers.map((r:any)=><button key={r.id} onClick={()=>router.get('/reseller',{reseller_id:r.id})} className={`al-chip ${selected?.id===r.id?'bg-[#1877f2] text-white':'bg-white border border-slate-200'}`}>{r.name} · {r.code}</button>)}</div>}
  <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
   {[['Client businesses',num(businesses?.total||0)],['Pending commission',inrExact(selected?.pending||0)],['Plan commission rate',`${selected?.commission_percent??20}%`],['Referral code',selected?.code||'—']].map(([k,v]:any)=><div key={k} className="al-card p-5"><p className="text-[13px] font-extrabold uppercase tracking-wide text-slate-500">{k}</p><p className="mt-1.5 break-words text-2xl font-black text-slate-900">{v}</p></div>)}
  </div>
  {selected&&<div className="al-card mt-5 border-l-4 border-l-emerald-500 p-5"><b>Commission rule:</b> <span className="text-slate-600">You earn commission only on the client’s plan/platform fee. Wallet recharge is the client’s Meta ad budget, so it earns no commission. Example: ₹999 plan at 20% = ₹199.80 commission; ₹2,500 wallet recharge = ₹0.</span></div>}
  {selected&&<div className="al-card mt-5 p-5"><b>Referral link:</b> <span className="break-all text-blue-700">{selected.referral_link}</span><p className="mt-1 text-sm text-slate-500">Businesses registering with this link are automatically added under this reseller.</p></div>}

  <div className="al-card mt-5"><div className="flex items-center justify-between p-5 pb-0"><h2 className="text-lg font-extrabold">Client businesses</h2></div>
   <div className="al-table-wrap"><table className="al-table"><thead><tr><th className="al-th">Business</th><th className="al-th">Plan</th><th className="al-th">Wallet</th><th className="al-th">Ads / Leads</th><th className="al-th">Action</th></tr></thead>
   <tbody>{businesses?.data?.map((b:any)=><tr key={b.id}><td className="al-td"><b className="text-slate-900">{b.name}</b><br/><span className="text-slate-500">{b.category} · {b.city} · {b.owner}</span></td><td className="al-td">{b.plan_slug}</td><td className="al-td font-bold">{inr(b.wallet_balance)}</td><td className="al-td">{b.campaigns_count} / {b.leads_count}</td><td className="al-td"><button className="al-pbtn al-pbtn-meta !px-3 !py-1.5 text-xs" onClick={()=>router.post(`/reseller/act-as/${b.id}`)}>Manage →</button></td></tr>)}</tbody></table></div>
   {(!businesses||businesses.data.length===0)&&<p className="p-6 text-center text-slate-500">No client businesses yet. Create one below or share the referral link.</p>}
  </div>
  {businesses&&<Pagination page={businesses}/>}

  <div className="mt-5 grid gap-5 xl:grid-cols-2">
   <form className="al-card grid gap-3 p-5 md:grid-cols-2" onSubmit={e=>{e.preventDefault();clientForm.post('/reseller/clients',{preserveScroll:true});}}>
    <h2 className="text-lg font-extrabold md:col-span-2">Add a client business</h2>
    <input className="al-input" placeholder="Owner name" value={clientForm.data.owner_name} onChange={e=>clientForm.setData('owner_name',e.target.value)}/>
    <input className="al-input" placeholder="Owner email" value={clientForm.data.owner_email} onChange={e=>clientForm.setData('owner_email',e.target.value)}/>
    <input className="al-input" placeholder="Business name" value={clientForm.data.business_name} onChange={e=>clientForm.setData('business_name',e.target.value)}/>
    <select className="al-input" value={clientForm.data.category} onChange={e=>clientForm.setData('category',e.target.value)}>{categories.map((c:any)=><option key={c.value} value={c.value}>{c.label}</option>)}</select>
    <input className="al-input" placeholder="City" value={clientForm.data.city} onChange={e=>clientForm.setData('city',e.target.value)}/>
    <input className="al-input" placeholder="WhatsApp number" value={clientForm.data.whatsapp_number} onChange={e=>clientForm.setData('whatsapp_number',e.target.value)}/>
    <button className="al-pbtn al-pbtn-wa md:col-span-2" disabled={clientForm.processing}>Create client</button>
   </form>

   {is_admin&&<div className="space-y-5">
    <form className="al-card grid gap-3 p-5 md:grid-cols-2" onSubmit={e=>{e.preventDefault();resellerForm.post('/admin/resellers',{preserveScroll:true});}}>
     <h2 className="text-lg font-extrabold md:col-span-2">Create reseller (superadmin)</h2>
     <input className="al-input" placeholder="Name" value={resellerForm.data.name} onChange={e=>resellerForm.setData('name',e.target.value)}/>
     <input className="al-input" placeholder="Email" value={resellerForm.data.email} onChange={e=>resellerForm.setData('email',e.target.value)}/>
     <input className="al-input" placeholder="Phone" value={resellerForm.data.phone} onChange={e=>resellerForm.setData('phone',e.target.value)}/>
     <label className="text-sm font-bold">Plan commission %<input type="number" className="al-input mt-1" value={resellerForm.data.commission_percent} onChange={e=>resellerForm.setData('commission_percent',Number(e.target.value))}/></label>
     <button className="al-pbtn al-pbtn-meta md:col-span-2">Create reseller</button>
    </form>
    <form className="al-card grid gap-3 p-5 md:grid-cols-2" onSubmit={e=>{e.preventDefault();assignForm.post('/admin/resellers/assign',{preserveScroll:true});}}>
     <h2 className="text-lg font-extrabold md:col-span-2">Assign business to reseller</h2>
     <select className="al-input" value={assignForm.data.business_id} onChange={e=>assignForm.setData('business_id',Number(e.target.value))}>{all_businesses.map((b:any)=><option key={b.id} value={b.id}>{b.name} · {b.city}</option>)}</select>
     <select className="al-input" value={assignForm.data.reseller_id} onChange={e=>assignForm.setData('reseller_id',e.target.value?Number(e.target.value):'')}><option value="">No reseller</option>{resellers.map((r:any)=><option key={r.id} value={r.id}>{r.name}</option>)}</select>
     <input className="al-input" placeholder="Special plan commission % (optional)" value={assignForm.data.commission_percent} onChange={e=>assignForm.setData('commission_percent',e.target.value)}/>
     <button className="al-pbtn al-pbtn-ghost">Save assignment</button>
    </form>
    <form className="al-card grid gap-3 p-5 md:grid-cols-2" onSubmit={e=>{e.preventDefault();payoutForm.setData('reseller_id',selected?.id);payoutForm.post('/admin/resellers/payout',{preserveScroll:true});}}>
     <h2 className="text-lg font-extrabold md:col-span-2">Record payout</h2>
     <label className="text-sm font-bold">Amount (₹)<input type="number" className="al-input mt-1" value={payoutForm.data.amount} onChange={e=>payoutForm.setData('amount',Number(e.target.value))}/></label>
     <input className="al-input self-end" placeholder="Reference / UTR" value={payoutForm.data.reference} onChange={e=>payoutForm.setData('reference',e.target.value)}/>
     <button className="al-pbtn al-pbtn-wa md:col-span-2">Record payout</button>
    </form>
   </div>}
  </div>

  <div className="mt-5 grid gap-5 xl:grid-cols-2">
   <div className="al-card"><h2 className="p-5 pb-0 text-lg font-extrabold">Commission earnings</h2><p className="px-5 pt-1 text-sm text-slate-500">Plan/platform fees only — wallet recharges do not appear here and earn no commission.</p>
    <div className="al-table-wrap"><table className="al-table !min-w-0"><thead><tr><th className="al-th">Business</th><th className="al-th">Plan fee</th><th className="al-th">Commission</th><th className="al-th">Status</th></tr></thead>
    <tbody>{earnings?.data?.map((e:any)=><tr key={e.id}><td className="al-td"><b>{e.business}</b><br/><span className="text-slate-500">{e.created_at}</span></td><td className="al-td">{inrExact(e.base_amount)}<br/><span className="text-slate-500">{e.purpose==='plan'?`Plan fee${e.plan_slug?` · ${e.plan_slug}`:''}`:e.purpose}</span></td><td className="al-td font-bold">{inrExact(e.commission_amount)} ({e.commission_percent}%)</td><td className="al-td"><span className={`al-badge ${e.status==='paid'?'bg-emerald-100 text-emerald-800':'bg-amber-100 text-amber-800'}`}>{e.status}</span></td></tr>)}</tbody></table></div>
    {(!earnings||earnings.data.length===0)&&<p className="p-6 text-center text-slate-500">No commission earned yet.</p>}
   </div>
   <div className="al-card p-5"><h2 className="text-lg font-extrabold">Payout history</h2>
    <ul className="mt-3 space-y-2">{payouts.map((p:any)=><li key={p.id} className="flex justify-between rounded-2xl bg-slate-50 p-3 text-sm"><span><b>{inr(p.amount)}</b> · {p.method} {p.reference}</span><span className="text-slate-500">{p.paid_at}</span></li>)}</ul>
    {payouts.length===0&&<p className="mt-3 text-slate-500">No payouts yet.</p>}
   </div>
  </div>
  {earnings&&<Pagination page={earnings}/>}
 </PanelLayout>;
}
