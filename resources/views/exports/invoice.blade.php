<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kwitansi Pembayaran / Invoice</title>
    <style>
        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            font-size: 12px;
            color: #333333;
            line-height: 1.5;
        }
        .header {
            width: 100%;
            border-bottom: 2px solid #e2e8f0;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }
        .clinic-info {
            float: left;
            width: 50%;
        }
        .clinic-info h1 {
            margin: 0;
            font-size: 20px;
            color: #1e3a8a;
        }
        .clinic-info p {
            margin: 4px 0 0 0;
            font-size: 11px;
            color: #64748b;
        }
        .invoice-info {
            float: right;
            width: 50%;
            text-align: right;
        }
        .invoice-info h2 {
            margin: 0;
            font-size: 18px;
            color: #1e293b;
        }
        .invoice-info p {
            margin: 4px 0 0 0;
            font-size: 11px;
            color: #64748b;
        }
        .clearfix {
            clear: both;
        }
        .billing-block {
            margin-bottom: 30px;
        }
        .billing-to {
            float: left;
            width: 50%;
        }
        .billing-to h4 {
            margin: 0 0 6px 0;
            text-transform: uppercase;
            color: #64748b;
            font-size: 10px;
            tracking-wider: 1px;
        }
        .billing-to p {
            margin: 2px 0;
            font-size: 12px;
        }
        .payment-status-block {
            float: right;
            width: 40%;
            text-align: right;
        }
        .status-badge {
            display: inline-block;
            background-color: #d1fae5;
            color: #065f46;
            border: 1px solid #a7f3d0;
            border-radius: 4px;
            padding: 6px 12px;
            font-weight: bold;
            font-size: 12px;
            text-transform: uppercase;
        }
        .item-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
            margin-bottom: 30px;
        }
        .item-table th {
            background-color: #f8fafc;
            border-bottom: 2px solid #e2e8f0;
            padding: 8px 10px;
            text-align: left;
            font-weight: bold;
            color: #475569;
            font-size: 11px;
            text-transform: uppercase;
        }
        .item-table td {
            border-bottom: 1px solid #f1f5f9;
            padding: 10px;
        }
        .text-right {
            text-align: right;
        }
        .totals-table {
            float: right;
            width: 40%;
            margin-top: 10px;
        }
        .totals-table td {
            padding: 4px 8px;
        }
        .totals-label {
            font-weight: bold;
            color: #475569;
        }
        .grand-total {
            font-size: 16px;
            font-weight: bold;
            color: #1e3a8a;
            border-top: 2px solid #e2e8f0;
            padding-top: 8px;
        }
        .stamp-area {
            margin-top: 80px;
            text-align: right;
            padding-right: 20px;
        }
        .stamp {
            display: inline-block;
            border: 3px double #059669;
            color: #059669;
            font-size: 18px;
            font-weight: bold;
            padding: 8px 18px;
            transform: rotate(-10deg);
            border-radius: 6px;
            text-transform: uppercase;
        }
    </style>
</head>
<body>

    @php
        $clinicSettings = getClinicSettings();
    @endphp
    <div class="header">
        <div class="clinic-info">
            <h1>{{ $clinicSettings->hero_title }}</h1>
            <p>{{ $clinicSettings->clinic_address }} | Telp: {{ $clinicSettings->contact_phone }}</p>
        </div>
        <div class="invoice-info">
            <h2>INVOICE TAGIHAN</h2>
            <p>No. Invoice: INV-{{ $transaction->id }}</p>
            <p>Tanggal Transaksi: {{ \Carbon\Carbon::parse($transaction->created_at)->format('d-m-Y H:i') }} WIB</p>
        </div>
        <div class="clearfix"></div>
    </div>

    <div class="billing-block">
        <div class="billing-to">
            <h4>Ditagihkan Kepada:</h4>
            <p style="font-weight: bold; font-size: 13px;">{{ optional(optional($transaction->appointment)->patient)->full_name ?? '-' }}</p>
            <p>No. Rekam Medis: {{ optional(optional($transaction->appointment)->patient)->medical_number ?? '-' }}</p>
            <p>Telepon: {{ optional(optional($transaction->appointment)->patient)->phone_number ?? '-' }}</p>
        </div>
        <div class="payment-status-block">
            <div class="status-badge">Lunas / Paid</div>
            <p style="margin-top: 8px; font-size: 11px; color: #64748b;">
                Metode: <span style="font-weight: bold; color: #333;">{{ strtoupper($transaction->payment_method ?? 'CASH') }}</span><br>
                Waktu: <span style="font-weight: bold; color: #333;">{{ $transaction->paid_at ? \Carbon\Carbon::parse($transaction->paid_at)->format('d-m-Y H:i') . ' WIB' : '-' }}</span>
            </p>
        </div>
        <div class="clearfix"></div>
    </div>

    <table class="item-table">
        <thead>
            <tr>
                <th>Deskripsi Layanan / Item</th>
                <th class="text-right" style="width: 30%;">Total Harga</th>
            </tr>
        </thead>
        <tbody>
            @foreach($transaction->items as $item)
                <tr>
                    <td>
                        <span style="font-weight: bold; color: #1e293b;">{{ $item->item_name }}</span>
                        @if($item->item_name === 'Biaya Transportasi Homecare')
                            <span style="display: block; font-size: 10px; color: #64748b;">Layanan Kunjungan Rumah</span>
                        @else
                            <span style="display: block; font-size: 10px; color: #64748b;">Pemeriksaan Medis ({{ ucfirst($transaction->appointment->type) }})</span>
                        @endif
                    </td>
                    <td class="text-right" style="font-weight: bold;">
                        Rp {{ number_format($item->subtotal, 0, ',', '.') }}
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="clearfix">
        <div class="totals-table">
            <table style="width: 100%; border-collapse: collapse;">
                <tr>
                    <td class="totals-label">Subtotal</td>
                    <td class="text-right">Rp {{ number_format($transaction->subtotal_amount, 0, ',', '.') }}</td>
                </tr>
                @if($transaction->travel_fee_amount > 0)
                    <tr>
                        <td class="totals-label">Biaya Transport</td>
                        <td class="text-right">Rp {{ number_format($transaction->travel_fee_amount, 0, ',', '.') }}</td>
                    </tr>
                @endif
                <tr>
                    <td class="totals-label grand-total">Total Bayar</td>
                    <td class="text-right grand-total">Rp {{ number_format($transaction->total_amount, 0, ',', '.') }}</td>
                </tr>
            </table>
        </div>
    </div>

    <div class="stamp-area">
        <div class="stamp">Lunas</div>
    </div>

</body>
</html>
