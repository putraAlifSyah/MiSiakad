import FlashMessage from '@/Components/FlashMessage';
import Pagination from '@/Components/Pagination';
import SecondaryButton from '@/Components/SecondaryButton';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router } from '@inertiajs/react';

export default function Index({ notifications }) {
    const readAll = () => {
        router.put(route('notifikasi.read-all'), {}, { preserveScroll: true });
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Notifikasi
                </h2>
            }
        >
            <Head title="Notifikasi" />

            <div className="py-8">
                <div className="mx-auto max-w-3xl space-y-4 sm:px-6 lg:px-8">
                    <FlashMessage />

                    <div className="flex justify-end">
                        <SecondaryButton onClick={readAll}>
                            Tandai semua dibaca
                        </SecondaryButton>
                    </div>

                    <div className="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                        <ul className="divide-y divide-gray-100">
                            {notifications.data.map((n) => (
                                <li
                                    key={n.id}
                                    className={
                                        'p-4 ' + (n.read_at ? '' : 'bg-indigo-50/40')
                                    }
                                >
                                    <div className="flex items-start justify-between gap-3">
                                        <div>
                                            <div className="font-medium text-gray-800">
                                                {!n.read_at && (
                                                    <span className="mr-2 inline-block h-2 w-2 rounded-full bg-indigo-500" />
                                                )}
                                                {n.title}
                                            </div>
                                            <div className="text-sm text-gray-600">
                                                {n.message}
                                            </div>
                                            <div className="mt-1 text-xs text-gray-400">
                                                {new Date(
                                                    n.created_at,
                                                ).toLocaleString('id-ID')}
                                            </div>
                                        </div>
                                        {n.link && (
                                            <Link
                                                href={route(
                                                    'notifikasi.read',
                                                    n.id,
                                                )}
                                                method="put"
                                                as="button"
                                                className="shrink-0 text-sm text-indigo-600 hover:underline"
                                            >
                                                Buka
                                            </Link>
                                        )}
                                    </div>
                                </li>
                            ))}
                            {notifications.data.length === 0 && (
                                <li className="p-6 text-center text-gray-500">
                                    Tidak ada notifikasi.
                                </li>
                            )}
                        </ul>
                        <Pagination links={notifications.links} />
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
