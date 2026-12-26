import PanelLayout,{Pagination} from '../../layouts/panel-layout';
import {Head,Link,router,useForm} from '@inertiajs/react';
import {useT} from '../../i18n';
export default function Templates({templates,category,categories}:any){
 const t=useT(); const form=useForm<any>({name:'',headline:'',offer_text:'',category:category==='all'?'other':category,media:null});
 return <PanelLayout title={`${t('templates')} 🎨`} subtitle="Ready-made headlines and designs for your business category. Pick one and your ad is half ready.">
  <Head title="Ad Templates"/>
  <div className="flex gap-2 overflow-x-auto pb-1 no-scrollbar">
   <button onClick={()=>router.get('/templates',{category:'all'})} className={`al-chip ${category==='all'?'bg-[#1877f2] text-white':'bg-white border border-slate-200'}`}>All</button>
   {categories.map((c:any)=><button key={c.slug} onClick={()=>router.get('/templates',{category:c.slug})} className={`al-chip ${category===c.slug?'bg-[#1877f2] text-white':'bg-white border border-slate-200'}`}>{c.label}</button>)}
  </div>
  <div className="mt-5 grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
   {templates.data.map((tpl:any)=><div key={tpl.id} className="al-card overflow-hidden">
    <img src={tpl.image_path||`/images/templates/${tpl.category}.svg`} alt={tpl.name} className="aspect-square w-full object-cover"/>
    <div className="p-5"><div className="flex gap-2"><span className="al-badge bg-blue-100 text-blue-800">{tpl.category.replace('_',' ')}</span>{tpl.is_system&&<span className="al-badge bg-emerald-100 text-emerald-800">Ready-made</span>}</div>
    <h3 className="mt-2 font-extrabold text-slate-900">{tpl.headline}</h3><p className="mt-1 text-sm text-slate-600">{tpl.offer_text}</p>
    <Link href={`/campaigns/new?template=${tpl.id}`} className="al-pbtn al-pbtn-wa mt-4 w-full">Use this template →</Link></div>
   </div>)}
  </div>
  {templates.data.length===0&&<div className="al-card mt-5 p-8 text-center text-slate-500">No templates in this category yet.</div>}
  <Pagination page={templates}/>
  <form className="al-card mt-6 grid gap-3 p-5 md:grid-cols-2" onSubmit={e=>{e.preventDefault();form.post('/templates',{forceFormData:true,preserveScroll:true});}}>
   <h2 className="text-lg font-extrabold md:col-span-2">Save your own template</h2>
   <input className="al-input" placeholder="Template name" value={form.data.name} onChange={e=>form.setData('name',e.target.value)}/>
   <select className="al-input" value={form.data.category} onChange={e=>form.setData('category',e.target.value)}>{categories.map((c:any)=><option key={c.slug} value={c.slug}>{c.label}</option>)}</select>
   <input className="al-input md:col-span-2" placeholder="Headline customers will see" value={form.data.headline} onChange={e=>form.setData('headline',e.target.value)}/>
   <textarea className="al-input md:col-span-2" placeholder="Offer details" value={form.data.offer_text} onChange={e=>form.setData('offer_text',e.target.value)}/>
   <input type="file" accept="image/*" className="al-input" onChange={e=>form.setData('media',e.target.files?.[0]||null)}/>
   <button className="al-pbtn al-pbtn-meta" disabled={form.processing}>Save template</button>
  </form>
 </PanelLayout>;
}
