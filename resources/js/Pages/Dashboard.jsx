import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, usePage } from '@inertiajs/react';

const rupiah = (n) => 'Rp ' + Number(n || 0).toLocaleString('id-ID');

function Stat({ label, value, tone = 'gray' }) {
    const tones = {
        gray: 'text-gray-800',
        green: 'text-green-600',
        red: 'text-red-600',
        indigo: 'text-indigo-600',
    };
    return (
        <div className="rounded-lg bg-white p-5 shadow-sm">
            <div className="text-xs uppercase text-gray-500">{label}</div>
            <div
                className={'mt-1 text-2xl font-bold ' + (tones[tone] || tones.gray)}
            >
                {value}
            </div>
        </div>
    );
}

function MahasiswaDash({ stats }) {
    return (
        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <Stat
                label="IPK"
                value={Number(stats.ipk || 0).toFixed(2)}
                tone="indigo"
            />
            <Stat label="Total SKS Lulus" value={stats.total_sks ?? 0} />
            <Stat
                label="Tunggakan"
                value={rupiah(stats.tunggakan)}
                tone={stats.tunggakan > 0 ? 'red' : 'green'}
            />
            <Stat
                label={`KRS ${stats.krs_periode ?? ''}`}
                value={stats.krs_status ?? '-'}
            />
        </div>
    );
}

function DosenDash({ stats }) {
    return (
        <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <Stat label="Kelas Diampu" value={stats.kelas_diampu ?? 0} />
            <Stat
                label="KRS Menunggu Persetujuan"
                value={stats.krs_pending ?? 0}
                tone={stats.krs_pending > 0 ? 'red' : 'green'}
            />
            <Stat label="Mahasiswa Bimbingan" value={stats.mahasiswa_wali ?? 0} />
        </div>
    );
}

function AdminDash({ stats }) {
    return (
        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <Stat label="Mahasiswa Aktif" value={stats.mahasiswa_aktif ?? 0} />
            <Stat label="Total Dosen" value={stats.total_dosen ?? 0} />
            <Stat label="Total Prodi" value={stats.total_prodi ?? 0} />
            <Stat
                label="Total Lulusan"
                value={stats.total_lulusan ?? 0}
                tone="green"
            />
        </div>
    );
}

function PimpinanDash({ stats }) {
    return (
        <div className="space-y-4">
            <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <Stat label="Mahasiswa Aktif" value={stats.mahasiswa_aktif ?? 0} />
                <Stat
                    label="Total Lulusan"
                    value={stats.total_lulusan ?? 0}
                    tone="green"
                />
                <Stat
                    label="Mahasiswa DO"
                    value={stats.mahasiswa_do ?? 0}
                    tone="red"
                />
            </div>
            <div className="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                <div className="border-b border-gray-100 p-4">
                    <h3 className="font-semibold text-gray-700">
                        Statistik per Program Studi
                    </h3>
                </div>
                <table className="min-w-full divide-y divide-gray-200 text-sm">
                    <thead className="bg-gray-50 text-left text-xs font-medium uppercase text-gray-500">
                        <tr>
                            <th className="px-4 py-3">Prodi</th>
                            <th className="px-4 py-3">Mahasiswa Aktif</th>
                            <th className="px-4 py-3">Rata-rata IPK</th>
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-gray-100">
                        {(stats.per_prodi || []).map((p, i) => (
                            <tr key={i}>
                                <td className="px-4 py-3 font-medium text-gray-900">
                                    {p.prodi}
                                </td>
                                <td className="px-4 py-3 text-gray-600">
                                    {p.aktif}
                                </td>
                                <td className="px-4 py-3 text-gray-600">
                                    {Number(p.rata_ipk).toFixed(2)}
                                </td>
                            </tr>
                        ))}
                        {(stats.per_prodi || []).length === 0 && (
                            <tr>
                                <td
                                    colSpan={3}
                                    className="px-4 py-6 text-center text-gray-500"
                                >
                                    Belum ada data.
                                </td>
                            </tr>
                        )}
                    </tbody>
                </table>
            </div>
        </div>
    );
}

export default function Dashboard() {
    const { role, stats } = usePage().props;

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Dashboard
                </h2>
            }
        >
            <Head title="Dashboard" />

            <div className="py-8">
                <div className="mx-auto max-w-7xl space-y-4 sm:px-6 lg:px-8">
                    {role === 'mahasiswa' && <MahasiswaDash stats={stats} />}
                    {role === 'dosen' && <DosenDash stats={stats} />}
                    {role === 'pimpinan' && <PimpinanDash stats={stats} />}
                    {(role === 'admin' || role === 'staf') && (
                        <AdminDash stats={stats} />
                    )}
                    {!role && (
                        <div className="rounded-lg bg-white p-6 text-gray-600 shadow-sm">
                            Selamat datang di SIA.
                        </div>
                    )}
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
