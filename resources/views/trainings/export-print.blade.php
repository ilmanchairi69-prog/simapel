<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Laporan Data Pelatihan - SIMAPEL</title>
    <link rel="stylesheet" href="{{ asset('css/simapel.css') }}">
    <script src="{{ asset('js/simapel.js') }}" defer></script>
    <style>
        .print-table th {
            background-color: #0070C0;
            color: #ffffff;
            text-align: center;
            font-weight: 700;
        }
        .month-row td {
            background-color: #00B0F0;
            color: #000000;
            font-weight: 700;
        }
        @media print {
            @page {
                size: A4 landscape;
                margin: 10mm;
            }
            .no-print {
                display: none !important;
            }
            body, .card, table, td {
                background: #ffffff !important;
                color: #000000 !important;
            }
            .print-table th {
                background-color: #0070C0 !important;
                color: #ffffff !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .month-row td {
                background-color: #00B0F0 !important;
                color: #000000 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .card {
                border: none !important;
                box-shadow: none !important;
                padding: 0 !important;
            }
            table {
                width: 100% !important;
                border-collapse: collapse !important;
                font-size: 10px !important;
            }
            th, td {
                border: 1px solid #333333 !important;
                padding: 4px 6px !important;
            }
        }
    </style>
</head>
<body class="content">
    <div class="page-head">
        <div>
            <h1>Laporan Data Pelatihan - SIMAPEL</h1>
            <p>BLSDM Komdigi Yogyakarta · Filter: {{ $filterSummary }} · Dicetak: {{ $printedAt }}</p>
        </div>
        <button type="button" class="btn no-print" data-print>Cetak / Simpan PDF</button>
    </div>

    <section class="card">
        @if ($rows === [])
            <div class="empty">Tidak ada data pelatihan untuk filter yang dipilih.</div>
        @else
            <div class="table-wrap">
                <table class="print-table">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Tanggal Periode</th>
                            <th>Lokasi (Online/Offline-Nama Kab/Kota/Prov)</th>
                            <th>Akademi</th>
                            <th>Target Peserta</th>
                            <th>Tanggal Pelaksanaan</th>
                            <th>Tema</th>
                            <th>Surat Permohonan Fasilitasi (SPF)</th>
                            <th>Pembuat SPF</th>
                            <th>Batch Akademi</th>
                            <th>Venue</th>
                            <th>Status &amp; Catatan Kendala</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php($currentMonth = null)
                        @foreach ($rows as $row)
                            @if ($row['month_label'] !== $currentMonth)
                                @php($currentMonth = $row['month_label'])
                                <tr class="month-row">
                                    <td colspan="12">{{ $currentMonth }}</td>
                                </tr>
                            @endif
                            <tr>
                                <td>{{ $row['no'] }}</td>
                                <td>{{ $row['period'] }}</td>
                                <td>{{ $row['location'] }}</td>
                                <td>{{ $row['academy'] }}</td>
                                <td>{{ $row['target_participants'] }}</td>
                                <td>{{ $row['execution'] }}</td>
                                <td>{{ $row['theme'] }}</td>
                                <td>{{ $row['spf'] }}</td>
                                <td>{{ $row['spf_creator'] }}</td>
                                <td>{{ $row['batch'] }}</td>
                                <td>{{ $row['venue'] }}</td>
                                <td>{{ $row['status_notes'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</body>
</html>
