@php
    $m        = $mesyuarat;
    $p        = $pusingan;
    $surau    = $m->sesi->surau;
    $label    = \App\Models\SurauAgmPengesahan::ITEM_LABEL;
    $isSemula = $p->pusingan > 1;

    $isBawa = $m->isBawaKeHadapan();
    $tajukHeader = $isBawa
        ? ($isSemula ? 'Rekod AJK Sedia Ada Dihantar Semula' : 'Rekod AJK Sedia Ada Menunggu Pengesahan')
        : ($isSemula ? 'Keputusan AGM Dihantar Semula' : 'Keputusan AGM Menunggu Pengesahan');

    $subHeader = $isSemula
        ? 'Tindakan Semakan Pembetulan oleh Pentadbir JAWI'
        : 'Menunggu Semakan & Pengesahan Pentadbir JAWI';
@endphp
<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $tajukHeader }}</title>
</head>
<body style="margin:0; padding:0; background-color:#f0f7fc; font-family:'Segoe UI', Arial, sans-serif; line-height:1.6; color:#334155;">
    <table width="100%" cellpadding="0" cellspacing="0" style="background-color:#f0f7fc; padding:30px 10px;">
        <tr>
            <td align="center">
                <table width="100%" style="max-width:650px; background-color:#ffffff; border-radius:12px; overflow:hidden; border:1px solid #dbeafe; text-align:left; box-shadow:0 4px 16px rgba(30,64,175,0.06);">
                    <!-- HEADER -->
                    <tr>
                        <td style="background: linear-gradient(135deg, #1e3a8a 0%, #0369a1 100%); padding:28px 30px; text-align:center; color:#ffffff;">
                            <div style="font-size:11px; font-weight:700; letter-spacing:1.5px; text-transform:uppercase; color:#bfdbfe; margin-bottom:6px;">SISTEM PENGURUSAN SURAU JUMAAT DAN SURAU KOMUNITI JAWI PUTRAJAYA</div>
                            <h2 style="margin:0; font-size:22px; font-weight:bold; color:#ffffff;">{{ $tajukHeader }}</h2>
                            <div style="font-size:13px; margin-top:4px; color:#e0f2fe;">{{ $subHeader }}</div>
                        </td>
                    </tr>

                    <!-- CONTENT -->
                    <tr>
                        <td style="padding:30px;">
                            <p style="margin-top:0;">Assalamu'alaikum WBT dan Salam Sejahtera,</p>
                            <p>Tuan/Puan <strong>Pentadbir JAWI</strong>,</p>
                            
                            @if($isBawa)
                                <p>Dimaklumkan bahawa pihak <strong>{{ $surau->nama_surau }}</strong> (Surau Sedia Ada) telah {{ $isSemula ? 'membuat pembetulan dan MENGHANTAR SEMULA' : 'MENGHANTAR' }} pendaftaran <strong>AJK Penggal Semasa (Sesi {{ $m->sesi->label }})</strong> beserta Salinan Surat Pentauliahan AJK sedia ada untuk semakan dan pengesahan pihak JAWI:</p>
                            @elseif($isSemula)
                                <p>Dimaklumkan bahawa pihak <strong>{{ $surau->nama_surau }}</strong> telah membuat pembetulan dan <strong>MENGHANTAR SEMULA</strong> keputusan Mesyuarat Agung Tahunan (Pusingan {{ $p->pusingan }}) untuk semakan serta pengesahan pihak JAWI:</p>
                            @else
                                <p>Dimaklumkan bahawa pihak <strong>{{ $surau->nama_surau }}</strong> telah selesai melengkapkan dan <strong>MENGHANTAR</strong> keputusan Mesyuarat Agung Tahunan untuk semakan serta pengesahan pihak JAWI:</p>
                            @endif

                            <!-- SUMMARY TABLE -->
                            <table width="100%" cellpadding="10" cellspacing="0" style="border-collapse:collapse; margin:20px 0; font-size:14px; border:1px solid #e2e8f0; border-radius:8px; overflow:hidden;">
                                <tr style="border-bottom:1px solid #e2e8f0;">
                                    <td width="38%" style="background-color:#f0f7fc; color:#1e3a8a; font-weight:600;">Nama Surau</td>
                                    <td><strong>{{ $surau->nama_surau }}</strong></td>
                                </tr>
                                <tr style="border-bottom:1px solid #e2e8f0;">
                                    <td style="background-color:#f0f7fc; color:#1e3a8a; font-weight:600;">Kariah Masjid</td>
                                    <td>{{ $surau->masjid?->nama_masjid ?? '-' }}</td>
                                </tr>
                                <tr style="border-bottom:1px solid #e2e8f0;">
                                    <td style="background-color:#f0f7fc; color:#1e3a8a; font-weight:600;">{{ $isBawa ? 'Jenis Pendaftaran' : 'Mesyuarat' }}</td>
                                    <td>{{ $isBawa ? 'Pendaftaran AJK Penggal Semasa (Surau Sedia Ada)' : "Mesyuarat Agung Tahunan Bil. {$m->bilangan} ({$m->tahun})" }}</td>
                                </tr>
                                <tr style="border-bottom:1px solid #e2e8f0;">
                                    <td style="background-color:#f0f7fc; color:#1e3a8a; font-weight:600;">Sesi Pelantikan</td>
                                    <td><strong style="color:#1e40af; font-family:monospace; font-size:14px; background:#eff6ff; padding:2px 8px; border-radius:4px; border:1px solid #bfdbfe;">{{ $m->sesi->label }}</strong></td>
                                </tr>
                                @unless($isBawa)
                                    <tr style="border-bottom:1px solid #e2e8f0;">
                                        <td style="background-color:#f0f7fc; color:#1e3a8a; font-weight:600;">Tarikh Mesyuarat</td>
                                        <td>{{ $m->tarikhMelayu() }}</td>
                                    </tr>
                                @endunless
                                <tr style="border-bottom:1px solid #e2e8f0;">
                                    <td style="background-color:#f0f7fc; color:#1e3a8a; font-weight:600;">Dihantar Oleh</td>
                                    <td>{{ $p->penghantar?->name ?? $surau->user?->name ?? 'Pentadbir Surau' }} ({{ $p->dihantar_at ? $p->dihantar_at->format('d/m/Y h:i A') : now()->format('d/m/Y h:i A') }})</td>
                                </tr>
                                <tr>
                                    <td style="background-color:#f0f7fc; color:#1e3a8a; font-weight:600;">Status Tindakan</td>
                                    <td>
                                        <span style="background-color:#fef3c7; color:#92400e; padding:4px 12px; border-radius:6px; font-weight:700; font-size:12px; border:1px solid #fcd34d;">
                                            MENUNGGU PENGESAHAN JAWI
                                        </span>
                                    </td>
                                </tr>
                            </table>

                            <!-- ITEM YANG DIHANTAR -->
                            <div style="margin:24px 0 10px 0;">
                                <strong style="font-size:14px; color:#1e3a8a;">Item Pengesahan Untuk Disemak:</strong>
                            </div>

                            <ul style="margin:0 0 20px 0; padding-left:20px; font-size:14px; color:#334155;">
                                @foreach($m->itemPengesahan() as $item)
                                    <li style="margin-bottom:6px;">
                                        <strong>{{ $m->labelItemPengesahan($item) }}</strong>
                                        @if($p->status($item) === 'DILULUSKAN')
                                            <span style="color:#16a34a; font-size:12px; font-weight:600;">(Telah Diluluskan dalam pusingan terdahulu)</span>
                                        @else
                                            <span style="color:#d97706; font-size:12px; font-weight:600;">(Perlu Disemak)</span>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>

                            <p>Sila log masuk ke <strong>Sistem Pengurusan Surau Jumaat dan Surau Komuniti JAWI Putrajaya</strong> untuk menyemak dokumen, minit mesyuarat, senarai AJK serta membuat keputusan pengesahan rasmi.</p>

                            <!-- CTA BUTTON -->
                            <div style="text-align:center; margin:30px 0;">
                                <a href="{{ route('login') }}" style="background-color:#1e40af; color:#ffffff; padding:13px 32px; text-decoration:none; border-radius:8px; font-weight:bold; font-size:15px; display:inline-block; box-shadow:0 4px 12px rgba(30,64,175,0.25);">
                                    Log Masuk Sistem &rarr;
                                </a>
                            </div>

                            <p style="margin-top:30px; margin-bottom:5px;">Sekian, terima kasih.</p>
                            <p style="margin-top:0;">
                                <strong>Bahagian Pengurusan Masjid &amp; Surau</strong><br>
                                Jabatan Agama Islam Wilayah Persekutuan (JAWI)
                            </p>
                        </td>
                    </tr>

                    <!-- FOOTER -->
                    <tr>
                        <td style="background-color:#f8fafc; padding:16px 30px; text-align:center; font-size:12px; color:#64748b; border-top:1px solid #e2e8f0;">
                            E-mel ini dijana secara automatik oleh <strong>Sistem Pengurusan Surau Jumaat dan Surau Komuniti JAWI Putrajaya</strong>.<br>
                            Sila jangan balas e-mel ini.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
