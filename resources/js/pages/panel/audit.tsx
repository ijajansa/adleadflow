import PanelLayout,{Pagination} from '../../layouts/panel-layout';
import {Head} from '@inertiajs/react';
export default function Audit({logs}:any){
 return <PanelLayout title="Audit Log 🛡️" subtitle="Important actions across the platform, newest first.">
  <Head title="Audit Log"/>
  <div className="al-card"><div className="al-table-wrap"><table className="al-table">
   <thead><tr><th className="al-th">Action</th><th className="al-th">User</th><th className="al-th">Business</th><th className="al-th">Subject</th><th className="al-th">When</th></tr></thead>
   <tbody>{logs.data.map((l:any)=><tr key={l.id}><td className="al-td"><b className="text-slate-900">{l.action}</b>{l.meta&&<div className="text-xs text-slate-500">{JSON.stringify(l.meta)}</div>}</td><td className="al-td">{l.user||'—'}</td><td className="al-td">{l.business||'—'}</td><td className="al-td">{l.subject||'—'}</td><td className="al-td">{l.created_at}</td></tr>)}</tbody>
  </table></div>{logs.data.length===0&&<p className="p-6 text-center text-slate-500">No audit entries yet.</p>}</div>
  <Pagination page={logs}/>
 </PanelLayout>;
}
