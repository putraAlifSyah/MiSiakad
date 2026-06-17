import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, useForm } from '@inertiajs/react';

export default function Form({ jadwal, mataKuliah, dosen, ruang, hari }) {
    const isEdit = !!jadwal;
    const { data, setData, post, put, processing, errors } = useForm({
        mata_kuliah_id: jadwal?.mata_kuliah_id ?? mataKuliah[0]?.id ?? '',
        dosen_id: jadwal?.dosen_id ?? '',
        ruang_id: jadwal?.ruang_id ?? '',
        kelas: jadwal?.kelas ?? 'A',
        hari: jadwal?.hari ?? 1,
        jam_mulai: jadwal?.jam_mulai?.substring(0, 5) ?? '08:00',
        jam_selesai: jadwal?.jam_selesai?.substring(0, 5) ?? '09:40',
        semester: jadwal?.semester ?? 'ganjil',
        tahun: jadwal?.tahun ?? new Date().getFullYear(),
        kuota: jadwal?.kuota ?? 40,
    });

    const submit = (e) => {
        e.preventDefault();
        if (isEdit) {
            put(route('akademik.jadwal.update', jadwal.id));
        } else {
            post(route('akademik.jadwal.store'));
        }
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    {isEdit ? 'Edit Jadwal' : 'Jadwal Baru'}
                </h2>
            }
        >
            <Head title={isEdit ? 'Edit Jadwal' : 'Jadwal Baru'} />

            <div className="py-8">
                <div className="mx-auto max-w-2xl sm:px-6 lg:px-8">
                    <form
                        onSubmit={submit}
                        className="space-y-5 bg-white p-6 shadow-sm sm:rounded-lg"
                    >
                        {errors.jam_mulai && (
                            <div className="rounded-md bg-red-50 p-3 text-sm text-red-700">
                                {errors.jam_mulai}
                            </div>
                        )}

                        <div>
                            <InputLabel
                                htmlFor="mata_kuliah_id"
                                value="Mata Kuliah"
                            />
                            <select
                                id="mata_kuliah_id"
                                value={data.mata_kuliah_id}
                                onChange={(e) =>
                                    setData('mata_kuliah_id', e.target.value)
                                }
                                className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            >
                                {mataKuliah.map((mk) => (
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

                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <InputLabel htmlFor="dosen_id" value="Dosen" />
                                <select
                                    id="dosen_id"
                                    value={data.dosen_id}
                                    onChange={(e) =>
                                        setData('dosen_id', e.target.value)
                                    }
                                    className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                >
                                    <option value="">- Belum ditentukan -</option>
                                    {dosen.map((d) => (
                                        <option key={d.id} value={d.id}>
                                            {d.nama}
                                        </option>
                                    ))}
                                </select>
                            </div>
                            <div>
                                <InputLabel htmlFor="ruang_id" value="Ruang" />
                                <select
                                    id="ruang_id"
                                    value={data.ruang_id}
                                    onChange={(e) =>
                                        setData('ruang_id', e.target.value)
                                    }
                                    className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                >
                                    <option value="">- Belum ditentukan -</option>
                                    {ruang.map((r) => (
                                        <option key={r.id} value={r.id}>
                                            {r.nama} (kap. {r.kapasitas})
                                        </option>
                                    ))}
                                </select>
                            </div>
                        </div>

                        <div className="grid grid-cols-2 gap-4 sm:grid-cols-4">
                            <div>
                                <InputLabel htmlFor="hari" value="Hari" />
                                <select
                                    id="hari"
                                    value={data.hari}
                                    onChange={(e) =>
                                        setData('hari', e.target.value)
                                    }
                                    className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                >
                                    {Object.entries(hari).map(([k, v]) => (
                                        <option key={k} value={k}>
                                            {v}
                                        </option>
                                    ))}
                                </select>
                            </div>
                            <div>
                                <InputLabel
                                    htmlFor="jam_mulai"
                                    value="Jam Mulai"
                                />
                                <TextInput
                                    id="jam_mulai"
                                    type="time"
                                    className="mt-1 block w-full"
                                    value={data.jam_mulai}
                                    onChange={(e) =>
                                        setData('jam_mulai', e.target.value)
                                    }
                                    required
                                />
                            </div>
                            <div>
                                <InputLabel
                                    htmlFor="jam_selesai"
                                    value="Jam Selesai"
                                />
                                <TextInput
                                    id="jam_selesai"
                                    type="time"
                                    className="mt-1 block w-full"
                                    value={data.jam_selesai}
                                    onChange={(e) =>
                                        setData('jam_selesai', e.target.value)
                                    }
                                    required
                                />
                                <InputError
                                    message={errors.jam_selesai}
                                    className="mt-1"
                                />
                            </div>
                            <div>
                                <InputLabel htmlFor="kelas" value="Kelas" />
                                <TextInput
                                    id="kelas"
                                    className="mt-1 block w-full"
                                    value={data.kelas}
                                    onChange={(e) =>
                                        setData('kelas', e.target.value)
                                    }
                                    required
                                />
                            </div>
                        </div>

                        <div className="grid grid-cols-3 gap-4">
                            <div>
                                <InputLabel
                                    htmlFor="semester"
                                    value="Semester"
                                />
                                <select
                                    id="semester"
                                    value={data.semester}
                                    onChange={(e) =>
                                        setData('semester', e.target.value)
                                    }
                                    className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                >
                                    <option value="ganjil">Ganjil</option>
                                    <option value="genap">Genap</option>
                                </select>
                            </div>
                            <div>
                                <InputLabel htmlFor="tahun" value="Tahun" />
                                <TextInput
                                    id="tahun"
                                    type="number"
                                    className="mt-1 block w-full"
                                    value={data.tahun}
                                    onChange={(e) =>
                                        setData('tahun', e.target.value)
                                    }
                                    required
                                />
                            </div>
                            <div>
                                <InputLabel htmlFor="kuota" value="Kuota" />
                                <TextInput
                                    id="kuota"
                                    type="number"
                                    min="1"
                                    className="mt-1 block w-full"
                                    value={data.kuota}
                                    onChange={(e) =>
                                        setData('kuota', e.target.value)
                                    }
                                    required
                                />
                            </div>
                        </div>

                        <div className="flex items-center gap-3">
                            <PrimaryButton disabled={processing}>
                                Simpan
                            </PrimaryButton>
                            <Link
                                href={route('akademik.jadwal.index')}
                                className="text-sm text-gray-600 hover:underline"
                            >
                                Batal
                            </Link>
                        </div>
                    </form>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
