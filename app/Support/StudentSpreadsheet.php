<?php

namespace App\Support;

use App\Models\Siswa;
use Illuminate\Database\Eloquent\Collection;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StudentSpreadsheet
{
    /**
     * @var array<int, string>
     */
    private const HEADERS = [
        'NISN',
        'NIS',
        'Nama Lengkap',
        'Email',
        'NIK',
        'Status Siswa',
        'Kelas',
        'Program Keahlian',
        'Konsentrasi Keahlian',
        'Tipe Program',
        'Kategori Beasiswa',
        'Jenis Kelamin',
        'Tempat Lahir',
        'Tanggal Lahir',
        'Agama',
        'Status Keluarga',
        'Anak Ke',
        'Alamat Murid',
        'Telepon Rumah',
        'Sekolah Asal',
        'Diterima di Kelas',
        'Tanggal Diterima',
        'Nama Ayah',
        'Pekerjaan Ayah',
        'Nama Ibu',
        'Pekerjaan Ibu',
        'Alamat Orang Tua',
        'Telepon Orang Tua',
        'Nama Wali',
        'Pekerjaan Wali',
        'Alamat Wali',
        'Telepon Wali',
        'WhatsApp Wali',
        'Ukuran Seragam',
    ];

    /**
     * @param  Collection<int, Siswa>  $students
     */
    public static function download(Collection $students): StreamedResponse
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data Siswa');
        $sheet->fromArray(self::HEADERS, null, 'A1');

        $lastColumn = Coordinate::stringFromColumnIndex(count(self::HEADERS));
        $sheet->getStyle("A1:{$lastColumn}1")->getFont()->setBold(true);
        $sheet->freezePane('A2');

        foreach ($students->values() as $rowIndex => $student) {
            foreach (self::row($student) as $columnIndex => $value) {
                $coordinate = Coordinate::stringFromColumnIndex($columnIndex + 1).($rowIndex + 2);
                $sheet->setCellValueExplicit(
                    $coordinate,
                    $value === null ? '' : (string) $value,
                    DataType::TYPE_STRING,
                );
            }
        }

        for ($columnIndex = 1; $columnIndex <= count(self::HEADERS); $columnIndex++) {
            $column = Coordinate::stringFromColumnIndex($columnIndex);
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        return response()->streamDownload(function () use ($spreadsheet): void {
            try {
                (new Xlsx($spreadsheet))->save('php://output');
            } finally {
                $spreadsheet->disconnectWorksheets();
            }
        }, 'data-siswa.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * @return array<int, mixed>
     */
    private static function row(Siswa $student): array
    {
        return [
            $student->nisn,
            $student->nis,
            $student->nama_lengkap,
            $student->user?->email,
            $student->user?->nik,
            $student->status_siswa,
            $student->kelas?->nama_kelas,
            $student->programKeahlian?->nama_jurusan,
            $student->konsentrasiKeahlian?->nama_konsentrasi,
            $student->tipe_program,
            $student->kategoriBeasiswa?->nama_beasiswa,
            $student->jenis_kelamin,
            $student->tempat_lahir,
            $student->tanggal_lahir?->toDateString(),
            $student->agama,
            $student->status_keluarga,
            $student->anak_ke,
            $student->alamat_murid,
            $student->telepon_rumah,
            $student->sekolah_asal,
            $student->diterima_di_kelas,
            $student->tanggal_diterima?->toDateString(),
            $student->nama_ayah,
            $student->pekerjaan_ayah,
            $student->nama_ibu,
            $student->pekerjaan_ibu,
            $student->alamat_ortu,
            $student->telepon_ortu,
            $student->nama_wali,
            $student->pekerjaan_wali,
            $student->alamat_wali,
            $student->telepon_wali,
            $student->no_wa_wali,
            $student->ukuran_seragam,
        ];
    }
}
