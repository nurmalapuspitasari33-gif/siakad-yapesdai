const headerCell = 'border border-slate-300 bg-slate-100 px-1 py-0.5 text-center align-middle font-semibold leading-tight text-slate-800';

function columnWidths(objectiveCount, compact) {
    return compact
        ? [
            40, 220, 100,
            ...Array.from({ length: objectiveCount }, () => 110),
            240, 200, 200, 200, 100, 100, 140, 240,
        ]
        : [
            40, 220, 100,
            ...Array.from({ length: objectiveCount }, () => [72, 280]).flat(),
            240, 120, 120, 200, 200, 200, 80, 80, 120, 240,
        ];
}

export function getPklLegerTableWidth(objectiveCount, compact = false) {
    return columnWidths(objectiveCount, compact).reduce((total, width) => total + width, 0);
}

export default function PklLegerTableHeader({ objectives = [], compact = false }) {
    const widths = columnWidths(objectives.length, compact);
    const dateColumnCount = compact ? 3 : 5;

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
                    <th colSpan={objectives.length * (compact ? 1 : 2)} className={headerCell}>TUJUAN PEMBELAJARAN</th>
                    <th rowSpan={compact ? 2 : 3} className={headerCell}>CATATAN</th>
                    <th colSpan={dateColumnCount} className={headerCell}>DATA PKL</th>
                    <th colSpan={3} className={headerCell}>KETIDAKHADIRAN</th>
                    <th rowSpan={compact ? 2 : 3} className={headerCell}>CATATAN WALI KELAS</th>
                </tr>
                {compact ? (
                    <tr>
                        {objectives.map((objective, index) => (
                            <th key={`${index}-${objective.tujuan}`} className={headerCell}>NILAI TP {index + 1}</th>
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
                            {objectives.map((objective, index) => (
                                <th key={`${index}-${objective.tujuan}`} colSpan={2} className={headerCell}>
                                    {index + 1}. {objective.tujuan}
                                </th>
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
                            {objectives.flatMap((objective, index) => [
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
