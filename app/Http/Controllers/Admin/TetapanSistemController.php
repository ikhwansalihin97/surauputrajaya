<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tetapan;
use Illuminate\Http\Request;

class TetapanSistemController extends Controller
{
    /**
     * Paparkan borang Tetapan Portal & Hubungan Rasmi.
     */
    public function index()
    {
        $tetapan = [
            'nama_bahagian'    => Tetapan::ambil('portal.nama_bahagian'),
            'alamat_pejabat'   => Tetapan::ambil('portal.alamat_pejabat'),
            'no_telefon'       => Tetapan::ambil('portal.no_telefon'),
            'emel_rasmi'       => Tetapan::ambil('portal.emel_rasmi'),
            'waktu_operasi'    => Tetapan::ambil('portal.waktu_operasi'),
            'pengumuman_aktif' => Tetapan::ambil('portal.pengumuman_aktif', '0'),
            'pengumuman_teks'  => Tetapan::ambil('portal.pengumuman_teks', ''),
        ];

        return view('admin.tetapan.index', compact('tetapan'));
    }

    /**
     * Simpan perubahan Tetapan Portal & Hubungan Rasmi.
     */
    public function update(Request $request)
    {
        $validated = $request->validate([
            'nama_bahagian'    => ['required', 'string', 'max:200'],
            'alamat_pejabat'   => ['required', 'string', 'max:1000'],
            'no_telefon'       => ['required', 'string', 'max:50'],
            'emel_rasmi'       => ['required', 'email', 'max:150'],
            'waktu_operasi'    => ['required', 'string', 'max:255'],
            'pengumuman_aktif' => ['nullable', 'boolean'],
            'pengumuman_teks'  => ['nullable', 'required_if:pengumuman_aktif,1', 'string', 'max:500'],
        ], [
            'nama_bahagian.required'      => 'Nama bahagian / unit wajib diisi.',
            'alamat_pejabat.required'     => 'Alamat pejabat wajib diisi.',
            'no_telefon.required'         => 'No. telefon rasmi wajib diisi.',
            'emel_rasmi.required'         => 'Alamat e-mel rasmi wajib diisi.',
            'emel_rasmi.email'            => 'Format e-mel rasmi tidak sah.',
            'waktu_operasi.required'      => 'Waktu operasi wajib diisi.',
            'pengumuman_teks.required_if' => 'Sila masukkan teks pengumuman apabila sepanduk pengumuman diaktifkan.',
        ]);

        Tetapan::simpan('portal.nama_bahagian', trim($validated['nama_bahagian']));
        Tetapan::simpan('portal.alamat_pejabat', trim($validated['alamat_pejabat']));
        Tetapan::simpan('portal.no_telefon', trim($validated['no_telefon']));
        Tetapan::simpan('portal.emel_rasmi', trim($validated['emel_rasmi']));
        Tetapan::simpan('portal.waktu_operasi', trim($validated['waktu_operasi']));
        Tetapan::simpan('portal.pengumuman_aktif', $request->boolean('pengumuman_aktif') ? '1' : '0');
        Tetapan::simpan('portal.pengumuman_teks', trim((string) ($validated['pengumuman_teks'] ?? '')));

        activity()
            ->useLog('tetapan_sistem')
            ->causedBy($request->user())
            ->withProperties(['ip_address' => $request->ip()])
            ->log("Pentadbir Sistem '{$request->user()->name}' mengemaskini Tetapan Portal & Hubungan Rasmi.");

        return redirect()
            ->route('admin.tetapan.index')
            ->with('success', 'Tetapan Portal & Hubungan Rasmi berjaya disimpan.');
    }
}
