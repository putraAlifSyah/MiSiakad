import ApplicationLogo from '@/Components/ApplicationLogo';
import Dropdown from '@/Components/Dropdown';
import NavLink from '@/Components/NavLink';
import ResponsiveNavLink from '@/Components/ResponsiveNavLink';
import { Link, usePage } from '@inertiajs/react';
import { useState } from 'react';

function buildMenu({
    canManageAkademik,
    isAdmin,
    isMahasiswa,
    isDosen,
    canViewLaporan,
}) {
    const groups = [];

    if (isMahasiswa) {
        groups.push({
            label: 'Akademik Saya',
            pattern: [
                'krs.*',
                'nilai.*',
                'keuangan.index',
                'keuangan.pay',
                'keuangan.bukti',
                'mhs.wisuda.*',
                'surat.index',
                'surat.store',
                'edom.*',
            ],
            items: [
                { label: 'KRS', route: 'krs.index' },
                { label: 'Nilai (KHS/Transkrip)', route: 'nilai.index' },
                { label: 'Keuangan', route: 'keuangan.index' },
                { label: 'Wisuda', route: 'mhs.wisuda.index' },
                { label: 'Surat Online', route: 'surat.index' },
                { label: 'Evaluasi Dosen (EDOM)', route: 'edom.index' },
            ],
        });
    }

    if (isDosen) {
        groups.push({
            label: 'Pengajaran',
            pattern: ['dosen.*'],
            items: [
                { label: 'Persetujuan KRS', route: 'dosen.krs.index' },
                { label: 'Presensi', route: 'dosen.presensi.index' },
                { label: 'Input Nilai', route: 'dosen.nilai.index' },
            ],
        });
    }

    if (canManageAkademik) {
        groups.push({
            label: 'Akademik',
            pattern: ['akademik.mahasiswa.*', 'akademik.mata-kuliah.*', 'akademik.kurikulum.*', 'akademik.jadwal.*', 'akademik.jadwal-ujian.*'],
            items: [
                { label: 'Mahasiswa', route: 'akademik.mahasiswa.index' },
                { label: 'Mata Kuliah', route: 'akademik.mata-kuliah.index' },
                { label: 'Kurikulum', route: 'akademik.kurikulum.index' },
                { label: 'Jadwal Kuliah', route: 'akademik.jadwal.index' },
                { label: 'Jadwal Ujian', route: 'akademik.jadwal-ujian.index' },
            ],
        });
        groups.push({
            label: 'SDM',
            pattern: ['sdm.dosen.*', 'sdm.staf.*'],
            items: [
                { label: 'Dosen', route: 'sdm.dosen.index' },
                { label: 'Staf', route: 'sdm.staf.index' },
            ],
        });
        groups.push({
            label: 'Master',
            pattern: ['master.*'],
            items: [
                { label: 'Fakultas', route: 'master.fakultas.index' },
                { label: 'Prodi', route: 'master.prodi.index' },
                { label: 'Ruang', route: 'master.ruang.index' },
            ],
        });
        groups.push({
            label: 'Keuangan',
            pattern: ['keuangan.tagihan.*', 'keuangan.beasiswa.*'],
            items: [
                { label: 'Tagihan', route: 'keuangan.tagihan.index' },
                { label: 'Beasiswa', route: 'keuangan.beasiswa.index' },
            ],
        });
        groups.push({
            label: 'Wisuda',
            pattern: ['wisuda.*'],
            items: [{ label: 'Periode & Pendaftaran', route: 'wisuda.index' }],
        });
        groups.push({
            label: 'Komunikasi',
            pattern: ['pengumuman.*', 'surat.kelola', 'surat.proses'],
            items: [
                { label: 'Pengumuman', route: 'pengumuman.kelola' },
                { label: 'Surat Masuk', route: 'surat.kelola' },
            ],
        });
    }

    if (canViewLaporan) {
        groups.push({
            label: 'Laporan',
            pattern: ['laporan.*'],
            items: [{ label: 'Statistik Akademik', route: 'laporan.index' }],
        });
    }

    if (isAdmin) {
        groups.push({
            label: 'Admin',
            pattern: ['admin.*'],
            items: [
                { label: 'Pengguna', route: 'admin.users.index' },
                { label: 'Audit Log', route: 'admin.audit-logs.index' },
            ],
        });
    }

    return groups;
}

