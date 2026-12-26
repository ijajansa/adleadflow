import PanelLayout,{Pagination} from '../../layouts/panel-layout';
import {Head,router,useForm} from '@inertiajs/react';
import {inr,num} from '../../lib';
import {useT} from '../../i18n';
function AdBox({label,ad,winner}:any){return <div className={`rounded-2xl border p-4 ${winner?'border-emerald-300 bg-emerald-50':'border-slate-200 bg-white'}`}>
 <div className="flex gap-2"><span className="al-badge bg-blue-100 text-blue-800">Variant {label}</span>{winner&&<span className="al-badge bg-emerald-600 text-white">🏆 Winner</span>}</div>
 <b className="mt-2 block text-slate-900">{ad.headline}</b>
 <p className="mt-1 text-sm text-slate-600">{num(ad.leads_count)} enquiries · {inr(ad.spend)} spent · <b>{ad.cpl?inr(ad.cpl):'—'}</b> per customer · {ad.status}</p></div>;}
export default function AbTests({tests,campaigns}:any){
 const t=useT();
 const form=useForm<any>({name:'',campaign_a_id:campaigns[0]?.id||'',mode:'variant',campaign_b_id:'',variant_headline:'',variant_offer:'',min_leads:20,pause_loser:true});
 return <PanelLayout title={`${t('abTests')} 🧪`} subtitle="Test two ads side by side. The ad with lower cost per customer wins.">
  <Head title="A/B Tests"/>
  <form className="al-card grid gap-3 p-5 md:grid-cols-2" onSubmit={e=>{e.preventDefault();form.post('/ab-tests',{preserveScroll:true});}}>
   <h2 className="text-lg font-extrabold md:col-span-2">Start a new A/B test</h2>
   <input className="al-input" placeholder="Test name, e.g. Haircut headline test" value={form.data.name} onChange={e=>form.setData('name',e.target.value)}/>
   <select className="al-input" value={form.data.campaign_a_id} onChange={e=>form.setData('campaign_a_id',Number(e.target.value))}>{campaigns.map((c:any)=><option key={c.id} value={c.id}>A: {c.headline}</option>)}</select>
   <select className="al-input" value={form.data.mode} onChange={e=>form.setData('mode',e.target.value)}><option value="variant">Create Variant B from Ad A</option><option value="existing">Use an existing ad as B</option></select>
   {form.data.mode==='existing'
    ?<select className="al-input" value={form.data.campaign_b_id} onChange={e=>form.setData('campaign_b_id',Number(e.target.value))}><option value="">Choose Ad B</option>{campaigns.map((c:any)=><option key={c.id} value={c.id}>B: {c.headline}</option>)}</select>
    :<input className="al-input" placeholder="Variant B headline" value={form.data.variant_headline} onChange={e=>form.setData('variant_headline',e.target.value)}/>}
   <input className="al-input" placeholder="Variant B offer (optional)" value={form.data.variant_offer} onChange={e=>form.setData('variant_offer',e.target.value)}/>
   <label className="text-sm font-bold text-slate-700">Minimum enquiries per ad<input type="number" min="1" className="al-input mt-1" value={form.data.min_leads} onChange={e=>form.setData('min_leads',Number(e.target.value))}/></label>
   <label className="flex items-center gap-2 text-sm font-bold"><input type="checkbox" checked={form.data.pause_loser} onChange={e=>form.setData('pause_loser',e.target.checked)}/> Pause the losing ad automatically</label>
   <button className="al-pbtn al-pbtn-meta" disabled={form.processing||campaigns.length===0}>Start A/B test</button>
  </form>
  <div className="mt-5 space-y-4">
   {tests.data.map((test:any)=><div key={test.id} className="al-card p-5">
    <div className="flex flex-wrap items-center gap-2"><b className="flex-1 text-lg text-slate-900">{test.name}</b><span className={`al-badge ${test.status==='completed'?'bg-emerald-100 text-emerald-800':'bg-amber-100 text-amber-800'}`}>{test.status}</span></div>
    <div className="mt-4 grid gap-3 md:grid-cols-2"><AdBox label="A" ad={test.a} winner={test.winner?.id===test.a.id}/><AdBox label="B" ad={test.b} winner={test.winner?.id===test.b.id}/></div>
    {test.decision_note&&<p className="mt-3 rounded-xl bg-blue-50 p-3 text-sm font-semibold text-blue-900">{test.decision_note}</p>}
    {test.status==='running'&&<div className="mt-3 flex flex-wrap gap-2">
      <button className="al-pbtn al-pbtn-meta" onClick={()=>router.post(`/ab-tests/${test.id}/evaluate`,{},{preserveScroll:true})}>Check winner</button>
      <button className="al-pbtn al-pbtn-ghost" onClick={()=>router.post(`/ab-tests/${test.id}/evaluate`,{force:true},{preserveScroll:true})}>Declare winner now</button>
    </div>}
   </div>)}
   {tests.data.length===0&&<div className="al-card p-8 text-center text-slate-500">No A/B tests yet. Start your first test above.</div>}
  </div>
  <Pagination page={tests}/>
 </PanelLayout>;
}
