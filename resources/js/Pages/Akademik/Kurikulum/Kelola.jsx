import FlashMessage from '@/Components/FlashMessage';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router, useForm } from '@inertiajs/react';

export default function Kelola({ kurikulum, attached, available }) {
    const { data, setData, post, processing, errors, reset } = useForm({
        mata_kuliah_id: available[0]?.id ?? '',
        semester: 1,
    });

    const attach = (e) => {
        e.preventDefault();
        post(route('akademik.kurikulum.mk.attach', kurikulum.id), {
            preserveScroll: true,
            onSuccess: () => reset('mata_kuliah_id'),
        });
    };

    const detach = (mk) => {
        if (confirm(`Keluarkan ${mk.nama} dari kurikulum?`)) {
            router.delete(
                route('akademik.kurikulum.mk.detach', [kurikulum.id, mk.id]),
                { preserveScroll: true },
            );
        }
    };

    const totalSks = attached.reduce((sum, mk) => sum + mk.sks, 0);

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Kelola Kurikulum — {kurikulum.nama}
                </h2>
            }
        >
            <Head title={`Kelola ${kurikulum.nama}`} />

            <div className="py-8">
                <div className="mx-auto max-w-4xl space-y-4 sm:px-6 lg:px-8">
                    <FlashMessage />

                    <div className="flex items-center justify-between text-sm text-gray-600">
                        <span>
                            Prodi: <strong>{kurikulum.prodi?.nama}</strong> ·
                            Tahun {kurikulum.tahun_berlaku} · Total{' '}
                            <strong>{totalSks} SKS</strong> dari{' '}
                            {attached.length} MK
                        </span>
                        <Link
                            href={route('akademik.kurikulum.index')}
                            className="text-indigo-600 hover:underline"
                        >
                            ← Kembali
                        </Link>
                    </div>

                    <form
                        onSubmit={attach}
                        className="flex flex-wrap items-end gap-3 bg-white p-4 shadow-sm sm:rounded-lg"
                    >
                        <div className="flex-1">
                            <InputLabel
                                htmlFor="mata_kuliah_id"
                                value="Tambah Mata Kuliah"
                            />
                            <select
                                id="mata_kuliah_id"
                                value={data.mata_kuliah_id}
                                onChange={(e) =>
                                    setData('mata_kuliah_id', e.target.value)
                                }
                                className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                disabled={available.length === 0}
                            >
                                {available.length === 0 && (
                                    <option value="">
                                        Semua MK prodi sudah masuk
                                    </option>
                                )}
                                {available.map((mk) => (
                                    <option key={mk.id} value={mk.id}>
                                        {mk.kode} — {mk.nama}
                                    </option>
                                ))}
                            </select>
                            <InputError
                                message={errors.mata_kuliah_id}
                                className="mt-1"
                            />
                        </div>
                        <div className="w-28">
                            <InputLabel htmlFor="semester" value="Semester" />
                            <TextInput
                                id="semester"
                                type="number"
                                min="1"
                                max="14"
                                className="mt-1 block w-full"
                                value={data.semester}
                                onChange={(e) =>
                                    setData('semester', e.target.value)
                                }
                            />
                        </div>
                        <PrimaryButton
                            disabled={processing || available.length === 0}
                        >
                            Tambah
                        </PrimaryButton>
                    </form>

                    <div className="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                        <table className="min-w-full divide-y divide-gray-200 text-sm">
                            <thead className="bg-gray-50 text-left text-xs font-medium uppercase text-gray-500">
                                <tr>
                                    <th className="px-4 py-3">Semester</th>
                                    <th className="px-4 py-3">Kode</th>
                                    <th className="px-4 py-3">Nama</th>
                                    <th className="px-4 py-3">SKS</th>
                                    <th className="px-4 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-100">
                                {attached.map((mk) => (
                                    <tr key={mk.id}>
                                        <td className="px-4 py-3 text-gray-600">
                                            {mk.semester}
                                        </td>
                                        <td className="px-4 py-3 font-mono text-gray-700">
                                            {mk.kode}
                                        </td>
                                        <td className="px-4 py-3 font-medium text-gray-900">
                                            {mk.nama}
                                        </td>
                                        <td className="px-4 py-3 text-gray-600">
                                            {mk.sks}
                                        </td>
                                        <td className="px-4 py-3 text-right">
                                            <button
                                                onClick={() => detach(mk)}
                                                className="text-red-600 hover:underline"
                                            >
                                                Keluarkan
                                            </button>
                                        </td>
                                    </tr>
                                ))}
                                {attached.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={5}
                                            className="px-4 py-6 text-center text-gray-500"
                                        >
                                            Belum ada mata kuliah.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
