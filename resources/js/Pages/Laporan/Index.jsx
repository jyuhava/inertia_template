import AdminLayout from '@/Layouts/AdminLayout';
import { Head, Link } from '@inertiajs/react';

const roleLabel = {
    admin: 'Admin',
    dosen: 'Dosen',
    mahasiswa: 'Mahasiswa',
};

function formatValue(value) {
    const num = Number(value) || 0;

    return num.toLocaleString('id-ID', { maximumFractionDigits: 2 });
}

export default function Index({ role, statistik = [], tautan = [] }) {
    return (
        <AdminLayout title="Laporan">
            <Head title="Laporan" />

            <div className="space-y-6">
                <div className="relative overflow-hidden bg-gradient-to-br from-indigo-600 via-violet-600 to-fuchsia-600 p-6 text-white">
                    <div className="relative z-10">
                        <p className="mb-2 text-[10px] font-semibold uppercase tracking-[0.25em] text-white/70">
                            Pusat Laporan · {roleLabel[role] || role}
                        </p>
                        <h1 className="text-2xl font-bold tracking-tight">LAPORAN</h1>
                        <p className="mt-1 text-sm text-white/80">
                            Ringkasan akademik dan tautan rekap sesuai peran Anda.
                        </p>
                    </div>
                </div>

                {statistik.length > 0 && (
                    <div className="grid grid-cols-2 gap-3 lg:grid-cols-4">
                        {statistik.map((item) => (
                            <div key={item.label} className="border border-[#e4e4e7] bg-white p-5">
                                <p className="text-[10px] font-semibold uppercase tracking-[0.2em] text-neutral-500">
                                    {item.label}
                                </p>
                                <p className="mt-2 text-2xl font-bold text-black">
                                    {formatValue(item.value)}
                                    {item.suffix}
                                </p>
                            </div>
                        ))}
                    </div>
                )}

                <div>
                    <h2 className="mb-3 text-xs font-semibold uppercase tracking-[0.2em] text-neutral-500">
                        Tautan Laporan
                    </h2>

                    {tautan.length === 0 ? (
                        <div className="border border-[#e4e4e7] bg-white p-8 text-center text-sm text-neutral-500">
                            Belum ada laporan untuk peran Anda.
                        </div>
                    ) : (
                        <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                            {tautan.map((item) => (
                                <Link
                                    key={item.judul}
                                    href={item.href}
                                    className="group flex flex-col justify-between border border-[#e4e4e7] bg-white p-5 transition-colors hover:border-black"
                                >
                                    <div>
                                        <p className="text-sm font-bold text-black">{item.judul}</p>
                                        <p className="mt-1 text-xs leading-relaxed text-neutral-500">
                                            {item.deskripsi}
                                        </p>
                                    </div>
                                    <span className="mt-4 text-[10px] font-semibold uppercase tracking-widest text-neutral-400 group-hover:text-black">
                                        Buka →
                                    </span>
                                </Link>
                            ))}
                        </div>
                    )}
                </div>
            </div>
        </AdminLayout>
    );
}
