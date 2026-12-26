import PanelLayout from '../../layouts/panel-layout';
import { inr } from '../../lib';
import { Head, useForm, usePage } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import { useT } from '../../i18n';

const STEPS = ['stepPhoto', 'stepArea', 'stepBudget', 'stepWhatsapp', 'stepCheck'];

export default function CampaignWizard({ presets, min_daily_budget, meta_status, template }: any) {
    const { business } = usePage<any>().props;
    const t = useT();
    const [step, setStep] = useState(0);
    const [preview, setPreview] = useState<string | null>(template?.image_path || null);
    const form = useForm<any>({
        name: template?.name || '', headline: template?.headline || '', offer_text: template?.offer_text || '', media: null, template_id: template?.id || null,
        city: business?.city || '', pincode: '', radius_km: 10,
        age_min: 18, age_max: 45, gender: 'all', interests: template?.interests?.length ? template.interests : presets.interests.slice(0, 2),
        daily_budget: 300, days: 7,
        whatsapp_number: business?.whatsapp_number || '',
        questions: template?.questions?.length ? template.questions : presets.questions,
    });
    const est = useMemo(() => {
        const total = Number(form.data.daily_budget || 0) * Number(form.data.days || 0);
        return {
            total,
            min: Math.max(1, Math.floor(total / presets.cpl_max)),
            max: Math.max(1, Math.ceil(total / presets.cpl_min)),
        };
    }, [form.data.daily_budget, form.data.days]);

    const canNext = [
        form.data.name.trim() && form.data.headline.trim(),
        form.data.city.trim() && form.data.radius_km >= 2,
        form.data.daily_budget >= min_daily_budget && form.data.days >= 1,
        /^[6-9]\d{9}$/.test(form.data.whatsapp_number),
        true,
    ][step];

    const toggleInterest = (i: string) => {
        const cur = form.data.interests as string[];
        form.setData('interests', cur.includes(i) ? cur.filter((x) => x !== i) : [...cur, i].slice(0, 6));
    };
    const Err = ({ f }: any) => form.errors[f] ? <span className="al-error">{form.errors[f]}</span> : null;

    return (
        <PanelLayout title={t('wizardTitle')} subtitle={t('wizardSub')}>
            <Head title="Create New Ad" />
            <div className="mx-auto max-w-4xl">
                <div className="flex gap-1.5 overflow-x-auto pb-1 no-scrollbar">
                    {STEPS.map((s, i) => (
                        <button key={s} onClick={() => i < step && setStep(i)}
                            className={`al-chip flex-1 justify-center ${i === step ? 'bg-[#1877f2] text-white' : i < step ? 'bg-emerald-100 text-emerald-800' : 'bg-white text-slate-500 border border-slate-200'}`}>
                            {i < step ? '✓' : i + 1}. {t(s)}
                        </button>
                    ))}
                </div>

                <div className="al-card mt-4 p-5 sm:p-7">
                    {step === 0 && (
                        <div className="grid gap-6 md:grid-cols-2">
                            <div className="space-y-4">
                                <h2 className="text-xl font-extrabold text-slate-900">Step 1: Photo and offer</h2>
                                <div>
                                    <label className="al-label">Ad name (only for you)</label>
                                    <input className="al-input" placeholder="e.g. Diwali Haircut Offer" value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} />
                                    <Err f="name" />
                                </div>
                                <div>
                                    <label className="al-label">Headline — customers will see this</label>
                                    <input className="al-input" placeholder="e.g. Haircut + Spa only ₹499" value={form.data.headline} onChange={(e) => form.setData('headline', e.target.value)} />
                                    <Err f="headline" />
                                </div>
                                <div>
                                    <label className="al-label">Offer details (optional)</label>
                                    <textarea className="al-input" rows={3} placeholder="e.g. Monday–Friday, appointment par no waiting" value={form.data.offer_text} onChange={(e) => form.setData('offer_text', e.target.value)} />
                                </div>
                                <div>
                                    <label className="al-label">Upload photo / video</label>
                                    <input type="file" accept="image/*,video/*" className="al-input"
                                        onChange={(e) => {
                                            const f = e.target.files?.[0] || null;
                                            form.setData('media', f);
                                            setPreview(f && f.type.startsWith('image') ? URL.createObjectURL(f) : null);
                                        }} />
                                    <Err f="media" />
                                    <p className="mt-1 text-xs text-slate-500">Bright, clear photo of your shop/work works best.</p>
                                </div>
                            </div>
                            <div>
                                <p className="al-label">This is how customers will see it 👇</p>
                                <div className="rounded-3xl border border-slate-200 bg-white p-4 shadow-sm">
                                    <div className="flex items-center gap-2.5">
                                        <span className="grid h-10 w-10 place-items-center rounded-full bg-[#eef5ff]">🏪</span>
                                        <div><p className="text-sm font-extrabold">{business?.name}</p><p className="text-xs text-slate-500">Sponsored · {form.data.city || business?.city}</p></div>
                                    </div>
                                    {preview
                                        ? <img src={preview} alt="Ad preview" className="mt-3 h-44 w-full rounded-2xl object-cover" />
                                        : <div className="mt-3 grid h-44 place-items-center rounded-2xl bg-gradient-to-br from-[#1877f2] to-[#25d366] px-4 text-center text-white">
                                            <p className="text-xl font-black drop-shadow">{form.data.headline || 'Your headline here'}</p>
                                          </div>}
                                    <p className="mt-3 font-bold text-slate-900">{form.data.headline || 'Your headline'}</p>
                                    {form.data.offer_text && <p className="text-sm text-slate-600">{form.data.offer_text}</p>}
                                    <div className="al-btn al-btn-wa mt-3 w-full">💬 Send WhatsApp Message</div>
                                </div>
                            </div>
                        </div>
                    )}

                    {step === 1 && (
                        <div className="space-y-5">
                            <h2 className="text-xl font-extrabold text-slate-900">Step 2: Kis area me ad dikhayein?</h2>
                            <div className="grid gap-4 sm:grid-cols-3">
                                <div><label className="al-label">City</label>
                                    <input className="al-input" value={form.data.city} onChange={(e) => form.setData('city', e.target.value)} placeholder="Satna" /><Err f="city" /></div>
                                <div><label className="al-label">Pincode (optional)</label>
                                    <input className="al-input" value={form.data.pincode} onChange={(e) => form.setData('pincode', e.target.value.replace(/\D/g, '').slice(0, 6))} placeholder="485001" inputMode="numeric" /><Err f="pincode" /></div>
                                <div><label className="al-label">Kitni door tak? — {form.data.radius_km} km</label>
                                    <input type="range" min={2} max={50} value={form.data.radius_km} onChange={(e) => form.setData('radius_km', Number(e.target.value))} className="w-full accent-[#1877f2]" />
                                    <p className="text-xs text-slate-500">Shop ke aas-paas {form.data.radius_km} km ke logo ko ad dikhega.</p></div>
                            </div>
                            <div className="grid gap-4 sm:grid-cols-3">
                                <div><label className="al-label">Age from</label>
                                    <input type="number" className="al-input" value={form.data.age_min} onChange={(e) => form.setData('age_min', Number(e.target.value))} /></div>
                                <div><label className="al-label">Age to</label>
                                    <input type="number" className="al-input" value={form.data.age_max} onChange={(e) => form.setData('age_max', Number(e.target.value))} /><Err f="age_max" /></div>
                                <div><label className="al-label">Kisko dikhayein?</label>
                                    <div className="flex gap-2">
                                        {[['all', 'Sabko'], ['female', 'Women'], ['male', 'Men']].map(([v, l]) => (
                                            <button key={v} type="button" onClick={() => form.setData('gender', v)}
                                                className={`al-chip border ${form.data.gender === v ? 'border-[#1877f2] bg-[#1877f2] text-white' : 'border-slate-300 bg-white text-slate-700'}`}>{l}</button>
                                        ))}
                                    </div></div>
                            </div>
                            <div>
                                <label className="al-label">Interest (humne {business?.category_label} ke hisaab se chun liye hain)</label>
                                <div className="flex flex-wrap gap-2">
                                    {presets.interests.map((i: string) => (
                                        <button key={i} type="button" onClick={() => toggleInterest(i)}
                                            className={`al-chip border ${form.data.interests.includes(i) ? 'border-[#25d366] bg-[#25d366]/15 text-[#075e54]' : 'border-slate-300 bg-white text-slate-600'}`}>
                                            {form.data.interests.includes(i) ? '✓ ' : ''}{i}
                                        </button>
                                    ))}
                                </div>
                            </div>
                        </div>
                    )}

                    {step === 2 && (
                        <div className="space-y-5">
                            <h2 className="text-xl font-extrabold text-slate-900">Step 3: Budget — kitna kharch karna hai?</h2>
                            <div>
                                <label className="al-label">Roz ka budget: <span className="text-lg font-black text-[#0f52a8]">{inr(form.data.daily_budget)} / day</span></label>
                                <input type="range" min={100} max={2000} step={50} value={form.data.daily_budget}
                                    onChange={(e) => form.setData('daily_budget', Number(e.target.value))} className="w-full accent-[#1877f2]" />
                                <div className="flex flex-wrap gap-2">
                                    {[100, 200, 300, 500, 1000].map((v) => (
                                        <button key={v} type="button" onClick={() => form.setData('daily_budget', v)}
                                            className={`al-chip border ${form.data.daily_budget === v ? 'border-[#1877f2] bg-[#1877f2] text-white' : 'border-slate-300 bg-white'}`}>{inr(v)}/day</button>
                                    ))}
                                </div>
                                <Err f="daily_budget" />
                            </div>
                            <div>
                                <label className="al-label">Kitne din chalana hai?</label>
                                <div className="flex flex-wrap gap-2">
                                    {[3, 7, 14, 30].map((v) => (
                                        <button key={v} type="button" onClick={() => form.setData('days', v)}
                                            className={`al-chip border ${form.data.days === v ? 'border-[#1877f2] bg-[#1877f2] text-white' : 'border-slate-300 bg-white'}`}>{v} days</button>
                                    ))}
                                </div>
                            </div>
                            <div className="rounded-3xl bg-[#eef5ff] p-5">
                                <p className="text-sm font-extrabold uppercase tracking-wide text-[#0f52a8]">Estimate</p>
                                <p className="mt-1 text-2xl font-black text-slate-900">Total {inr(est.total)} → approx {est.min}–{est.max} customer enquiries</p>
                                <p className="mt-1 text-sm text-slate-600">Ek customer ka andaaz kharch {inr(presets.cpl_min)}–{inr(presets.cpl_max)} ({business?.category_label} average). Asli result photo/offer par depend karta hai. Kabhi bhi pause kar sakte ho.</p>
                            </div>
                        </div>
                    )}

                    {step === 3 && (
                        <div className="space-y-5">
                            <h2 className="text-xl font-extrabold text-slate-900">Step 4: Enquiry kahan aayegi?</h2>
                            <div className="max-w-md">
                                <label className="al-label">WhatsApp number (10 digit)</label>
                                <input className="al-input" inputMode="numeric" maxLength={10} value={form.data.whatsapp_number}
                                    onChange={(e) => form.setData('whatsapp_number', e.target.value.replace(/\D/g, '').slice(0, 10))} />
                                <Err f="whatsapp_number" />
                                <p className="mt-1 text-xs text-slate-500">Har enquiry ka alert is number par aayega.</p>
                            </div>
                            <div>
                                <label className="al-label">Customer se kya poochna hai? (name + mobile auto aayega)</label>
                                <div className="space-y-2">
                                    {form.data.questions.map((q: string, i: number) => (
                                        <div key={i} className="flex gap-2">
                                            <input className="al-input" value={q} onChange={(e) => {
                                                const qs = [...form.data.questions]; qs[i] = e.target.value; form.setData('questions', qs);
                                            }} />
                                            <button type="button" className="al-pbtn al-pbtn-danger"
                                                onClick={() => form.setData('questions', form.data.questions.filter((_: any, j: number) => j !== i))}>✕</button>
                                        </div>
                                    ))}
                                    {form.data.questions.length < 4 && (
                                        <button type="button" className="al-pbtn al-pbtn-ghost"
                                            onClick={() => form.setData('questions', [...form.data.questions, ''])}>➕ Ek aur sawal</button>
                                    )}
                                </div>
                            </div>
                        </div>
                    )}

                    {step === 4 && (
                        <div className="space-y-4">
                            <h2 className="text-xl font-extrabold text-slate-900">Step 5: Check karo aur ad start karo 🚀</h2>
                            <dl className="grid gap-3 sm:grid-cols-2">
                                {[
                                    ['Ad', form.data.headline], ['Area', `${form.data.city} · ${form.data.radius_km} km`],
                                    ['Kisko', `${form.data.age_min}–${form.data.age_max} age · ${form.data.gender === 'all' ? 'Sabko' : form.data.gender}`],
                                    ['Budget', `${inr(form.data.daily_budget)}/day × ${form.data.days} days = ${inr(est.total)}`],
                                    ['Expected enquiries', `${est.min}–${est.max} approx`],
                                    ['WhatsApp', form.data.whatsapp_number],
                                ].map(([k, v]) => (
                                    <div key={k} className="rounded-2xl bg-slate-50 p-3.5">
                                        <dt className="text-xs font-extrabold uppercase tracking-wide text-slate-500">{k}</dt>
                                        <dd className="mt-0.5 font-bold text-slate-900">{v}</dd>
                                    </div>
                                ))}
                            </dl>
                            {meta_status !== 'connected' && (
                                <p className="rounded-2xl border border-violet-200 bg-violet-50 p-4 text-sm font-semibold text-violet-900">
                                    🧪 Facebook abhi connected nahi hai, isliye ad <b>demo (simulator) mode</b> me chalega — sab kuch test kar sakte ho, koi paisa nahi katega. Real ad ke liye "Connect Facebook" page dekho.
                                </p>
                            )}
                        </div>
                    )}

                    <div className="mt-7 flex flex-wrap gap-3">
                        {step > 0 && <button className="al-pbtn al-pbtn-ghost" onClick={() => setStep(step - 1)}>{t('back')}</button>}
                        <div className="flex-1" />
                        {step < 4
                            ? <button className="al-pbtn al-pbtn-meta !px-7 !py-3 text-base" disabled={!canNext} onClick={() => setStep(step + 1)}>{t('next')}</button>
                            : <button className="al-pbtn al-pbtn-wa !px-7 !py-3 text-base" disabled={form.processing}
                                onClick={() => form.post('/campaigns', { forceFormData: true })}>{t('startAd')}</button>}
                    </div>
                    {!canNext && step < 4 && <p className="mt-2 text-right text-xs font-semibold text-slate-500">Upar ki jaankari bharo, phir aage badho.</p>}
                </div>
            </div>
        </PanelLayout>
    );
}
