import AdminLayout from '@/Layouts/AdminLayout';
import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { useMemo, useState } from 'react';

const statusTone = {
    open: 'bg-amber-100 text-amber-700 ring-amber-200',
    completed: 'bg-emerald-100 text-emerald-700 ring-emerald-200',
};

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

function StatCard({ label, value }) {
    return (
        <Box className="text-center">
            <p className="text-3xl font-bold text-neutral-900">{value}</p>
            <p className="mt-1 text-[10px] font-semibold uppercase tracking-widest text-neutral-500">{label}</p>
        </Box>
    );
}

function formatDate(value) {
    if (!value) return '-';
    return new Date(value).toLocaleDateString('id-ID', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });
}

function formatTime(value) {
    return String(value || '-').slice(0, 5);
}

export default function KelasKuliah({ kelas, meetings = [] }) {
    const { flash } = usePage().props;
    const [showForm, setShowForm] = useState(meetings.length === 0);
    const jadwals = kelas?.jadwals || [];

    const nextMeetingNumber = useMemo(() => {
        const max = meetings.reduce((acc, m) => Math.max(acc, Number(m.meeting_number) || 0), 0);
        return max + 1;
    }, [meetings]);

    const { data, setData, post, processing, errors, reset } = useForm({
        jadwal_kelas_kuliah_id: '',
        meeting_number: nextMeetingNumber,
        meeting_date: new Date().toISOString().slice(0, 10),
        start_time: '',
        end_time: '',
        topic: '',
        description: '',
    });

    const submit = (e) => {
        e.preventDefault();
        post(route('dosen.kelas-absensi.open', kelas.id), {
            preserveScroll: true,
            onSuccess: () => {
                reset('topic', 'description');
                setShowForm(false);
            },
        });
    };

    const pilihJadwal = (id) => {
        const jadwal = jadwals.find((j) => String(j.id) === String(id));
        setData({
            ...data,
            jadwal_kelas_kuliah_id: id,
            start_time: jadwal && formatTime(jadwal.jam_mulai) !== '-' ? formatTime(jadwal.jam_mulai) : data.start_time,
            end_time: jadwal && formatTime(jadwal.jam_selesai) !== '-' ? formatTime(jadwal.jam_selesai) : data.end_time,
        });
    };

    const openCount = meetings.filter((m) => m.status === 'open').length;
    const completedCount = meetings.filter((m) => m.status === 'completed').length;

    return (
        <AdminLayout title="Absensi Kelas Kuliah">
            <Head title={`Absensi - ${kelas?.mata_kuliah?.nama_mata_kuliah || 'Kelas'}`} />

            <div className="space-y-6">
                <section className="border border-neutral-900 bg-neutral-900 p-6 text-white sm:p-8">
                    <div className="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
                        <div>
                            <p className="text-[10px] uppercase tracking-[0.3em] text-neutral-400">Presensi Kelas Kuliah</p>
                            <h1 className="mt-2 text-2xl font-bold uppercase tracking-tight sm:text-3xl">
                                {kelas?.mata_kuliah?.nama_mata_kuliah || 'Kelas'}
                            </h1>
                            <p className="mt-2 text-xs text-neutral-400">
                                {kelas?.mata_kuliah?.kode_mata_kuliah || '-'} • Kelas {kelas?.kode_kelas || '-'} • {kelas?.mata_kuliah?.sks || 0} SKS
                            </p>
                        </div>
                        <button
                            type="button"
                            onClick={() => {
                                if (!showForm) setData('meeting_number', nextMeetingNumber);
                                setShowForm((v) => !v);
                            }}
                            className="border border-white bg-white px-4 py-2 text-xs font-semibold uppercase tracking-widest text-neutral-900 transition hover:bg-neutral-200"
                        >
                            {showForm ? 'Tutup Form' : '+ Buka Pertemuan'}
                        </button>
                    </div>
                </section>

                {flash?.success ? (
                    <div className="border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{flash.success}</div>
                ) : null}
                {flash?.error ? (
                    <div className="border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{flash.error}</div>
                ) : null}

                <section className="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <StatCard label="Total Pertemuan" value={meetings.length} />
                    <StatCard label="Terbuka" value={openCount} />
                    <StatCard label="Selesai" value={completedCount} />
                </section>

                {showForm ? (
                    <Box>
                        <SectionTitle>Buka Pertemuan Baru</SectionTitle>
                        <form onSubmit={submit} className="grid grid-cols-1 gap-4 md:grid-cols-12">
                            {jadwals.length > 0 ? (
                                <div className="md:col-span-12">
                                    <label htmlFor="jadwal" className="mb-1 block text-xs font-semibold uppercase tracking-widest text-neutral-700">
                                        Jadwal Kelas (opsional)
                                    </label>
                                    <select
                                        id="jadwal"
                                        value={data.jadwal_kelas_kuliah_id}
                                        onChange={(e) => pilihJadwal(e.target.value)}
                                        className="block w-full border border-neutral-300 bg-white px-3 py-2 text-sm text-neutral-700 focus:border-neutral-900 focus:outline-none"
                                    >
                                        <option value="">— Pilih jadwal untuk mengisi jam otomatis —</option>
                                        {jadwals.map((j) => (
                                            <option key={j.id} value={j.id}>
                                                {j.hari} {formatTime(j.jam_mulai)}–{formatTime(j.jam_selesai)}
                                                {j.ruangan ? ` • ${j.ruangan.nama_ruangan || j.ruangan.kode_ruangan || ''}` : ''}
                                            </option>
                                        ))}
                                    </select>
                                    {errors.jadwal_kelas_kuliah_id ? <p className="mt-1 text-xs text-rose-600">{errors.jadwal_kelas_kuliah_id}</p> : null}
                                </div>
                            ) : null}

                            <div className="md:col-span-3">
                                <label htmlFor="meeting_number" className="mb-1 block text-xs font-semibold uppercase tracking-widest text-neutral-700">
                                    Pertemuan Ke-
                                </label>
                                <input
                                    id="meeting_number"
                                    type="number"
                                    min="1"
                                    value={data.meeting_number}
                                    onChange={(e) => setData('meeting_number', e.target.value)}
                                    className="block w-full border border-neutral-300 bg-white px-3 py-2 text-sm text-neutral-700 focus:border-neutral-900 focus:outline-none"
                                />
                                {errors.meeting_number ? <p className="mt-1 text-xs text-rose-600">{errors.meeting_number}</p> : null}
                            </div>

                            <div className="md:col-span-4">
                                <label htmlFor="meeting_date" className="mb-1 block text-xs font-semibold uppercase tracking-widest text-neutral-700">
                                    Tanggal
                                </label>
                                <input
                                    id="meeting_date"
                                    type="date"
                                    value={data.meeting_date}
                                    onChange={(e) => setData('meeting_date', e.target.value)}
                                    className="block w-full border border-neutral-300 bg-white px-3 py-2 text-sm text-neutral-700 focus:border-neutral-900 focus:outline-none"
                                />
                                {errors.meeting_date ? <p className="mt-1 text-xs text-rose-600">{errors.meeting_date}</p> : null}
                            </div>

                            <div className="md:col-span-2">
                                <label htmlFor="start_time" className="mb-1 block text-xs font-semibold uppercase tracking-widest text-neutral-700">
                                    Mulai
                                </label>
                                <input
                                    id="start_time"
                                    type="time"
                                    value={data.start_time}
                                    onChange={(e) => setData('start_time', e.target.value)}
                                    className="block w-full border border-neutral-300 bg-white px-3 py-2 text-sm text-neutral-700 focus:border-neutral-900 focus:outline-none"
                                />
                                {errors.start_time ? <p className="mt-1 text-xs text-rose-600">{errors.start_time}</p> : null}
                            </div>

                            <div className="md:col-span-3">
                                <label htmlFor="end_time" className="mb-1 block text-xs font-semibold uppercase tracking-widest text-neutral-700">
                                    Selesai
                                </label>
                                <input
                                    id="end_time"
                                    type="time"
                                    value={data.end_time}
                                    onChange={(e) => setData('end_time', e.target.value)}
                                    className="block w-full border border-neutral-300 bg-white px-3 py-2 text-sm text-neutral-700 focus:border-neutral-900 focus:outline-none"
                                />
                                {errors.end_time ? <p className="mt-1 text-xs text-rose-600">{errors.end_time}</p> : null}
                            </div>

                            <div className="md:col-span-6">
                                <label htmlFor="topic" className="mb-1 block text-xs font-semibold uppercase tracking-widest text-neutral-700">
                                    Topik
                                </label>
                                <input
                                    id="topic"
                                    type="text"
                                    value={data.topic}
                                    onChange={(e) => setData('topic', e.target.value)}
                                    placeholder="Topik pertemuan..."
                                    className="block w-full border border-neutral-300 bg-white px-3 py-2 text-sm text-neutral-700 focus:border-neutral-900 focus:outline-none"
                                />
                                {errors.topic ? <p className="mt-1 text-xs text-rose-600">{errors.topic}</p> : null}
                            </div>

                            <div className="md:col-span-6">
                                <label htmlFor="description" className="mb-1 block text-xs font-semibold uppercase tracking-widest text-neutral-700">
                                    Deskripsi
                                </label>
                                <input
                                    id="description"
                                    type="text"
                                    value={data.description}
                                    onChange={(e) => setData('description', e.target.value)}
                                    placeholder="Deskripsi singkat..."
                                    className="block w-full border border-neutral-300 bg-white px-3 py-2 text-sm text-neutral-700 focus:border-neutral-900 focus:outline-none"
                                />
                                {errors.description ? <p className="mt-1 text-xs text-rose-600">{errors.description}</p> : null}
                            </div>

                            <div className="flex justify-end gap-2 md:col-span-12">
                                <button
                                    type="submit"
                                    disabled={processing}
                                    className="border border-neutral-900 bg-neutral-900 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white transition hover:bg-white hover:text-neutral-900 disabled:opacity-60"
                                >
                                    {processing ? 'Membuka...' : 'Buka Pertemuan & Muat Mahasiswa'}
                                </button>
                            </div>
                        </form>
                    </Box>
                ) : null}

                <Box padded={false}>
                    <div className="border-b border-neutral-200 px-5 py-4">
                        <SectionTitle action={<span className="text-xs text-neutral-500">{meetings.length} pertemuan</span>}>
                            Daftar Pertemuan
                        </SectionTitle>
                    </div>

                    {meetings.length === 0 ? (
                        <div className="p-8 text-center text-sm text-neutral-500">Belum ada pertemuan. Buka pertemuan pertama untuk mulai presensi.</div>
                    ) : (
                        <div className="divide-y divide-neutral-100">
                            {meetings.map((meeting) => (
                                <div key={meeting.id} className="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                                    <div className="min-w-0">
                                        <div className="flex flex-wrap items-center gap-2">
                                            <p className="text-sm font-semibold text-neutral-900">
                                                Pertemuan {meeting.meeting_number} {meeting.topic ? `• ${meeting.topic}` : ''}
                                            </p>
                                            <span className={`inline-flex px-2 py-0.5 text-[10px] font-bold uppercase tracking-widest ring-1 ${statusTone[meeting.status] || 'bg-neutral-100 text-neutral-600 ring-neutral-200'}`}>
                                                {meeting.status === 'open' ? 'Terbuka' : meeting.status === 'completed' ? 'Selesai' : meeting.status}
                                            </span>
                                        </div>
                                        <p className="mt-1 text-xs text-neutral-500">
                                            {formatDate(meeting.meeting_date)} • {formatTime(meeting.start_time)}–{formatTime(meeting.end_time)} • {meeting.attendances_count || 0} mahasiswa
                                        </p>
                                    </div>
                                    <Link
                                        href={route('dosen.kelas-absensi.show', [kelas.id, meeting.id])}
                                        className="shrink-0 border border-neutral-300 bg-white px-3 py-2 text-xs font-semibold text-neutral-800 transition hover:bg-neutral-50"
                                    >
                                        Isi Presensi →
                                    </Link>
                                </div>
                            ))}
                        </div>
                    )}
                </Box>
            </div>
        </AdminLayout>
    );
}
