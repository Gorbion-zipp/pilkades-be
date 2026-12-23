<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Berita Acara Hasil Pemilihan</title>
    <style>
        @page {
            size: A4;
            margin: 18mm 18mm 20mm 18mm;
        }
        body {
            font-family: DejaVu Sans, Arial, Helvetica, sans-serif;
            font-size: 10.5pt;
            color: #111827;
            line-height: 1.45;
            margin: 0;
            padding: 0;
        }
        .template-bg {
            position: fixed;
            top: -18mm;
            left: -18mm;
            width: 210mm;
            height: 297mm;
            z-index: -1000;
        }
        .kop-image-wrap {
            margin: 14px 0 16px 0;
            text-align: center;
        }
        .kop-image-wrap img {
            width: 100%;
            height: auto;
            display: block;
            margin: 0 auto;
        }
        .stamp-area {
            width: 220px;
            height: 92px;
            position: relative;
            margin: 8px auto 4px auto;
        }
        .stamp-img {
            position: absolute;
            left: 28px;
            top: 6px;
            width: 78px;
            height: 78px;
            opacity: 0.72;
            z-index: 1;
        }
        .signature-img {
            position: absolute;
            left: 72px;
            top: 18px;
            width: 120px;
            height: auto;
            z-index: 2;
        }
        .kop-surat {
            border-bottom: 3px double #111827;
            padding-bottom: 10px;
            margin-bottom: 18px;
            text-align: center;
        }
        .kop-table {
            width: 100%;
            border-collapse: collapse;
        }
        .kop-logo {
            width: 68px;
            text-align: center;
            vertical-align: middle;
        }
        .kop-emblem {
            width: 56px;
            height: 56px;
            border: 2px solid #1e3a8a;
            border-radius: 50%;
            line-height: 52px;
            text-align: center;
            font-weight: bold;
            font-size: 11pt;
            color: #1e3a8a;
            margin: 0 auto;
        }
        .kop-text {
            text-align: center;
            vertical-align: middle;
        }
        .kop-title {
            font-size: 13.5pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            margin: 0;
        }
        .kop-subtitle {
            font-size: 11pt;
            font-weight: bold;
            text-transform: uppercase;
            margin: 2px 0 0 0;
        }
        .kop-address {
            font-size: 8.5pt;
            color: #374151;
            margin: 4px 0 0 0;
        }
        .doc-heading {
            text-align: center;
            margin-bottom: 16px;
        }
        .doc-heading h2 {
            font-size: 12pt;
            text-transform: uppercase;
            text-decoration: underline;
            margin: 0 0 4px 0;
        }
        .doc-heading p {
            font-size: 9.5pt;
            color: #4b5563;
            margin: 0;
        }
        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
            font-size: 9.5pt;
        }
        .meta-table td {
            padding: 3px 4px;
            vertical-align: top;
        }
        .meta-label {
            width: 150px;
            font-weight: bold;
            color: #374151;
        }
        .section-title {
            font-size: 10.5pt;
            font-weight: bold;
            margin: 14px 0 6px 0;
            color: #111827;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
            font-size: 9.5pt;
        }
        .data-table th,
        .data-table td {
            border: 1px solid #9ca3af;
            padding: 6px 8px;
        }
        .data-table th {
            background-color: #f3f4f6;
            font-weight: bold;
            text-align: left;
        }
        .text-center {
            text-align: center;
        }
        .text-right {
            text-align: right;
        }
        .winner-box {
            border: 1px solid #059669;
            background-color: #ecfdf5;
            padding: 8px 12px;
            border-radius: 4px;
            font-size: 9.5pt;
            margin-bottom: 14px;
        }
        .runoff-box {
            border: 1px solid #d97706;
            background-color: #fffbeb;
            padding: 8px 12px;
            border-radius: 4px;
            font-size: 9.5pt;
            margin-bottom: 14px;
        }
        .footer-sign {
            width: 100%;
            margin-top: 26px;
            border-collapse: collapse;
            page-break-inside: avoid;
        }
        .footer-sign td {
            vertical-align: top;
        }
        .sign-box {
            width: 240px;
            text-align: center;
            position: relative;
        }
        .stamp-circle {
            position: absolute;
            left: 28px;
            top: 10px;
            width: 72px;
            height: 72px;
            border: 2.5px dashed #1d4ed8;
            border-radius: 50%;
            color: #1d4ed8;
            font-size: 7pt;
            font-weight: bold;
            line-height: 1.2;
            padding-top: 20px;
            box-sizing: border-box;
            opacity: 0.78;
            transform: rotate(-12deg);
            z-index: 1;
        }
        .ttd-line {
            position: absolute;
            left: 55px;
            right: 10px;
            top: 34px;
            font-family: DejaVu Serif, Georgia, serif;
            font-style: italic;
            font-size: 12.5pt;
            color: #111827;
            z-index: 2;
        }
        .signer-name {
            font-weight: bold;
            text-decoration: underline;
            margin-top: 4px;
        }
        .signer-role {
            font-size: 9pt;
            color: #374151;
        }
    </style>
