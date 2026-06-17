import FlashMessage from '@/Components/FlashMessage';
import Pagination from '@/Components/Pagination';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link } from '@inertiajs/react';

export default function Index({ pengumuman, canManage }) {
    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Pengumuman
                </h2>
            }
        >
            <Head title="Pengumuman" />

            <div className="py-8">
                <div className="mx-auto max-w-3xl space-y-4 sm:px-6 lg:px-8">
                    <FlashMessage />

                    {canManage && (
                        <div className="flex justify-end">
                            <Link
                                href={route('pengumuman.kelola')}
                                className="text-sm text-indigo-600 hover:underline"
                            >
                                Kelola Pengumuman →
                            </Link>
                        </div>
                    )}

                    <div className="space-y-3">
                        {pengumuman.data.map((p) => (
                            <div
                                key={p.id}
                                className="rounded-lg bg-white p-5 shadow-sm"
                            >
                                <h3 className="font-semibold text-gray-800">
                                    {p.judul}
                                </h3>
                                <div className="mt-1 text-xs text-gray-400">
                                    {p.author?.name ?? 'Sistem'} ·{' '}
                                    {new Date(
                                        p.published_at,
                                    ).toLocaleDateString('id-ID')}
                                    {p.target && (
                                        <span className="ml-2 rounded bg-gray-100 px-2 py-0.5 capitalize">
                                            {p.target}
                                        </span>
                                    )}
                                </div>
                                <p className="mt-3 whitespace-pre-line text-sm text-gray-700">
                                    {p.isi}
                                </p>
                            </div>
                        ))}
                        {pengumuman.data.length === 0 && (
                            <div className="rounded-lg bg-white p-6 text-center text-gray-500 shadow-sm">
                                Belum ada pengumuman.
                            </div>
                        )}
                    </div>

                    <Pagination links={pengumuman.links} />
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
