import AdminLayout from '@/Layouts/AdminLayout';
import { Head, Link, router, useForm, usePage } from '@inertiajs/react';

const STATUS_OPTIONS = [
    { value: 'present', label: 'Hadir', tone: 'bg-emerald-100 text-emerald-700 ring-emerald-200' },
    { value: 'late', label: 'Terlambat', tone: 'bg-amber-100 text-amber-700 ring-amber-200' },
    { value: 'excused', label: 'Izin', tone: 'bg-sky-100 text-sky-700 ring-sky-200' },
    { value: 'sick', label: 'Sakit', tone: 'bg-violet-100 text-violet-700 ring-violet-200' },
    { value: 'absent', label: 'Tidak Hadir', tone: 'bg-rose-100 text-rose-700 ring-rose-200' },
];

function Box({ children, className = '', padded = true }) {
    return <div className={`border border-neutral-200 bg-white shadow-sm ${padded ? 'p-5' : ''} ${className}`}>{children}</div>;
}

function SectionTitle({ children, action }) {
    return (
        <div className="mb-4 flex flex-wrap items-center justify-between gap-3">
            <h2 className="text-lg font-semibold tracking-tight text-neutral-900">{children}</h2>
            {action ? <div>{action}</div> : null}
        </div>
    );
}

function formatDate(value) {
    if (!value) return '-';
    return new Date(value).toLocaleDateString('id-ID', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });
}

function formatTime(value) {
    return String(value || '-').slice(0, 5);
}