export default function AuthenticatedLayout({ header, children }) {
    const { auth } = usePage().props;
    const user = auth.user;
    const isAdmin = auth.role === 'admin';
    const isStaf = auth.role === 'staf';
    const isMahasiswa = auth.role === 'mahasiswa';
    const isDosen = auth.role === 'dosen';
    const canManageAkademik = isAdmin || isStaf;
    const canViewLaporan = (auth.permissions || []).includes('laporan.view');
    const notif = usePage().props.notifications || { unread: 0, items: [] };

    const menu = buildMenu({
        canManageAkademik,
        isAdmin,
        isMahasiswa,
        isDosen,
        canViewLaporan,
    });

    const [showingNavigationDropdown, setShowingNavigationDropdown] =
        useState(false);

    const groupActive = (group) =>
        group.pattern.some((p) => route().current(p));

    return (
        <div className="min-h-screen bg-gray-100">
            <nav className="border-b border-gray-100 bg-white">
                <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div className="flex h-16 justify-between">
                        <div className="flex">
                            <div className="flex shrink-0 items-center">
                                <Link href="/">
                                    <ApplicationLogo className="block h-9 w-auto fill-current text-gray-800" />
                                </Link>
                            </div>

                            <div className="hidden space-x-6 sm:-my-px sm:ms-10 sm:flex sm:items-center">
                                <NavLink
                                    href={route('dashboard')}
                                    active={route().current('dashboard')}
                                >
                                    Dashboard
                                </NavLink>

                                {menu.map((group) => (
                                    <Dropdown key={group.label}>
                                        <Dropdown.Trigger>
                                            <button
                                                type="button"
                                                className={
                                                    'inline-flex items-center border-b-2 px-1 pt-1 text-sm font-medium leading-5 transition duration-150 ease-in-out focus:outline-none ' +
                                                    (groupActive(group)
                                                        ? 'border-indigo-400 text-gray-900'
                                                        : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700')
                                                }
                                            >
                                                {group.label}
                                                <svg
                                                    className="-me-0.5 ms-1 h-4 w-4"
                                                    viewBox="0 0 20 20"
                                                    fill="currentColor"
                                                >
                                                    <path
                                                        fillRule="evenodd"
                                                        d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z"
                                                        clipRule="evenodd"
                                                    />
                                                </svg>
                                            </button>
                                        </Dropdown.Trigger>
                                        <Dropdown.Content>
                                            {group.items.map((item) => (
                                                <Dropdown.Link
                                                    key={item.route}
                                                    href={route(item.route)}
                                                >
                                                    {item.label}
                                                </Dropdown.Link>
                                            ))}
                                        </Dropdown.Content>
                                    </Dropdown>
                                ))}
                            </div>
                        </div>

                        <div className="hidden sm:ms-6 sm:flex sm:items-center">
                            <Link
                                href={route('pengumuman.index')}
                                className="me-1 px-2 text-sm font-medium text-gray-500 hover:text-gray-700"
                            >
                                Pengumuman
                            </Link>

                            <Dropdown>
                                <Dropdown.Trigger>
                                    <button
                                        type="button"
                                        className="relative rounded-full p-2 text-gray-500 hover:bg-gray-100 hover:text-gray-700 focus:outline-none"
                                        aria-label="Notifikasi"
                                    >
                                        🔔
                                        {notif.unread > 0 && (
                                            <span className="absolute -right-0.5 -top-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-red-500 px-1 text-[10px] font-bold text-white">
                                                {notif.unread > 9
                                                    ? '9+'
                                                    : notif.unread}
                                            </span>
                                        )}
                                    </button>
                                </Dropdown.Trigger>
                                <Dropdown.Content width="48">
                                    <div className="border-b border-gray-100 px-4 py-2 text-xs font-semibold uppercase text-gray-400">
                                        Notifikasi
                                    </div>
                                    {notif.items.length === 0 && (
                                        <div className="px-4 py-3 text-sm text-gray-500">
                                            Tidak ada notifikasi.
                                        </div>
                                    )}
                                    {notif.items.slice(0, 5).map((n) => (
                                        <Link
                                            key={n.id}
                                            href={route('notifikasi.read', n.id)}
                                            method="put"
                                            as="button"
                                            className={
                                                'block w-full border-b border-gray-50 px-4 py-2 text-left text-sm hover:bg-gray-50 ' +
                                                (n.read_at
                                                    ? 'text-gray-500'
                                                    : 'font-medium text-gray-800')
                                            }
                                        >
                                            <div>{n.title}</div>
                                            <div className="truncate text-xs text-gray-400">
                                                {n.message}
                                            </div>
                                        </Link>
                                    ))}
                                    <Dropdown.Link href={route('notifikasi.index')}>
                                        Lihat semua
                                    </Dropdown.Link>
                                </Dropdown.Content>
                            </Dropdown>

                            <div className="relative ms-3">
                                <Dropdown>
                                    <Dropdown.Trigger>
                                        <span className="inline-flex rounded-md">
                                            <button
                                                type="button"
                                                className="inline-flex items-center rounded-md border border-transparent bg-white px-3 py-2 text-sm font-medium leading-4 text-gray-500 transition duration-150 ease-in-out hover:text-gray-700 focus:outline-none"
                                            >
                                                {user.name}
                                                <svg
                                                    className="-me-0.5 ms-2 h-4 w-4"
                                                    viewBox="0 0 20 20"
                                                    fill="currentColor"
                                                >
                                                    <path
                                                        fillRule="evenodd"
                                                        d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z"
                                                        clipRule="evenodd"
                                                    />
                                                </svg>
                                            </button>
                                        </span>
                                    </Dropdown.Trigger>

                                    <Dropdown.Content>
                                        <Dropdown.Link href={route('profile.edit')}>
                                            Profile
                                        </Dropdown.Link>
                                        <Dropdown.Link
                                            href={route('logout')}
                                            method="post"
                                            as="button"
                                        >
                                            Log Out
                                        </Dropdown.Link>
                                    </Dropdown.Content>
                                </Dropdown>
                            </div>
                        </div>

                        <div className="-me-2 flex items-center sm:hidden">
                            <button
                                onClick={() =>
                                    setShowingNavigationDropdown(
                                        (previousState) => !previousState,
                                    )
                                }
                                className="inline-flex items-center justify-center rounded-md p-2 text-gray-400 transition duration-150 ease-in-out hover:bg-gray-100 hover:text-gray-500 focus:bg-gray-100 focus:text-gray-500 focus:outline-none"
                            >
                                <svg
                                    className="h-6 w-6"
                                    stroke="currentColor"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                >
                                    <path
                                        className={
                                            !showingNavigationDropdown
                                                ? 'inline-flex'
                                                : 'hidden'
                                        }
                                        strokeLinecap="round"
                                        strokeLinejoin="round"
                                        strokeWidth="2"
                                        d="M4 6h16M4 12h16M4 18h16"
                                    />
                                    <path
                                        className={
                                            showingNavigationDropdown
                                                ? 'inline-flex'
                                                : 'hidden'
                                        }
                                        strokeLinecap="round"
                                        strokeLinejoin="round"
                                        strokeWidth="2"
                                        d="M6 18L18 6M6 6l12 12"
                                    />
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>

                <div
                    className={
                        (showingNavigationDropdown ? 'block' : 'hidden') +
                        ' sm:hidden'
                    }
                >
                    <div className="space-y-1 pb-3 pt-2">
                        <ResponsiveNavLink
                            href={route('dashboard')}
                            active={route().current('dashboard')}
                        >
                            Dashboard
                        </ResponsiveNavLink>
                        <ResponsiveNavLink href={route('pengumuman.index')}>
                            Pengumuman
                        </ResponsiveNavLink>
                        <ResponsiveNavLink href={route('notifikasi.index')}>
                            Notifikasi{notif.unread > 0 ? ` (${notif.unread})` : ''}
                        </ResponsiveNavLink>

                        {menu.map((group) => (
                            <div key={group.label} className="mt-2">
                                <div className="px-4 pb-1 pt-2 text-xs font-semibold uppercase text-gray-400">
                                    {group.label}
                                </div>
                                {group.items.map((item) => (
                                    <ResponsiveNavLink
                                        key={item.route}
                                        href={route(item.route)}
                                    >
                                        {item.label}
                                    </ResponsiveNavLink>
                                ))}
                            </div>
                        ))}
                    </div>

                    <div className="border-t border-gray-200 pb-1 pt-4">
                        <div className="px-4">
                            <div className="text-base font-medium text-gray-800">
                                {user.name}
                            </div>
                            <div className="text-sm font-medium text-gray-500">
                                {user.email}
                            </div>
                        </div>

                        <div className="mt-3 space-y-1">
                            <ResponsiveNavLink href={route('profile.edit')}>
                                Profile
                            </ResponsiveNavLink>
                            <ResponsiveNavLink
                                method="post"
                                href={route('logout')}
                                as="button"
                            >
                                Log Out
                            </ResponsiveNavLink>
                        </div>
                    </div>
                </div>
            </nav>

            {header && (
                <header className="bg-white shadow">
                    <div className="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
                        {header}
                    </div>
                </header>
            )}

            <main>{children}</main>
        </div>
    );
}
