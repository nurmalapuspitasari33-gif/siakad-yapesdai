import { useMemo, useState } from 'react';

export default function ReportStudentList({
    students = [],
    classOptions = [],
    selectedClassId = '',
    onClassChange,
    classLabel = 'Kelas',
    classPrintLabel = 'Cetak Satu Kelas',
    classPrintHref = null,
    onPrintClass,
    classPrintDisabled = false,
    extraActionHref = null,
    extraActionLabel = '',
    headerActions = [],
    getStudentPrintHref,
    onPrintStudent,
    confirmIncompletePrint = false,
    summary = '',
}) {
    const [search, setSearch] = useState('');
    const visibleStudents = useMemo(() => {
        const searchTerm = search.trim().toLocaleLowerCase('id-ID');

        if (!searchTerm) {
            return students;
        }

        return students.filter((student) =>
            `${student.nama_lengkap ?? ''} ${student.nisn ?? ''}`
                .toLocaleLowerCase('id-ID')
                .includes(searchTerm),
        );
    }, [search, students]);
    const readyCount = visibleStudents.filter((student) => student.status_nilai_lengkap).length;

    return (
        <section className="overflow-hidden rounded-2xl border border-slate-200/70 bg-white shadow-[0_1px_2px_rgba(15,23,42,0.04)]">
            <div className="flex flex-col gap-4 border-b border-slate-100 p-5 sm:p-6 lg:flex-row lg:items-end lg:justify-between">
                <div className="w-full min-w-0 lg:max-w-md">
                    <h2 className="font-bold text-slate-900">Daftar Siswa</h2>
                    {summary && <p className="mt-1 text-sm text-slate-500">{summary}</p>}
                    <p className="mt-1 text-sm text-slate-600">
                        {visibleStudents.length} siswa · {readyCount} siap cetak
                    </p>
                    <label htmlFor="cari-siswa-rapor" className="sr-only">
                        Cari nama atau NISN
                    </label>
                    <input
                        id="cari-siswa-rapor"
                        type="search"
                        value={search}
                        onChange={(event) => setSearch(event.target.value)}
                        placeholder="Cari nama atau NISN..."
                        className="mt-3 block min-h-[42px] w-full rounded-lg border-slate-300 text-base shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:min-h-[38px] sm:text-sm"
                    />
                </div>

                <div className="flex w-full flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-end sm:justify-end lg:w-auto">
                    <label className="text-sm font-semibold text-slate-700 sm:min-w-52">
                        {classLabel}
                        <select
                            value={selectedClassId}
                            onChange={onClassChange}
                            disabled={classOptions.length === 0}
                            className="mt-1 block min-h-[42px] w-full rounded-lg border-slate-300 text-base shadow-sm focus:border-indigo-500 focus:ring-indigo-500 disabled:bg-slate-100 sm:min-h-[38px] sm:text-sm"
                        >
                            {classOptions.length === 0 && <option value="">Belum ada kelas</option>}
                            {classOptions.map((item) => (
                                <option key={item.id} value={item.id}>
                                    {item.nama_kelas}{item.nama_konsentrasi ? ` · ${item.nama_konsentrasi}` : ''}
                                </option>
                            ))}
                        </select>
                    </label>
                    {classPrintHref ? (
                        <a
                            href={classPrintHref}
                            target="_blank"
                            rel="noreferrer"
                            className="inline-flex min-h-[42px] shrink-0 items-center justify-center whitespace-nowrap rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 sm:min-h-[38px]"
                        >
                            {classPrintLabel}
                        </a>
                    ) : onPrintClass ? (
                        <button
                            type="button"
                            onClick={onPrintClass}
                            disabled={classPrintDisabled || students.length === 0}
                            className="inline-flex min-h-[42px] shrink-0 items-center justify-center whitespace-nowrap rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 sm:min-h-[38px]"
                        >
                            {classPrintLabel}
                        </button>
                    ) : null}
                    {headerActions.map((action) => (
                        <button
                            key={action.label}
                            type="button"
                            onClick={action.onClick}
                            disabled={action.disabled}
                            className="inline-flex min-h-[42px] shrink-0 items-center justify-center whitespace-nowrap rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 sm:min-h-[38px]"
                        >
                            {action.label}
                        </button>
                    ))}
                    {extraActionHref && extraActionLabel && (
                        <a
                            href={extraActionHref}
                            className="inline-flex min-h-[42px] shrink-0 items-center justify-center whitespace-nowrap rounded-lg border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 sm:min-h-[38px]"
                        >
                            {extraActionLabel}
                        </a>
                    )}
                </div>
            </div>

            <div className="overflow-x-auto">
                <table className="min-w-full divide-y divide-slate-100 text-left">
                    <thead className="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th scope="col" className="w-14 px-4 py-3 text-center">No.</th>
                            <th scope="col" className="px-4 py-3">Nama Siswa</th>
                            <th scope="col" className="w-40 px-4 py-3">NISN</th>
                            <th scope="col" className="w-48 px-4 py-3">Status Nilai</th>
                            <th scope="col" className="w-36 px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-slate-100">
                        {visibleStudents.length === 0 ? (
                            <tr>
                                <td colSpan="5" className="px-4 py-10 text-center text-sm text-slate-500">
                                    {students.length === 0
                                        ? 'Belum ada siswa aktif untuk ditampilkan.'
                                        : 'Tidak ada siswa yang cocok dengan pencarian.'}
                                </td>
                            </tr>
                        ) : visibleStudents.map((student, index) => {
                            const printHref = getStudentPrintHref?.(student);

                            return (
                                <tr key={student.id} className="hover:bg-slate-50">
                                    <td className="w-14 px-4 py-2.5 text-center text-sm text-slate-500">{index + 1}</td>
                                    <td className="px-4 py-2.5 text-left text-sm font-medium text-slate-800">
                                        {student.nama_lengkap}
                                    </td>
                                    <td className="w-40 px-4 py-2.5 font-mono text-xs text-slate-500">
                                        {student.nisn || '—'}
                                    </td>
                                    <td className="w-48 px-4 py-2.5">
                                        <span className={`inline-flex whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-semibold ${
                                            student.status_nilai_lengkap
                                                ? 'bg-emerald-50 text-emerald-700'
                                                : 'bg-amber-50 text-amber-700'
                                        }`}>
                                            {student.status_nilai_lengkap ? 'Lengkap' : 'Belum Lengkap'}
                                        </span>
                                    </td>
                                    <td className="w-36 px-4 py-2.5 text-right">
                                        {printHref ? (
                                            <a
                                                href={printHref}
                                                target="_blank"
                                                rel="noreferrer"
                                                onClick={(event) => {
                                                    if (
                                                        confirmIncompletePrint
                                                        && !student.status_nilai_lengkap
                                                        && !window.confirm(`Nilai ${student.nama_lengkap} belum lengkap. Tetap cetak rapor?`)
                                                    ) {
                                                        event.preventDefault();
                                                    }
                                                }}
                                                className="report-student-print-action min-h-[42px] sm:min-h-[38px]"
                                            >
                                                Cetak Rapor
                                            </a>
                                        ) : (
                                            <button
                                                type="button"
                                                onClick={() => {
                                                    if (
                                                        confirmIncompletePrint
                                                        && !student.status_nilai_lengkap
                                                        && !window.confirm(`Nilai ${student.nama_lengkap} belum lengkap. Tetap cetak rapor?`)
                                                    ) {
                                                        return;
                                                    }

                                                    onPrintStudent?.(student);
                                                }}
                                                className="report-student-print-action min-h-[42px] sm:min-h-[38px]"
                                            >
                                                Cetak Rapor
                                            </button>
                                        )}
                                    </td>
                                </tr>
                            );
                        })}
                    </tbody>
                </table>
            </div>
        </section>
    );
}
