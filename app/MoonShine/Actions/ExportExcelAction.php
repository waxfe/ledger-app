<?php

declare(strict_types=1);

namespace App\MoonShine\Actions;

use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use MoonShine\Support\Enums\ToastType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ExportExcelAction
{
    protected string $title = 'Экспорт в Excel';

    public function __invoke(Request $request): BinaryFileResponse|RedirectResponse
    {
        $query = Transaction::with('journalEntries.account');

        if ($request->has('filters')) {
            $filters = $request->input('filters', []);

            if (!empty($filters['date_from'])) {
                $query->whereDate('date', '>=', Carbon::parse($filters['date_from']));
            }

            if (!empty($filters['date_to'])) {
                $query->whereDate('date', '<=', Carbon::parse($filters['date_to']));
            }

            if (!empty($filters['account_id'])) {
                $query->whereHas('journalEntries', function ($q) use ($filters) {
                    $q->where('account_id', $filters['account_id']);
                });
            }
        } else {
            if ($request->has('date_from') && $request->input('date_from')) {
                $query->whereDate('date', '>=', Carbon::parse($request->input('date_from')));
            }

            if ($request->has('date_to') && $request->input('date_to')) {
                $query->whereDate('date', '<=', Carbon::parse($request->input('date_to')));
            }

            if ($request->has('account_id') && $request->input('account_id')) {
                $query->whereHas('journalEntries', function ($q) use ($request) {
                    $q->where('account_id', $request->input('account_id'));
                });
            }
        }

        $transactions = $query->get();

        if ($transactions->isEmpty()) {
            toast('Нет данных для экспорта', ToastType::ERROR);
            return back();
        }

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $headers = [
            'A1' => 'ID транзакции',
            'B1' => 'Дата',
            'C1' => 'Описание',
            'D1' => 'ID проводки',
            'E1' => 'Счёт (код)',
            'F1' => 'Счёт (название)',
            'G1' => 'Тип проводки',
            'H1' => 'Сумма',
            'I1' => 'Дата создания',
        ];

        foreach ($headers as $cell => $value) {
            $sheet->setCellValue($cell, $value);
            $sheet->getStyle($cell)->getFont()->setBold(true);
        }

        // Данные
        $row = 2;
        foreach ($transactions as $transaction) {
            foreach ($transaction->journalEntries as $entry) {
                $amount = is_numeric($entry->amount) ? (float) $entry->amount : 0;

                $sheet->setCellValue('A' . $row, $transaction->id);
                $sheet->setCellValue('B' . $row, $transaction->date->format('d.m.Y'));
                $sheet->setCellValue('C' . $row, $transaction->description ?? '');
                $sheet->setCellValue('D' . $row, $entry->id);
                $sheet->setCellValue('E' . $row, $entry->account?->code ?? '');
                $sheet->setCellValue('F' . $row, $entry->account?->name ?? '');
                $sheet->setCellValue('G' . $row, $entry->type === 'debit' ? 'Дебет' : 'Кредит');
                $sheet->setCellValue('H' . $row, $amount);
                $sheet->setCellValue('I' . $row, $transaction->created_at->format('d.m.Y H:i:s'));

                $row++;
            }
        }

        // Устанавливаем ширину колонок
        $sheet->getColumnDimension('A')->setWidth(15);
        $sheet->getColumnDimension('B')->setWidth(12);
        $sheet->getColumnDimension('C')->setWidth(30);
        $sheet->getColumnDimension('D')->setWidth(15);
        $sheet->getColumnDimension('E')->setWidth(15);
        $sheet->getColumnDimension('F')->setWidth(25);
        $sheet->getColumnDimension('G')->setWidth(15);
        $sheet->getColumnDimension('H')->setWidth(15);
        $sheet->getColumnDimension('I')->setWidth(20);

        // Выравнивание
        $sheet->getStyle('A2:I' . ($row - 1))->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle('H2:H' . ($row - 1))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle('B2:B' . ($row - 1))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // Формат сумм
        $sheet->getStyle('H2:H' . ($row - 1))->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED1);

        $fileName = 'Список транзакций' . now()->format('Y-m-d_His') . '.xlsx';
        $filePath = storage_path('app/exports/' . $fileName);

        if (!file_exists(storage_path('app/exports'))) {
            mkdir(storage_path('app/exports'), 0777, true);
        }

        $writer = new Xlsx($spreadsheet);
        $writer->save($filePath);

        return response()->download($filePath, $fileName)->deleteFileAfterSend(true);
    }
}