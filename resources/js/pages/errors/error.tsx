import { Head, Link } from '@inertiajs/react';
export default function ErrorPage({ status }: any) {
    const msg: any = { 403: 'You do not have access to this page.', 404: 'This page was not found.', 419: 'Your session expired. Please try again.', 500: 'Something went wrong on our side.', 503: 'We are doing maintenance. Please come back soon.' };
    return (
        <div className="grid min-h-screen place-items-center bg-[#f4f7fc] px-4">
            <Head title={`Error ${status}`} />
            <div className="al-card max-w-md p-8 text-center">
                <p className="text-6xl font-black text-[#1877f2]">{status}</p>
                <p className="mt-3 font-bold text-slate-700">{msg[status] || 'Something went wrong.'}</p>
                <Link href="/" className="al-btn al-btn-meta mt-6">Go to Home</Link>
            </div>
        </div>
    );
}
