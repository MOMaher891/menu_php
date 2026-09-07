<?php

namespace App\Services;

use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportService
{
    /**
     * Export data to Excel (.xlsx) using Maatwebsite Excel.
     */
    public static function excel(iterable $data, array $headings, string $filename = 'export.xlsx', string $sheetTitle = 'Report')
    {
        $collection = collect($data);

        $exportObject = new class($collection, $headings) implements FromCollection, WithHeadings, ShouldAutoSize, WithStyles {
            protected $data;
            protected $headings;

            public function __construct($data, $headings)
            {
                $this->data = $data;
                $this->headings = $headings;
            }

            public function collection()
            {
                return $this->data;
            }

            public function headings(): array
            {
                return $this->headings;
            }

            public function styles(Worksheet $sheet)
            {
                // Style header row
                $sheet->getStyle('1:1')->getFont()->setBold(true);
                $sheet->getStyle('1:1')->getFill()
                    ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                    ->getStartColor()->setARGB('FFF59E0B'); // Amber header background

                return [];
            }
        };

        if (!str_ends_with($filename, '.xlsx')) {
            $filename .= '.xlsx';
        }

        return Excel::download($exportObject, $filename);
    }

    /**
     * Export data to UTF-8 CSV with BOM for Arabic Excel support.
     */
    public static function csv(iterable $data, array $headings, string $filename = 'export.csv'): StreamedResponse
    {
        if (!str_ends_with($filename, '.csv')) {
            $filename .= '.csv';
        }

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ];

        $callback = function () use ($data, $headings) {
            $file = fopen('php://output', 'w');
            
            // Write UTF-8 BOM for Microsoft Excel Arabic support
            fputs($file, "\xEF\xBB\xBF");

            // Write Headings
            fputcsv($file, $headings);

            // Write Rows
            foreach ($data as $row) {
                if (is_object($row)) {
                    $row = (array) $row;
                }
                fputcsv($file, $row);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Render PDF / Printable HTML view with RTL & styling.
     */
    public static function pdf(string $viewName, array $viewData, string $filename = 'document.pdf')
    {
        // Check if DomPDF is installed
        if (class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView($viewName, $viewData)->setPaper('a4', 'landscape');
            return $pdf->download($filename);
        }

        // Fallback: Render beautifully styled printable HTML view with auto-print script
        return response()->view($viewName, array_merge($viewData, [
            'isPdfView' => true,
            'autoPrint' => true
        ]));
    }
}
