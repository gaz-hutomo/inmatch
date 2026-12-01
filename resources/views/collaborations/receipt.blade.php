<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk Pembayaran · #TX-IM-{{ $endorsement->id }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 50%, #f093fb 100%);
            min-height: 100vh;
            padding: 1.5rem 1rem;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: flex-start;
        }

        /* ─── Toolbar (No Print) ─── */
        .toolbar {
            display: flex;
            gap: 0.6rem;
            margin-bottom: 1rem;
            width: 100%;
            max-width: 460px;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.45rem 1rem;
            border: none;
            border-radius: 8px;
            font-size: 0.8rem;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.2s;
        }
        .btn-print {
            background: white;
            color: #4f46e5;
            box-shadow: 0 2px 6px rgba(0,0,0,0.1);
        }
        .btn-print:hover { background: #f5f3ff; }
        .btn-back {
            background: rgba(255,255,255,0.2);
            color: white;
            backdrop-filter: blur(8px);
        }
        .btn-back:hover { background: rgba(255,255,255,0.3); }

        /* ─── Receipt Card (Compact) ─── */
        .receipt {
            background: white;
            width: 100%;
            max-width: 460px;
            border-radius: 18px;
            overflow: hidden;
            box-shadow: 0 15px 35px rgba(0,0,0,0.2), 0 5px 12px rgba(0,0,0,0.08);
        }

        /* ─── Header ─── */
        .receipt-header {
            background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 50%, #9333ea 100%);
            padding: 1.25rem 1.5rem 1rem;
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        .brand-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 0.75rem;
            position: relative;
            z-index: 1;
        }
        .brand-logo {
            display: flex;
            align-items: center;
            gap: 0.4rem;
            text-align: left;
        }
        .brand-icon {
            width: 30px; height: 30px;
            background: rgba(255,255,255,0.2);
            border-radius: 8px;
            display: flex; align-items: center; justify-content: center;
            font-size: 0.95rem;
        }
        .brand-name {
            font-size: 1.15rem;
            font-weight: 800;
            color: white;
            letter-spacing: 0.04em;
            line-height: 1.1;
        }
        .brand-tagline {
            font-size: 0.65rem;
            color: rgba(255,255,255,0.75);
        }
        .success-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            background: rgba(255,255,255,0.18);
            backdrop-filter: blur(6px);
            border: 1px solid rgba(255,255,255,0.3);
            color: white;
            padding: 0.25rem 0.65rem;
            border-radius: 999px;
            font-size: 0.7rem;
            font-weight: 700;
        }
        .success-dot {
            width: 6px; height: 6px;
            background: #4ade80;
            border-radius: 50%;
        }

        .amount-display {
            position: relative;
            z-index: 1;
            margin-top: 0.25rem;
        }
        .amount-label {
            font-size: 0.65rem;
            color: rgba(255,255,255,0.75);
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            margin-bottom: 0.15rem;
        }
        .amount-row {
            display: flex;
            align-items: baseline;
            justify-content: center;
            gap: 0.5rem;
        }
        .amount-value {
            font-size: 1.75rem;
            font-weight: 800;
            color: white;
            letter-spacing: -0.02em;
            line-height: 1;
        }
        .amount-status {
            background: #22c55e;
            color: white;
            font-size: 0.6rem;
            font-weight: 700;
            padding: 0.15rem 0.5rem;
            border-radius: 999px;
            letter-spacing: 0.05em;
        }

        /* ─── Perforation Line ─── */
        .perforation {
            display: flex;
            align-items: center;
            background: white;
            padding: 0 1rem;
            margin-top: -3px;
        }
        .hole {
            width: 18px; height: 18px;
            background: #f1f5f9;
            border-radius: 50%;
            border: 1px dashed #cbd5e1;
            flex-shrink: 0;
        }
        .hole-left { margin-left: -19px; }
        .hole-right { margin-right: -19px; }
        .dashed-line {
            flex: 1;
            border-top: 1.5px dashed #e2e8f0;
            margin: 0 4px;
        }

        /* ─── Body ─── */
        .receipt-body {
            padding: 1rem 1.25rem;
        }

        .section-label {
            font-size: 0.6rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: #94a3b8;
            margin-bottom: 0.45rem;
        }

        /* Info Grid */
        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0.45rem;
            margin-bottom: 0.75rem;
        }
        .info-item {
            background: #f8fafc;
            border: 1px solid #f1f5f9;
            border-radius: 8px;
            padding: 0.45rem 0.6rem;
        }
        .info-item.full { grid-column: 1 / -1; }
        .info-key {
            font-size: 0.6rem;
            color: #94a3b8;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }
        .info-val {
            font-size: 0.75rem;
            color: #1e293b;
            font-weight: 600;
            margin-top: 0.1rem;
        }
        .info-val.mono {
            font-family: monospace;
            font-size: 0.75rem;
            color: #4f46e5;
            font-weight: 700;
        }

        /* Parties */
        .parties-row {
            display: grid;
            grid-template-columns: 1fr auto 1fr;
            align-items: center;
            gap: 0.4rem;
            margin-bottom: 0.75rem;
        }
        .party-card {
            background: #f8fafc;
            border: 1px solid #f1f5f9;
            border-radius: 8px;
            padding: 0.45rem 0.5rem;
            text-align: center;
        }
        .party-avatar {
            width: 24px; height: 24px;
            border-radius: 6px;
            display: flex; align-items: center; justify-content: center;
            font-size: 0.75rem;
            font-weight: 700;
            color: white;
            margin: 0 auto 0.2rem;
        }
        .avatar-client { background: linear-gradient(135deg, #4f46e5, #7c3aed); }
        .avatar-creator { background: linear-gradient(135deg, #ec4899, #f43f5e); }
        .party-role {
            font-size: 0.55rem;
            color: #94a3b8;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            font-weight: 600;
        }
        .party-name {
            font-size: 0.72rem;
            color: #1e293b;
            font-weight: 700;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .arrow-icon {
            font-size: 0.9rem;
            color: #cbd5e1;
            font-weight: bold;
        }

        /* Payment Method Card */
        .method-card {
            display: flex;
            align-items: center;
            gap: 0.6rem;
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            border-radius: 10px;
            padding: 0.5rem 0.75rem;
            margin-bottom: 0.75rem;
        }
        .method-icon {
            width: 28px; height: 28px;
            background: #22c55e;
            border-radius: 8px;
            display: flex; align-items: center; justify-content: center;
            font-size: 0.9rem;
            flex-shrink: 0;
        }
        .method-label {
            font-size: 0.55rem;
            color: #16a34a;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }
        .method-name {
            font-size: 0.8rem;
            color: #14532d;
            font-weight: 700;
        }
        .method-status {
            margin-left: auto;
            width: 20px; height: 20px;
            background: #22c55e;
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            color: white;
            font-size: 0.65rem;
            font-weight: bold;
        }

        /* Total Row */
        .total-row {
            background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);
            border-radius: 10px;
            padding: 0.65rem 0.9rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .total-label {
            font-size: 0.65rem;
            color: rgba(255,255,255,0.8);
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }
        .total-amount {
            font-size: 1.15rem;
            font-weight: 800;
            color: white;
            letter-spacing: -0.01em;
        }

        /* Footer */
        .receipt-footer {
            background: #f8fafc;
            border-top: 1px solid #f1f5f9;
            padding: 0.75rem 1.25rem;
            text-align: center;
        }
        .footer-verified {
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
            color: #065f46;
            padding: 0.2rem 0.6rem;
            border-radius: 999px;
            font-size: 0.65rem;
            font-weight: 700;
            margin-bottom: 0.35rem;
        }
        .footer-text {
            font-size: 0.65rem;
            color: #94a3b8;
            line-height: 1.4;
        }
        .footer-brand {
            font-size: 0.6rem;
            color: #cbd5e1;
            font-weight: 600;
            margin-top: 0.3rem;
            letter-spacing: 0.04em;
        }

        /* ─── Print Constraints (STRICT SINGLE PAGE) ─── */
        @page {
            size: auto;
            margin: 8mm 10mm;
        }
        @media print {
            html, body {
                background: white !important;
                padding: 0 !important;
                margin: 0 !important;
                min-height: 0 !important;
                height: auto !important;
            }
            .no-print {
                display: none !important;
            }
            .receipt {
                box-shadow: none !important;
                border: 1px solid #e2e8f0 !important;
                border-radius: 14px !important;
                max-width: 440px !important;
                margin: 0 auto !important;
                page-break-inside: avoid !important;
                break-inside: avoid !important;
            }
            .receipt-header,
            .total-row,
            .party-avatar,
            .method-icon,
            .method-card,
            .amount-status,
            .success-badge {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
        }
    </style>
</head>
<body>

    @php
        // Parse payment method from chat message
        $receiptMsg = $endorsement->chats()->where('message', 'LIKE', 'RECEIPT|%')->first();
        $method = 'Transfer Bank / E-Wallet';
        $txDate = $endorsement->updated_at ?? now();
        if ($receiptMsg) {
            $parts = explode('|', $receiptMsg->message);
            if (isset($parts[4])) $method = $parts[4];
            $txDate = $receiptMsg->created_at ?? now();
        }

        // Determine method icon
        $methodIcons = [
            'BCA'       => '🏦',
            'Mandiri'   => '🏦',
            'BRI'       => '🏦',
            'BNI'       => '🏦',
            'QRIS'      => '📱',
            'GoPay'     => '💚',
            'OVO'       => '💜',
            'DANA'      => '💙',
            'ShopeePay' => '🧡',
            'LinkAja'   => '❤️',
        ];
        $methodIcon = '💳';
        foreach ($methodIcons as $key => $icon) {
            if (stripos($method, $key) !== false) {
                $methodIcon = $icon;
                break;
            }
        }

        $clientName  = $endorsement->client->name  ?? ($endorsement->vendor->name ?? 'Client');
        $creatorName = $endorsement->creator->name ?? ($endorsement->influencer->name ?? 'Creator');
    @endphp

    <!-- Toolbar -->
    <div class="toolbar no-print">
        <a href="{{ url()->previous() }}" class="btn btn-back">← Kembali</a>
        <button class="btn btn-print" onclick="window.print()">🖨️ Cetak / Simpan PDF</button>
    </div>

    <!-- Receipt Card -->
    <div class="receipt">

        <!-- Header -->
        <div class="receipt-header">
            <div class="brand-row">
                <div class="brand-logo">
                    <div class="brand-icon">✨</div>
                    <div>
                        <div class="brand-name">INMATCH</div>
                        <div class="brand-tagline">Platform Kolaborasi Digital</div>
                    </div>
                </div>
                <div class="success-badge">
                    <div class="success-dot"></div>
                    LUNAS
                </div>
            </div>

            <div class="amount-display">
                <div class="amount-label">Total Pembayaran</div>
                <div class="amount-row">
                    <div class="amount-value">Rp {{ number_format($endorsement->offered_price, 0, ',', '.') }}</div>
                    <span class="amount-status">✓ TERVERIFIKASI</span>
                </div>
            </div>
        </div>

        <!-- Perforation Holes & Dashed Line -->
        <div class="perforation">
            <div class="hole hole-left"></div>
            <div class="dashed-line"></div>
            <div class="hole hole-right"></div>
        </div>

        <!-- Body -->
        <div class="receipt-body">

            <!-- Transaction Info -->
            <div class="section-label">📋 Informasi Transaksi</div>
            <div class="info-grid">
                <div class="info-item">
                    <div class="info-key">No. Transaksi</div>
                    <div class="info-val mono">#TX-IM-{{ $endorsement->id }}</div>
                </div>
                <div class="info-item">
                    <div class="info-key">Tanggal & Waktu</div>
                    <div class="info-val">{{ \Carbon\Carbon::parse($txDate)->format('d M Y, H:i') }} WIB</div>
                </div>
                <div class="info-item full">
                    <div class="info-key">Deskripsi Project</div>
                    <div class="info-val" style="font-weight:500; color:#475569;">{{ $endorsement->description }}</div>
                </div>
            </div>

            <!-- Parties -->
            <div class="section-label">👥 Pihak Bertransaksi</div>
            <div class="parties-row">
                <div class="party-card">
                    <div class="party-avatar avatar-client">{{ strtoupper(substr($clientName, 0, 1)) }}</div>
                    <div class="party-role">Client</div>
                    <div class="party-name">{{ $clientName }}</div>
                </div>
                <div class="arrow-icon">→</div>
                <div class="party-card">
                    <div class="party-avatar avatar-creator">{{ strtoupper(substr($creatorName, 0, 1)) }}</div>
                    <div class="party-role">Creator</div>
                    <div class="party-name">{{ $creatorName }}</div>
                </div>
            </div>

            <!-- Payment Method -->
            <div class="section-label">💳 Metode Pembayaran</div>
            <div class="method-card">
                <div class="method-icon">{{ $methodIcon }}</div>
                <div>
                    <div class="method-label">Dibayar Melalui</div>
                    <div class="method-name">{{ $method }}</div>
                </div>
                <div class="method-status">✓</div>
            </div>

            <!-- Total Row -->
            <div class="total-row">
                <div class="total-label">Total Dibayarkan</div>
                <div class="total-amount">Rp {{ number_format($endorsement->offered_price, 0, ',', '.') }}</div>
            </div>

        </div>

        <!-- Footer -->
        <div class="receipt-footer">
            <div class="footer-verified">
                🛡️ Transaksi Sah & Terverifikasi
            </div>
            <div class="footer-text">
                Struk ini merupakan bukti pembayaran resmi dari platform InMatch.
            </div>
            <div class="footer-brand">© {{ date('Y') }} INMATCH · inmatch.id</div>
        </div>

    </div>

</body>
</html>
