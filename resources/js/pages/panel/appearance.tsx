import PanelLayout from '../../layouts/panel-layout';
import {Head,router} from '@inertiajs/react';
import {useT} from '../../i18n';
const THEMES=[
 {id:'meta-blue',name:'Meta Blue',desc:'Default blue gradient with WhatsApp green accents',css:'linear-gradient(135deg,#0a2e5c,#1877f2)'},
 {id:'whatsapp-green',name:'WhatsApp Green',desc:'Green-first dashboard',css:'linear-gradient(135deg,#075e54,#25d366)'},
 {id:'royal-purple',name:'Royal Purple',desc:'Purple gradient, premium feel',css:'linear-gradient(135deg,#3b0764,#9333ea)'},
 {id:'sunset-orange',name:'Sunset Orange',desc:'Warm orange and pink',css:'linear-gradient(135deg,#7c2d12,#f97316 55%,#ec4899)'},
 {id:'ocean-teal',name:'Ocean Teal',desc:'Calm teal and cyan',css:'linear-gradient(135deg,#134e4a,#0d9488 55%,#06b6d4)'},
 {id:'rose-pink',name:'Rose Pink',desc:'Soft rose gradient',css:'linear-gradient(135deg,#881337,#e11d48 55%,#fb7185)'},
 {id:'charcoal-gold',name:'Charcoal Gold',desc:'Dark charcoal with gold',css:'linear-gradient(135deg,#111827,#374151 55%,#d4af37)'},
];
export default function Appearance({theme}:any){
 const t=useT();
 return <PanelLayout title={`${t('appearance')} 🎨`} subtitle="Choose your dashboard colour. It is saved for your login only — owner, staff and superadmin can each choose their own.">
  <Head title="Appearance"/>
  <div className="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
   {THEMES.map(th=><div key={th.id} className={`al-card overflow-hidden ${theme===th.id?'ring-2 ring-[#1877f2]':''}`}>
    <div className="flex h-36 flex-col justify-between p-5 text-white" style={{background:th.css}}>
      <span className="grid h-10 w-10 place-items-center rounded-2xl bg-white text-xl font-black text-slate-900">A</span>
      <div><b className="text-lg">AdLeadFlow</b><p className="text-xs opacity-90">Dashboard preview</p></div>
    </div>
    <div className="p-5"><b className="text-slate-900">{th.name}</b><p className="mt-1 text-sm text-slate-600">{th.desc}</p>
    <button disabled={theme===th.id} onClick={()=>router.post('/appearance',{theme:th.id},{preserveScroll:true})} className="al-pbtn al-pbtn-meta mt-4 w-full disabled:opacity-60">{theme===th.id?'✓ Current theme':'Apply theme'}</button></div>
   </div>)}
  </div>
  <button className="al-pbtn al-pbtn-ghost mt-5" onClick={()=>router.post('/appearance',{theme:'meta-blue'},{preserveScroll:true})}>Reset to Meta Blue</button>
 </PanelLayout>;
}
