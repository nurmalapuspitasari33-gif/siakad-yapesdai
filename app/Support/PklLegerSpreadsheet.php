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

    private const FIXED_OBJECTIVE_COUNT = 4;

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

        $lastColumnIndex = 21 + max(0, count($objectives) - self::FIXED_OBJECTIVE_COUNT) * 2;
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
        $sheet->getColumnDimension('L')->setWidth(30);
        $sheet->getColumnDimension('M')->setWidth(18);
        $sheet->getColumnDimension('N')->setWidth(18);
        $sheet->getColumnDimension('O')->setWidth(24);
        $sheet->getColumnDimension('P')->setWidth(26);
        $sheet->getColumnDimension('Q')->setWidth(24);
        $sheet->getColumnDimension('R')->setWidth(9);
        $sheet->getColumnDimension('S')->setWidth(9);
        $sheet->getColumnDimension('T')->setWidth(15);
        $sheet->getColumnDimension('U')->setWidth(30);

        for ($objectiveIndex = 0; $objectiveIndex < max(self::FIXED_OBJECTIVE_COUNT, count($objectives)); $objectiveIndex++) {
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
    public static function readRows(UploadedFile $file, int $objectiveCount): array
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

            self::validateHeaders($sheet);
            $rows = [];
            $lastRow = $sheet->getHighestDataRow();

            for ($rowNumber = 4; $rowNumber <= $lastRow; $rowNumber++) {
                $data = self::readStudentRow($sheet, $rowNumber, $objectiveCount);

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
        self::mergeHeader($sheet, 'A1:A3', 'NO');
        self::mergeHeader($sheet, 'B1:B3', 'NAMA SISWA');
        self::mergeHeader($sheet, 'C1:C3', 'NISN');
        self::mergeHeader($sheet, 'D1:K1', 'TUJUAN PEMBELAJARAN');
        self::mergeHeader($sheet, 'L1:L3', 'CATATAN');
        self::mergeHeader($sheet, 'M1:Q1', 'DATA PKL');
        self::mergeHeader($sheet, 'R1:T1', 'KETIDAKHADIRAN');
        self::mergeHeader($sheet, 'U1:U3', 'CATATAN WALI KELAS');
        self::mergeHeader($sheet, 'M2:N2', 'TANGGAL PKL');
        self::mergeHeader($sheet, 'O2:O3', 'TEMPAT PKL');
        self::mergeHeader($sheet, 'P2:P3', 'NAMA PEMBIMBING');
        self::mergeHeader($sheet, 'Q2:Q3', 'NAMA INSTRUKTUR');
        self::mergeHeader($sheet, 'R2:R3', 'SAKIT');
        self::mergeHeader($sheet, 'S2:S3', 'IZIN');
        self::mergeHeader($sheet, 'T2:T3', 'TANPA KETERANGAN');
        $sheet->setCellValue('M3', 'MULAI');
        $sheet->setCellValue('N3', 'SELESAI');

        foreach (range(0, self::FIXED_OBJECTIVE_COUNT - 1) as $objectiveIndex) {
            $scoreColumn = self::scoreColumn($objectiveIndex);
            $descriptionColumn = self::descriptionColumn($objectiveIndex);
            $headerColumn = Coordinate::stringFromColumnIndex(self::FIRST_OBJECTIVE_COLUMN + $objectiveIndex * 2);
            $nextColumn = Coordinate::stringFromColumnIndex(self::FIRST_OBJECTIVE_COLUMN + $objectiveIndex * 2 + 1);
            $sheet->mergeCells("{$headerColumn}2:{$nextColumn}2");
            $sheet->setCellValue(
                "{$headerColumn}2",
                ($objectiveIndex + 1).'. '.($objectives[$objectiveIndex]['tujuan'] ?? ''),
            );
            $sheet->setCellValue("{$scoreColumn}3", 'SKOR');
            $sheet->setCellValue("{$descriptionColumn}3", 'DESKRIPSI');
        }

        for ($objectiveIndex = self::FIXED_OBJECTIVE_COUNT; $objectiveIndex < count($objectives); $objectiveIndex++) {
            $scoreColumn = self::scoreColumn($objectiveIndex);
            $descriptionColumn = self::descriptionColumn($objectiveIndex);
            $sheet->mergeCells("{$scoreColumn}1:{$descriptionColumn}1");
            $sheet->setCellValue("{$scoreColumn}1", 'TUJUAN PEMBELAJARAN TAMBAHAN');
            $sheet->mergeCells("{$scoreColumn}2:{$descriptionColumn}2");
            $sheet->setCellValue(
                "{$scoreColumn}2",
                ($objectiveIndex + 1).'. '.$objectives[$objectiveIndex]['tujuan'],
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

            for ($objectiveIndex = 0; $objectiveIndex < max(self::FIXED_OBJECTIVE_COUNT, $objectiveCount); $objectiveIndex++) {
                $scoreColumn = self::scoreColumn($objectiveIndex);
                $descriptionColumn = self::descriptionColumn($objectiveIndex);
                $score = $student['scores'][$objectiveIndex] ?? null;
                $description = $student['descriptions'][$objectiveIndex] ?? '';
                $sheet->setCellValue("{$scoreColumn}{$row}", $score);
                self::setTextCell($sheet, "{$descriptionColumn}{$row}", $description);
            }

            self::setTextCell($sheet, "L{$row}", $student['catatan_pkl'] ?? '');
            self::setTextCell($sheet, "M{$row}", self::dateValue($student['tanggal_mulai'] ?? null));
            self::setTextCell($sheet, "N{$row}", self::dateValue($student['tanggal_selesai'] ?? null));
            self::setTextCell($sheet, "O{$row}", $student['tempat_pkl'] ?? '');
            self::setTextCell($sheet, "P{$row}", $student['nama_pembimbing'] ?? '');
            self::setTextCell($sheet, "Q{$row}", $student['nama_instruktur'] ?? '');
            $sheet->setCellValue("R{$row}", $student['sakit'] ?? null);
            $sheet->setCellValue("S{$row}", $student['izin'] ?? null);
            $sheet->setCellValue("T{$row}", $student['tanpa_keterangan'] ?? null);
            self::setTextCell($sheet, "U{$row}", $student['catatan_wali_kelas'] ?? '');
        }
    }

    private static function validateHeaders(Worksheet $sheet): void
    {
        $expected = [
            'A1' => 'NO',
            'B1' => 'NAMA SISWA',
            'C1' => 'NISN',
            'D1' => 'TUJUAN PEMBELAJARAN',
            'L1' => 'CATATAN',
            'M1' => 'DATA PKL',
            'R1' => 'KETIDAKHADIRAN',
            'U1' => 'CATATAN WALI KELAS',
            'M2' => 'TANGGAL PKL',
            'O2' => 'TEMPAT PKL',
            'P2' => 'NAMA PEMBIMBING',
            'Q2' => 'NAMA INSTRUKTUR',
            'R2' => 'SAKIT',
            'S2' => 'IZIN',
            'T2' => 'TANPA KETERANGAN',
            'M3' => 'MULAI',
            'N3' => 'SELESAI',
        ];

        foreach (range(0, self::FIXED_OBJECTIVE_COUNT - 1) as $objectiveIndex) {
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

        for ($objectiveIndex = 0; $objectiveIndex < max(self::FIXED_OBJECTIVE_COUNT, $objectiveCount); $objectiveIndex++) {
            $number = $objectiveIndex + 1;
            $data["tp{$number}_skor"] = self::readCell($sheet, self::scoreColumn($objectiveIndex).$rowNumber);
            $data["tp{$number}_deskripsi"] = self::readCell($sheet, self::descriptionColumn($objectiveIndex).$rowNumber);
        }

        return [
            ...$data,
            'catatan_pkl' => self::readCell($sheet, "L{$rowNumber}"),
            'tanggal_mulai' => self::readCell($sheet, "M{$rowNumber}"),
            'tanggal_selesai' => self::readCell($sheet, "N{$rowNumber}"),
            'tempat_pkl' => self::readCell($sheet, "O{$rowNumber}"),
            'nama_pembimbing' => self::readCell($sheet, "P{$rowNumber}"),
            'nama_instruktur' => self::readCell($sheet, "Q{$rowNumber}"),
            'sakit' => self::readCell($sheet, "R{$rowNumber}"),
            'izin' => self::readCell($sheet, "S{$rowNumber}"),
            'tanpa_keterangan' => self::readCell($sheet, "T{$rowNumber}"),
            'catatan_wali_kelas' => self::readCell($sheet, "U{$rowNumber}"),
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
        $columnIndex = $objectiveIndex < self::FIXED_OBJECTIVE_COUNT
            ? self::FIRST_OBJECTIVE_COLUMN + $objectiveIndex * 2
            : 22 + ($objectiveIndex - self::FIXED_OBJECTIVE_COUNT) * 2;

        return Coordinate::stringFromColumnIndex($columnIndex);
    }

    private static function descriptionColumn(int $objectiveIndex): string
    {
        $columnIndex = $objectiveIndex < self::FIXED_OBJECTIVE_COUNT
            ? self::FIRST_OBJECTIVE_COLUMN + $objectiveIndex * 2 + 1
            : 23 + ($objectiveIndex - self::FIXED_OBJECTIVE_COUNT) * 2;

        return Coordinate::stringFromColumnIndex($columnIndex);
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
