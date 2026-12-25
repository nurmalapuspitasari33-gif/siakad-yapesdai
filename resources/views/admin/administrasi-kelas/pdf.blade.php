<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pratinjau Cetak Administrasi Kelas</title>
    <style>
        @page {
            size: 330mm 215mm;
            margin: 5mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            color: #000;
            font-family: Arial, Helvetica, sans-serif;
        }

        .toolbar {
            margin: 12px;
            font-size: 14px;
        }

        .toolbar button {
            padding: 8px 12px;
            color: #000;
            border: 1px solid #000;
            background: #fff;
            cursor: pointer;
        }

        .print-page {
            width: 320mm;
            margin: 0 auto;
            page-break-after: always;
            break-after: page;
            page-break-inside: avoid;
            break-inside: avoid;
        }

        .print-page:last-of-type {
            page-break-after: auto;
            break-after: auto;
        }

        .title {
            margin: 0 0 2mm;
            text-align: center;
            font-size: 12pt;
            line-height: 1.15;
        }

        .attendance-meta,
        .score-meta {
            display: flex;
            justify-content: space-between;
            width: 100%;
            margin: 0 0 2mm;
            font-size: 9pt;
        }

        .attendance-layout {
            display: grid;
            grid-template-columns: 266mm 4mm 50mm;
            width: 320mm;
            align-items: start;
        }

        table {
            border-collapse: collapse;
            table-layout: fixed;
        }

        th,
        td {
            border: 1px solid #000;
            padding: 1px;
            color: #000;
            text-align: center;
            vertical-align: middle;
            word-wrap: break-word;
        }

        .attendance-main {
            width: 266mm;
            font-size: 7pt;
        }

        .attendance-main th {
            height: 4mm;
            font-size: 7pt;
        }

        .attendance-main td {
            height: var(--attendance-row-height, 4mm);
            padding: 0 1px;
            font-size: 7.2pt;
        }

        .attendance-main .student-name,
        .score-table .student-name {
            overflow: hidden;
            padding-left: 3px;
            text-align: left;
            white-space: nowrap;
        }

        .attendance-main .student-name {
            font-size: 7.5pt;
        }

        .attendance-main .day-cell {
            padding: 0;
            font-size: 6pt;
        }

        .attendance-main .meeting-date {
            height: 4mm;
            font-size: 5.5pt;
        }

        .panel {
            width: 50mm;
            font-size: 8pt;
            line-height: 1.3;
        }

        .signature-block {
            margin-top: 4mm;
            text-align: center;
        }

        .panel .signature-block {
            margin-top: 2mm;
        }

        .signature-space {
            height: 13mm;
        }

        .panel .signature-space {
            height: 8mm;
        }

        .signature-name {
            font-weight: bold;
            text-decoration: underline;
        }

        .score-overview,
        .score-table {
            width: 320mm;
            margin-top: 2mm;
            font-size: 7pt;
        }

        .score-overview th,
        .score-overview td {
            height: 3.5mm;
            font-size: 6.5pt;
        }

        .score-overview tr {
            height: 3.5mm;
        }

        .score-table th {
            padding: 1px;
            font-size: 6pt;
            line-height: 1.1;
        }

        .score-table td {
            height: 2.8mm;
            font-size: 5.5pt;
        }

        .score-table .student-name {
            font-size: 7pt;
        }

        .score-signatures {
            display: grid;
            grid-template-columns: 1fr 1fr;
            width: 320mm;
            margin-top: 3mm;
            font-size: 8pt;
            text-align: center;
        }

        .score-signatures .signature-space {
            height: 8mm;
        }

        @media print {
            .toolbar {
                display: none;
            }

            .print-page {
                margin: 0;
            }

            tr {
                page-break-inside: avoid;
                break-inside: avoid;
            }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <button type="button" onclick="window.print()">Cetak / Simpan PDF</button>
        <span>Gunakan opsi “Simpan sebagai PDF” pada dialog cetak browser untuk membuat file PDF.</span>
    </div>

    @foreach ($reports as $report)
        @php
            $tab = $report['tab'];
            $mode = $report['mode'];
            $isBlanko = $mode === 'blanko';
            $isNilai = $tab === 'nilai-akhir';
            $isClassAttendance = $tab === 'absen-kelas';
            $students = $report['siswa'] ?? [];
            $rowCount = count($students);
            $attendanceRowHeight = $rowCount > 0
                ? min(8, max(3.5, round(160 / $rowCount, 2)))
                : 4;
            $semester = $report['semester'] ?? '';
            $semesterLabel = strtoupper($semester);
            $tahunAjaran = $report['tahunAjaran'] ?? [];
            $kelas = $report['kelas'] ?? [];
            $mataPelajaran = $report['mataPelajaran'] ?? [];
            $tujuanPembelajaran = $report['tujuanPembelajaran'] ?? [];
            $lingkupMateri = $report['lingkupMateri'] ?? [];
            $pengaturanSekolah = $report['pengaturanSekolah'] ?? [];
            $jumlah_laki_laki = $report['jumlah_laki_laki'] ?? 0;
            $jumlah_perempuan = $report['jumlah_perempuan'] ?? 0;
            $total_siswa = $report['total_siswa'] ?? 0;
            $bulan = $report['bulan'] ?? null;
            $pertemuan = $report['pertemuan'] ?? [];
            $guruNama = $report['guruNama'] ?? null;
            $guru = $report['guru'] ?? [];
            $yearName = $tahunAjaran['nama_tahun'] ?? '-';
            $headmasterName = $pengaturanSekolah['kepala_sekolah'] ?? null;
            $headmasterName = $headmasterName ?: 'Mochammad Habibulloh, M.Pd.';
            $monthNames = [
                1 => 'JANUARI',
                2 => 'FEBRUARI',
                3 => 'MARET',
                4 => 'APRIL',
                5 => 'MEI',
                6 => 'JUNI',
                7 => 'JULI',
                8 => 'AGUSTUS',
                9 => 'SEPTEMBER',
                10 => 'OKTOBER',
                11 => 'NOVEMBER',
                12 => 'DESEMBER',
            ];
            $teacherName = $isBlanko
                ? ''
                : ($guruNama ?? ($guru['nama_lengkap'] ?? '-'));
            $printedDate = $isBlanko
                ? 'Kesugihan, '
                : 'Kesugihan, '.now()->format('d-m-Y');
        @endphp
        <main
            class="print-page"
            style="--attendance-row-height: {{ $attendanceRowHeight }}mm; @if (! $loop->last) page-break-after: always; @endif"
        >
            @if ($isNilai)
                <h1 class="title">
                    <div>FORMAT PENILAIAN SEMESTER {{ $semesterLabel }}</div>
                    <div>SMK AL MU'ALLIM KESUGIHAN</div>
                    <div>TAHUN AJARAN {{ $yearName }}</div>
                </h1>

                <div class="score-meta">
                    <div>
                        <div>MATA PELAJARAN : {{ $isBlanko ? '................................' : ($mataPelajaran['nama_mapel'] ?? '-') }}</div>
                        <div>KELAS : {{ $kelas['nama_kelas'] ?? '-' }}</div>
                    </div>
                    <div>SEMESTER : {{ $semesterLabel }}</div>
                </div>

                <table class="score-overview">
                    <colgroup>
                        <col style="width: 15mm;">
                        <col style="width: 145mm;">
                        <col style="width: 15mm;">
                        <col style="width: 145mm;">
                    </colgroup>
                    <thead>
                        <tr>
                            <th colspan="2">TUJUAN PEMBELAJARAN</th>
                            <th colspan="2">LINGKUP MATERI (LM)</th>
                        </tr>
                        <tr>
                            <th>NO</th>
                            <th>URAIAN</th>
                            <th>NO</th>
                            <th>URAIAN</th>
                        </tr>
                    </thead>
                    <tbody>
                        @for ($index = 1; $index <= 5; $index++)
                            <tr>
                                <td>{{ $index }}</td>
                                <td>{{ $isBlanko ? '' : ($tujuanPembelajaran[$index - 1] ?? '') }}</td>
                                <td>{{ $index }}</td>
                                <td>{{ $isBlanko ? '' : ($lingkupMateri[$index - 1] ?? '') }}</td>
                            </tr>
                        @endfor
                    </tbody>
                </table>

                <table class="score-table">
                    <colgroup>
                        <col style="width: 7mm;">
                        <col style="width: 50mm;">
                        @for ($index = 0; $index < 5; $index++)
                            <col style="width: 7.5mm;">
                        @endfor
                        @for ($index = 0; $index < 10; $index++)
                            <col style="width: 7.5mm;">
                        @endfor
                        <col style="width: 12mm;">
                        <col style="width: 12mm;">
                        <col style="width: 12mm;">
                        <col style="width: 10.5mm;">
                        <col style="width: 104mm;">
                    </colgroup>
                    <thead>
                        <tr>
                            <th rowspan="4">NO</th>
                            <th rowspan="4">NAMA MURID</th>
                            <th colspan="5">ASESMEN FORMATIF</th>
                            <th colspan="13">ASESMEN SUMATIF</th>
                            <th rowspan="4">NILAI RAPOR</th>
                            <th rowspan="4">DESKRIPSI CAPAIAN KOMPETENSI</th>
                        </tr>
                        <tr>
                            @for ($index = 1; $index <= 5; $index++)
                                <th rowspan="3">TP{{ $index }}</th>
                            @endfor
                            <th colspan="10">AKHIR LINGKUP MATERI</th>
                            <th rowspan="3">RATA-RATA LM</th>
                            <th rowspan="3">TENGAH SEMESTER</th>
                            <th rowspan="3">AKHIR SEMESTER</th>
                        </tr>
                        <tr>
                            @for ($index = 1; $index <= 5; $index++)
                                <th colspan="2">LM{{ $index }}</th>
                            @endfor
                        </tr>
                        <tr>
                            @for ($index = 1; $index <= 5; $index++)
                                <th>TES</th>
                                <th>NON TES</th>
                            @endfor
                        </tr>
                    </thead>
                    <tbody>
                        @if ($rowCount === 0)
                            <tr>
                                <td colspan="22">Belum ada siswa aktif di kelas ini.</td>
                            </tr>
                        @else
                            @for ($studentIndex = 0; $studentIndex < $rowCount; $studentIndex++)
                                @php
                                    $student = $students[$studentIndex] ?? [];
                                    $score = $student['penilaian'] ?? [];
                                @endphp
                                <tr>
                                    <td>{{ $studentIndex + 1 }}</td>
                                    <td class="student-name">{{ $student['nama_lengkap'] ?? '' }}</td>
                                    @for ($index = 1; $index <= 5; $index++)
                                        <td>{{ $isBlanko ? '' : ($score["tp{$index}"] ?? '') }}</td>
                                    @endfor
                                    @for ($index = 1; $index <= 5; $index++)
                                        <td>{{ $isBlanko ? '' : ($score["lm{$index}_tes"] ?? '') }}</td>
                                        <td>{{ $isBlanko ? '' : ($score["lm{$index}_nontes"] ?? '') }}</td>
                                    @endfor
                                    <td>{{ $isBlanko ? '' : ($score['rata_rata_lm'] ?? '') }}</td>
                                    <td>{{ $isBlanko ? '' : ($score['tengah_semester'] ?? '') }}</td>
                                    <td>{{ $isBlanko ? '' : ($score['akhir_semester'] ?? '') }}</td>
                                    <td>{{ $isBlanko ? '' : ($score['nilai_rapor'] ?? '') }}</td>
                                    <td>{{ $isBlanko ? '' : ($score['deskripsi_capaian'] ?? '') }}</td>
                                </tr>
                            @endfor
                        @endif
                    </tbody>
                </table>

                <div class="score-signatures">
                    <div>
                        Guru Mata Pelajaran,
                        <div class="signature-space"></div>
                        {{ $teacherName }}
                    </div>
                    <div>
                        {{ $printedDate }}<br>
                        Kepala Sekolah,
                        <div class="signature-space"></div>
                        {{ $headmasterName }}
                    </div>
                </div>
            @else
                <h1 class="title">
                    <div>DAFTAR ABSENSI MURID</div>
                    <div>SMK AL MU'ALLIM KESUGIHAN</div>
                    <div>TAHUN AJARAN {{ $yearName }}</div>
                </h1>

                <div class="attendance-meta">
                    <div>
                        <div>KELAS : {{ $kelas['nama_kelas'] ?? '-' }}</div>
                        <div>SEMESTER : {{ $semesterLabel }}</div>
                    </div>
                    @if (! $isClassAttendance)
                        <div>
                            <div>Mata Pelajaran : {{ $isBlanko ? '______________________' : ($mataPelajaran['nama_mapel'] ?? '-') }}</div>
                            <div>Guru Mapel : {{ $isBlanko ? '______________________' : $teacherName }}</div>
                        </div>
                    @endif
                </div>

                <div class="attendance-layout">
                    <table class="attendance-main">
                        <colgroup>
                            <col style="width: 7mm;">
                            <col style="width: 64mm;">
                            @for ($index = 0; $index < 31; $index++)
                                <col style="width: 5.4mm;">
                            @endfor
                            <col style="width: 6.2mm;">
                            <col style="width: 6.2mm;">
                            <col style="width: 6.2mm;">
                            <col style="width: 9mm;">
                        </colgroup>
                        <thead>
                            <tr>
                                <th rowspan="{{ $isClassAttendance ? 2 : 3 }}">NO</th>
                                <th rowspan="{{ $isClassAttendance ? 2 : 3 }}">NAMA</th>
                                <th colspan="31">
                                    @if ($isClassAttendance)
                                        BULAN {{ $isBlanko ? '....................' : ($monthNames[(int) ($bulan ?? 0)] ?? '-') }}
                                    @else
                                        TANGGAL/BULAN SETIAP PERTEMUAN
                                    @endif
                                </th>
                                <th colspan="4">PRESENSI</th>
                            </tr>
                            @if (! $isClassAttendance)
                                <tr>
                                    @for ($index = 0; $index < 31; $index++)
                                        <th class="meeting-date">
                                            @if (! $isBlanko && isset($pertemuan[$index]['tanggal']))
                                                {{ \Illuminate\Support\Carbon::parse($pertemuan[$index]['tanggal'])->format('d/m') }}
                                            @endif
                                        </th>
                                    @endfor
                                    @for ($index = 0; $index < 4; $index++)
                                        <th class="meeting-date"></th>
                                    @endfor
                                </tr>
                            @endif
                            <tr>
                                @for ($index = 0; $index < 31; $index++)
                                    <th class="day-cell">{{ $index + 1 }}</th>
                                @endfor
                                <th>S</th>
                                <th>I</th>
                                <th>A</th>
                                <th>%</th>
                            </tr>
                        </thead>
                        <tbody>
                            @if ($rowCount === 0)
                                <tr>
                                    <td colspan="37">Belum ada siswa aktif di kelas ini.</td>
                                </tr>
                            @else
                                @for ($studentIndex = 0; $studentIndex < $rowCount; $studentIndex++)
                                    @php
                                        $student = $students[$studentIndex] ?? [];
                                    @endphp
                                    <tr>
                                        <td>{{ $studentIndex + 1 }}</td>
                                        <td class="student-name">{{ $student['nama_lengkap'] ?? '' }}</td>
                                        @for ($index = 0; $index < 31; $index++)
                                            <td>{{ $isBlanko ? '' : ($student['matriks'][$index]['status'] ?? '') }}</td>
                                        @endfor
                                        @if ($isBlanko)
                                            <td></td>
                                            <td></td>
                                            <td></td>
                                            <td></td>
                                        @else
                                            <td>{{ $student['total_sakit'] ?? 0 }}</td>
                                            <td>{{ $student['total_izin'] ?? 0 }}</td>
                                            <td>{{ $student['total_alpha'] ?? 0 }}</td>
                                            <td>{{ rtrim(rtrim(number_format((float) ($student['persentase_hadir'] ?? 0), 2, '.', ''), '0'), '.') }}%</td>
                                        @endif
                                    </tr>
                                @endfor
                            @endif
                        </tbody>
                    </table>
                    <div></div>
                    <aside class="panel">
                        <strong>Keterangan :</strong>
                        <div>Jumlah laki-laki : {{ $jumlah_laki_laki }}</div>
                        <div>Jumlah perempuan : {{ $jumlah_perempuan }}</div>
                        <div>Jumlah murid : {{ $total_siswa }}</div>
                        <div class="signature-block">{{ $printedDate }}</div>
                        <div class="signature-block">
                            {{ $isClassAttendance ? 'Wali kelas,' : 'Guru Mata Pelajaran,' }}
                            <div class="signature-space"></div>
                            <div class="signature-name">
                                {{ $isClassAttendance ? ($kelas['wali_kelas']['nama_lengkap'] ?? '______________________') : '______________________' }}
                            </div>
                        </div>
                        @if (! $isClassAttendance)
                            <div class="signature-block">
                                <div>Wakil Kepala Sekolah</div>
                                <div>Bidang Kurikulum,</div>
                                <div class="signature-space"></div>
                                <div class="signature-name">Samsul Rohman, S.Pd</div>
                            </div>
                        @endif
                        <div class="signature-block">
                            <div>Mengetahui,</div>
                            <div>Kepala Sekolah</div>
                            <div class="signature-space"></div>
                            <div class="signature-name">{{ $headmasterName }}</div>
                        </div>
                    </aside>
                </div>
            @endif
        </main>
    @endforeach
</body>
</html>