</head>
<body>
    @if(!empty($kop['template_image']))
        <img src="{{ $kop['template_image'] }}" class="template-bg" alt="Template Surat" />
    @endif

    <!-- KOP SURAT -->
    @if(!empty($kop['kop_image']))
        <div class="kop-image-wrap">
            <img src="{{ $kop['kop_image'] }}" alt="Kop Surat" />
        </div>
    @else
        <div class="kop-surat">
            <table class="kop-table">
                <tr>
                    <td class="kop-logo">
                        <div class="kop-emblem">E-VOTE</div>
                    </td>
                    <td class="kop-text">
                        <p class="kop-title">{{ $kop['title'] }}</p>
                        <p class="kop-subtitle">{{ $kop['subtitle'] }}</p>
                        <p class="kop-address">{{ $kop['address'] }}</p>
                    </td>
                    <td class="kop-logo"></td>
                </tr>
            </table>
        </div>
    @endif

    <div class="doc-heading">
        <h2>Berita Acara Rekapitulasi Hasil Pemilihan</h2>
        <p>Nomor: {{ $docNumber }}</p>
    </div>

    <table class="meta-table">
        <tr>
            <td class="meta-label">Acara Pemilihan</td>
            <td>: {{ $election->name }}</td>
        </tr>
        <tr>
            <td class="meta-label">Jabatan</td>
            <td>: {{ $positionLabel }}</td>
        </tr>
        <tr>
            <td class="meta-label">Wilayah / Lokasi</td>
            <td>: {{ $regionLabel }}</td>
        </tr>
        <tr>
            <td class="meta-label">Putaran</td>
            <td>: Putaran {{ $round->round_number }} ({{ strtoupper($round->status) }})</td>
        </tr>
        <tr>
            <td class="meta-label">Total Suara Masuk</td>
            <td>: {{ number_format($evaluation['total_votes'] ?? 0, 0, ',', '.') }} suara</td>
        </tr>
    </table>

    @if(($evaluation['election_mode'] ?? '') === 'single_winner')
        @if(!empty($evaluation['winner']))
            <div class="winner-box">
                <strong>Keputusan:</strong> Paslon No. {{ $evaluation['winner']['candidate_number'] }}
                <strong>{{ $evaluation['winner']['name'] }}</strong> memenuhi ambang batas kemenangan
                ({{ $evaluation['threshold_percent'] }}%) dengan perolehan
                <strong>{{ $evaluation['winner']['votes'] }} suara ({{ $evaluation['winner']['percentage'] }}%)</strong>.
            </div>
        @elseif(!empty($evaluation['needs_runoff']))
            <div class="runoff-box">
                <strong>Keputusan:</strong> Belum ada paslon yang mencapai ambang batas kemenangan
                ({{ $evaluation['threshold_percent'] }}%). Pemilihan dilanjutkan ke putaran berikutnya.
            </div>
        @endif
    @endif

    <div class="section-title">A. Perolehan Suara Pasangan Calon / Caleg</div>
    <table class="data-table">
        <thead>
            <tr>
                <th class="text-center" style="width: 55px;">No. Urut</th>
                <th>Nama Paslon / Caleg</th>
                @if(($evaluation['election_mode'] ?? '') === 'multi_seat')
                    <th>Partai Pengusung</th>
                @else
                    <th>Wakil</th>
                @endif
                <th class="text-right" style="width: 90px;">Suara</th>
                <th class="text-right" style="width: 75px;">Persentase</th>
                <th class="text-center" style="width: 95px;">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse(($evaluation['candidates'] ?? []) as $c)
                <tr>
                    <td class="text-center"><strong>{{ $c['candidate_number'] }}</strong></td>
                    <td>{{ $c['name'] }}</td>
                    @if(($evaluation['election_mode'] ?? '') === 'multi_seat')
                        <td>{{ $c['party_name'] ?? 'Independen' }}</td>
                    @else
                        <td>{{ $c['vice_name'] ?? '-' }}</td>
                    @endif
                    <td class="text-right">{{ number_format($c['votes'] ?? 0, 0, ',', '.') }}</td>
                    <td class="text-right">{{ $c['percentage'] ?? 0 }}%</td>
                    <td class="text-center">
                        @if(($evaluation['election_mode'] ?? '') === 'multi_seat')
                            {{ !empty($c['is_elected']) ? 'Terpilih' : '-' }}
                        @else
                            {{ !empty($c['is_winner']) ? 'Unggul' : '-' }}
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center">Belum ada data pasangan calon.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    @if(($evaluation['election_mode'] ?? '') === 'multi_seat' && !empty($evaluation['party_results']))
        <div class="section-title">B. Alokasi Kursi Partai (Metode Sainte-Laguë — {{ $evaluation['seat_count'] ?? 0 }} Kursi)</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Partai Politik</th>
                    <th class="text-right" style="width: 100px;">Total Suara</th>
                    <th class="text-center" style="width: 90px;">Kursi</th>
                    <th>Caleg Terpilih</th>
                </tr>
            </thead>
            <tbody>
                @foreach($evaluation['party_results'] as $p)
                    <tr>
                        <td><strong>{{ $p['party_name'] }}</strong></td>
                        <td class="text-right">{{ number_format($p['total_votes'] ?? 0, 0, ',', '.') }}</td>
                        <td class="text-center">{{ $p['seats_won'] ?? 0 }}</td>
                        <td>
                            @if(!empty($p['elected_candidates']))
                                {{ collect($p['elected_candidates'])->map(fn($ec) => $ec['name'].' ('.$ec['votes'].')')->implode(', ') }}
                            @else
                                -
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if(!empty($voterRecords))
        <div class="section-title">
            {{ ($evaluation['election_mode'] ?? '') === 'multi_seat' && !empty($evaluation['party_results']) ? 'C' : 'B' }}.
            Daftar Pemilih &amp; Pilihan Suara
        </div>
        <table class="data-table" style="font-size: 8.5pt;">
            <thead>
                <tr>
                    <th class="text-center" style="width: 30px;">No</th>
                    <th style="width: 105px;">NIK</th>
                    <th>Nama Pemilih</th>
                    <th>Domisili</th>
                    <th class="text-center" style="width: 85px;">Waktu</th>
                    <th>Pilihan Paslon</th>
                </tr>
            </thead>
            <tbody>
                @foreach($voterRecords as $idx => $vr)
                    <tr>
                        <td class="text-center">{{ $idx + 1 }}</td>
                        <td>{{ $vr['nik'] }}</td>
                        <td><strong>{{ $vr['name'] }}</strong></td>
                        <td>{{ $vr['domisili'] }}</td>
                        <td class="text-center">{{ $vr['voted_at'] }}</td>
                        <td>{{ $vr['choice'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <!-- FOOTER LEGALITAS: CAP + TTD -->
    <table class="footer-sign">
        <tr>
            <td></td>
            <td class="sign-box">
                <div>{{ $kop['sign_location'] }}, {{ $printedAt }}</div>
                <div class="signer-role">{{ $kop['signer_role'] }}</div>
                <div class="stamp-area">
                    @if(!empty($kop['stamp_image']))
                        <img src="{{ $kop['stamp_image'] }}" class="stamp-img" alt="Cap Digital" />
                    @else
                        <div class="stamp-circle">
                            {{ $kop['stamp_text'] }}
                        </div>
                    @endif
                    @if(!empty($kop['signature_image']))
                        <img src="{{ $kop['signature_image'] }}" class="signature-img" alt="TTD Digital" />
                    @else
                        <div class="ttd-line">{{ $kop['signer_name'] }}</div>
                    @endif
                </div>
                <div class="signer-name">{{ $kop['signer_name'] }}</div>
            </td>
        </tr>
    </table>
</body>
</html>
