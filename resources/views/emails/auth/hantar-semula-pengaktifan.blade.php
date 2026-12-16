<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pautan Pengaktifan Akaun Baharu</title>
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
                            <h2 style="margin:0; font-size:22px; font-weight:bold; color:#ffffff;">Pautan Pengaktifan Akaun Baharu</h2>
                            <div style="font-size:13px; margin-top:4px; color:#e0f2fe;">Penetapan Kata Laluan &amp; Pengesahan Identiti</div>
                        </td>
                    </tr>

                    <!-- CONTENT -->
                    <tr>
                        <td style="padding:30px;">
                            <p style="margin-top:0;">Assalamu'alaikum WBT dan Salam Sejahtera,</p>
                            <p>Tuan/Puan <strong>{{ $user->name }}</strong>,</p>
                            <p>Berikut ialah pautan pengaktifan baharu bagi akaun anda dalam <strong>Sistem Pengurusan Surau Jumaat dan Surau Komuniti JAWI Putrajaya</strong>. Pautan pengaktifan terdahulu (jika ada) kini tidak lagi sah.</p>

                            <!-- ACCOUNT DETAILS -->
                            <table width="100%" cellpadding="10" cellspacing="0" style="border-collapse:collapse; margin:20px 0; font-size:14px; border:1px solid #e2e8f0; border-radius:8px; overflow:hidden;">
                                <tr style="border-bottom:1px solid #e2e8f0;">
                                    <td width="38%" style="background-color:#f0f7fc; color:#1e3a8a; font-weight:600;">Nama Pengguna</td>
                                    <td><strong>{{ $user->name }}</strong></td>
                                </tr>
                                <tr style="border-bottom:1px solid #e2e8f0;">
                                    <td style="background-color:#f0f7fc; color:#1e3a8a; font-weight:600;">Alamat E-mel (ID Log Masuk)</td>
                                    <td><strong style="color:#1e40af;">{{ $user->email }}</strong></td>
                                </tr>
                                <tr>
                                    <td style="background-color:#f0f7fc; color:#1e3a8a; font-weight:600;">Tempoh Sah Pautan</td>
                                    <td><strong>Sehingga {{ $tarikhTamat }}</strong> (7 hari)</td>
                                </tr>
                            </table>

                            <!-- CTA BUTTON -->
                            <div style="text-align:center; margin:28px 0;">
                                <a href="{{ $activationUrl }}" style="background-color:#16a34a; color:#ffffff; padding:14px 34px; text-decoration:none; border-radius:8px; font-weight:bold; font-size:15px; display:inline-block; box-shadow:0 4px 12px rgba(22,163,74,0.25);">
                                    ✓ Aktifkan Akaun Saya
                                </a>
                            </div>

                            <p style="font-size:13px; color:#64748b; margin-bottom:5px;">Jika butang di atas tidak berfungsi, sila salin dan tampal pautan berikut ke pelayar web anda:</p>
                            <div style="background-color:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; padding:10px 14px; font-family:monospace; font-size:12px; word-break:break-all; color:#1e40af; margin-bottom:20px;">
                                {{ $activationUrl }}
                            </div>

                            <div style="background-color:#eff6ff; border-left:4px solid #2563eb; border-top:1px solid #dbeafe; border-right:1px solid #dbeafe; border-bottom:1px solid #dbeafe; padding:14px 18px; margin:20px 0; border-radius:0 8px 8px 0; color:#1e40af; font-size:13px;">
                                <strong>Langkah Pengaktifan:</strong>
                                <ol style="margin:6px 0 0; padding-left:20px; color:#1e3a8a; line-height:1.7;">
                                    <li>Klik pautan pengaktifan di atas dalam tempoh <strong>7 hari</strong>.</li>
                                    <li>Masukkan maklumat pengesahan identiti serta kata laluan baharu anda (sekurang-kurangnya 8 aksara).</li>
                                    <li>Selepas berjaya, anda akan terus dibawa masuk ke papan pemuka sistem.</li>
                                </ol>
                            </div>

                            <div style="background-color:#fffbeb; border:1px solid #fef3c7; border-radius:8px; padding:12px 16px; margin:20px 0; font-size:12px; color:#92400e;">
                                ⚠️ <strong>Peringatan Keselamatan:</strong> Pautan ini adalah sulit untuk kegunaan pemilik akaun sahaja. Jangan kongsikan e-mel ini kepada pihak yang tidak berkaitan.
                            </div>

                            <p style="margin-top:26px; margin-bottom:5px;">Sekian, terima kasih.</p>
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
