import PublicLayout from '../../layouts/public-layout';
import { Head } from '@inertiajs/react';
export default function Privacy() {
    return (
        <PublicLayout>
            <Head title="Privacy Policy" />
            <section className="al-wrap max-w-3xl py-16">
                <h1 className="text-4xl font-black text-slate-900">Privacy Policy</h1>
                <div className="mt-6 space-y-4 leading-relaxed text-slate-700">
                    <p>AdLeadFlow helps small businesses run Facebook & Instagram ads and receive customer enquiries on WhatsApp.</p>
                    <p><b>What we collect:</b> business name, category, city, WhatsApp number, ad content you create, and lead details (name, phone, city, answers) submitted through your ads.</p>
                    <p><b>How we use it:</b> only to run your ads, deliver leads to you, show reports and improve suggestions. We never sell lead data.</p>
                    <p><b>Meta data:</b> if you connect your Facebook Page / ad account, access tokens are stored encrypted and used only to create and manage your ads and fetch your leads.</p>
                    <p><b>Your control:</b> you can pause ads, disconnect Meta, or ask us to delete your account and data anytime via WhatsApp support.</p>
                </div>
            </section>
        </PublicLayout>
    );
}
