<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifikasi Pelantikan & Pengaktifan Akaun</title>
</head>
<body style="margin:0; padding:0; background-color:#f0f7fc; font-family:'Segoe UI', Arial, sans-serif; line-height:1.6; color:#334155;">
    <table width="100%" cellpadding="0" cellspacing="0" style="background-color:#f0f7fc; padding:30px 10px;">
        <tr>
            <td align="center">
                <table width="100%" style="max-width:650px; background-color:#ffffff; border-radius:12px; overflow:hidden; border:1px solid #dbeafe; text-align:left; box-shadow:0 4px 16px rgba(30,64,175,0.06);">
                    <!-- HEADER -->
                    <tr>
                        <td style="background: linear-gradient(135deg, #1e3a8a 0%, #0284c7 100%); padding:28px 30px; text-align:center; color:#ffffff;">
                            <div style="font-size:11px; font-weight:700; letter-spacing:1.5px; text-transform:uppercase; color:#bfdbfe; margin-bottom:6px;">SISTEM PENGURUSAN SURAU JUMAAT DAN SURAU KOMUNITI JAWI PUTRAJAYA</div>
                            <h2 style="margin:0; font-size:22px; font-weight:bold; color:#ffffff;">Notifikasi Pelantikan & Akses Sistem</h2>
                            <div style="font-size:13px; margin-top:4px; color:#e0f2fe;">Peranan: {{ $jawatan }}</div>
                        </td>
                    </tr>

                    <!-- CONTENT -->
                    <tr>
                        <td style="padding:30px;">
                            <p style="margin-top:0;">Assalamu'alaikum WBT dan Salam Sejahtera,</p>
                            <p>Tuan/Puan <strong>{{ $user->name }}</strong>,</p>
                            <p>Tahniah diucapkan. Susulan pengesahan Mesyuarat Agung Tahunan (AGM) oleh <strong>Jabatan Agama Islam Wilayah Persekutuan (JAWI)</strong> bagi <strong>{{ $surau->nama_surau }}</strong>, anda telah dilantik dan didaftarkan ke dalam sistem bagi peranan:</p>
                            
                            <div style="text-align:center; margin:16px 0;">
                                <span style="background-color:#eff6ff; color:#1e40af; border:1px solid #bfdbfe; padding:8px 18px; border-radius:30px; font-size:15px; font-weight:700; display:inline-block;">
                                    ✦ {{ $jawatan }}
                                </span>
                            </div>

                            <!-- MAKLUMAT AKAUN TABLE -->
                            <table width="100%" cellpadding="10" cellspacing="0" style="border-collapse:collapse; margin:20px 0; font-size:14px; border:1px solid #e2e8f0; border-radius:8px; overflow:hidden;">
                                <tr style="border-bottom:1px solid #e2e8f0;">
                                    <td width="38%" style="background-color:#f8fafc; color:#1e3a8a; font-weight:600;">Nama</td>
                                    <td><strong>{{ $user->name }}</strong></td>
                                </tr>
                                <tr style="border-bottom:1px solid #e2e8f0;">
                                    <td style="background-color:#f8fafc; color:#1e3a8a; font-weight:600;">E-mel / ID Log Masuk</td>
                                    <td><strong style="color:#1e40af; font-family:monospace;">{{ $user->email }}</strong></td>
                                </tr>
                                <tr style="border-bottom:1px solid #e2e8f0;">
                                    <td style="background-color:#f8fafc; color:#1e3a8a; font-weight:600;">Surau / Kariah</td>
                                    <td><strong>{{ $surau->nama_surau }}</strong></td>
                                </tr>
                                <tr>
                                    <td style="background-color:#f8fafc; color:#1e3a8a; font-weight:600;">Tanggungjawab Sistem</td>
                                    <td>
                                        @if(str_contains(strtolower($jawatan), 'bendahari'))
                                            Menguruskan Lejar Buku Tunai Digital, merekod transaksi kutipan & belanja, memuat naik penyata bank, serta menjana Penyata Kewangan Tahunan.
                                        @elseif(str_contains(strtolower($jawatan), 'pengerusi'))
                                            Menyemak dan mengesahkan Laporan Aliran Tunai bulanan serta mengesahkan Penyata Kewangan Tahunan sebelum diaudit.
                                        @elseif(str_contains(strtolower($jawatan), 'pemeriksa'))
                                            Menyemak perbelanjaan, memadankan transaksi dengan Penyata Bank rasmi, dan memberikan Perakuan Audit Digital bagi Mesyuarat Agung Tahunan.
                                        @else
                                            Mengakses modul berkaitan peranan yang telah ditetapkan.
                                        @endif
                                    </td>
                                </tr>
                            </table>

                            @if($activationUrl)
                                <p>Sila klik butang di bawah untuk mengaktifkan akaun anda dan menetapkan kata laluan log masuk:</p>
                                <div style="text-align:center; margin:28px 0;">
                                    <a href="{{ $activationUrl }}" style="background-color:#16a34a; color:#ffffff; padding:12px 30px; text-decoration:none; border-radius:8px; font-weight:bold; font-size:15px; display:inline-block; box-shadow:0 4px 12px rgba(22,163,74,0.25);">
                                        Aktifkan Akaun Saya
                                    </a>
                                </div>
                                <p style="font-size:12px; color:#64748b;">Pautan alternatif: <br><a href="{{ $activationUrl }}" style="color:#2563eb; word-break:break-all;">{{ $activationUrl }}</a></p>
                            @else
                                <p style="color:#475569; font-size:14px; background:#f1f5f9; padding:12px; border-radius:6px;">
                                    Akaun anda telah sedia aktif. Anda boleh terus log masuk ke sistem menggunakan kata laluan sedia ada.
                                </p>
                            @endif

                            <hr style="border:none; border-top:1px solid #e2e8f0; margin:30px 0;">
                            <p style="font-size:12px; color:#94a3b8; text-align:center; margin-bottom:0;">
                                E-mel ini dijana secara automatik oleh Sistem Pengurusan Surau Jumaat dan Surau Komuniti JAWI Putrajaya. Sila jangan balas e-mel ini.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
