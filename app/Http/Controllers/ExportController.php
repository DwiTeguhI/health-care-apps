<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\MedicalRecord;
use App\Models\Transaction;
use App\Models\Patient;
use App\Models\Appointment;
use App\Models\ClinicInventory;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Barryvdh\DomPDF\Facade\Pdf;

class ExportController extends Controller
{
    public function exportEMR($recordId)
    {
        $user = Auth::user();

        $record = MedicalRecord::with(['patient', 'employee', 'appointment.service'])
            ->where('id', $recordId)
            ->orWhere('appointment_id', $recordId)
            ->first();

        if (!$record) {
            return redirect()->route('emr')->with('error', 'Data Rekam Medis (EMR) belum tersedia untuk kunjungan ini. Silakan lakukan pemeriksaan medis terlebih dahulu.');
        }

        // Authorization check
        if ($user->role === 'patient') {
            $patient = Patient::where('userid', $user->id)->first();
            if (!$patient || $record->patient_id !== $patient->id) {
                abort(403, 'Anda tidak memiliki akses ke rekam medis ini.');
            }
        }

        // Load PDF View
        $pdf = Pdf::loadView('exports.emr', compact('record'));
        
        $medicalNumber = optional($record->patient)->medical_number ?? $record->id;
        $filename = 'EMR-' . $medicalNumber . '-' . date('Ymd-His') . '.pdf';
        return $pdf->download($filename);
    }

    public function exportInvoice($transactionId)
    {
        $user = Auth::user();

        $transaction = Transaction::with(['appointment.patient', 'appointment.service', 'items'])
            ->where('id', $transactionId)
            ->orWhere('appointment_id', $transactionId)
            ->first();

        if (!$transaction) {
            return redirect()->route('appointments')->with('error', 'Data transaksi invoice tidak ditemukan.');
        }

        // Authorization check
        if ($user->role === 'patient') {
            $patient = Patient::where('userid', $user->id)->first();
            if (!$patient || optional($transaction->appointment)->patient_id !== $patient->id) {
                abort(403, 'Anda tidak memiliki akses ke invoice ini.');
            }
        }

        // Load PDF View
        $pdf = Pdf::loadView('exports.invoice', compact('transaction'));
        
        $filename = 'INV-' . $transaction->id . '-' . date('Ymd-His') . '.pdf';
        return $pdf->download($filename);
    }

