<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Invoice {{ $order->code }}</title>
    @php
        $isPaid = ($order->payment_status ?? '') === 'Lunas';
        $isVerifying = ($order->payment_status ?? '') === 'Menunggu Verifikasi';
        $displayWebsite = preg_replace('#^https?://#', '', $websiteUrl ?? config('app.url', 'projekrisk.id'));
    @endphp
    <style>
        @page {
            size: 5in 7in;
            margin: 14px 18px;
        }

        body {
            font-family: 'Inter', DejaVu Sans, sans-serif;
            color: #111827;
            font-size: 10px;
            line-height: 1.38;
            margin: 0;
            padding: 0;
            background: #ffffff;
        }

        .watermark {
            position: fixed;
            top: 43%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-30deg);
            font-family: 'DM Serif Display', DejaVu Serif, serif;
            font-size: 56px;
            letter-spacing: 6px;
            color: #15803D;
            border: 4px solid #15803D;
            padding: 4px 20px;
            border-radius: 10px;
            opacity: 0.15;
            z-index: 100;
        }

        .content-wrap {
            position: relative;
            z-index: 1;
        }

        .card {
            border: 1px solid #E5E7EB;
            border-radius: 8px;
        }

        .header-band {
            background-color: #F5F5F4;
            border-bottom: 1px solid #E5E7EB;
            padding: 12px 15px;
        }

        .brand {
            font-family: 'DM Serif Display', DejaVu Serif, serif;
            font-weight: normal;
            font-size: 22px;
            color: #11211B;
            line-height: 1.1;
            margin: 0;
        }

        .dot {
            color: #D97706;
        }

        .muted {
            color: #525866;
            font-size: 9.5px;
        }

        .label-upper {
            font-size: 8.5px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.7px;
            color: #525866;
            margin-bottom: 3px;
        }

        .invoice-code {
            font-family: 'DM Serif Display', DejaVu Serif, serif;
            font-size: 16px;
            color: #111827;
            margin: 1px 0;
        }

        .badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 999px;
            font-size: 9px;
            font-weight: 600;
            background-color: #FEF3C7;
            color: #B45309;
        }

        .badge-verifying {
            background-color: #DBEAFE;
            color: #1D4ED8;
        }

        .badge-paid {
            background-color: #DCFCE7;
            color: #15803D;
        }

        .section {
            padding: 10px 15px;
        }

        .meta-table {
            width: 100%;
            border-collapse: collapse;
        }

        .meta-table td {
            vertical-align: top;
            padding: 0;
        }

        .info-value {
            font-size: 11.5px;
            font-weight: 600;
            color: #111827;
            margin-bottom: 1px;
        }

        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 4px;
        }

        .items-table thead {
            display: table-header-group;
        }

        .items-table th {
            background-color: #F5F5F4;
            color: #525866;
            font-size: 8.5px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 7px 10px;
            border-top: 1px solid #E5E7EB;
            border-bottom: 1px solid #E5E7EB;
            text-align: left;
        }

        .items-table td {
            padding: 8px 10px;
            border-bottom: 1px solid #E5E7EB;
            font-size: 10.5px;
            color: #111827;
        }

        .items-table th.right,
        .items-table td.right,
        .right {
            text-align: right;
        }

        .total-row td {
            background-color: #F5F5F4;
            border-bottom: none;
            padding: 10px;
        }

        .total-label {
            font-size: 11px;
            font-weight: 700;
            color: #11211B;
        }

        .total-amount {
            font-family: 'DM Serif Display', DejaVu Serif, serif;
            font-size: 16px;
            color: #11211B;
        }

        .payment-box {
            border: 1px solid #FDE68A;
            background-color: #FFFBEB;
            border-radius: 6px;
            padding: 9px 11px;
            page-break-inside: avoid;
        }

        .note-box {
            border: 1px solid #E5E7EB;
            background-color: #F5F5F4;
            border-radius: 6px;
            padding: 8px 11px;
            margin-top: 7px;
            page-break-inside: avoid;
        }

        .bank-number {
            font-size: 13px;
            font-weight: 700;
            color: #D97706;
            letter-spacing: 0.3px;
            margin: 2px 0;
        }

        .footer {
            margin-top: 8px;
            padding-top: 6px;
            border-top: 1px solid #E5E7EB;
            font-size: 8.5px;
            color: #525866;
        }
    </style>
