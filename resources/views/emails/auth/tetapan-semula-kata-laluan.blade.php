<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tetapan Semula Kata Laluan</title>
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
                            <h2 style="margin:0; font-size:22px; font-weight:bold; color:#ffffff;">Tetapan Semula Kata Laluan</h2>
                            <div style="font-size:13px; margin-top:4px; color:#e0f2fe;">Permintaan Keselamatan Akaun</div>
                        </td>
                    </tr>

                    <!-- CONTENT -->
                    <tr>
                        <td style="padding:30px;">
                            <p style="margin-top:0;">Assalamu'alaikum WBT dan Salam Sejahtera,</p>
                            <p>Tuan/Puan <strong>{{ $user->name }}</strong>,</p>
                            <p>Kami telah menerima permintaan untuk menetapkan semula kata laluan bagi akaun <strong>Sistem Pengurusan Surau Jumaat dan Surau Komuniti JAWI Putrajaya</strong> anda.</p>

                            <!-- MAKLUMAT AKAUN TABLE -->
                            <table width="100%" cellpadding="10" cellspacing="0" style="border-collapse:collapse; margin:20px 0; font-size:14px; border:1px solid #e2e8f0; border-radius:8px; overflow:hidden;">
                                <tr style="border-bottom:1px solid #e2e8f0;">
                                    <td width="38%" style="background-color:#f0f7fc; color:#1e3a8a; font-weight:600;">Nama Pengguna</td>
                                    <td><strong>{{ $user->name }}</strong></td>
                                </tr>
                                <tr style="border-bottom:1px solid #e2e8f0;">
                                    <td style="background-color:#f0f7fc; color:#1e3a8a; font-weight:600;">E-mel / ID Log Masuk</td>
                                    <td><strong style="color:#1e40af; font-family:monospace;">{{ $user->email }}</strong></td>
                                </tr>
                                <tr>
                                    <td style="background-color:#f0f7fc; color:#1e3a8a; font-weight:600;">Tempoh Sah Pautan</td>
                                    <td><strong>{{ $expireMinutes }} minit</strong> dari masa e-mel ini dijana</td>
                                </tr>
                            </table>

                            <!-- CTA BUTTON -->
                            <div style="text-align:center; margin:30px 0;">
                                <a href="{{ $resetUrl }}" style="background-color:#1e40af; color:#ffffff; padding:14px 34px; text-decoration:none; border-radius:8px; font-weight:bold; font-size:15px; display:inline-block; box-shadow:0 4px 12px rgba(30,64,175,0.25);">
                                    Tetapkan Semula Kata Laluan &rarr;
                                </a>
                            </div>

                            <p style="font-size:13px; color:#64748b; margin-bottom:5px;">Jika butang di atas tidak berfungsi, sila salin dan tampal pautan berikut ke pelayar web anda:</p>
                            <div style="background-color:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; padding:10px 14px; font-family:monospace; font-size:12px; word-break:break-all; color:#1e40af; margin-bottom:20px;">
                                {{ $resetUrl }}
                            </div>

                            <div style="background-color:#fffbeb; border:1px solid #fde68a; border-radius:8px; padding:12px 16px; margin:20px 0; font-size:12px; color:#92400e;">
                                <strong>Peringatan Keselamatan:</strong> Jika anda tidak membuat permintaan tetapan semula kata laluan ini, sila abaikan e-mel ini. Kata laluan semasa anda tidak akan berubah. Jangan kongsikan pautan ini kepada sesiapa.
                            </div>

                            <p style="margin-top:30px; margin-bottom:5px;">Sekian, terima kasih.</p>
                            <p style="margin-top:0;">
                                <strong>Bahagian Pengurusan Surau</strong><br>
                                Jabatan Agama Islam Wilayah Persekutuan (JAWI) Cawangan Putrajaya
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
