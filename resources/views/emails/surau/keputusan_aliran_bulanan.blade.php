<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Keputusan Pengesahan Laporan Aliran Tunai Bulanan</title>
</head>
<body style="margin:0; padding:0; background-color:#f0f7fc; font-family:'Segoe UI', Arial, sans-serif; line-height:1.6; color:#334155;">
    <table width="100%" cellpadding="0" cellspacing="0" style="background-color:#f0f7fc; padding:30px 10px;">
        <tr>
            <td align="center">
                <table width="100%" style="max-width:650px; background-color:#ffffff; border-radius:12px; overflow:hidden; border:1px solid #dbeafe; text-align:left; box-shadow:0 4px 16px rgba(30,64,175,0.06);">
                    <!-- HEADER -->
                    <tr>
                        <td style="background: linear-gradient(135deg, {{ $status === 'DISAHKAN' ? '#166534 0%, #15803d 100%' : '#991b1b 0%, #c2410c 100%' }}); padding:28px 30px; text-align:center; color:#ffffff;">
                            <div style="font-size:11px; font-weight:700; letter-spacing:1.5px; text-transform:uppercase; color:#dcfce7; margin-bottom:6px;">SISTEM PENGURUSAN E-SURAU JAWI</div>
                            <h2 style="margin:0; font-size:22px; font-weight:bold; color:#ffffff;">
                                @if($status === 'DISAHKAN')
                                    Pengesahan Laporan Aliran Tunai Diluluskan
                                @else
                                    Kuiri Laporan Aliran Tunai / Pembetulan Diperlukan
                                @endif
                            </h2>
                            <div style="font-size:13px; margin-top:4px; color:#f0fdf4;">Bulan: {{ $bulanFormat }} ({{ $bulan }})</div>
                        </td>
                    </tr>

                    <!-- CONTENT -->
                    <tr>
                        <td style="padding:30px;">
                            <p style="margin-top:0;">Assalamu'alaikum WBT dan Salam Sejahtera,</p>
                            <p>Tuan/Puan <strong>Bendahari Surau</strong>,</p>
                            <p>Merujuk kepada penghantaran <strong>Laporan Aliran Tunai Bulanan</strong> bagi surau <strong>{{ $namaSurau }}</strong> untuk tempoh <strong>{{ $bulanFormat }}</strong>.</p>

                            @if($status === 'DISAHKAN')
                                <div style="background-color:#f0fdf4; border-left:4px solid #16a34a; border-top:1px solid #bbf7d0; border-right:1px solid #bbf7d0; border-bottom:1px solid #bbf7d0; padding:16px 18px; margin:20px 0; border-radius:0 8px 8px 0; color:#14532d;">
                                    <strong style="font-size:14px; color:#15803d;">Status Pengesahan: DISAHKAN OLEH PENGERUSI</strong>
                                    <p style="margin:6px 0 0; font-size:13.5px; color:#166534;">
                                        Laporan aliran tunai bagi bulan {{ $bulanFormat }} telah disemak dan <strong>disahkan</strong> oleh Pengerusi Surau ({{ $namaPengerusi }}).
                                        @if(!empty($catatan))
                                            <br><br><strong>Catatan Pengerusi:</strong> <em>"{{ $catatan }}"</em>
                                        @endif
                                    </p>
                                </div>
                                <p>Transaksi bagi bulan ini telah dikunci secara rasmi dan sedia digunakan bagi penyediaan Penyata Kewangan Tahunan AGM.</p>
                            @else
                                <div style="background-color:#fef2f2; border-left:4px solid #dc2626; border-top:1px solid #fecaca; border-right:1px solid #fecaca; border-bottom:1px solid #fecaca; padding:16px 18px; margin:20px 0; border-radius:0 8px 8px 0; color:#991b1b;">
                                    <strong style="font-size:14px; color:#b91c1c;">Status Semakan: KUIRI / PERLU PEMBETULAN</strong>
                                    <p style="margin:6px 0 0; font-size:13.5px; color:#7f1d1d;">
                                        Pengerusi Surau ({{ $namaPengerusi }}) telah mengembalikan laporan ini untuk pembetulan atau penjelasan lanjut.
                                        <br><br>
                                        <strong>Ulasan / Sebab Kuiri Pengerusi:</strong><br>
                                        <em style="color:#991b1b; font-size:14px;">"{{ $catatan ?: 'Sila semak semula butiran transaksi atau resit perbelanjaan.' }}"</em>
                                    </p>
                                </div>
                                <p>Bulan tersebut kini telah dibuka semula. Mohon pihak Bendahari untuk <strong>membuat semakan, kemas kini pembetulan yang diperlukan, dan menghantar semula</strong> laporan aliran tunai untuk pengesahan Pengerusi.</p>
                            @endif

                            <!-- CTA BUTTON -->
                            <div style="text-align:center; margin:30px 0;">
                                <a href="{{ route('login') }}" style="background-color:#1e40af; color:#ffffff; padding:13px 32px; text-decoration:none; border-radius:8px; font-weight:bold; font-size:15px; display:inline-block; box-shadow:0 4px 12px rgba(30,64,175,0.25);">
                                    Log Masuk Sistem &rarr;
                                </a>
                            </div>

                            <p style="margin-top:30px; margin-bottom:5px;">Sekian, terima kasih.</p>
                            <p style="margin-top:0;">
                                <strong>Jawatankuasa Tadbir Urus Kewangan Surau</strong><br>
                                {{ $namaSurau }}
                            </p>
                        </td>
                    </tr>

                    <!-- FOOTER -->
                    <tr>
                        <td style="background-color:#f8fafc; padding:16px 30px; text-align:center; font-size:12px; color:#64748b; border-top:1px solid #e2e8f0;">
                            E-mel ini dijana secara automatik oleh <strong>Sistem e-Surau JAWI</strong> melalui modul Pengesahan Pengerusi Surau.<br>
                            Sila jangan balas e-mel ini.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
