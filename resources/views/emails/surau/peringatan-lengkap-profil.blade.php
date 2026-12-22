<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <title>Peringatan Profil Surau</title>
</head>
<body style="font-family: Arial, Helvetica, sans-serif; background-color: #f4f6f9; margin: 0; padding: 24px; color: #1e293b;">
    <table width="100%" cellpadding="0" cellspacing="0" style="max-width: 620px; margin: 0 auto; background: #ffffff; border-radius: 10px; overflow: hidden; border: 1px solid #e2e8f0;">
        <tr>
            <td style="background: linear-gradient(135deg, #1e3a8a 0%, #0369a1 100%); padding: 22px 26px; color: #ffffff;">
                <div style="font-size: 11px; letter-spacing: 0.06em; text-transform: uppercase; opacity: 0.85;">
                    Sistem Pengurusan Surau Jumaat dan Surau Komuniti JAWI Putrajaya
                </div>
                <h2 style="margin: 6px 0 0; font-size: 19px; color: #ffffff;">
                    {{ $surau->isSediaAda() ? 'Peringatan Pelengkapan Profil Surau' : 'Peringatan Pengesahan Profil Surau' }}
                </h2>
            </td>
        </tr>
        <tr>
            <td style="padding: 24px 26px; font-size: 14px; line-height: 1.65;">
                <p style="margin-top: 0;">Assalamualaikum warahmatullah wbt.,</p>
                <p>Tuan/Puan <strong>{{ $user->name }}</strong>,</p>

                @if($surau->isSediaAda())
                    <p>
                        Pihak Jabatan Agama Islam Wilayah Persekutuan (JAWI) mendapati maklumat profil bagi
                        <strong>{{ $surau->nama_surau }}</strong>
                        @if($surau->no_rujukan_jawi)
                            (<span style="font-family: monospace;">{{ $surau->no_rujukan_jawi }}</span>)
                        @endif
                        masih belum dilengkapkan sepenuhnya dalam sistem.
                    </p>
                    <p>
                        Mohon kerjasama pihak tuan/puan untuk log masuk dan melengkapkan maklumat asas surau (alamat, tapak &amp; bangunan) serta senarai Ahli Jawatankuasa (AJK) sedia ada melalui pautan di bawah:
                    </p>
                @else
                    <p>
                        Maklumat permohonan pendaftaran bagi <strong>{{ $surau->nama_surau }}</strong> telah dipindahkan secara automatik ke rekod rasmi surau.
                        Mohon kerjasama tuan/puan untuk log masuk, menyemak ketepatan maklumat, dan menekan butang <strong>Sahkan Maklumat Surau</strong> melalui pautan di bawah:
                    </p>
                @endif

                <div style="text-align: center; margin: 26px 0;">
                    <a href="{{ $pautanMaklumat }}"
                       style="display: inline-block; background-color: #1e40af; color: #ffffff; text-decoration: none; font-weight: bold; padding: 12px 24px; border-radius: 6px; font-size: 14px;">
                        {{ $surau->isSediaAda() ? 'Lengkapkan Profil Surau' : 'Semak & Sahkan Profil Surau' }}
                    </a>
                </div>

                <p style="font-size: 12px; color: #64748b; margin-bottom: 0;">
                    Sekian, terima kasih.<br>
                    <strong>Bahagian Pengurusan Masjid &amp; Surau</strong><br>
                    Jabatan Agama Islam Wilayah Persekutuan (JAWI) Putrajaya
                </p>
            </td>
        </tr>
    </table>
</body>
</html>
