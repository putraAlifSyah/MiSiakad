import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link } from '@inertiajs/react';

export default function Index({ logs }) {
    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Audit Log Aktivitas
                </h2>
            }
        >
            <Head title="Audit Log" />

            <div className="py-8">
                <div className="mx-auto max-w-7xl sm:px-6 lg:px-8">
                    <div className="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                        <table className="min-w-full divide-y divide-gray-200 text-sm">
                            <thead className="bg-gray-50 text-left text-xs font-medium uppercase text-gray-500">
                                <tr>
                                    <th className="px-4 py-3">Waktu</th>
                                    <th className="px-4 py-3">Pengguna</th>
                                    <th className="px-4 py-3">Aksi</th>
                                    <th className="px-4 py-3">Objek</th>
                                    <th className="px-4 py-3">IP</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-100">
                                {logs.data.map((log) => (
                                    <tr key={log.id}>
                                        <td className="whitespace-nowrap px-4 py-3 text-gray-600">
                                            {new Date(
                                                log.created_at,
                                            ).toLocaleString('id-ID')}
                                        </td>
                                        <td className="px-4 py-3 text-gray-700">
                                            {log.user?.name ?? 'Sistem'}
                                        </td>
                                        <td className="px-4 py-3 font-medium text-gray-900">
                                            {log.action}
                                        </td>
                                        <td className="px-4 py-3 text-gray-600">
                                            {log.auditable_type
                                                ? `${log.auditable_type.split('\\').pop()} #${log.auditable_id}`
                                                : '-'}
                                        </td>
                                        <td className="px-4 py-3 text-gray-500">
                                            {log.ip_address ?? '-'}
                                        </td>
                                    </tr>
                                ))}
                                {logs.data.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={5}
                                            className="px-4 py-6 text-center text-gray-500"
                                        >
                                            Belum ada aktivitas tercatat.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>

                        <div className="flex flex-wrap gap-1 border-t border-gray-100 p-4">
                            {logs.links.map((link, i) => (
                                <Link
                                    key={i}
                                    href={link.url || '#'}
                                    className={
                                        'rounded px-3 py-1 text-sm ' +
                                        (link.active
                                            ? 'bg-indigo-600 text-white'
                                            : 'text-gray-600 hover:bg-gray-100') +
                                        (!link.url
                                            ? ' pointer-events-none opacity-50'
                                            : '')
                                    }
                                    dangerouslySetInnerHTML={{
                                        __html: link.label,
                                    }}
                                />
                            ))}
                        </div>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
