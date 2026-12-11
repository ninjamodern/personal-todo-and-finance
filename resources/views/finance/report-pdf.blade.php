<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $scopeTitle }}</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 10px;
            color: #1e293b;
            margin: 0;
            padding: 0;
        }
        .header {
            border-bottom: 2px solid #059669;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }
        .header h1 {
            margin: 0;
            font-size: 16px;
            color: #065f46;
        }
        .header .sub {
            margin-top: 3px;
            font-size: 10px;
            color: #64748b;
        }
        .summary-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 6px 0;
            margin: 0 -6px 14px -6px;
        }
        .summary-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 8px 10px;
            width: 25%;
        }
        .summary-box .label {
            font-size: 8.5px;
            color: #64748b;
            text-transform: uppercase;
        }
        .summary-box .val {
            font-size: 12px;
            font-weight: bold;
            margin-top: 3px;
        }
        .text-green { color: #059669; }
        .text-red { color: #dc2626; }
        .text-blue { color: #0284c7; }
        h2 {
            font-size: 11.5px;
            color: #0f172a;
            margin: 14px 0 6px 0;
            padding-bottom: 3px;
            border-bottom: 1px solid #e2e8f0;
        }
        table.data {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        table.data th {
            background: #ecfdf5;
            color: #065f46;
            text-align: left;
            padding: 5px 6px;
            border: 1px solid #d1fae5;
            font-size: 9px;
        }
        table.data td {
            padding: 5px 6px;
            border: 1px solid #e2e8f0;
            vertical-align: top;
        }
        .right { text-align: right; }
        .muted { color: #64748b; font-size: 8.5px; }
        .items-list {
            margin: 3px 0 0 0;
            padding-left: 12px;
            color: #475569;
            font-size: 8.5px;
        }
        .footer {
            margin-top: 18px;
            text-align: center;
            font-size: 8.5px;
            color: #94a3b8;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ $scopeTitle }}</h1>
        <div class="sub">
            Periode: {{ $periodStart->translatedFormat('F Y') }} ({{ $periodStart->format('d/m/Y') }} – {{ $periodEnd->format('d/m/Y') }})
            &nbsp;|&nbsp; Dicetak: {{ now()->translatedFormat('d M Y H:i') }} WIB
            &nbsp;|&nbsp; {{ config('app.name') }}
        </div>
    </div>

    <table class="summary-table">
        <tr>
            <td class="summary-box">
                <div class="label">Total Pengeluaran</div>
                <div class="val text-red">{{ \App\Support\Money::format($totalExpense) }}</div>
            </td>
            <td class="summary-box">
                <div class="label">Total Pemasukan</div>
                <div class="val text-green">{{ \App\Support\Money::format($totalIncome) }}</div>
            </td>
            <td class="summary-box">
                <div class="label">Selisih Periode</div>
                <div class="val {{ ($totalIncome - $totalExpense) >= 0 ? 'text-green' : 'text-red' }}">
                    {{ \App\Support\Money::format($totalIncome - $totalExpense) }}
                </div>
            </td>
            <td class="summary-box">
                <div class="label">Total Saldo Akhir</div>
                <div class="val text-blue">{{ \App\Support\Money::format($totalBalance) }}</div>
            </td>
        </tr>
    </table>

    @if ($scope === 'all' || $scope === 'wallet')
        <h2>Ringkasan Per Dompet / Rekening</h2>
        <table class="data">
            <thead>
                <tr>
                    <th>Dompet / Rekening</th>
                    <th>Jenis</th>
                    <th class="right">Saldo Awal</th>
                    <th class="right">Pemasukan</th>
                    <th class="right">Pengeluaran</th>
                    <th class="right">Saldo Saat Ini</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($walletSummaries as $ws)
                    <tr>
                        <td><strong>{{ $ws['name'] }}</strong></td>
                        <td>{{ $ws['type'] }}</td>
                        <td class="right">{{ \App\Support\Money::format($ws['initial_balance']) }}</td>
                        <td class="right text-green">{{ \App\Support\Money::format($ws['income'] + $ws['transfer_in']) }}</td>
                        <td class="right text-red">{{ \App\Support\Money::format($ws['expense'] + $ws['transfer_out']) }}</td>
                        <td class="right"><strong>{{ \App\Support\Money::format($ws['current_balance']) }}</strong></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if ($scope === 'all' || $scope === 'category')
        <h2>Ringkasan Per Kategori</h2>
        <table class="data">
            <thead>
                <tr>
                    <th>Kategori</th>
                    <th>Tipe</th>
                    <th class="right">Jumlah Transaksi</th>
                    <th class="right">Total Nominal</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($categorySummaries as $cs)
                    <tr>
                        <td><strong>{{ $cs['name'] }}</strong></td>
                        <td>{{ $cs['type'] }}</td>
                        <td class="right">{{ $cs['count'] }}</td>
                        <td class="right"><strong>Rp {{ number_format($cs['total'], 0, ',', '.') }}</strong></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="muted">Tidak ada transaksi pada periode ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    @endif

    <h2>Daftar Transaksi ({{ $transactions->count() }})</h2>
    <table class="data">
        <thead>
            <tr>
                <th style="width: 14%;">Tanggal</th>
                <th style="width: 34%;">Merchant / Keterangan &amp; Item</th>
                <th style="width: 16%;">Kategori</th>
                <th style="width: 16%;">Rekening</th>
                <th style="width: 20%;" class="right">Nominal</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($transactions as $trx)
                <tr>
                    <td>{{ $trx->transaction_date->format('d/m/Y H:i') }}</td>
                    <td>
                        <strong>{{ $trx->merchant }}</strong>
                        @if ($trx->notes)
                            <div class="muted">{{ $trx->notes }}</div>
                        @endif
                        @if ($trx->items->isNotEmpty())
                            <ul class="items-list">
                                @foreach ($trx->items as $item)
                                    <li>{{ $item->name }} ({{ rtrim(rtrim(number_format($item->qty, 2, ',', '.'), '0'), ',') }} × Rp {{ number_format($item->unit_price, 0, ',', '.') }} = Rp {{ number_format($item->subtotal, 0, ',', '.') }})</li>
                                @endforeach
                            </ul>
                        @endif
                    </td>
                    <td>{{ $trx->type === 'transfer' ? 'Transfer' : ($trx->category?->name ?? '-') }}</td>
                    <td>
                        {{ $trx->wallet?->name }}
                        @if ($trx->type === 'transfer' && $trx->destinationWallet)
                            → {{ $trx->destinationWallet->name }}
                        @endif
                    </td>
                    <td class="right {{ $trx->type === 'income' ? 'text-green' : ($trx->type === 'transfer' ? 'text-blue' : 'text-red') }}">
                        <strong>{{ $trx->type === 'income' ? '+' : ($trx->type === 'expense' ? '-' : '') }}Rp {{ number_format($trx->total_amount, 0, ',', '.') }}</strong>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="muted">Tidak ada transaksi pada periode ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        Dibuat otomatis oleh {{ config('app.name') }} — {{ config('app.url') }}
    </div>
</body>
</html>
