<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Payroll SPPG Curug Cukanggalih 2</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1e293b; }
        h1 { font-size: 15px; margin: 0 0 4px 0; }
        .sub { font-size: 10px; color: #475569; margin-bottom: 12px; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { border: 1px solid #cbd5e1; padding: 5px 6px; }
        th { background: #0f172a; color: #ffffff; text-align: left; font-size: 9px; }
        .right { text-align: right; }
        .center { text-align: center; }
        .total-row td { font-weight: bold; background: #f1f5f9; }
    </style>
</head>
<body>
    <h1>LAPORAN REKAP PAYROLL RELAWAN — SPPG CURUG CUKANGGALIH 2</h1>
    <div class="sub">
        Periode: {{ $startDate->format('d/m/Y') }} s/d {{ $endDate->format('d/m/Y') }} |
        Divisi: {{ $division ? $division->name : 'Semua Divisi' }} |
        Dicetak: {{ $printedAt }}
    </div>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Divisi</th>
                <th>NIK</th>
                <th>Nama Relawan</th>
                <th class="center">H</th>
                <th class="center">T</th>
                <th class="center">I</th>
                <th class="center">S</th>
                <th class="center">A</th>
                <th class="right">Tarif/Hari</th>
                <th class="right">Honor Kotor</th>
                <th class="right">Tunjangan</th>
                <th class="right">Potongan</th>
                <th class="right">Total Diterima</th>
            </tr>
        </thead>
        <tbody>
            @foreach($rows as $idx => $row)
                <tr>
                    <td class="center">{{ $idx + 1 }}</td>
                    <td>{{ $row['division_name'] }}</td>
                    <td>{{ $row['member_nik'] }}</td>
                    <td>{{ $row['member_name'] }}</td>
                    <td class="center">{{ $row['hadir_days'] }}</td>
                    <td class="center">{{ $row['terlambat_days'] }}</td>
                    <td class="center">{{ $row['izin_days'] }}</td>
                    <td class="center">{{ $row['sakit_days'] }}</td>
                    <td class="center">{{ $row['alpha_days'] }}</td>
                    <td class="right">Rp {{ number_format($row['base_rate_used'], 0, ',', '.') }}</td>
                    <td class="right">Rp {{ number_format($row['gross_pay'], 0, ',', '.') }}</td>
                    <td class="right">Rp {{ number_format($row['attendance_bonus'], 0, ',', '.') }}</td>
                    <td class="right">Rp {{ number_format($row['late_deduction'], 0, ',', '.') }}</td>
                    <td class="right">Rp {{ number_format($row['net_pay'], 0, ',', '.') }}</td>
                </tr>
            @endforeach
            <tr class="total-row">
                <td colspan="13" class="right">TOTAL KESELURUHAN</td>
                <td class="right">Rp {{ number_format($totalAmount, 0, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>
</body>
</html>
