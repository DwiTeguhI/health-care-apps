<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $reportTitle }}</title>
    <style>
        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            font-size: 11px;
            color: #1e293b;
            line-height: 1.4;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #1e3a8a;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }
        .header h1 {
            margin: 0;
            font-size: 18px;
            text-transform: uppercase;
            color: #1e3a8a;
        }
        .header p {
            margin: 4px 0 0 0;
            font-size: 10px;
            color: #64748b;
        }
        .report-title {
            text-align: center;
            font-size: 14px;
            font-weight: bold;
            text-transform: uppercase;
            margin-bottom: 4px;
        }
        .report-period {
            text-align: center;
            font-size: 10px;
            color: #475569;
            margin-bottom: 14px;
        }
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
        }
        table.data-table th {
            background-color: #f1f5f9;
            border: 1px solid #cbd5e1;
            padding: 6px 8px;
            text-align: left;
            font-size: 10px;
            font-weight: bold;
            text-transform: uppercase;
            color: #334155;
        }
        table.data-table td {
            border: 1px solid #e2e8f0;
            padding: 6px 8px;
            vertical-align: top;
            font-size: 10px;
        }
        .text-right {
            text-align: right;
        }
        .text-center {
            text-align: center;
        }
        .font-bold {
            font-weight: bold;
        }
        .summary-box {
            margin-top: 10px;
            padding: 10px;
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 4px;
            font-size: 11px;
        }
        .footer-meta {
            margin-top: 20px;
            width: 100%;
            font-size: 10px;
            color: #64748b;
        }
    </style>
