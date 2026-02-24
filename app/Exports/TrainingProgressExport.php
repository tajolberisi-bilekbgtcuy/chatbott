<?php

namespace App\Exports;

use App\Models\TrainingProgress;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class TrainingProgressExport implements FromQuery, WithHeadings, WithMapping
{
    /**
     * Query data yang akan diexport
     */
    public function query(): Builder
    {
        return TrainingProgress::query()
            ->with(['employee', 'module']);
    }

    /**
     * Heading kolom Excel
     */
    public function headings(): array
    {
        return [
            'ID Karyawan',
            'Nama Karyawan',
            'Departemen',
            'Judul Modul',
            'Status',
            'Skor',
            'Tanggal Mulai',
            'Tanggal Selesai',
        ];
    }

    /**
     * Mapping setiap baris
     */
    public function map($progress): array
    {
        return [
            optional($progress->employee)->employee_id_number ?? 'N/A',
            optional($progress->employee)->name ?? 'N/A',
            optional($progress->employee)->department ?? 'N/A',
            optional($progress->module)->title ?? 'N/A',
            $progress->status ?? 'N/A',
            $progress->score ?? 0,
            optional($progress->started_at)?->format('Y-m-d H:i:s') ?? 'N/A',
            optional($progress->completed_at)?->format('Y-m-d H:i:s') ?? 'N/A',
        ];
    }
}