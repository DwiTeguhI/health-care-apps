<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Resume Medis Elektronik (EMR)</title>
    <style>
        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            font-size: 12px;
            color: #333333;
            line-height: 1.5;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #000000;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }
        .header h1 {
            margin: 0;
            font-size: 20px;
            text-transform: uppercase;
        }
        .header p {
            margin: 5px 0 0 0;
            font-size: 11px;
            color: #666666;
        }
        .title {
            text-align: center;
            font-size: 16px;
            font-weight: bold;
            text-transform: uppercase;
            margin-bottom: 20px;
        }
        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        .meta-table td {
            padding: 4px 8px;
            vertical-align: top;
        }
        .meta-label {
            font-weight: bold;
            width: 30%;
        }
        .vitals-box {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 12px;
            margin-bottom: 20px;
        }
        .vitals-title {
            font-size: 13px;
            font-weight: bold;
            margin-top: 0;
            margin-bottom: 8px;
            text-transform: uppercase;
            color: #1e3a8a;
        }
        .vitals-grid {
            width: 100%;
        }
        .vitals-grid td {
            width: 33.33%;
            text-align: center;
            padding: 4px;
        }
        .vitals-val {
            font-size: 16px;
            font-weight: bold;
            color: #1e293b;
        }
        .section-title {
            font-size: 13px;
            font-weight: bold;
            border-bottom: 1px solid #cbd5e1;
            padding-bottom: 4px;
            margin-top: 20px;
            margin-bottom: 8px;
            text-transform: uppercase;
            color: #1e3a8a;
        }
        .content-area {
            background-color: #ffffff;
            border: 1px solid #f1f5f9;
            padding: 8px 12px;
            border-radius: 4px;
            white-space: pre-line;
        }
        .footer {
            margin-top: 50px;
            width: 100%;
        }
        .footer td {
            width: 50%;
            text-align: center;
            vertical-align: top;
        }
        .signature-space {
            margin-top: 60px;
            font-weight: bold;
        }
    </style>
</head>
<body>

    @php
        $clinicSettings = getClinicSettings();
    @endphp
    <div class="header">
        <h1>{{ $clinicSettings->hero_title }}</h1>
        <p>{{ $clinicSettings->clinic_address }} | Telp: {{ $clinicSettings->contact_phone }} | Email: {{ $clinicSettings->contact_email }}</p>
    </div>

    <div class="title">Resume Rekam Medis Pasien (EMR)</div>

    <table class="meta-table">
        <tr>
            <td class="meta-label">Nama Pasien</td>
            <td>: {{ optional($record->patient)->full_name ?? '-' }}</td>
            <td class="meta-label">No. Rekam Medis</td>
            <td>: {{ optional($record->patient)->medical_number ?? '-' }}</td>
        </tr>
        <tr>
            <td class="meta-label">NIK Pasien</td>
            <td>: {{ optional($record->patient)->identity_number ?? '-' }}</td>
            <td class="meta-label">Tanggal Kunjungan</td>
            <td>: {{ $record->created_at ? \Carbon\Carbon::parse($record->created_at)->format('d-m-Y H:i') . ' WIB' : '-' }}</td>
        </tr>
        <tr>
            <td class="meta-label">Pemeriksa (Staf Medis)</td>
            <td>: {{ optional($record->employee)->full_name ?? '-' }}</td>
            <td class="meta-label">Layanan / Operasional</td>
            <td>: {{ optional(optional($record->appointment)->service)->name ?? '-' }} ({{ ucfirst(optional($record->appointment)->type ?? '-') }})</td>
        </tr>
    </table>

    <div class="vitals-box">
        <div class="vitals-title">Tanda-tanda Vital</div>
        <table class="vitals-grid">
            <tr>
                <td>
                    <div style="font-size: 10px; color: #64748b;">SUHU TUBUH</div>
                    <div class="vitals-val">{{ $record->temperature ?? '-' }} °C</div>
                </td>
                <td>
                    <div style="font-size: 10px; color: #64748b;">TEKANAN DARAH</div>
                    <div class="vitals-val">{{ $record->blood_pressure ?? '-' }} mmHg</div>
                </td>
                <td>
                    <div style="font-size: 10px; color: #64748b;">DETAK JANTUNG</div>
                    <div class="vitals-val">{{ $record->heart_rate ?? '-' }} bpm</div>
                </td>
            </tr>
        </table>
    </div>

    <div class="section-title">Keluhan Utama (Symptoms)</div>
    <div class="content-area">{{ $record->symptoms }}</div>

    <div class="section-title">Diagnosa Medis</div>
    <div class="content-area" style="font-weight: bold; color: #1e293b;">{{ $record->diagnoses }}</div>

    <div class="section-title">Catatan Klinis & Resep Obat</div>
    <div class="content-area">{{ $record->doctor_notes ?? 'Tidak ada catatan resep tambahan.' }}</div>

    <table class="footer">
        <tr>
            <td>
                <div>Pasien Penerima,</div>
                <div class="signature-space" style="margin-top: 50px;">({{ optional($record->patient)->full_name ?? '-' }})</div>
            </td>
            <td>
                <div>Jakarta, {{ date('d-m-Y') }}</div>
                <div>Pemeriksa Medis,</div>
                <div class="signature-space" style="margin-top: 50px;">({{ optional($record->employee)->full_name ?? '-' }})</div>
            </td>
        </tr>
    </table>

</body>
</html>