export default function Meeting({ kelas, meeting }) {
    const { flash } = usePage().props;
    const isOpen = meeting?.status === 'open';

    const { data, setData, put, processing, errors } = useForm({
        attendances: (meeting?.attendances || []).map((a) => ({
            mahasiswa_id: a.mahasiswa_id,
            status: a.attendance_status || 'absent',
            notes: a.keterangan || '',
        })),
    });

    const setRow = (index, field, value) => {
        const rows = data.attendances.map((row, i) => (i === index ? { ...row, [field]: value } : row));
        setData('attendances', rows);
    };

    const submit = (e) => {
        e.preventDefault();
        put(route('dosen.kelas-absensi.record', [kelas.id, meeting.id]), { preserveScroll: true });
    };

    const complete = () => {
        if (!confirm('Tutup pertemuan ini? Presensi tidak dapat diubah lagi setelah ditutup.')) return;
        router.post(route('dosen.kelas-absensi.complete', [kelas.id, meeting.id]), {}, { preserveScroll: true });
    };

    const counts = STATUS_OPTIONS.map((opt) => ({
        ...opt,
        count: data.attendances.filter((row) => row.status === opt.value).length,
    }));

    return (
        <AdminLayout title="Isi Presensi Pertemuan">
            <Head title={`Presensi - ${kelas?.mata_kuliah?.nama_mata_kuliah || 'Kelas'}`} />

            <div className="space-y-6">
                <section className="border border-neutral-900 bg-neutral-900 p-6 text-white sm:p-8">
                    <div className="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
                        <div>
                            <p className="text-[10px] uppercase tracking-[0.3em] text-neutral-400">Presensi Pertemuan</p>
                            <h1 className="mt-2 text-2xl font-bold uppercase tracking-tight sm:text-3xl">
                                Pertemuan {meeting?.meeting_number} {meeting?.topic ? `• ${meeting.topic}` : ''}
                            </h1>
                            <p className="mt-2 text-xs text-neutral-400">
                                {kelas?.mata_kuliah?.nama_mata_kuliah || 'Kelas'} • Kelas {kelas?.kode_kelas || '-'} • {formatDate(meeting?.meeting_date)} •{' '}
                                {formatTime(meeting?.start_time)}–{formatTime(meeting?.end_time)}
                            </p>
                            <span className={`mt-3 inline-flex px-2 py-0.5 text-[10px] font-bold uppercase tracking-widest ring-1 ${isOpen ? 'bg-amber-400/20 text-amber-200 ring-amber-400/40' : 'bg-emerald-400/20 text-emerald-200 ring-emerald-400/40'}`}>
                                {isOpen ? 'Terbuka' : 'Selesai'}
                            </span>
                        </div>
                        <div className="flex flex-wrap gap-2">
                            <Link
                                href={route('dosen.kelas-absensi.index', kelas.id)}
                                className="border border-white/40 bg-white/10 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white transition hover:bg-white hover:text-neutral-900"
                            >
                                ← Daftar Pertemuan
                            </Link>
                            {isOpen ? (
                                <button
                                    type="button"
                                    onClick={complete}
                                    className="border border-white bg-white px-4 py-2 text-xs font-semibold uppercase tracking-widest text-neutral-900 transition hover:bg-neutral-200"
                                >
                                    Tutup Pertemuan
                                </button>
                            ) : null}
                        </div>
                    </div>
                </section>

                {flash?.success ? (
                    <div className="border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{flash.success}</div>
                ) : null}
                {flash?.error ? (
                    <div className="border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{flash.error}</div>
                ) : null}

                <section className="grid grid-cols-2 gap-3 sm:grid-cols-5">
                    {counts.map((c) => (
                        <div key={c.value} className={`border px-3 py-2 text-center ring-1 ${c.tone}`}>
                            <p className="text-xl font-bold">{c.count}</p>
                            <p className="text-[10px] font-semibold uppercase tracking-widest">{c.label}</p>
                        </div>
                    ))}
                </section>

                <Box padded={false}>
                    <div className="border-b border-neutral-200 px-5 py-4">
                        <SectionTitle action={<span className="text-xs text-neutral-500">{data.attendances.length} mahasiswa</span>}>
                            Daftar Mahasiswa
                        </SectionTitle>
                    </div>

                    {data.attendances.length === 0 ? (
                        <div className="p-8 text-center text-sm text-neutral-500">
                            Belum ada mahasiswa terdaftar pada pertemuan ini. Pastikan KRS mahasiswa sudah disetujui sebelum membuka pertemuan.
                        </div>
                    ) : (
                        <form onSubmit={submit}>
                            <div className="divide-y divide-neutral-100">
                                {data.attendances.map((row, index) => {
                                    const mahasiswa = meeting.attendances[index]?.mahasiswa;
                                    return (
                                        <div key={row.mahasiswa_id} className="grid grid-cols-1 gap-3 px-5 py-3 md:grid-cols-12 md:items-center">
                                            <div className="md:col-span-4">
                                                <p className="text-sm font-semibold text-neutral-900">{mahasiswa?.nama_lengkap || '-'}</p>
                                                <p className="text-xs text-neutral-500">{mahasiswa?.nim || '-'}</p>
                                            </div>
                                            <div className="md:col-span-4">
                                                <select
                                                    value={row.status}
                                                    disabled={!isOpen}
                                                    onChange={(e) => setRow(index, 'status', e.target.value)}
                                                    className="block w-full border border-neutral-300 bg-white px-3 py-2 text-sm text-neutral-700 focus:border-neutral-900 focus:outline-none disabled:bg-neutral-100"
                                                >
                                                    {STATUS_OPTIONS.map((opt) => (
                                                        <option key={opt.value} value={opt.value}>
                                                            {opt.label}
                                                        </option>
                                                    ))}
                                                </select>
                                            </div>
                                            <div className="md:col-span-4">
                                                <input
                                                    type="text"
                                                    value={row.notes}
                                                    disabled={!isOpen}
                                                    onChange={(e) => setRow(index, 'notes', e.target.value)}
                                                    placeholder="Keterangan (opsional)"
                                                    className="block w-full border border-neutral-300 bg-white px-3 py-2 text-sm text-neutral-700 focus:border-neutral-900 focus:outline-none disabled:bg-neutral-100"
                                                />
                                            </div>
                                        </div>
                                    );
                                })}
                            </div>

                            {Object.keys(errors).length > 0 ? (
                                <div className="border-t border-rose-200 bg-rose-50 px-5 py-3 text-xs text-rose-700">
                                    {Object.values(errors).map((message, i) => (
                                        <p key={i}>{message}</p>
                                    ))}
                                </div>
                            ) : null}

                            {isOpen ? (
                                <div className="flex justify-end border-t border-neutral-200 px-5 py-4">
                                    <button
                                        type="submit"
                                        disabled={processing}
                                        className="border border-neutral-900 bg-neutral-900 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white transition hover:bg-white hover:text-neutral-900 disabled:opacity-60"
                                    >
                                        {processing ? 'Menyimpan...' : 'Simpan Presensi'}
                                    </button>
                                </div>
                            ) : (
                                <div className="border-t border-neutral-200 px-5 py-4 text-right text-xs text-neutral-500">
                                    Pertemuan sudah ditutup. Presensi tidak dapat diubah.
                                </div>
                            )}
                        </form>
                    )}
                </Box>
            </div>
        </AdminLayout>
    );
}