</head>
<body>
    @if($isPaid)
        <div class="watermark">LUNAS</div>
    @endif

    <div class="content-wrap">
        <div class="card">
            <div class="header-band">
                <table class="meta-table">
                    <tr>
                        <td style="width: 55%;">
                            <div class="brand">{{ $brandName }}<span class="dot">.</span></div>
                            <div class="muted" style="margin-top: 3px; color: #111827; font-weight: 600;">{{ $displayWebsite }}</div>
                            <div class="muted">{{ $officialEmail ?? 'admin@projekrisk.id' }}</div>
                        </td>
                        <td style="width: 45%; text-align: right;">
                            <div class="label-upper">Invoice Pembelian</div>
                            <div class="invoice-code">{{ $order->code }}</div>
                            <div style="margin-top: 4px;">
                                <span class="badge {{ $isPaid ? 'badge-paid' : ($isVerifying ? 'badge-verifying' : '') }}">
                                    {{ $order->payment_status ?? 'Menunggu Pembayaran' }}
                                </span>
                            </div>
                        </td>
                    </tr>
                </table>
            </div>

            <div class="section" style="border-bottom: 1px solid #E5E7EB;">
                <table class="meta-table">
                    <tr>
                        <td style="width: 50%; padding-right: 10px;">
                            <div class="label-upper">Ditagihkan Kepada</div>
                            <div class="info-value">{{ $order->client }}</div>
                            <div class="muted">{{ $user->email }}</div>
                        </td>
                        <td style="width: 50%; text-align: right;">
                            <div class="label-upper">Informasi Transaksi</div>
                            <div style="font-size: 10px; color: #111827;">
                                Tanggal: <strong>{{ $order->formatted_date }}</strong>
                            </div>
                            <div style="font-size: 10px; color: #111827; margin-top: 2px;">
                                Metode: <strong>{{ $order->payment_account_bank ?: ($order->payment_method ?: 'Transfer Bank') }}</strong>
                            </div>
                            @if($order->formatted_active_until)
                        <div style="font-size: 9.5px; color: #15803D; font-weight: 600; margin-top: 2px;">
                            Aktif s/d {{ $order->formatted_active_until }}
                        </div>
                        @elseif($order->duration_label)
                        <div style="font-size: 9.5px; color: #525866; margin-top: 2px;">
                            Durasi: {{ $order->duration_label }}
                        </div>
                        @endif
                        @if($order->payment_reference)
                            <div style="font-size: 9px; color: #525866; margin-top: 2px;">
                                Ref: {{ $order->payment_reference }}
                            </div>
                            @endif
                        </td>
                    </tr>
                </table>
            </div>

            <div class="section" style="padding-bottom: 6px;">
                <div class="label-upper">Rincian Pembelian</div>
                <table class="items-table">
                    <thead>
                        <tr>
                            <th style="width: 65%;">Deskripsi Produk / Layanan</th>
                            <th class="right" style="width: 35%;">Nominal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>
                                <div style="font-weight: 600; color: #111827;">
                                {{ $order->product }}
                                @if($order->duration_label)
                                    <span style="font-weight: 400; color: #525866;">({{ $order->duration_label }})</span>
                                @endif
                            </div>
                            </td>
                            <td class="right" style="font-weight: 600; white-space: nowrap;">{{ $order->price }}</td>
                        </tr>
                        @if(($order->unique_code ?? 0) > 0)
                        <tr>
                            <td style="color: #525866;">Kode Unik Verifikasi (3 Digit)</td>
                            <td class="right" style="font-weight: 600; color: #D97706; white-space: nowrap;">+ Rp {{ $order->unique_code }}</td>
                        </tr>
                        @endif
                        <tr class="total-row">
                            <td class="total-label">Total Transfer</td>
                            <td class="right total-amount" style="white-space: nowrap;">{{ $order->total_amount_formatted }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="section">
                <div class="payment-box">
                    <div class="label-upper" style="color: #92400E;">Rekening Tujuan Pembayaran</div>
                    <div style="font-size: 11px; font-weight: 600; color: #111827;">
                        {{ $order->payment_account_bank ?: ($order->payment_method ?: 'Transfer Bank') }}
                    </div>
                    <div class="bank-number">{{ $order->payment_account_number ?: '-' }}</div>
                    @if($order->payment_account_holder)
                    <div class="muted" style="color: #525866;">Atas Nama: <strong>{{ $order->payment_account_holder }}</strong></div>
                    @endif
                </div>

                @if($order->notes)
                <div class="note-box">
                    <div class="label-upper">Catatan Pesanan</div>
                    <div style="font-size: 10px; color: #111827;">{{ $order->notes }}</div>
                </div>
                @endif

                <div class="note-box" style="background-color: #FFFFFF;">
                    @if($isPaid)
                        <div style="font-size: 10px; color: #15803D; font-weight: 600;">
                            Pembayaran Lunas &amp; Tervalidasi
                        </div>
                        <div class="muted" style="margin-top: 2px;">
                            @if($order->formatted_paid_at)
                                Divalidasi pada {{ $order->formatted_paid_at }} WIB.
                            @endif
                            File aplikasi dapat diunduh melalui halaman Invoice di <strong>{{ $displayWebsite }}</strong>.
                        </div>
                    @else
                        <div style="font-size: 10px; color: #111827; font-weight: 600;">
                            Petunjuk Pembayaran
                        </div>
                        <div class="muted" style="margin-top: 2px;">
                            Mohon transfer sesuai nominal <strong>Total Transfer</strong> hingga 3 digit terakhir, lalu unggah bukti transfer melalui <strong>{{ $displayWebsite }}</strong>.
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="footer">
            <table class="meta-table">
                <tr>
                    <td style="width: 62%;">
                        Invoice elektronik resmi dari <strong>{{ $brandName }}</strong>, sah tanpa tanda tangan basah.
                    </td>
                    <td style="width: 38%; text-align: right;">
                        <strong>{{ $displayWebsite }}</strong><br>
                        {{ $officialEmail ?? 'admin@projekrisk.id' }}
                    </td>
                </tr>
            </table>
        </div>
    </div>
</body>
</html>
