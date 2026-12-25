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
                margin: 6mm;
            }
        @else
            @page {
                size: 330mm 215mm;
                margin: 5mm 6mm;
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
            font-family: Arial, sans-serif;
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
            margin: 3mm 0 2mm;
            border: 0;
            font-size: 8pt;
        }

        .meta td {
            border: 0;
            padding: 0;
            vertical-align: top;
        }

        .meta-right {
            text-align: right;
        }

        .attendance-layout {
            width: 297.7mm;
            border: 0;
        }

        .attendance-layout > tbody > tr > td {
            border: 0;
            padding: 0;
            vertical-align: top;
        }

        .attendance-main-cell {
            padding-right: 3mm !important;
        }

        .attendance-main {
            width: 246.7mm;
            font-size: 6.5pt;
            text-align: center;
        }

        .attendance-main th,
        .attendance-main td {
            padding: 0;
            line-height: 1;
            vertical-align: middle;
        }

        .attendance-main thead th {
            height: 4.2mm;
            font-weight: bold;
        }

        .attendance-main tbody td {
            height: 4.2mm;
            padding: 0 1px;
            font-size: 7.5pt;
        }

        .attendance-main.attendance-dense tbody td {
            height: 3.7mm;
            font-size: 6.5pt;
        }

        .attendance-main .student-name {
            padding-left: 2px;
            text-align: left;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .attendance-main .day-cell {
            font-size: 6.5pt;
        }

        .panel {
            width: 48mm;
            font-size: 8pt;
            line-height: 1.35;
        }

        .panel-title {
            margin-bottom: 1mm;
            font-weight: bold;
        }

        .signature {
            margin-top: 5mm;
            text-align: center;
        }

        .signature-space {
            height: 12mm;
        }

        .signature-name {
            font-weight: bold;
            text-decoration: underline;
        }

        .score-overview {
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
            margin-top: 3mm;
            font-size: 6.5pt;
            text-align: center;
        }

        .score-table th,
        .score-table td {
            padding: 0.8mm 0.4mm;
            vertical-align: middle;
        }

        .score-table thead th {
            font-weight: bold;
        }

        .score-table tbody td {
            height: 4mm;
        }

        .score-table .student-name {
            text-align: left;
            white-space: nowrap;
            overflow: hidden;
        }

        .score-table .description {
            text-align: left;
            overflow-wrap: anywhere;
        }

        .score-signatures {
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
            $headmasterName = $isBlanko
                ? '................................'
                : ($headmasterName ?: 'Mochammad Habibulloh, M.Pd.');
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

        <table class="meta">
            <tr>
                <td>
                    <div>MATA PELAJARAN : {{ $isBlanko ? '................................' : ($mataPelajaran['nama_mapel'] ?? '-') }}</div>
                    <div>KELAS : {{ $kelas['nama_kelas'] ?? '-' }}</div>
                </td>
                <td class="meta-right">SEMESTER : {{ $semesterLabel }}</td>
            </tr>
        </table>

        <table class="score-overview">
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
                <col style="width: 5mm;">
                <col style="width: 30mm;">
                @for ($index = 0; $index < 5; $index++)
                    <col style="width: 6mm;">
                @endfor
                @for ($index = 0; $index < 10; $index++)
                    <col style="width: 5.5mm;">
                @endfor
                <col style="width: 9mm;">
                <col style="width: 10mm;">
                <col style="width: 10mm;">
                <col style="width: 9mm;">
                <col style="width: 45mm;">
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
                @forelse ($students as $student)
                    @php
                        $score = $student['penilaian'] ?? [];
                    @endphp
                    <tr>
                        <td>{{ $loop->iteration }}</td>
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
                        <td class="description">{{ $isBlanko ? '' : ($score['deskripsi_capaian'] ?? '') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="22">Belum ada siswa aktif di kelas ini.</td>
                    </tr>
                @endforelse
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

        <table class="meta">
            <tr>
                <td>
                    <div>KELAS : {{ $kelas['nama_kelas'] ?? '-' }}</div>
                    <div>SEMESTER : {{ $semesterLabel }}</div>
                </td>
                @if (! $isClassAttendance)
                    <td class="meta-right">
                        <div>Mata Pelajaran : {{ $isBlanko ? '................................' : ($mataPelajaran['nama_mapel'] ?? '-') }}</div>
                        <div>Guru Mapel : {{ $teacherName }}</div>
                    </td>
                @endif
            </tr>
        </table>

        <table class="attendance-layout">
            <colgroup>
                <col style="width: 249.7mm;">
                <col style="width: 48mm;">
            </colgroup>
            <tr>
                <td class="attendance-main-cell">
                    <table class="attendance-main {{ count($students) > 40 ? 'attendance-dense' : '' }}">
                        <colgroup>
                            <col style="width: 6mm;">
                            <col style="width: 55mm;">
                            @for ($index = 0; $index < 31; $index++)
                                <col style="width: 5.2mm;">
                            @endfor
                            <col style="width: 5.5mm;">
                            <col style="width: 5.5mm;">
                            <col style="width: 5.5mm;">
                            <col style="width: 8mm;">
                        </colgroup>
                        <thead>
                            <tr>
                                <th rowspan="2">NO</th>
                                <th rowspan="2">NAMA</th>
                                <th colspan="31">
                                    @if ($isClassAttendance)
                                        BULAN {{ $isBlanko ? '....................' : ($monthNames[(int) ($bulan ?? 0)] ?? '-') }}
                                    @else
                                        TANGGAL/BULAN SETIAP PERTEMUAN
                                    @endif
                                </th>
                                <th colspan="4">PRESENSI</th>
                            </tr>
                            <tr>
                                @for ($index = 0; $index < 31; $index++)
                                    <th class="day-cell">
                                        @if ($isClassAttendance || $isBlanko)
                                            {{ $index + 1 }}
                                        @elseif (isset($pertemuan[$index]['tanggal']))
                                            {{ \Illuminate\Support\Carbon::parse($pertemuan[$index]['tanggal'])->format('d/m') }}
                                        @endif
                                    </th>
                                @endfor
                                <th>S</th>
                                <th>I</th>
                                <th>A</th>
                                <th>%</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($students as $student)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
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
                            @empty
                                <tr>
                                    <td colspan="37">Belum ada siswa aktif di kelas ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </td>
                <td>
                    <aside class="panel">
                        <div class="panel-title">Keterangan :</div>
                        <div>Jumlah laki-laki : {{ $jumlah_laki_laki }}</div>
                        <div>Jumlah perempuan : {{ $jumlah_perempuan }}</div>
                        <div>Jumlah murid : {{ $total_siswa }}</div>
                        <div class="signature">
                            {{ $printedDate }}
                            @if ($isClassAttendance)
                                <div class="signature">
                                    Wali kelas,
                                    <div class="signature-space"></div>
                                    <div>
                                        {{ $isBlanko ? '................................' : ($kelas['wali_kelas']['nama_lengkap'] ?? '') }}
                                    </div>
                                </div>
                            @else
                                <div class="signature">
                                    Guru Mata Pelajaran,
                                    <div class="signature-space"></div>
                                    <div>{{ $teacherName }}</div>
                                </div>
                            @endif
                            <div class="signature">
                                Kepala Sekolah,
                                <div class="signature-space"></div>
                                <div class="signature-name">{{ $headmasterName }}</div>
                            </div>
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
