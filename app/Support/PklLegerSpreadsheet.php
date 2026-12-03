<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Exception as SpreadsheetException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PklLegerSpreadsheet
{
    private const FIRST_OBJECTIVE_COLUMN = 4;

    /**
     * @param  array<int, array{tujuan: string, deskripsi: string}>  $objectives
     * @param  array<int, array<string, mixed>>  $students
     */
    public static function download(array $objectives, array $students): StreamedResponse
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('LEGER');

        self::writeHeaders($sheet, $objectives);
        self::writeStudents($sheet, $students, count($objectives));

        $columns = self::columns(count($objectives));
        $lastColumnIndex = $columns['catatan_wali_kelas'];
        $lastColumn = Coordinate::stringFromColumnIndex($lastColumnIndex);
        $lastRow = 3 + count($students);
        $sheet->getStyle("A1:{$lastColumn}3")
            ->getBorders()
            ->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN);
        $sheet->getStyle("A1:{$lastColumn}3")
            ->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setVertical(Alignment::VERTICAL_CENTER)
            ->setWrapText(true);
        $sheet->getStyle("A1:{$lastColumn}1")
            ->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()
            ->setRGB('FDE9D9');
        $sheet->getStyle("A2:{$lastColumn}3")
            ->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()
            ->setRGB('FFF2CC');

        if ($students !== []) {
            $sheet->getStyle("A4:{$lastColumn}{$lastRow}")
                ->getAlignment()
                ->setVertical(Alignment::VERTICAL_TOP)
                ->setWrapText(true);
            $sheet->getStyle("A4:{$lastColumn}{$lastRow}")
                ->getBorders()
                ->getAllBorders()
                ->setBorderStyle(Border::BORDER_THIN);
        }

        $sheet->getColumnDimension('A')->setWidth(5);
        $sheet->getColumnDimension('B')->setWidth(28);
        $sheet->getColumnDimension('C')->setWidth(16);
        $columnWidths = [
            'catatan_pkl' => 30,
            'tanggal_mulai' => 18,
            'tanggal_selesai' => 18,
            'tempat_pkl' => 24,
            'nama_pembimbing' => 26,
            'nama_instruktur' => 24,
            'sakit' => 9,
            'izin' => 9,
            'tanpa_keterangan' => 15,
            'catatan_wali_kelas' => 30,
        ];

        foreach ($columnWidths as $key => $width) {
            $column = Coordinate::stringFromColumnIndex($columns[$key]);
            $sheet->getColumnDimension($column)->setWidth($width);
        }

        for ($objectiveIndex = 0; $objectiveIndex < count($objectives); $objectiveIndex++) {
            $scoreColumn = self::scoreColumn($objectiveIndex);
            $descriptionColumn = self::descriptionColumn($objectiveIndex);
            $sheet->getColumnDimension($scoreColumn)->setWidth(8);
            $sheet->getColumnDimension($descriptionColumn)->setWidth(36);
        }

        $sheet->getStyle('C')->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
        $sheet->freezePane('D4');
        $sheet->getRowDimension(1)->setRowHeight(30);
        $sheet->getRowDimension(2)->setRowHeight(48);
        $sheet->getRowDimension(3)->setRowHeight(24);

        return response()->streamDownload(function () use ($spreadsheet): void {
            try {
                (new Xlsx($spreadsheet))->save('php://output');
            } finally {
                $spreadsheet->disconnectWorksheets();
            }
        }, 'template-leger-pkl.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * @return array<int, array{row: int, data: array<string, mixed>}>
     */
    /**
     * @param  array<int, array{tujuan: string, deskripsi: string}>  $objectives
     * @return array<int, array{row: int, data: array<string, mixed>}>
     */
    public static function readRows(UploadedFile $file, array $objectives): array
    {
        try {
            $spreadsheet = IOFactory::load($file->getRealPath());
        } catch (SpreadsheetException) {
            throw ValidationException::withMessages([
                'file' => 'File Excel tidak dapat dibaca. Pastikan formatnya .xlsx dan file tidak rusak.',
            ]);
        }

        try {
            $sheet = $spreadsheet->getSheetByName('LEGER');

            if ($sheet === null) {
                throw ValidationException::withMessages([
                    'file' => 'Sheet LEGER tidak ditemukan pada file Excel.',
                ]);
            }

            self::validateHeaders($sheet, count($objectives));
            $rows = [];
            $lastRow = $sheet->getHighestDataRow();

            for ($rowNumber = 4; $rowNumber <= $lastRow; $rowNumber++) {
                $data = self::readStudentRow($sheet, $rowNumber, count($objectives));

                if (count(array_filter($data, static fn (mixed $value): bool => $value !== null && $value !== '')) === 0) {
                    continue;
                }

                $rows[] = [
                    'row' => $rowNumber,
                    'data' => $data,
                ];
            }

            if ($rows === []) {
                throw ValidationException::withMessages([
                    'file' => 'Template belum berisi data untuk diimpor.',
                ]);
            }

            return $rows;
        } finally {
            $spreadsheet->disconnectWorksheets();
        }
    }

    /**
     * @param  array<int, array{tujuan: string, deskripsi: string}>  $objectives
     */
    private static function writeHeaders(Worksheet $sheet, array $objectives): void
    {
        $columns = self::columns(count($objectives));
        $objectiveLastColumn = Coordinate::stringFromColumnIndex($columns['objective_last']);
        $noteColumn = Coordinate::stringFromColumnIndex($columns['catatan_pkl']);
        $dateStartColumn = Coordinate::stringFromColumnIndex($columns['tanggal_mulai']);
        $dateEndColumn = Coordinate::stringFromColumnIndex($columns['tanggal_selesai']);
        $dataEndColumn = Coordinate::stringFromColumnIndex($columns['nama_instruktur']);
        $attendanceStartColumn = Coordinate::stringFromColumnIndex($columns['sakit']);
        $attendanceEndColumn = Coordinate::stringFromColumnIndex($columns['tanpa_keterangan']);
        $teacherNoteColumn = Coordinate::stringFromColumnIndex($columns['catatan_wali_kelas']);

        self::mergeHeader($sheet, 'A1:A3', 'NO');
        self::mergeHeader($sheet, 'B1:B3', 'NAMA SISWA');
        self::mergeHeader($sheet, 'C1:C3', 'NISN');
        self::mergeHeader($sheet, "D1:{$objectiveLastColumn}1", 'TUJUAN PEMBELAJARAN');
        self::mergeHeader($sheet, "{$noteColumn}1:{$noteColumn}3", 'CATATAN');
        self::mergeHeader($sheet, "{$dateStartColumn}1:{$dataEndColumn}1", 'DATA PKL');
        self::mergeHeader($sheet, "{$attendanceStartColumn}1:{$attendanceEndColumn}1", 'KETIDAKHADIRAN');
        self::mergeHeader($sheet, "{$teacherNoteColumn}1:{$teacherNoteColumn}3", 'CATATAN WALI KELAS');
        self::mergeHeader($sheet, "{$dateStartColumn}2:{$dateEndColumn}2", 'TANGGAL PKL');

        foreach ([
            'TEMPAT PKL' => $columns['tempat_pkl'],
            'NAMA PEMBIMBING' => $columns['nama_pembimbing'],
            'NAMA INSTRUKTUR' => $columns['nama_instruktur'],
            'SAKIT' => $columns['sakit'],
            'IZIN' => $columns['izin'],
            'TANPA KETERANGAN' => $columns['tanpa_keterangan'],
        ] as $label => $columnIndex) {
            $column = Coordinate::stringFromColumnIndex($columnIndex);
            self::mergeHeader($sheet, "{$column}2:{$column}3", $label);
        }

        $sheet->setCellValue($dateStartColumn.'3', 'MULAI');
        $sheet->setCellValue($dateEndColumn.'3', 'SELESAI');

        foreach ($objectives as $objectiveIndex => $objective) {
            $scoreColumn = self::scoreColumn($objectiveIndex);
            $descriptionColumn = self::descriptionColumn($objectiveIndex);
            $headerColumn = Coordinate::stringFromColumnIndex(self::FIRST_OBJECTIVE_COLUMN + $objectiveIndex * 2);
            $nextColumn = Coordinate::stringFromColumnIndex(self::FIRST_OBJECTIVE_COLUMN + $objectiveIndex * 2 + 1);
            $sheet->mergeCells("{$headerColumn}2:{$nextColumn}2");
            $sheet->setCellValue(
                "{$headerColumn}2",
                ($objectiveIndex + 1).'. '.($objective['tujuan'] ?? ''),
            );
            $sheet->setCellValue("{$scoreColumn}3", 'SKOR');
            $sheet->setCellValue("{$descriptionColumn}3", 'DESKRIPSI');
        }

    }

    /**
     * @param  array<int, array<string, mixed>>  $students
     */
    private static function writeStudents(Worksheet $sheet, array $students, int $objectiveCount): void
    {
        foreach ($students as $studentIndex => $student) {
            $row = $studentIndex + 4;
            $sheet->setCellValue("A{$row}", $studentIndex + 1);
            self::setTextCell($sheet, "B{$row}", $student['nama_lengkap'] ?? '');
            $sheet->setCellValueExplicit("C{$row}", (string) ($student['nisn'] ?? ''), DataType::TYPE_STRING);

            for ($objectiveIndex = 0; $objectiveIndex < $objectiveCount; $objectiveIndex++) {
                $scoreColumn = self::scoreColumn($objectiveIndex);
                $descriptionColumn = self::descriptionColumn($objectiveIndex);
                $score = $student['scores'][$objectiveIndex] ?? null;
                $description = $student['descriptions'][$objectiveIndex] ?? '';
                $sheet->setCellValue("{$scoreColumn}{$row}", $score);
                self::setTextCell($sheet, "{$descriptionColumn}{$row}", $description);
            }

            $columns = self::columns($objectiveCount);
            foreach ([
                'catatan_pkl',
                'tanggal_mulai',
                'tanggal_selesai',
                'tempat_pkl',
                'nama_pembimbing',
                'nama_instruktur',
                'catatan_wali_kelas',
            ] as $field) {
                $column = Coordinate::stringFromColumnIndex($columns[$field]);
                $value = in_array($field, ['tanggal_mulai', 'tanggal_selesai'], true)
                    ? self::dateValue($student[$field] ?? null)
                    : ($student[$field] ?? '');
                self::setTextCell($sheet, "{$column}{$row}", $value);
            }
            foreach (['sakit', 'izin', 'tanpa_keterangan'] as $field) {
                $column = Coordinate::stringFromColumnIndex($columns[$field]);
                $sheet->setCellValue("{$column}{$row}", $student[$field] ?? null);
            }
        }
    }

    private static function validateHeaders(Worksheet $sheet, int $objectiveCount): void
    {
        $columns = self::columns($objectiveCount);
        $expected = [
            'A1' => 'NO',
            'B1' => 'NAMA SISWA',
            'C1' => 'NISN',
            'D1' => 'TUJUAN PEMBELAJARAN',
        ];

        foreach ([
            'catatan_pkl' => 'CATATAN',
            'tanggal_mulai' => 'DATA PKL',
            'sakit' => 'KETIDAKHADIRAN',
            'catatan_wali_kelas' => 'CATATAN WALI KELAS',
            'tanggal_mulai:2' => 'TANGGAL PKL',
            'tempat_pkl:2' => 'TEMPAT PKL',
            'nama_pembimbing:2' => 'NAMA PEMBIMBING',
            'nama_instruktur:2' => 'NAMA INSTRUKTUR',
            'sakit:2' => 'SAKIT',
            'izin:2' => 'IZIN',
            'tanpa_keterangan:2' => 'TANPA KETERANGAN',
            'tanggal_mulai:3' => 'MULAI',
            'tanggal_selesai:3' => 'SELESAI',
        ] as $field => $label) {
            [$key, $row] = array_pad(explode(':', $field), 2, '1');
            $expected[Coordinate::stringFromColumnIndex($columns[$key]).$row] = $label;
        }

        for ($objectiveIndex = 0; $objectiveIndex < $objectiveCount; $objectiveIndex++) {
            $expected[self::scoreColumn($objectiveIndex).'3'] = 'SKOR';
            $expected[self::descriptionColumn($objectiveIndex).'3'] = 'DESKRIPSI';
        }

        foreach ($expected as $coordinate => $expectedValue) {
            $actualValue = mb_strtoupper(trim((string) $sheet->getCell($coordinate)->getValue()));

            if ($actualValue !== $expectedValue) {
                throw ValidationException::withMessages([
                    'file' => "Struktur header LEGER PKL tidak sesuai: sel {$coordinate} harus berisi {$expectedValue}.",
                ]);
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    private static function readStudentRow(Worksheet $sheet, int $rowNumber, int $objectiveCount): array
    {
        $data = [
            'nama_lengkap' => self::readCell($sheet, "B{$rowNumber}"),
            'nisn' => self::readCell($sheet, "C{$rowNumber}"),
        ];

        for ($objectiveIndex = 0; $objectiveIndex < $objectiveCount; $objectiveIndex++) {
            $number = $objectiveIndex + 1;
            $data["tp{$number}_skor"] = self::readCell($sheet, self::scoreColumn($objectiveIndex).$rowNumber);
            $data["tp{$number}_deskripsi"] = self::readCell($sheet, self::descriptionColumn($objectiveIndex).$rowNumber);
        }

        $columns = self::columns($objectiveCount);
        $read = static fn (string $field): mixed => self::readCell(
            $sheet,
            Coordinate::stringFromColumnIndex($columns[$field]).$rowNumber,
        );

        return [
            ...$data,
            'catatan_pkl' => $read('catatan_pkl'),
            'tanggal_mulai' => $read('tanggal_mulai'),
            'tanggal_selesai' => $read('tanggal_selesai'),
            'tempat_pkl' => $read('tempat_pkl'),
            'nama_pembimbing' => $read('nama_pembimbing'),
            'nama_instruktur' => $read('nama_instruktur'),
            'sakit' => $read('sakit'),
            'izin' => $read('izin'),
            'tanpa_keterangan' => $read('tanpa_keterangan'),
            'catatan_wali_kelas' => $read('catatan_wali_kelas'),
        ];
    }

    private static function readCell(Worksheet $sheet, string $coordinate): mixed
    {
        $cell = $sheet->getCell($coordinate);

        if ($cell->getDataType() === DataType::TYPE_FORMULA) {
            $rowNumber = Coordinate::coordinateFromString($coordinate)[1];

            throw ValidationException::withMessages([
                'file' => "Baris {$rowNumber} tidak boleh berisi formula Excel.",
            ]);
        }

        $value = $cell->getValue();

        if (is_numeric($value) && Date::isDateTime($cell)) {
            $value = Date::excelToDateTimeObject((float) $value)->format('Y-m-d');
        }

        if ($value === null) {
            return null;
        }

        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }

        if (is_string($value)) {
            $trimmed = trim($value);

            return $trimmed === '' ? null : $trimmed;
        }

        return $value;
    }

    private static function mergeHeader(Worksheet $sheet, string $range, string $value): void
    {
        $sheet->mergeCells($range);
        [$coordinate] = explode(':', $range);
        $sheet->setCellValue($coordinate, $value);
    }

    private static function scoreColumn(int $objectiveIndex): string
    {
        return Coordinate::stringFromColumnIndex(self::FIRST_OBJECTIVE_COLUMN + $objectiveIndex * 2);
    }

    private static function descriptionColumn(int $objectiveIndex): string
    {
        return Coordinate::stringFromColumnIndex(self::FIRST_OBJECTIVE_COLUMN + $objectiveIndex * 2 + 1);
    }

    /**
     * @return array<string, int>
     */
    private static function columns(int $objectiveCount): array
    {
        $noteColumn = self::FIRST_OBJECTIVE_COLUMN + $objectiveCount * 2;

        return [
            'objective_last' => $noteColumn - 1,
            'catatan_pkl' => $noteColumn,
            'tanggal_mulai' => $noteColumn + 1,
            'tanggal_selesai' => $noteColumn + 2,
            'tempat_pkl' => $noteColumn + 3,
            'nama_pembimbing' => $noteColumn + 4,
            'nama_instruktur' => $noteColumn + 5,
            'sakit' => $noteColumn + 6,
            'izin' => $noteColumn + 7,
            'tanpa_keterangan' => $noteColumn + 8,
            'catatan_wali_kelas' => $noteColumn + 9,
        ];
    }

    private static function setTextCell(Worksheet $sheet, string $coordinate, mixed $value): void
    {
        $sheet->setCellValueExplicit($coordinate, (string) ($value ?? ''), DataType::TYPE_STRING);
    }

    private static function dateValue(mixed $value): string
    {
        return $value instanceof \DateTimeInterface
            ? $value->format('Y-m-d')
            : (string) ($value ?? '');
    }
}
