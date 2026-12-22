@php
    $m        = $mesyuarat;
    $p        = $pusingan;
    $surau    = $m->sesi->surau;
    $disahkan = $m->status_pengesahan === 'DISAHKAN';
    $label    = \App\Models\SurauAgmPengesahan::ITEM_LABEL;
    $calon    = $p->pentadbir_calon ?? [];

    $isBawa = $m->isBawaKeHadapan();
    $tajukHeader = $isBawa
        ? ($disahkan ? 'Rekod AJK Sedia Ada: Disahkan JAWI' : 'Rekod AJK Sedia Ada: Perlu Pembetulan')
        : ($disahkan ? 'Keputusan AGM: Disahkan JAWI' : 'Keputusan AGM: Perlu Pembetulan');

    $subHeader = $disahkan
        ? ($isBawa ? 'Pengesahan AJK Penggal Semasa Berjaya' : 'Pengesahan Mesyuarat Agung Tahunan Berjaya')
        : 'Tindakan Pembetulan Diperlukan Oleh Pentadbir Surau';

    $badgeStatus = $disahkan
        ? '<span style="background-color:#dcfce7; color:#15803d; padding:4px 12px; border-radius:6px; font-weight:700; font-size:12px; border:1px solid #86efac;">DISAHKAN JAWI</span>'
        : '<span style="background-color:#fee2e2; color:#991b1b; padding:4px 12px; border-radius:6px; font-weight:700; font-size:12px; border:1px solid #fca5a5;">PERLU PEMBETULAN</span>';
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
                            <p>Tuan/Puan <strong>{{ $surau->user?->name ?? 'Pentadbir Surau' }}</strong>,</p>
                            
                            @if($disahkan)
                                @if($isBawa)
                                    <p>Dimaklumkan bahawa Pentadbir JAWI telah menyemak dan <strong>MENGESAHKAN</strong> pendaftaran <strong>AJK Penggal Semasa (Surau Sedia Ada)</strong> bagi surau tuan/puan seperti butiran berikut:</p>
                                @else
                                    <p>Dimaklumkan bahawa Pentadbir JAWI telah menyemak dan <strong>MENGESAHKAN</strong> keputusan Mesyuarat Agung Tahunan (AGM) bagi surau tuan/puan seperti butiran berikut:</p>
                                @endif
                            @else
                                @if($isBawa)
                                    <p>Dimaklumkan bahawa pendaftaran <strong>AJK Penggal Semasa (Surau Sedia Ada)</strong> bagi surau tuan/puan telah disemak oleh Pentadbir JAWI dan <strong>MEMERLUKAN PEMBETULAN</strong> sebelum dapat disahkan sepenuhnya:</p>
                                @else
                                    <p>Dimaklumkan bahawa keputusan Mesyuarat Agung Tahunan (AGM) bagi surau tuan/puan telah disemak oleh Pentadbir JAWI dan <strong>MEMERLUKAN PEMBETULAN</strong> sebelum dapat disahkan sepenuhnya:</p>
                                @endif
                            @endif

                            <!-- SUMMARY TABLE -->
                            <table width="100%" cellpadding="10" cellspacing="0" style="border-collapse:collapse; margin:20px 0; font-size:14px; border:1px solid #e2e8f0; border-radius:8px; overflow:hidden;">
                                <tr style="border-bottom:1px solid #e2e8f0;">
                                    <td width="38%" style="background-color:#f0f7fc; color:#1e3a8a; font-weight:600;">Nama Surau</td>
                                    <td><strong>{{ $surau->nama_surau }}</strong></td>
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
                                <tr>
                                    <td style="background-color:#f0f7fc; color:#1e3a8a; font-weight:600;">Status Pengesahan</td>
                                    <td>{!! $badgeStatus !!}</td>
                                </tr>
                            </table>

                            <!-- KEPUTUSAN MENGIKUT ITEM -->
                            <div style="margin:24px 0 10px 0;">
                                <strong style="font-size:14px; color:#1e3a8a;">Perincian Keputusan Mengikut Item:</strong>
                            </div>

                            <table width="100%" cellpadding="10" cellspacing="0" style="border-collapse:collapse; margin-bottom:20px; font-size:13px; border:1px solid #e2e8f0; border-radius:8px; overflow:hidden;">
                                @foreach($m->itemPengesahan() as $item)
                                    @php
                                        $st = $p->status($item);
                                        $stBadge = match($st) {
                                            'DILULUSKAN' => '<span style="background-color:#dcfce7; color:#15803d; padding:2px 8px; border-radius:4px; font-weight:bold; font-size:11px; border:1px solid #86efac;">DILULUSKAN</span>',
                                            'DITOLAK' => '<span style="background-color:#fee2e2; color:#991b1b; padding:2px 8px; border-radius:4px; font-weight:bold; font-size:11px; border:1px solid #fca5a5;">DITOLAK</span>',
                                            default => '<span style="background-color:#fef3c7; color:#92400e; padding:2px 8px; border-radius:4px; font-weight:bold; font-size:11px; border:1px solid #fcd34d;">MENUNGGU</span>',
                                        };
                                    @endphp
                                    <tr style="{{ $loop->last ? '' : 'border-bottom:1px solid #e2e8f0;' }}">
                                        <td style="vertical-align:top; background-color:#f8fafc; width:45%;">
                                            <strong style="color:#334155;">{{ $m->labelItemPengesahan($item) }}</strong>
                                            @if($item === 'pentadbir')
                                                <div style="font-size:12px; color:#64748b; margin-top:2px;">
                                                    {{ $p->pentadbir_pilihan === 'KEKAL' ? 'Kekalkan pentadbir semasa' : 'Pentadbir baharu: ' . ($calon['nama'] ?? '-') . ' (' . ($calon['jawatan'] ?? '') . ')' }}
                                                </div>
                                            @endif
                                        </td>
                                        <td style="vertical-align:top;">
                                            <div style="margin-bottom:4px;">{!! $stBadge !!}</div>
                                            @if($p->catatan($item))
                                                <div style="font-size:12px; color:{{ $st === 'DITOLAK' ? '#991b1b' : '#475569' }}; background:{{ $st === 'DITOLAK' ? '#fff1f2' : '#f1f5f9' }}; padding:6px 10px; border-radius:4px; margin-top:4px; border-left:3px solid {{ $st === 'DITOLAK' ? '#e11d48' : '#94a3b8' }};">
                                                    <strong>Catatan:</strong> {{ $p->catatan($item) }}
                                                </div>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </table>

                            @if($disahkan)
                                @if($m->bilangan === 1 && $p->pentadbir_pilihan === 'BAHARU')
                                    <div style="background-color:#f0fdf4; border-left:4px solid #16a34a; border-top:1px solid #bbf7d0; border-right:1px solid #bbf7d0; border-bottom:1px solid #bbf7d0; padding:14px 16px; margin:20px 0; border-radius:0 8px 8px 0; color:#166534; font-size:13px;">
                                        <strong>Peralihan Pentadbir Surau:</strong>
                                        <p style="margin:4px 0 0 0;">Permintaan serah tugas telah dihantar kepada <strong>{{ $calon['nama'] ?? '-' }}</strong> ({{ $calon['email'] ?? '' }}). Tuan/puan kekal bertindak sebagai Pentadbir Surau sehingga calon log masuk dan menerima serah tugas rasmi.</p>
                                    </div>
                                @endif

                                @if($m->bilangan === 1)
                                    <p style="font-size:13px; color:#334155;">Surat Pentauliahan Anggota Jawatankuasa kini boleh dicetak melalui portal Sistem Pengurusan Surau Jumaat dan Surau Komuniti JAWI Putrajaya pada menu Status Pengesahan.</p>
                                @endif
                            @else
                                <div style="background-color:#fef2f2; border-left:4px solid #dc2626; border-top:1px solid #fecaca; border-right:1px solid #fecaca; border-bottom:1px solid #fecaca; padding:14px 16px; margin:20px 0; border-radius:0 8px 8px 0; color:#991b1b; font-size:13px;">
                                    <strong>Tindakan Pembetulan:</strong>
                                    <p style="margin:4px 0 0 0;">Sila log masuk ke portal sistem, buat pembetulan pada item yang ditolak di halaman Keputusan Mesyuarat, dan hantar semula untuk semakan serta pengesahan pihak JAWI.</p>
                                </div>
                            @endif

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
