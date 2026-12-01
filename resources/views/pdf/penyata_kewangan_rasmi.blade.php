<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Penyata Pendapatan & Perbelanjaan Surau - Tahun {{ $tahun }}</title>
    <style>
        body { font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; font-size: 11px; color: #1e293b; line-height: 1.4; margin: 0; padding: 15px; }
        .header { text-align: center; border-bottom: 2px solid #0f172a; padding-bottom: 10px; margin-bottom: 15px; }
        .header h2 { margin: 0; font-size: 16px; text-transform: uppercase; color: #0f172a; }
        .header h3 { margin: 4px 0 0 0; font-size: 13px; font-weight: normal; color: #334155; }
        .header p { margin: 3px 0 0 0; font-size: 10px; color: #64748b; }
        
        .meta-box { width: 100%; border-collapse: collapse; margin-bottom: 15px; font-size: 10px; }
        .meta-box td { padding: 4px 8px; vertical-align: top; }
        .meta-box tr.highlight { background-color: #f1f5f9; }

        .section-title { font-size: 12px; font-weight: bold; background-color: #e2e8f0; padding: 5px 8px; margin-top: 15px; margin-bottom: 5px; border-left: 4px solid #1e40af; }
        
        .fin-table { width: 100%; border-collapse: collapse; margin-bottom: 10px; font-size: 10.5px; }
        .fin-table th, .fin-table td { border: 1px solid #cbd5e1; padding: 6px 8px; }
        .fin-table th { background-color: #f8fafc; font-weight: bold; text-transform: uppercase; font-size: 10px; color: #475569; }
        .text-end { text-align: right; }
        .text-center { text-align: center; }
        .fw-bold { font-weight: bold; }
        
        .summary-box { width: 100%; border-collapse: collapse; margin: 15px 0; border: 1.5px solid #0f172a; }
        .summary-box td { padding: 8px 12px; font-size: 12px; }
        
        .signoff-table { width: 100%; border-collapse: collapse; margin-top: 25px; page-break-inside: avoid; }
        .signoff-table td { width: 25%; border: 1px solid #94a3b8; padding: 8px; vertical-align: top; text-align: center; }
        .signoff-title { font-size: 9.5px; font-weight: bold; color: #475569; text-transform: uppercase; margin-bottom: 15px; border-bottom: 1px dashed #cbd5e1; padding-bottom: 4px; }
        .badge-digital { display: inline-block; padding: 3px 6px; font-size: 8.5px; font-weight: bold; border-radius: 3px; }
        .badge-success { background-color: #dcfce7; color: #166534; border: 1px solid #86efac; }
        .badge-warning { background-color: #fef9c3; color: #854d0e; border: 1px solid #fde047; }
        
        .footer-note { font-size: 9px; color: #64748b; text-align: center; margin-top: 25px; border-top: 1px solid #e2e8f0; padding-top: 8px; }
    </style>
</head>
<body>

    {{-- HEADER --}}
    <div class="header">
        <h2>{{ $surau->nama_surau }}</h2>
        <h3>PENYATA PENDAPATAN & PERBELANJAAN (TUNAI & BANK)</h3>
        <p>BAGI TAHUN BERAKHIR 31 DISEMBER {{ $tahun }} &bull; SESI AGM: {{ $sesi->label }}</p>
    </div>

    {{-- MAKLUMAT SURAU & AKAUN BANK --}}
    <table class="meta-box">
        <tr class="highlight">
            <td width="18%"><strong>No. Rujukan JAWI</strong></td>
            <td width="32%">: {{ $surau->no_rujukan_jawi ?? 'SPS/JAWI/' . $surau->id }}</td>
            <td width="18%"><strong>Nama Bank</strong></td>
            <td width="32%">: {{ $penyataBank->nama_bank ?? $surau->nama_bank ?? '-' }}</td>
        </tr>
        <tr>
            <td><strong>Kategori Surau</strong></td>
            <td>: {{ $surau->kategori_surau }}</td>
            <td><strong>No. Akaun Bank</strong></td>
            <td>: {{ $penyataBank->no_akaun ?? $surau->no_akaun_bank ?? '-' }}</td>
        </tr>
        <tr class="highlight">
            <td><strong>Tarikh Penyata Bank</strong></td>
            <td>: {{ $penyataBank?->tarikh_penyata ? $penyataBank->tarikh_penyata->format('d/m/Y') : '-' }}</td>
            <td><strong>Baki Penyata Bank (Terkini)</strong></td>
            <td>: <strong>RM {{ number_format($penyataBank->baki_penyata ?? 0, 2) }}</strong></td>
        </tr>
    </table>

    {{-- JADUAL BAKI PENYATA BANK BULANAN --}}
    @if(isset($senaraiPenyataBankTahun) && $senaraiPenyataBankTahun->isNotEmpty())
        <div class="section-title" style="margin-top: 10px;">MAKLUMAT BAKI PENYATA BANK BULANAN (TAHUN {{ $tahun }})</div>
        <table class="fin-table" style="margin-bottom: 15px;">
            <thead>
                <tr>
                    <th width="8%" class="text-center">Bil.</th>
                    <th width="20%">Bulan</th>
                    <th width="28%">Nama Bank / No. Akaun</th>
                    <th width="22%" class="text-center">Tarikh Penyata</th>
                    <th width="22%" class="text-end">Baki Penyata (RM)</th>
                </tr>
            </thead>
            <tbody>
                @foreach($senaraiPenyataBankTahun as $idx => $pbBulan)
                    <tr>
                        <td class="text-center">{{ $idx + 1 }}</td>
                        <td><strong>{{ \Carbon\Carbon::createFromFormat('Y-m', $pbBulan->bulan_tahun)->locale('ms')->translatedFormat('F Y') }}</strong></td>
                        <td>{{ $pbBulan->nama_bank }} ({{ $pbBulan->no_akaun }})</td>
                        <td class="text-center">{{ $pbBulan->tarikh_penyata ? $pbBulan->tarikh_penyata->format('d/m/Y') : '-' }}</td>
                        <td class="text-end fw-bold">{{ number_format($pbBulan->baki_penyata, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    {{-- 1. PENDAPATAN --}}
    <div class="section-title">A. PENDAPATAN / KUTIPAN TAHUN {{ $tahun }}</div>
    <table class="fin-table">
        <thead>
            <tr>
                <th width="8%" class="text-center">Bil.</th>
                <th>Kategori Pendapatan</th>
                <th width="30%" class="text-end">Jumlah (RM)</th>
            </tr>
        </thead>
        <tbody>
            @forelse($pendapatanByKategori as $index => $item)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td>{{ $item->kategori }}</td>
                    <td class="text-end">{{ number_format($item->total, 2) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="3" class="text-center" style="color:#94a3b8;">Tiada rekod pendapatan direkodkan bagi tahun ini.</td>
                </tr>
            @endforelse
            <tr style="background-color: #f1f5f9;" class="fw-bold">
                <td colspan="2" class="text-end">JUMLAH KESELURUHAN PENDAPATAN (A):</td>
                <td class="text-end">RM {{ number_format($totalPendapatan, 2) }}</td>
            </tr>
        </tbody>
    </table>

    {{-- 2. PERBELANJAAN --}}
    <div class="section-title">B. PERBELANJAAN OPERASI & PENTADBIRAN TAHUN {{ $tahun }}</div>
    <table class="fin-table">
        <thead>
            <tr>
                <th width="8%" class="text-center">Bil.</th>
                <th>Kategori Perbelanjaan</th>
                <th width="30%" class="text-end">Jumlah (RM)</th>
            </tr>
        </thead>
        <tbody>
            @forelse($perbelanjaanByKategori as $index => $item)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td>{{ $item->kategori }}</td>
                    <td class="text-end">{{ number_format($item->total, 2) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="3" class="text-center" style="color:#94a3b8;">Tiada rekod perbelanjaan direkodkan bagi tahun ini.</td>
                </tr>
            @endforelse
            <tr style="background-color: #f1f5f9;" class="fw-bold">
                <td colspan="2" class="text-end">JUMLAH KESELURUHAN PERBELANJAAN (B):</td>
                <td class="text-end">RM {{ number_format($totalPerbelanjaan, 2) }}</td>
            </tr>
        </tbody>
    </table>

    {{-- RINGKASAN LEBIHAN / KURANGAN --}}
    <table class="summary-box">
        <tr style="background-color: {{ $lebihanKurangan >= 0 ? '#eff6ff' : '#fef2f2' }};">
            <td width="70%" class="fw-bold">
                LEBIHAN / (KURANGAN) PENDAPATAN BERSIH BAGI TAHUN {{ $tahun }} (A - B):
            </td>
            <td width="30%" class="text-end fw-bold" style="font-size: 13px; color: {{ $lebihanKurangan >= 0 ? '#1e40af' : '#dc2626' }};">
                RM {{ number_format($lebihanKurangan, 2) }}
            </td>
        </tr>
    </table>

    {{-- BLOK 4 PERAKUAN & TANDATANGAN DIGITAL --}}
    <div style="font-size: 10px; font-weight: bold; margin-top: 15px; text-transform: uppercase; color: #475569;">
        Perakuan & Pengesahan Digital Jawatankuasa:
    </div>

    <table class="signoff-table">
        <tr>
            <!-- 1. BENDAHARI -->
            <td>
                <div class="signoff-title">Disediakan Oleh</div>
                <div style="height: 52px; text-align: center; vertical-align: middle;">
                    @if(!empty($tandatanganBendahari))
                        <img src="{{ $tandatanganBendahari }}" style="max-height: 48px; max-width: 135px; margin: 2px auto; display: block;">
                    @else
                        <div style="padding-top: 14px;">
                            <span class="badge-digital badge-success">✓ Disediakan Digital</span>
                        </div>
                    @endif
                </div>
                <div style="font-size: 8px; color: #64748b; margin-top: 2px; margin-bottom: 6px;">
                    {{ $mesyuarat?->dihantar_pengesahan_at ? $mesyuarat->dihantar_pengesahan_at->format('d/m/Y H:i') : date('d/m/Y') }}
                </div>
                <div class="fw-bold" style="font-size: 10px; border-top: 1px dotted #cbd5e1; padding-top: 4px;">{{ $namaBendahari }}</div>
                <div style="font-size: 8.5px; color: #64748b;">Bendahari Surau</div>
            </td>

            <!-- 2. PENGERUSI -->
            <td>
                <div class="signoff-title">Disahkan Oleh</div>
                <div style="height: 52px; text-align: center; vertical-align: middle;">
                    @if($pengesahanPengerusi && $pengesahanPengerusi->status === 'DISAHKAN')
                        @if(!empty($tandatanganPengerusi))
                            <img src="{{ $tandatanganPengerusi }}" style="max-height: 48px; max-width: 135px; margin: 2px auto; display: block;">
                        @else
                            <div style="padding-top: 14px;">
                                <span class="badge-digital badge-success">✓ Disahkan Digital</span>
                            </div>
                        @endif
                    @else
                        <div style="padding-top: 14px;">
                            <span class="badge-digital badge-warning">Menunggu Pengesahan</span>
                        </div>
                    @endif
                </div>
                <div style="font-size: 8px; color: #64748b; margin-top: 2px; margin-bottom: 6px;">
                    {{ $pengesahanPengerusi?->tarikh_tindakan ? $pengesahanPengerusi->tarikh_tindakan->format('d/m/Y H:i') : '-' }}
                </div>
                <div class="fw-bold" style="font-size: 10px; border-top: 1px dotted #cbd5e1; padding-top: 4px;">{{ $namaPengerusi }}</div>
                <div style="font-size: 8.5px; color: #64748b;">Pengerusi Surau</div>
            </td>

            <!-- 3. PEMERIKSA KIRA-KIRA 1 -->
            <td>
                <div class="signoff-title">Diperiksa Oleh</div>
                <div style="height: 52px; text-align: center; vertical-align: middle;">
                    @if($pengesahanPemeriksa1 && $pengesahanPemeriksa1->status === 'DIPERAKUKAN')
                        @if(!empty($tandatanganPemeriksa1))
                            <img src="{{ $tandatanganPemeriksa1 }}" style="max-height: 48px; max-width: 135px; margin: 2px auto; display: block;">
                        @else
                            <div style="padding-top: 14px;">
                                <span class="badge-digital badge-success">✓ Diperakukan Lulus</span>
                            </div>
                        @endif
                    @else
                        <div style="padding-top: 14px;">
                            <span class="badge-digital badge-warning">Menunggu Semakan</span>
                        </div>
                    @endif
                </div>
                <div style="font-size: 8px; color: #64748b; margin-top: 2px; margin-bottom: 6px;">
                    {{ $pengesahanPemeriksa1?->tarikh_tindakan ? $pengesahanPemeriksa1->tarikh_tindakan->format('d/m/Y H:i') : '-' }}
                </div>
                <div class="fw-bold" style="font-size: 10px; border-top: 1px dotted #cbd5e1; padding-top: 4px;">{{ $namaPemeriksa1 }}</div>
                <div style="font-size: 8.5px; color: #64748b;">Pemeriksa Kira-Kira 1</div>
            </td>

            <!-- 4. PEMERIKSA KIRA-KIRA 2 -->
            <td>
                <div class="signoff-title">Diperiksa Oleh</div>
                <div style="height: 52px; text-align: center; vertical-align: middle;">
                    @if($pengesahanPemeriksa2 && $pengesahanPemeriksa2->status === 'DIPERAKUKAN')
                        @if(!empty($tandatanganPemeriksa2))
                            <img src="{{ $tandatanganPemeriksa2 }}" style="max-height: 48px; max-width: 135px; margin: 2px auto; display: block;">
                        @else
                            <div style="padding-top: 14px;">
                                <span class="badge-digital badge-success">✓ Diperakukan Lulus</span>
                            </div>
                        @endif
                    @else
                        <div style="padding-top: 14px;">
                            <span class="badge-digital badge-warning">Menunggu Semakan</span>
                        </div>
                    @endif
                </div>
                <div style="font-size: 8px; color: #64748b; margin-top: 2px; margin-bottom: 6px;">
                    {{ $pengesahanPemeriksa2?->tarikh_tindakan ? $pengesahanPemeriksa2->tarikh_tindakan->format('d/m/Y H:i') : '-' }}
                </div>
                <div class="fw-bold" style="font-size: 10px; border-top: 1px dotted #cbd5e1; padding-top: 4px;">{{ $namaPemeriksa2 }}</div>
                <div style="font-size: 8.5px; color: #64748b;">Pemeriksa Kira-Kira 2</div>
            </td>
        </tr>
    </table>

    <div class="footer-note">
        Dokumen ini dijana secara digital melalui Sistem Pengurusan e-Surau Jabatan Agama Islam Wilayah Persekutuan (JAWI). Cap masa dan ID pengguna direkodkan sebagai bukti tadbir urus rasmi.
    </div>

</body>
</html>
