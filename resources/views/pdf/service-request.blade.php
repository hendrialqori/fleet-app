{{-- Formulir pengajuan service kendaraan (dompdf: tata letak dengan tabel, tanpa flexbox). Data dari App\Support\ServiceRequestPdf --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Formulir Pengajuan Service {{ $number }}</title>
    <style>
        @page { margin: 48px 56px; }
        * { box-sizing: border-box; }
        body { font-family: Helvetica, Arial, sans-serif; font-size: 12px; color: #18181b; margin: 0; }
        table { border-collapse: collapse; width: 100%; }
        td { vertical-align: top; padding: 0; }
        .muted { color: #71717a; }
        .header td { vertical-align: middle; }
        .company { font-size: 19px; font-weight: bold; letter-spacing: 0.3px; }
        .doc-number { text-align: right; font-size: 11px; color: #71717a; }
        .rule { border-top: 2px solid #c8102e; margin: 14px 0 20px; }
        .title { text-align: center; font-size: 17px; font-weight: bold; letter-spacing: 0.4px; margin-bottom: 20px; }
        .box { border: 1px solid #e4e4e7; border-radius: 8px; padding: 12px 16px; }
        .info td { padding: 3px 0; font-size: 12.5px; }
        .info .label { color: #52525b; width: 100px; }
        .info .colon { width: 14px; color: #52525b; }
        .info .value { font-weight: bold; }
        .section-title { font-size: 11px; font-weight: bold; letter-spacing: 0.6px; margin: 18px 0 7px; }
        .complaint { min-height: 110px; font-size: 12.5px; line-height: 1.5; }
        .checkbox { width: 13px; height: 13px; vertical-align: middle; margin-right: 6px; }
        .service-types td { width: 33.33%; padding: 5px 8px 5px 0; font-size: 12.5px; vertical-align: middle; }
        /* Kedua kotak berisi dua baris setinggi ikon (34px) dengan padding sama, jadi tingginya sama */
        .sign-box { border-radius: 8px; padding: 20px 16px; }
        .sign-box td { vertical-align: middle; }
        .submitted { border: 1px dashed #a1a1aa; }
        .approved { border: 1px solid #15803d; background-color: #effbf3; }
        .approved-title { color: #166534; font-weight: bold; font-size: 13px; }
        .sign-text { font-size: 11.5px; line-height: 17px; }
        .signer { font-size: 13.5px; font-weight: bold; margin-top: 8px; }
        .footer { border-top: 1px solid #e4e4e7; margin-top: 18px; padding-top: 10px; text-align: right; font-size: 11px; color: #71717a; }
        /* Cap DISETUJUI di belakang isi */
        .stamp { position: fixed; top: 470px; left: 40px; width: 600px; text-align: center; transform: rotate(-30deg);
            border: 8px solid #dcefe3; border-radius: 28px; color: #dcefe3; font-size: 92px; font-weight: bold; letter-spacing: 4px; padding: 6px 0; z-index: -1; }
    </style>
</head>
<body>
    @php
        // Ikon sebagai SVG agar posisinya tepat (dompdf tidak memusatkan teks ✓ dengan line-height)
        $checkCircle = 'data:image/svg+xml;base64,'.base64_encode('<svg xmlns="http://www.w3.org/2000/svg" width="34" height="34" viewBox="0 0 34 34"><circle cx="17" cy="17" r="17" fill="#15803d"/><path d="M10.5 17.5l4.5 4.5 8.5-9" fill="none" stroke="#ffffff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/></svg>');
        $checkbox = 'data:image/svg+xml;base64,'.base64_encode('<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 14 14"><rect width="14" height="14" rx="3" fill="#18181b"/><path d="M3.5 7.2l2.3 2.3 4.7-4.9" fill="none" stroke="#ffffff" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>');
    @endphp
    <div class="stamp">DISETUJUI</div>

    <table class="header">
        <tr>
            <td style="width: 64px;"><img src="{{ $logo }}" alt="" style="width: 56px; height: 56px;"></td>
            <td class="company">CV. PUTRA BORNEO SATU</td>
            <td class="doc-number">No. {{ $number }}</td>
        </tr>
    </table>
    <div class="rule"></div>

    <div class="title">FORMULIR PENGAJUAN SERVICE KENDARAAN</div>

    <div class="box">
        <table class="info">
            <tr>
                <td class="label">Jenis unit / plat</td><td class="colon">:</td><td class="value">{{ $plateNumber }}</td>
                <td class="label" style="padding-left: 16px;">Tanggal</td><td class="colon">:</td><td class="value">{{ $serviceDate }}</td>
            </tr>
            <tr>
                <td class="label">Kendaraan</td><td class="colon">:</td><td class="value">{{ $vehicle }}</td>
                <td class="label" style="padding-left: 16px;">Jam pergi</td><td class="colon">:</td><td class="value">{{ $departedAt }}</td>
            </tr>
            <tr>
                <td class="label">Driver</td><td class="colon">:</td><td class="value">{{ $driverName }}</td>
                <td class="label" style="padding-left: 16px;">Jam pulang</td><td class="colon">:</td><td class="value">{{ $returnedAt }}</td>
            </tr>
            <tr>
                <td class="label">Tujuan bengkel</td><td class="colon">:</td><td class="value">{{ $workshop }}</td>
                <td class="label" style="padding-left: 16px;">Diajukan</td><td class="colon">:</td><td class="value">{{ $submittedAt }}</td>
            </tr>
        </table>
    </div>

    <div class="section-title">PENJELASAN KELUHAN ATAS KENDARAAN</div>
    <div class="box complaint">{!! nl2br(e($complaint)) !!}</div>

    <div class="section-title">JENIS SERVICE YANG DIAJUKAN</div>
    <div class="box">
        @if ($serviceTypes === [])
            <span class="muted">Tidak ada jenis service yang dipilih</span>
        @else
            {{-- Grid 3 kolom: rata kiri per kolom dan berjarak antarbaris, walau semua jenis dipilih --}}
            <table class="service-types">
                @foreach (array_chunk($serviceTypes, 3) as $row)
                    <tr>
                        @foreach ($row as $type)
                            <td><img src="{{ $checkbox }}" alt="" class="checkbox">{{ $type }}</td>
                        @endforeach
                        @for ($i = count($row); $i < 3; $i++)
                            <td></td>
                        @endfor
                    </tr>
                @endforeach
            </table>
        @endif
    </div>

    <table style="margin-top: 4px;">
        <tr>
            <td style="width: 50%; padding-right: 16px;">
                <div class="section-title">DIAJUKAN OLEH</div>
                <div class="sign-box submitted">
                    <div class="sign-text muted">Diajukan melalui aplikasi Fleet Driver<br>{{ $submittedAt }} WIB</div>
                </div>
                <div class="signer">{{ $driverName }}</div>
                <div class="muted">Driver</div>
            </td>
            <td style="width: 50%; padding-left: 16px;">
                <div class="section-title">DISETUJUI OLEH</div>
                <div class="sign-box approved">
                    <table>
                        <tr>
                            <td style="width: 46px;"><img src="{{ $checkCircle }}" alt="" style="width: 34px; height: 34px;"></td>
                            <td class="sign-text">
                                <span class="approved-title">Disetujui secara digital</span><br>
                                {{ $approvedAt }} WIB
                            </td>
                        </tr>
                    </table>
                </div>
                <div class="signer">{{ $approverName }}</div>
                <div class="muted">{{ $approverRole }}</div>
            </td>
        </tr>
    </table>

    <div class="footer">Dicetak {{ $printedAt }} WIB</div>
</body>
</html>
