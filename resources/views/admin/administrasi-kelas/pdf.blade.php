@php
    $isPortrait = $tab === 'nilai-akhir';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Administrasi Kelas</title>
    <style>
        @if ($isPortrait)
            @page {
                size: 215mm 330mm;
                margin: 5mm;
            }
        @else
            @page {
                size: 330mm 215mm;
                margin: 5mm;
            }
        @endif

        * {
            box-sizing: border-box;
        }

        html,
        body {
            margin: 0;
            padding: 0;
            color: #000;
            font-family: Helvetica, Arial, sans-serif;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        th,
        td {
            border: 0.5pt solid #000;
            color: #000;
            padding: 1px;
            text-align: center;
            vertical-align: middle;
            word-wrap: break-word;
        }

        tr {
            page-break-inside: avoid;
            break-inside: avoid;
        }

        .title {
            margin: 0;
            text-align: center;
            font-size: 12pt;
            line-height: 1.15;
            font-weight: bold;
        }

        .title div {
            margin-bottom: 1mm;
        }

        .meta {
            margin: 2mm 0 1mm;
            border: 0;
            font-size: 8pt;
        }

        .attendance-meta {
            width: 320mm;
        }

        .score-meta {
            width: 205mm;
        }

        .meta td {
            border: 0;
            padding: 0;
            vertical-align: top;
            text-align: left;
            word-wrap: normal;
        }

        .meta-right {
            text-align: right;
        }

        .attendance-layout {
            width: 320mm;
            table-layout: fixed;
            border-collapse: collapse;
            border: 0;
        }

        .attendance-layout > tbody > tr > td {
            border: 0;
            padding: 0;
            vertical-align: top;
        }

        .attendance-main-cell,
        .attendance-spacer-cell,
        .attendance-panel-cell {
            padding: 0 !important;
        }

        .attendance-main {
            width: 266mm;
            table-layout: fixed;
            border-collapse: collapse;
            font-size: 6pt;
            text-align: center;
        }

        .attendance-main th,
        .attendance-main td {
            padding: 0;
            line-height: 1;
            vertical-align: middle;
            text-align: center;
        }

        .attendance-main thead th {
            height: 4.2mm;
            font-weight: bold;
            font-size: 6.5pt;
            word-wrap: break-word;
        }

        .attendance-main tbody td {
            height: 4mm;
            padding: 0 1px;
            font-size: 7pt;
        }

        .attendance-main .student-name {
            padding-left: 3px;
            text-align: left;
            white-space: nowrap;
            overflow: hidden;
            font-size: 7pt;
        }

        .attendance-main .day-cell {
            font-size: 6pt;
        }

        .attendance-main .meeting-date {
            height: 6mm;
            font-size: 5.5pt;
        }

        .panel {
            width: 50mm;
            font-size: 7.2pt;
            line-height: 1.3;
        }

        .panel-title {
            margin-bottom: 1mm;
            font-weight: bold;
        }

        .signature-block {
            margin-top: 4mm;
            text-align: center;
        }

        .signature-space {
            height: 13mm;
        }

        .signature-name {
            font-weight: bold;
            text-decoration: underline;
        }

        .score-overview {
            width: 205mm;
            table-layout: fixed;
            border-collapse: collapse;
            margin-top: 3mm;
            font-size: 7pt;
        }

        .score-overview th,
        .score-overview td {
            height: 5mm;
            padding: 1mm;
            text-align: center;
        }

        .score-overview .blank-cell {
            height: 7mm;
        }

        .score-table {
            width: 205mm;
            table-layout: fixed;
            border-collapse: collapse;
            margin-top: 3mm;
            font-size: 5pt;
            text-align: center;
        }

        .score-table th,
        .score-table td {
            padding: 1px;
            vertical-align: middle;
            text-align: center;
            word-wrap: break-word;
        }

        .score-table thead th {
            font-weight: bold;
            line-height: 1.1;
        }

        .score-table tbody td {
            height: 4.1mm;
        }

        .score-table .student-name {
            padding-left: 3px;
            text-align: left;
            white-space: nowrap;
            overflow: hidden;
            font-size: 6.5pt;
        }

        .score-table .compact-header {
            font-size: 5pt;
            line-height: 1.1;
        }

        .score-signatures {
            width: 205mm;
            margin-top: 8mm;
            border: 0;
            font-size: 8pt;
        }

        .score-signatures td {
            border: 0;
            text-align: center;
        }
    </style>
</head>
<body>
    @foreach ($reports as $report)
        @php
            $tab = $report['tab'];
            $mode = $report['mode'];
            $isBlanko = $mode === 'blanko';
            $isNilai = $tab === 'nilai-akhir';
            $isClassAttendance = $tab === 'absen-kelas';
            $students = $report['siswa'] ?? [];
            $rowCount = $isBlanko ? 40 : count($students);
            $semester = $report['semester'] ?? '';
            $semesterLabel = $isBlanko ? '....................' : strtoupper($semester);
            $tahunAjaran = $report['tahunAjaran'] ?? [];
            $kelas = $report['kelas'] ?? [];
            $mataPelajaran = $report['mataPelajaran'] ?? [];
            $pengaturanSekolah = $report['pengaturanSekolah'] ?? [];
            $jumlah_laki_laki = $isBlanko ? '....................' : ($report['jumlah_laki_laki'] ?? 0);
            $jumlah_perempuan = $isBlanko ? '....................' : ($report['jumlah_perempuan'] ?? 0);
            $total_siswa = $isBlanko ? '....................' : ($report['total_siswa'] ?? 0);
            $bulan = $report['bulan'] ?? null;
            $pertemuan = $report['pertemuan'] ?? [];
            $guruNama = $report['guruNama'] ?? null;
            $guru = $report['guru'] ?? [];
            $yearName = $isBlanko ? '....................' : ($tahunAjaran['nama_tahun'] ?? '-');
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
                ? '................................'
                : ($guruNama ?? ($guru['nama_lengkap'] ?? '-'));
            $printedDate = $isBlanko
                ? 'Kesugihan, ................................'
                : 'Kesugihan, '.now()->format('d-m-Y');
        @endphp
        <main class="pdf-page" @if (! $loop->last) style="page-break-after: always;" @endif>
    @if ($isNilai)
        <h1 class="title">
            <div>FORMAT PENILAIAN SEMESTER {{ $semesterLabel }}</div>
            <div>SMK AL MU'ALLIM KESUGIHAN</div>
            <div>TAHUN AJARAN {{ $yearName }}</div>
        </h1>

        <table class="meta score-meta">
            <tr>
                <td>
                    <div>MATA PELAJARAN : {{ $isBlanko ? '................................' : ($mataPelajaran['nama_mapel'] ?? '-') }}</div>
                    <div>KELAS : {{ $kelas['nama_kelas'] ?? '-' }}</div>
                </td>
                <td class="meta-right">SEMESTER : {{ $semesterLabel }}</td>
            </tr>
        </table>

        <table class="score-overview">
            <colgroup>
                <col style="width: 10mm;">
                <col style="width: 92.5mm;">
                <col style="width: 10mm;">
                <col style="width: 92.5mm;">
            </colgroup>
            <thead>
                <tr>
                    <th colspan="2">TUJUAN PEMBELAJARAN</th>
                    <th colspan="2">LINGKUP MATERI (LM)</th>
                </tr>
                <tr>
                    <th style="width: 10mm;">NO</th>
                    <th>URAIAN</th>
                    <th style="width: 10mm;">NO</th>
                    <th>URAIAN</th>
                </tr>
            </thead>
            <tbody>
                @for ($index = 1; $index <= 5; $index++)
                    <tr>
                        <td>{{ $index }}</td>
                        <td class="blank-cell"></td>
                        <td>{{ $index }}</td>
                        <td class="blank-cell"></td>
                    </tr>
                @endfor
            </tbody>
        </table>

        <table class="score-table">
            <colgroup>
                <col style="width: 7mm;">
                <col style="width: 44mm;">
                @for ($index = 0; $index < 5; $index++)
                    <col style="width: 6.5mm;">
                @endfor
                @for ($index = 0; $index < 10; $index++)
                    <col style="width: 6mm;">
                @endfor
                <col style="width: 9.5mm;">
                <col style="width: 10.5mm;">
                <col style="width: 10.5mm;">
                <col style="width: 9mm;">
                <col style="width: 22mm;">
            </colgroup>
            <thead>
                <tr>
                    <th rowspan="4">NO</th>
                    <th rowspan="4">NAMA MURID</th>
                    <th colspan="5">ASESMEN FORMATIF</th>
                    <th colspan="13">ASESMEN SUMATIF</th>
                    <th class="compact-header" rowspan="4">NILAI RAPOR</th>
                    <th class="compact-header" rowspan="4">DESKRIPSI CAPAIAN KOMPETENSI</th>
                </tr>
                <tr>
                    @for ($index = 1; $index <= 5; $index++)
                        <th rowspan="3">TP{{ $index }}</th>
                    @endfor
                    <th colspan="10">AKHIR LINGKUP MATERI</th>
                    <th class="compact-header" rowspan="3">RATA-RATA LM</th>
                    <th class="compact-header" rowspan="3">TENGAH SEMESTER</th>
                    <th class="compact-header" rowspan="3">AKHIR SEMESTER</th>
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
                            <td>{{ $isBlanko ? '' : ($score['akhir_semester'] ?? '') }}</td>
                            <td>{{ $isBlanko ? '' : ($score['deskripsi_capaian'] ?? '') }}</td>
                        </tr>
                    @endfor
                @endif
            </tbody>
        </table>

        <table class="score-signatures">
            <tr>
                <td>Guru Mata Pelajaran,<div class="signature-space"></div>{{ $teacherName }}</td>
                <td>{{ $printedDate }}<br>Kepala Sekolah,<div class="signature-space"></div>{{ $headmasterName }}</td>
            </tr>
        </table>
    @else
        <h1 class="title">
            <div>DAFTAR ABSENSI MURID</div>
            <div>SMK AL MU'ALLIM KESUGIHAN</div>
            <div>TAHUN AJARAN {{ $yearName }}</div>
        </h1>

        <table class="meta attendance-meta">
            <tr>
                <td>
                    <div>KELAS : {{ $kelas['nama_kelas'] ?? '-' }}</div>
                    <div>SEMESTER : {{ $semesterLabel }}</div>
                </td>
                @if (! $isClassAttendance)
                    <td class="meta-right">
                        <div>Mata Pelajaran : {{ $isBlanko ? '______________________' : ($mataPelajaran['nama_mapel'] ?? '-') }}</div>
                        <div>Guru Mapel : {{ $isBlanko ? '______________________' : $teacherName }}</div>
                    </td>
                @endif
            </tr>
        </table>

        <table class="attendance-layout">
            <colgroup>
                <col style="width: 266mm;">
                <col style="width: 4mm;">
                <col style="width: 50mm;">
            </colgroup>
            <tr>
                <td class="attendance-main-cell">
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
                                    <th class="day-cell">
                                        {{ $index + 1 }}
                                    </th>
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
                </td>
                <td class="attendance-spacer-cell"></td>
                <td class="attendance-panel-cell">
                    <aside class="panel">
                        <div class="panel-title">Keterangan :</div>
                        <div>Jumlah laki-laki : {{ $jumlah_laki_laki }}</div>
                        <div>Jumlah perempuan : {{ $jumlah_perempuan }}</div>
                        <div>Jumlah murid : {{ $total_siswa }}</div>
                        <div class="signature-block">{{ $printedDate }}</div>
                        <div class="signature-block">
                            {{ $isClassAttendance ? 'Wali kelas,' : 'Guru Mata Pelajaran,' }}
                            <div class="signature-space"></div>
                            <div>______________________</div>
                        </div>
                        <div class="signature-block">
                            <div>Wakil Kepala Sekolah</div>
                            <div>{{ $isClassAttendance ? 'Bidang Kesiswaan,' : 'Bidang Kurikulum,' }}</div>
                            <div class="signature-space"></div>
                            <div class="signature-name">
                                {{ $isClassAttendance ? 'Sucipto Aji Wibowo, S.Pd' : 'Samsul Rohman, S.Pd' }}
                            </div>
                        </div>
                        <div class="signature-block">
                            <div>Mengetahui,</div>
                            <div>Kepala Sekolah</div>
                            <div class="signature-space"></div>
                            <div class="signature-name">{{ $headmasterName }}</div>
                        </div>
                    </aside>
                </td>
            </tr>
        </table>
    @endif
        </main>
    @endforeach
</body>
</html>
