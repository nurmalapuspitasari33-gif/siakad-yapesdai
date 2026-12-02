const learningObjectives = [
    '1. Menerapkan soft skill yang dibutuhkan dalam dunia kerja',
    '2. Menerapkan norma, POS dan K3LH yang ada pada dunia kerja',
    '3. Menerapkan kompetensi teknis yang sudah dipelajari di sekolah dan/atau baru dipelajari pada dunia kerja',
    '4. Memahami alur bisnis dunia kerja tempat PKL',
];

const columnWidths = [
    40, 220, 100,
    ...Array.from({ length: 4 }, () => [72, 280]).flat(),
    240,
    120, 120, 200, 200, 200,
    80, 80, 120,
    240,
];

const compactColumnWidths = [
    40, 220, 100,
    ...Array.from({ length: 4 }, () => 110),
    240,
    200, 200, 200,
    100, 100, 140,
    240,
];

export const PKL_LEGER_TABLE_WIDTH = columnWidths.reduce((total, width) => total + width, 0);
export const PKL_LEGER_COMPACT_TABLE_WIDTH = compactColumnWidths.reduce((total, width) => total + width, 0);

const headerCell = 'border border-slate-300 bg-slate-100 px-2 py-1 text-center align-middle font-semibold text-slate-800';

export default function PklLegerTableHeader({ compact = false }) {
    const widths = compact ? compactColumnWidths : columnWidths;

    return (
        <>
            <colgroup>
                {widths.map((width, index) => (
                    <col key={index} style={{ width: `${width}px` }} />
                ))}
            </colgroup>
            <thead className="text-xs leading-tight">
                <tr>
                    <th rowSpan={compact ? 2 : 3} className={`${headerCell} sticky left-0 z-20`} style={{ width: '40px' }}>NO</th>
                    <th rowSpan={compact ? 2 : 3} className={`${headerCell} sticky z-20`} style={{ left: '40px', width: '220px' }}>NAMA SISWA</th>
                    <th rowSpan={compact ? 2 : 3} className={`${headerCell} sticky z-20`} style={{ left: '260px', width: '100px' }}>NISN</th>
                    <th colSpan={compact ? 4 : 8} className={headerCell}>TUJUAN PEMBELAJARAN</th>
                    <th rowSpan={compact ? 2 : 3} className={headerCell}>CATATAN</th>
                    <th colSpan={compact ? 3 : 5} className={headerCell}>DATA PKL</th>
                    <th colSpan={3} className={headerCell}>KETIDAKHADIRAN</th>
                    <th rowSpan={compact ? 2 : 3} className={headerCell}>CATATAN WALI KELAS</th>
                </tr>
                {compact ? (
                    <tr>
                        {learningObjectives.map((objective, index) => (
                            <th key={objective} className={headerCell}>NILAI TP {index + 1}</th>
                        ))}
                        <th className={headerCell}>TEMPAT PKL</th>
                        <th className={headerCell}>NAMA PEMBIMBING</th>
                        <th className={headerCell}>NAMA INSTRUKTUR</th>
                        <th className={headerCell}>SAKIT</th>
                        <th className={headerCell}>IZIN</th>
                        <th className={headerCell}>TANPA KETERANGAN</th>
                    </tr>
                ) : (
                    <>
                        <tr>
                            {learningObjectives.map((objective) => (
                                <th key={objective} colSpan={2} className={headerCell}>{objective}</th>
                            ))}
                            <th colSpan={2} className={headerCell}>TANGGAL PKL</th>
                            <th rowSpan={2} className={headerCell}>TEMPAT PKL</th>
                            <th rowSpan={2} className={headerCell}>NAMA PEMBIMBING</th>
                            <th rowSpan={2} className={headerCell}>NAMA INSTRUKTUR</th>
                            <th rowSpan={2} className={headerCell}>SAKIT</th>
                            <th rowSpan={2} className={headerCell}>IZIN</th>
                            <th rowSpan={2} className={headerCell}>TANPA KETERANGAN</th>
                        </tr>
                        <tr>
                            {learningObjectives.flatMap((objective, index) => [
                                <th key={`${index}-score`} className={headerCell}>SKOR</th>,
                                <th key={`${index}-description`} className={headerCell}>DESKRIPSI</th>,
                            ])}
                            <th className={headerCell}>MULAI</th>
                            <th className={headerCell}>SELESAI</th>
                        </tr>
                    </>
                )}
            </thead>
        </>
    );
}
