import DangerButton from '@/Components/DangerButton';
import FlashMessage from '@/Components/FlashMessage';
import InputError from '@/Components/InputError';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import TextInput from '@/Components/TextInput';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { useState } from 'react';

export default function Show({ jadwal, template, rows, locked, sudahSetup }) {
    const komponenList = template.map((t) => t.komponen);

    // Form template komponen
    const komponenForm = useForm({
        komponen:
            template.length > 0
                ? template.map((t) => ({ komponen: t.komponen, bobot: t.bobot }))
                : [
                      { komponen: 'Tugas', bobot: 30 },
                      { komponen: 'UTS', bobot: 30 },
                      { komponen: 'UAS', bobot: 40 },
                  ],
    });

    const totalBobot = komponenForm.data.komponen.reduce(
        (s, k) => s + (parseInt(k.bobot) || 0),
        0,
    );

    const addKomponen = () =>
        komponenForm.setData('komponen', [
            ...komponenForm.data.komponen,
            { komponen: '', bobot: 0 },
        ]);
    const removeKomponen = (i) =>
        komponenForm.setData(
            'komponen',
            komponenForm.data.komponen.filter((_, idx) => idx !== i),
        );
    const updateKomponen = (i, field, val) => {
        const next = [...komponenForm.data.komponen];
        next[i] = { ...next[i], [field]: val };
        komponenForm.setData('komponen', next);
    };

    const saveKomponen = (e) => {
        e.preventDefault();
        komponenForm.post(route('dosen.nilai.komponen', jadwal.id), {
            preserveScroll: true,
        });
    };

    // Form grid nilai
    const [grid, setGrid] = useState(() =>
        rows.map((r) => ({ ...r, scores: { ...r.scores } })),
    );
    const gradeForm = useForm({});

    const setScore = (rowIdx, komp, val) => {
        setGrid((prev) => {
            const next = [...prev];
            next[rowIdx] = {
                ...next[rowIdx],
                scores: { ...next[rowIdx].scores, [komp]: val },
            };
            return next;
        });
    };

    const saveNilai = () => {
        gradeForm
            .transform(() => ({
                rows: grid.map((r) => ({
                    mahasiswa_id: r.mahasiswa_id,
                    scores: r.scores,
                })),
            }))
            .post(route('dosen.nilai.save', jadwal.id), { preserveScroll: true });
    };

    const lock = () => {
        if (
            confirm(
                'Kunci nilai? Setelah dikunci, nilai tidak dapat diubah lagi.',
            )
        ) {
            router.post(route('dosen.nilai.lock', jadwal.id));
        }
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Nilai — {jadwal.nama} ({jadwal.kelas})
                </h2>
            }
        >
            <Head title="Kelola Nilai" />

            <div className="py-8">
                <div className="mx-auto max-w-5xl space-y-4 sm:px-6 lg:px-8">
                    <FlashMessage />
                    <Link
                        href={route('dosen.nilai.index')}
                        className="text-sm text-indigo-600 hover:underline"
                    >
                        ← Kembali
                    </Link>

                    {locked && (
                        <div className="rounded-md bg-gray-100 p-4 text-sm text-gray-700">
                            Nilai sudah <strong>dikunci</strong>. Tidak dapat
                            diubah.
                        </div>
                    )}

                    {/* Setup komponen */}
                    {!locked && (
                        <form
                            onSubmit={saveKomponen}
                            className="space-y-3 bg-white p-4 shadow-sm sm:rounded-lg"
                        >
                            <h3 className="font-semibold text-gray-700">
                                Komponen & Bobot
                            </h3>
                            <InputError message={komponenForm.errors.komponen} />
                            {komponenForm.data.komponen.map((k, i) => (
                                <div key={i} className="flex items-center gap-2">
                                    <TextInput
                                        value={k.komponen}
                                        onChange={(e) =>
                                            updateKomponen(
                                                i,
                                                'komponen',
                                                e.target.value,
                                            )
                                        }
                                        placeholder="Nama komponen"
                                        className="flex-1"
                                    />
                                    <TextInput
                                        type="number"
                                        value={k.bobot}
                                        onChange={(e) =>
                                            updateKomponen(
                                                i,
                                                'bobot',
                                                e.target.value,
                                            )
                                        }
                                        className="w-24"
                                    />
                                    <span className="text-sm text-gray-500">
                                        %
                                    </span>
                                    <button
                                        type="button"
                                        onClick={() => removeKomponen(i)}
                                        className="text-red-600 hover:underline"
                                    >
                                        ×
                                    </button>
                                </div>
                            ))}
                            <div className="flex items-center justify-between">
                                <button
                                    type="button"
                                    onClick={addKomponen}
                                    className="text-sm text-indigo-600 hover:underline"
                                >
                                    + Tambah komponen
                                </button>
                                <span
                                    className={
                                        'text-sm font-medium ' +
                                        (totalBobot === 100
                                            ? 'text-green-600'
                                            : 'text-red-600')
                                    }
                                >
                                    Total: {totalBobot}%
                                </span>
                            </div>
                            <PrimaryButton
                                disabled={
                                    komponenForm.processing || totalBobot !== 100
                                }
                            >
                                Simpan Komponen
                            </PrimaryButton>
                        </form>
                    )}

                    {/* Grid nilai */}
                    {sudahSetup && (
                        <div className="overflow-x-auto bg-white p-4 shadow-sm sm:rounded-lg">
                            <h3 className="mb-3 font-semibold text-gray-700">
                                Input Nilai
                            </h3>
                            <table className="min-w-full divide-y divide-gray-200 text-sm">
                                <thead className="bg-gray-50 text-left text-xs font-medium uppercase text-gray-500">
                                    <tr>
                                        <th className="px-3 py-2">NIM</th>
                                        <th className="px-3 py-2">Nama</th>
                                        {komponenList.map((k) => (
                                            <th key={k} className="px-3 py-2">
                                                {k}
                                            </th>
                                        ))}
                                        <th className="px-3 py-2">Akhir</th>
                                        <th className="px-3 py-2">Huruf</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-gray-100">
                                    {grid.map((r, rowIdx) => (
                                        <tr key={r.mahasiswa_id}>
                                            <td className="px-3 py-2 font-mono text-gray-700">
                                                {r.nim}
                                            </td>
                                            <td className="px-3 py-2 text-gray-900">
                                                {r.nama}
                                            </td>
                                            {komponenList.map((k) => (
                                                <td
                                                    key={k}
                                                    className="px-3 py-2"
                                                >
                                                    <input
                                                        type="number"
                                                        min="0"
                                                        max="100"
                                                        disabled={locked}
                                                        value={
                                                            r.scores[k] ?? ''
                                                        }
                                                        onChange={(e) =>
                                                            setScore(
                                                                rowIdx,
                                                                k,
                                                                e.target.value,
                                                            )
                                                        }
                                                        className="w-20 rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 disabled:bg-gray-100"
                                                    />
                                                </td>
                                            ))}
                                            <td className="px-3 py-2 text-gray-700">
                                                {r.nilai_akhir ?? '-'}
                                            </td>
                                            <td className="px-3 py-2 font-semibold text-gray-900">
                                                {r.huruf ?? '-'}
                                            </td>
                                        </tr>
                                    ))}
                                    {grid.length === 0 && (
                                        <tr>
                                            <td
                                                colSpan={
                                                    komponenList.length + 4
                                                }
                                                className="px-3 py-6 text-center text-gray-500"
                                            >
                                                Belum ada peserta (KRS
                                                disetujui).
                                            </td>
                                        </tr>
                                    )}
                                </tbody>
                            </table>

                            {!locked && grid.length > 0 && (
                                <div className="mt-4 flex justify-end gap-3">
                                    <PrimaryButton
                                        onClick={saveNilai}
                                        disabled={gradeForm.processing}
                                    >
                                        Simpan Nilai
                                    </PrimaryButton>
                                    <DangerButton onClick={lock}>
                                        Kunci Nilai
                                    </DangerButton>
                                </div>
                            )}
                            <p className="mt-2 text-xs text-gray-500">
                                Nilai akhir & huruf dihitung otomatis setelah
                                "Simpan Nilai" (semua komponen terisi).
                            </p>
                        </div>
                    )}
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