    public function exportReport(Request $request, string $type)
    {
        Gate::authorize('view-reports');

        $validTypes = ['appointments', 'transactions', 'emr', 'medicines'];
        if (!in_array($type, $validTypes)) {
            abort(404, 'Jenis laporan tidak ditemukan.');
        }

        $format = strtolower((string) $request->query('format', 'pdf'));
        $dateFrom = $request->query('date_from');
        $dateTo = $request->query('date_to');
        $search = strtolower(trim((string) $request->query('search', '')));
        $status = $request->query('status');

        $data = collect();
        $reportTitle = '';
        $summary = [];

        if ($type === 'appointments') {
            $reportTitle = 'Laporan Kunjungan & Pendaftaran Pasien';
            $query = Appointment::with(['patient', 'employee', 'service', 'transaction']);

            if ($dateFrom) {
                $query->whereDate('appointment_date', '>=', $dateFrom);
            }
            if ($dateTo) {
                $query->whereDate('appointment_date', '<=', $dateTo);
            }
            if ($status) {
                $query->where('status', $status);
            }
            if ($search !== '') {
                $like = '%' . $search . '%';
                $query->where(function ($sub) use ($like) {
                    $sub->whereHas('patient', function ($q) use ($like) {
                        $q->whereRaw('LOWER(full_name) LIKE ?', [$like])
                          ->orWhereRaw('LOWER(medical_number) LIKE ?', [$like]);
                    })->orWhereHas('service', function ($q) use ($like) {
                        $q->whereRaw('LOWER(name) LIKE ?', [$like]);
                    })->orWhereHas('employee', function ($q) use ($like) {
                        $q->whereRaw('LOWER(full_name) LIKE ?', [$like]);
                    });
                });
            }

            $data = $query->orderBy('appointment_date', 'desc')->orderBy('appointment_time', 'desc')->get();
            $summary = [
                'total_count' => $data->count(),
                'in_clinic_count' => $data->where('type', 'in_clinic')->count(),
                'homecare_count' => $data->where('type', 'homecare')->count(),
                'completed_count' => $data->where('status', 'completed')->count(),
            ];
        } elseif ($type === 'transactions') {
            $reportTitle = 'Laporan Transaksi Keuangan Klinik';
            $query = Transaction::with(['appointment.patient', 'appointment.service', 'appointment.employee']);

            if ($dateFrom) {
                $query->whereDate('created_at', '>=', $dateFrom);
            }
            if ($dateTo) {
                $query->whereDate('created_at', '<=', $dateTo);
            }
            if ($status) {
                $query->where('payment_status', $status);
            }
            if ($search !== '') {
                $like = '%' . $search . '%';
                $query->whereHas('appointment.patient', function ($q) use ($like) {
                    $q->whereRaw('LOWER(full_name) LIKE ?', [$like])
                      ->orWhereRaw('LOWER(medical_number) LIKE ?', [$like]);
                });
            }

            $data = $query->orderBy('created_at', 'desc')->get();
            $summary = [
                'total_count' => $data->count(),
                'paid_amount' => $data->where('payment_status', 'paid')->sum('total_amount'),
                'unpaid_amount' => $data->where('payment_status', 'unpaid')->sum('total_amount'),
                'grand_total' => $data->sum('total_amount'),
            ];
        } elseif ($type === 'emr') {
            $reportTitle = 'Laporan Rekam Medis Elektronik (EMR)';
            $query = MedicalRecord::with(['patient', 'employee', 'appointment.service']);

            if ($dateFrom) {
                $query->whereDate('created_at', '>=', $dateFrom);
            }
            if ($dateTo) {
                $query->whereDate('created_at', '<=', $dateTo);
            }
            if ($search !== '') {
                $like = '%' . $search . '%';
                $query->where(function ($sub) use ($like) {
                    $sub->whereHas('patient', function ($q) use ($like) {
                        $q->whereRaw('LOWER(full_name) LIKE ?', [$like])
                          ->orWhereRaw('LOWER(medical_number) LIKE ?', [$like]);
                    })->orWhereHas('employee', function ($q) use ($like) {
                        $q->whereRaw('LOWER(full_name) LIKE ?', [$like]);
                    })->orWhereRaw('LOWER(COALESCE(diagnoses, \'\')) LIKE ?', [$like])
                      ->orWhereRaw('LOWER(COALESCE(symptoms, \'\')) LIKE ?', [$like]);
                });
            }

            $data = $query->orderBy('created_at', 'desc')->get();
            $summary = [
                'total_count' => $data->count(),
            ];
        } elseif ($type === 'medicines') {
            $reportTitle = 'Laporan Data Obat & Batch Stok Inventaris';
            $query = ClinicInventory::with('medicine');

            if ($dateFrom) {
                $query->whereDate('date_purchase', '>=', $dateFrom);
            }
            if ($dateTo) {
                $query->whereDate('date_purchase', '<=', $dateTo);
            }
            if ($search !== '') {
                $like = '%' . $search . '%';
                $query->where(function ($sub) use ($like) {
                    $sub->whereHas('medicine', function ($q) use ($like) {
                        $q->whereRaw('LOWER(name) LIKE ?', [$like])
                          ->orWhereRaw('LOWER(generic_name) LIKE ?', [$like])
                          ->orWhereRaw('LOWER(brand_name) LIKE ?', [$like]);
                    })->orWhereRaw('LOWER(batch_number) LIKE ?', [$like]);
                });
            }

            $data = $query->orderBy('expired', 'asc')->get();
            $summary = [
                'total_count' => $data->count(),
                'total_stock_units' => $data->sum('stock'),
                'low_stock_count' => $data->filter(fn($i) => $i->stock <= $i->min_stock)->count(),
                'total_inventory_value' => $data->sum(fn($i) => $i->stock * $i->price_sale),
            ];
        }

        $viewData = [
            'type' => $type,
            'reportTitle' => $reportTitle,
            'data' => $data,
            'summary' => $summary,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'printedBy' => Auth::user()->name,
            'printedAt' => now()->format('d-m-Y H:i') . ' WIB',
            'clinicSettings' => getClinicSettings(),
        ];

        $timestamp = date('Ymd-His');

        if ($format === 'excel') {
            $filename = 'Laporan-' . ucfirst($type) . '-' . $timestamp . '.xls';
            $content = view('exports.report-excel', $viewData)->render();

            return response($content, 200, [
                'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"',
                'Cache-Control' => 'max-age=0',
            ]);
        }

        $pdf = Pdf::loadView('exports.report-pdf', $viewData)->setPaper('a4', 'landscape');
        $filename = 'Laporan-' . ucfirst($type) . '-' . $timestamp . '.pdf';
        return $pdf->download($filename);
    }
}
