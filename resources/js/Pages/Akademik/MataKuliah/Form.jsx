import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, useForm } from '@inertiajs/react';

export default function Form({
    mataKuliah,
    prodi,
    availablePrasyarat,
    selectedPrasyarat,
}) {
    const isEdit = !!mataKuliah;
    const { data, setData, post, put, processing, errors } = useForm({
        kode: mataKuliah?.kode ?? '',
        nama: mataKuliah?.nama ?? '',
        sks: mataKuliah?.sks ?? 3,
        semester: mataKuliah?.semester ?? '',
        prodi_id: mataKuliah?.prodi_id ?? prodi[0]?.id ?? '',
        jenis: mataKuliah?.jenis ?? 'wajib',
        prasyarat: selectedPrasyarat ?? [],
    });

    const submit = (e) => {
        e.preventDefault();
        if (isEdit) {
            put(route('akademik.mata-kuliah.update', mataKuliah.id));
        } else {
            post(route('akademik.mata-kuliah.store'));
        }
    };

    const togglePrasyarat = (id) => {
        setData(
            'prasyarat',
            data.prasyarat.includes(id)
                ? data.prasyarat.filter((x) => x !== id)
                : [...data.prasyarat, id],
        );
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    {isEdit ? 'Edit Mata Kuliah' : 'Mata Kuliah Baru'}
                </h2>
            }
        >
            <Head title={isEdit ? 'Edit Mata Kuliah' : 'Mata Kuliah Baru'} />

            <div className="py-8">
                <div className="mx-auto max-w-2xl sm:px-6 lg:px-8">
                    <form
                        onSubmit={submit}
                        className="space-y-5 bg-white p-6 shadow-sm sm:rounded-lg"
                    >
                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <InputLabel htmlFor="kode" value="Kode" />
                                <TextInput
                                    id="kode"
                                    className="mt-1 block w-full"
                                    value={data.kode}
                                    onChange={(e) =>
                                        setData('kode', e.target.value)
                                    }
                                    required
                                />
                                <InputError
                                    message={errors.kode}
                                    className="mt-1"
                                />
                            </div>
                            <div>
                                <InputLabel htmlFor="sks" value="SKS" />
                                <TextInput
                                    id="sks"
                                    type="number"
                                    min="1"
                                    max="12"
                                    className="mt-1 block w-full"
                                    value={data.sks}
                                    onChange={(e) =>
                                        setData('sks', e.target.value)
                                    }
                                    required
                                />
                                <InputError
                                    message={errors.sks}
                                    className="mt-1"
                                />
                            </div>
                        </div>

                        <div>
                            <InputLabel htmlFor="nama" value="Nama" />
                            <TextInput
                                id="nama"
                                className="mt-1 block w-full"
                                value={data.nama}
                                onChange={(e) => setData('nama', e.target.value)}
                                required
                            />
                            <InputError message={errors.nama} className="mt-1" />
                        </div>

                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
                            <div>
                                <InputLabel
                                    htmlFor="prodi_id"
                                    value="Prodi"
                                />
                                <select
                                    id="prodi_id"
                                    value={data.prodi_id}
                                    onChange={(e) =>
                                        setData('prodi_id', e.target.value)
                                    }
                                    className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                >
                                    {prodi.map((p) => (
                                        <option key={p.id} value={p.id}>
                                            {p.nama}
                                        </option>
                                    ))}
                                </select>
                                <InputError
                                    message={errors.prodi_id}
                                    className="mt-1"
                                />
                            </div>
                            <div>
                                <InputLabel
                                    htmlFor="semester"
                                    value="Semester"
                                />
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
                            <div>
                                <InputLabel htmlFor="jenis" value="Jenis" />
                                <select
                                    id="jenis"
                                    value={data.jenis}
                                    onChange={(e) =>
                                        setData('jenis', e.target.value)
                                    }
                                    className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                >
                                    <option value="wajib">Wajib</option>
                                    <option value="pilihan">Pilihan</option>
                                </select>
                            </div>
                        </div>

                        {isEdit && (
                            <div>
                                <InputLabel value="Prasyarat (mata kuliah yang harus lulus dulu)" />
                                {availablePrasyarat.length === 0 ? (
                                    <p className="mt-1 text-sm text-gray-500">
                                        Belum ada mata kuliah lain di prodi ini.
                                    </p>
                                ) : (
                                    <div className="mt-2 max-h-48 space-y-1 overflow-y-auto rounded-md border border-gray-200 p-3">
                                        {availablePrasyarat.map((mk) => (
                                            <label
                                                key={mk.id}
                                                className="flex items-center gap-2 text-sm"
                                            >
                                                <input
                                                    type="checkbox"
                                                    checked={data.prasyarat.includes(
                                                        mk.id,
                                                    )}
                                                    onChange={() =>
                                                        togglePrasyarat(mk.id)
                                                    }
                                                    className="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500"
                                                />
                                                <span>
                                                    {mk.kode} — {mk.nama}
                                                </span>
                                            </label>
                                        ))}
                                    </div>
                                )}
                            </div>
                        )}

                        <div className="flex items-center gap-3">
                            <PrimaryButton disabled={processing}>
                                Simpan
                            </PrimaryButton>
                            <Link
                                href={route('akademik.mata-kuliah.index')}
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
