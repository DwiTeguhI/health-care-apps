<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <style>
        table {
            border-collapse: collapse;
            width: 100%;
            font-family: Arial, sans-serif;
            font-size: 11pt;
        }
        th {
            background-color: #1e3a8a;
            color: #ffffff;
            border: 1px solid #334155;
            padding: 8px;
            font-weight: bold;
            text-align: left;
        }
        td {
            border: 1px solid #cbd5e1;
            padding: 6px 8px;
            vertical-align: top;
        }
        .title {
            font-size: 14pt;
            font-weight: bold;
            color: #1e3a8a;
        }
        .subtitle {
            font-size: 10pt;
            color: #475569;
        }
    </style>
</head>
<body>
    <table>
        <tr>
            <td colspan="8" class="title">{{ $clinicSettings->hero_title }} - {{ $reportTitle }}</td>
        </tr>
        <tr>
            <td colspan="8" class="subtitle">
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
            </td>
        </tr>
        <tr><td colspan="8"></td></tr>
    </table>

    @if($type === 'appointments')
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Tanggal Kunjungan</th>
                    <th>Jam Sesi</th>
                    <th>No. Rekam Medis</th>
                    <th>Nama Pasien</th>
                    <th>Layanan Medis</th>
                    <th>Tipe Kunjungan</th>
                    <th>Staf Pemeriksa</th>
                    <th>Status Kunjungan</th>
                    <th>Total Tagihan (Rp)</th>
                </tr>
            </thead>
            <tbody>
                @foreach($data as $idx => $item)
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td>{{ \Carbon\Carbon::parse($item->appointment_date)->format('d-m-Y') }}</td>
                        <td>{{ \Carbon\Carbon::parse($item->appointment_time)->format('H:i') }} WIB</td>
                        <td>{{ optional($item->patient)->medical_number ?? '-' }}</td>
                        <td>{{ optional($item->patient)->full_name ?? '-' }}</td>
                        <td>{{ optional($item->service)->name ?? '-' }}</td>
                        <td>{{ getServiceTypeLabel($item->type) }}</td>
                        <td>{{ optional($item->employee)->full_name ?? '-' }}</td>
                        <td>{{ getAppointmentStatusLabel($item->status) }}</td>
                        <td>{{ optional($item->transaction)->total_amount ?? 0 }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

    @elseif($type === 'transactions')
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>No. Invoice</th>
                    <th>Tanggal Transaksi</th>
                    <th>No. Rekam Medis</th>
                    <th>Nama Pasien</th>
                    <th>Layanan Medis</th>
                    <th>Metode Pembayaran</th>
                    <th>Status Pembayaran</th>
                    <th>Subtotal Layanan (Rp)</th>
                    <th>Biaya Transportasi (Rp)</th>
                    <th>Total Tagihan (Rp)</th>
                </tr>
            </thead>
            <tbody>
                @foreach($data as $idx => $tx)
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td>INV-{{ $tx->id }}</td>
                        <td>{{ \Carbon\Carbon::parse($tx->created_at)->format('d-m-Y H:i') }}</td>
                        <td>{{ optional(optional($tx->appointment)->patient)->medical_number ?? '-' }}</td>
                        <td>{{ optional(optional($tx->appointment)->patient)->full_name ?? '-' }}</td>
                        <td>{{ optional(optional($tx->appointment)->service)->name ?? '-' }}</td>
                        <td>{{ $tx->payment_method === 'Cash' ? 'Tunai' : ($tx->payment_method ?? 'Tunai') }}</td>
                        <td>{{ getPaymentStatusLabel($tx->payment_status) }}</td>
                        <td>{{ $tx->subtotal_amount }}</td>
                        <td>{{ $tx->travel_fee_amount }}</td>
                        <td>{{ $tx->total_amount }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

    @elseif($type === 'emr')
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Tanggal Periksa</th>
                    <th>No. Rekam Medis</th>
                    <th>Nama Pasien</th>
                    <th>Staf Pemeriksa</th>
                    <th>Suhu Tubuh (°C)</th>
                    <th>Tekanan Darah (mmHg)</th>
                    <th>Detak Jantung (bpm)</th>
                    <th>Keluhan Utama</th>
                    <th>Diagnosa Medis</th>
                    <th>Catatan & Resep Obat</th>
                </tr>
            </thead>
            <tbody>
                @foreach($data as $idx => $rec)
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td>{{ \Carbon\Carbon::parse($rec->created_at)->format('d-m-Y H:i') }}</td>
                        <td>{{ optional($rec->patient)->medical_number ?? '-' }}</td>
                        <td>{{ optional($rec->patient)->full_name ?? '-' }}</td>
                        <td>{{ optional($rec->employee)->full_name ?? '-' }}</td>
                        <td>{{ $rec->temperature ?? '-' }}</td>
                        <td>{{ $rec->blood_pressure ?? '-' }}</td>
                        <td>{{ $rec->heart_rate ?? '-' }}</td>
                        <td>{{ $rec->symptoms }}</td>
                        <td>{{ $rec->diagnoses }}</td>
                        <td>{{ $rec->doctor_notes ?? '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

    @elseif($type === 'medicines')
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama Obat</th>
                    <th>Merk</th>
                    <th>Nama Generik</th>
                    <th>Jenis Sediaan</th>
                    <th>Kekuatan Dosis</th>
                    <th>Nomor Batch</th>
                    <th>Tanggal Pembelian</th>
                    <th>Tanggal Kadaluarsa</th>
                    <th>Harga Beli (Rp)</th>
                    <th>Harga Jual (Rp)</th>
                    <th>Stok Tersedia</th>
                    <th>Min. Stok</th>
                    <th>Satuan</th>
                </tr>
            </thead>
            <tbody>
                @foreach($data as $idx => $inv)
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td>{{ optional($inv->medicine)->name ?? '-' }}</td>
                        <td>{{ optional($inv->medicine)->brand_name ?? '-' }}</td>
                        <td>{{ optional($inv->medicine)->generic_name ?? '-' }}</td>
                        <td>{{ getDosageTypeLabel(optional($inv->medicine)->type_dosage) }}</td>
                        <td>{{ optional($inv->medicine)->strength_dosage ?? '-' }}</td>
                        <td>{{ $inv->batch_number }}</td>
                        <td>{{ $inv->date_purchase ? $inv->date_purchase->format('d-m-Y') : '-' }}</td>
                        <td>{{ $inv->expired ? $inv->expired->format('d-m-Y') : '-' }}</td>
                        <td>{{ $inv->price_purchase }}</td>
                        <td>{{ $inv->price_sale }}</td>
                        <td>{{ $inv->stock }}</td>
                        <td>{{ $inv->min_stock }}</td>
                        <td>{{ optional($inv->medicine)->unit ?? '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</body>
</html>

