<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Jobs\ExportExcelJob;
use App\Jobs\ExportPdfJob;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

class ExportController extends Controller
{
    /**
     * Trigger PDF export job.
     */
    public function exportPdf(Request $request): JsonResponse
    {
        $request->validate([
            'date_from'  => 'required|date_format:Y-m-d',
            'date_to'    => 'required|date_format:Y-m-d|after_or_equal:date_from',
            'machine_id' => 'nullable|exists:machines,id',
        ]);

        $dateFrom = Carbon::parse($request->date_from);
        $dateTo = Carbon::parse($request->date_to);

        if ($dateFrom->diffInDays($dateTo) > 30) {
            return response()->json([
                'message' => 'The date range cannot exceed 31 days.',
                'errors' => [
                    'date_range' => ['The date range cannot exceed 31 days.']
                ]
            ], 422);
        }

        $timestamp = time();
        $filename = "export_pdf_{$timestamp}.pdf";
        $machineId = $request->filled('machine_id') ? $request->integer('machine_id') : null;

        // Dispatch job to queue
        ExportPdfJob::dispatch($machineId, $request->date_from, $request->date_to, $filename);

        return response()->json([
            'message' => 'Export job dispatched successfully.',
            'data'    => [
                'download_url' => url("/api/v1/logs/export/download/{$filename}"),
            ],
        ], 200);
    }

    /**
     * Trigger Excel export job.
     */
    public function exportExcel(Request $request): JsonResponse
    {
        $request->validate([
            'date_from'  => 'required|date_format:Y-m-d',
            'date_to'    => 'required|date_format:Y-m-d|after_or_equal:date_from',
            'machine_id' => 'nullable|exists:machines,id',
        ]);

        $dateFrom = Carbon::parse($request->date_from);
        $dateTo = Carbon::parse($request->date_to);

        if ($dateFrom->diffInDays($dateTo) > 30) {
            return response()->json([
                'message' => 'The date range cannot exceed 31 days.',
                'errors' => [
                    'date_range' => ['The date range cannot exceed 31 days.']
                ]
            ], 422);
        }

        $timestamp = time();
        $filename = "export_excel_{$timestamp}.xlsx";
        $machineId = $request->filled('machine_id') ? $request->integer('machine_id') : null;

        // Dispatch job to queue
        ExportExcelJob::dispatch($machineId, $request->date_from, $request->date_to, $filename);

        return response()->json([
            'message' => 'Export job dispatched successfully.',
            'data'    => [
                'download_url' => url("/api/v1/logs/export/download/{$filename}"),
            ],
        ], 200);
    }

    /**
     * Download the generated file.
     */
    public function download(string $filename)
    {
        $disk = Storage::disk('exports');

        if (!$disk->exists($filename)) {
            return response()->json([
                'message' => 'Export file not found or has expired.',
            ], 404);
        }

        return response()->download($disk->path($filename));
    }
}