</head>
<body>

    <div class="header">
        <h1>{{ $clinicSettings->hero_title }}</h1>
        <p>{{ $clinicSettings->clinic_address }} | Telp: {{ $clinicSettings->contact_phone }} | Email: {{ $clinicSettings->contact_email }}</p>
    </div>

    <div class="report-title">{{ $reportTitle }}</div>
    <div class="report-period">
        Periode:
        @if($dateFrom && $dateTo)
            {{ \Carbon\Carbon::parse($dateFrom)->format('d-m-Y') }} s/d {{ \Carbon\Carbon::parse($dateTo)->format('d-m-Y') }}
        @elseif($dateFrom)
            Mulai {{ \Carbon\Carbon::parse($dateFrom)->format('d-m-Y') }}
        @elseif($dateTo)
            Sampai {{ \Carbon\Carbon::parse($dateTo)->format('d-m-Y') }}
        @else
            Semua Periode
        @endif
        | Dicetak pada: {{ $printedAt }} oleh {{ $printedBy }}
    </div>

    @if($type === 'appointments')
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 4%;">No</th>
                    <th style="width: 12%;">Tanggal & Jam</th>
                    <th style="width: 14%;">No. RM</th>
                    <th style="width: 18%;">Nama Pasien</th>
                    <th style="width: 20%;">Layanan Medis</th>
                    <th style="width: 10%;">Tipe</th>
                    <th style="width: 14%;">Pemeriksa (Staf)</th>
                    <th style="width: 8%;">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($data as $idx => $item)
                    <tr>
                        <td class="text-center">{{ $idx + 1 }}</td>
                        <td>{{ \Carbon\Carbon::parse($item->appointment_date)->format('d-m-Y') }} {{ \Carbon\Carbon::parse($item->appointment_time)->format('H:i') }}</td>
                        <td class="font-bold">{{ optional($item->patient)->medical_number ?? '-' }}</td>
                        <td>{{ optional($item->patient)->full_name ?? '-' }}</td>
                        <td>{{ optional($item->service)->name ?? '-' }}</td>
                        <td>{{ getServiceTypeLabel($item->type) }}</td>
                        <td>{{ optional($item->employee)->full_name ?? '-' }}</td>
                        <td class="font-bold">{{ getAppointmentStatusLabel($item->status) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center">Tidak ada data kunjungan pasien pada periode ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        <div class="summary-box">
            <strong>Ringkasan Kunjungan:</strong>
            Total Kunjungan: <strong>{{ $summary['total_count'] ?? 0 }}</strong> |
            Kunjungan Klinik: <strong>{{ $summary['in_clinic_count'] ?? 0 }}</strong> |
            Kunjungan Homecare: <strong>{{ $summary['homecare_count'] ?? 0 }}</strong> |
            Kunjungan Selesai: <strong>{{ $summary['completed_count'] ?? 0 }}</strong>
        </div>

    @elseif($type === 'transactions')
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 4%;">No</th>
                    <th style="width: 10%;">No. Invoice</th>
                    <th style="width: 12%;">Tanggal</th>
                    <th style="width: 18%;">Pasien (No. RM)</th>
                    <th style="width: 18%;">Layanan</th>
                    <th style="width: 8%;">Metode</th>
                    <th style="width: 8%;">Status</th>
                    <th class="text-right" style="width: 11%;">Biaya Jalan</th>
                    <th class="text-right" style="width: 11%;">Total Tagihan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($data as $idx => $tx)
                    <tr>
                        <td class="text-center">{{ $idx + 1 }}</td>
                        <td class="font-bold">INV-{{ $tx->id }}</td>
                        <td>{{ \Carbon\Carbon::parse($tx->created_at)->format('d-m-Y H:i') }}</td>
                        <td>
                            {{ optional(optional($tx->appointment)->patient)->full_name ?? '-' }}
                            <br><span style="color: #64748b; font-size: 9px;">{{ optional(optional($tx->appointment)->patient)->medical_number ?? '-' }}</span>
                        </td>
                        <td>{{ optional(optional($tx->appointment)->service)->name ?? '-' }}</td>
                        <td>{{ $tx->payment_method === 'Cash' ? 'Tunai' : ($tx->payment_method ?? 'Tunai') }}</td>
                        <td class="font-bold">{{ getPaymentStatusLabel($tx->payment_status) }}</td>
                        <td class="text-right">Rp {{ number_format($tx->travel_fee_amount, 0, ',', '.') }}</td>
                        <td class="text-right font-bold">Rp {{ number_format($tx->total_amount, 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="text-center">Tidak ada data transaksi pada periode ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        <div class="summary-box">
            <strong>Ringkasan Keuangan:</strong>
            Total Transaksi: <strong>{{ $summary['total_count'] ?? 0 }}</strong> |
            Pendapatan Lunas: <strong>Rp {{ number_format($summary['paid_amount'] ?? 0, 0, ',', '.') }}</strong> |
            Belum Dibayar: <strong>Rp {{ number_format($summary['unpaid_amount'] ?? 0, 0, ',', '.') }}</strong> |
            Total Keseluruhan: <strong>Rp {{ number_format($summary['grand_total'] ?? 0, 0, ',', '.') }}</strong>
        </div>

    @elseif($type === 'emr')
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 4%;">No</th>
                    <th style="width: 11%;">Tanggal Periksa</th>
                    <th style="width: 16%;">Pasien (No. RM)</th>
                    <th style="width: 14%;">Pemeriksa (Staf)</th>
                    <th style="width: 13%;">Tanda Vital</th>
                    <th style="width: 15%;">Keluhan Utama</th>
                    <th style="width: 13%;">Diagnosa</th>
                    <th style="width: 14%;">Catatan & Resep</th>
                </tr>
            </thead>
            <tbody>
                @forelse($data as $idx => $rec)
                    <tr>
                        <td class="text-center">{{ $idx + 1 }}</td>
                        <td>{{ \Carbon\Carbon::parse($rec->created_at)->format('d-m-Y H:i') }}</td>
                        <td>
                            <strong>{{ optional($rec->patient)->full_name ?? '-' }}</strong>
                            <br><span style="color: #64748b; font-size: 9px;">{{ optional($rec->patient)->medical_number ?? '-' }}</span>
                        </td>
                        <td>{{ optional($rec->employee)->full_name ?? '-' }}</td>
                        <td>
                            TD: {{ $rec->blood_pressure ?? '-' }} mmHg<br>
                            Nadi: {{ $rec->heart_rate ?? '-' }} bpm<br>
                            Suhu: {{ $rec->temperature ?? '-' }} °C
                        </td>
                        <td>{{ $rec->symptoms }}</td>
                        <td class="font-bold">{{ $rec->diagnoses }}</td>
                        <td>{{ $rec->doctor_notes ?? '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center">Tidak ada data rekam medis pada periode ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        <div class="summary-box">
            <strong>Total Rekam Medis (EMR):</strong> {{ $summary['total_count'] ?? 0 }} dokumen
        </div>

    @elseif($type === 'medicines')
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 4%;">No</th>
                    <th style="width: 20%;">Nama Obat & Merk</th>
                    <th style="width: 14%;">Nama Generik</th>
                    <th style="width: 12%;">Sediaan & Dosis</th>
                    <th style="width: 10%;">No. Batch</th>
                    <th style="width: 10%;">Tgl Beli</th>
                    <th style="width: 10%;">Kadaluarsa</th>
                    <th class="text-right" style="width: 10%;">Harga Jual</th>
                    <th class="text-center" style="width: 10%;">Stok</th>
                </tr>
            </thead>
            <tbody>
                @forelse($data as $idx => $inv)
                    <tr>
                        <td class="text-center">{{ $idx + 1 }}</td>
                        <td>
                            <strong>{{ optional($inv->medicine)->name ?? '-' }}</strong>
                            <br><span style="color: #64748b; font-size: 9px;">Merk: {{ optional($inv->medicine)->brand_name ?? '-' }}</span>
                        </td>
                        <td>{{ optional($inv->medicine)->generic_name ?? '-' }}</td>
                        <td>{{ getDosageTypeLabel(optional($inv->medicine)->type_dosage) }} ({{ optional($inv->medicine)->strength_dosage ?? '-' }})</td>
                        <td class="font-bold">{{ $inv->batch_number }}</td>
                        <td>{{ $inv->date_purchase ? $inv->date_purchase->format('d-m-Y') : '-' }}</td>
                        <td>{{ $inv->expired ? $inv->expired->format('d-m-Y') : '-' }}</td>
                        <td class="text-right">Rp {{ number_format($inv->price_sale, 0, ',', '.') }}</td>
                        <td class="text-center font-bold">{{ $inv->stock }} {{ optional($inv->medicine)->unit }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="text-center">Tidak ada data inventaris obat ditemukan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        <div class="summary-box">
            <strong>Ringkasan Inventaris Obat:</strong>
            Total Batch: <strong>{{ $summary['total_count'] ?? 0 }}</strong> |
            Total Unit Stok: <strong>{{ $summary['total_stock_units'] ?? 0 }}</strong> |
            Batch Stok Rendah: <strong>{{ $summary['low_stock_count'] ?? 0 }}</strong> |
            Estimasi Nilai Stok: <strong>Rp {{ number_format($summary['total_inventory_value'] ?? 0, 0, ',', '.') }}</strong>
        </div>
    @endif

</body>
</html>

