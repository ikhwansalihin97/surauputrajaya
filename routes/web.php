<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use App\Models\User;

use App\Http\Controllers\PortalController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PermohonanController;
use App\Http\Controllers\AdminPermohonanController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ActivationController;
use App\Http\Controllers\ProfileController;

use App\Http\Controllers\Masjid\PengesahanController;
use App\Http\Controllers\Admin\MasjidDashboardController;
use App\Http\Controllers\Jawi\PengesahanController as JawiPengesahanController;
use App\Http\Controllers\Jawi\SurauController as JawiSurauController;
use App\Http\Controllers\Surau\KemaskiniController as SurauKemaskiniController;
use App\Http\Controllers\Surau\MaklumatController as SurauMaklumatController;
use App\Http\Controllers\Surau\JawatankuasaController as SurauJawatankuasaController;
use App\Http\Controllers\Surau\AgmController as SurauAgmController;
use App\Http\Controllers\Surau\JemputanAgmController as SurauJemputanAgmController;
use App\Http\Controllers\Surau\KehadiranAgmController as SurauKehadiranAgmController;
use App\Http\Controllers\Surau\KeputusanAgmController as SurauKeputusanAgmController;
use App\Http\Controllers\Surau\PengesahanAgmController as SurauPengesahanAgmController;
use App\Http\Controllers\Jawi\PengesahanAgmController as JawiPengesahanAgmController;
use App\Http\Controllers\Jawi\TetapanSuratController as JawiTetapanSuratController;
use App\Http\Controllers\PertukaranPentadbirController;
use App\Http\Controllers\Surau\KewanganBendahariController;
use App\Http\Controllers\Surau\KewanganPintarController;
use App\Http\Controllers\Pengerusi\PengesahanPengerusiController;
use App\Http\Controllers\Pengerusi\PengesahanPengerusiV2Controller;
use App\Http\Controllers\Pemeriksa\AuditKewanganController;
use App\Http\Controllers\Pemeriksa\AuditKewanganV2Controller;


/*
|--------------------------------------------------------------------------
| 1. PORTAL AWAM
|--------------------------------------------------------------------------
*/

Route::get('/', [PortalController::class, 'index'])
    ->name('portal');

Route::get('/direktori-surau', [PortalController::class, 'direktori'])
    ->name('portal.direktori');

Route::get('/hubungi-kami', [PortalController::class, 'hubungi'])
    ->name('portal.hubungi');


/*
|--------------------------------------------------------------------------
| 2. PERMOHONAN AWAM
|--------------------------------------------------------------------------
*/

Route::prefix('permohonan')
    ->name('permohonan.')
    ->group(function () {

        Route::get('/', [PermohonanController::class, 'showForm'])
            ->name('form');

        Route::post('/', [PermohonanController::class, 'store'])
            ->name('store');

        Route::get('/semak', [PermohonanController::class, 'semakStatus'])
            ->name('semak');

        Route::post('/{id}/sah-pembetulan', [PermohonanController::class, 'sahPembetulan'])
            ->middleware('throttle:5,1')
            ->name('pembetulan.verify');

        Route::get('/{id}/pembetulan', [PermohonanController::class, 'editPembetulan'])
            ->name('pembetulan.edit');

        Route::post('/{id}/pembetulan', [PermohonanController::class, 'updatePembetulan'])
            ->name('pembetulan.update');

        Route::post(
            '/{id}/upload-semula-minit',
            [PermohonanController::class, 'uploadSemulaMinit']
        )->name('uploadSemulaMinit');
    });


/*
|--------------------------------------------------------------------------
| 3. PENGAKTIFAN AKAUN
|--------------------------------------------------------------------------
*/

// Paparkan borang penetapan kata laluan
Route::get('/activate/{token}', [ActivationController::class, 'showForm'])
    ->name('account.activate');

// Proses simpan kata laluan & aktifkan akaun
Route::post('/activate/{token}', [ActivationController::class, 'setPassword'])
    ->name('account.activate.set');



/*
|--------------------------------------------------------------------------
| 4. AUTENTIKASI
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {

    Route::get('/login', [AuthController::class, 'showLoginForm'])
        ->name('login');

    Route::post('/login', [AuthController::class, 'login'])
        ->name('login.post');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->name('logout');


/*
|--------------------------------------------------------------------------
| 5. MODUL PENTADBIRAN
| Semua route memerlukan authentication
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {

    /*
    |--------------------------------------------------------------------------
    | DASHBOARD UTAMA
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/dashboard',
        [DashboardController::class, 'index']
    )->middleware('surau.maklumat.lengkap')->name('dashboard');

    // Serah tugas Pentadbir Surau: calon log masuk untuk menerima / menolak (tanpa sekatan peranan)
    Route::get('/serah-tugas', [PertukaranPentadbirController::class, 'index'])->name('pertukaran-pentadbir.index');
    Route::post('/serah-tugas/{pertukaran}/terima', [PertukaranPentadbirController::class, 'terima'])->name('pertukaran-pentadbir.terima');
    Route::post('/serah-tugas/{pertukaran}/tolak', [PertukaranPentadbirController::class, 'tolak'])->name('pertukaran-pentadbir.tolak');


    /*
    |--------------------------------------------------------------------------
    | TUKAR ROLE
    |--------------------------------------------------------------------------
    */

    Route::post(
        '/switch-role',
        [AuthController::class, 'switchRole']
    )->name('switch.role');


    /*
    |--------------------------------------------------------------------------
    | PROFIL PENGGUNA
    |--------------------------------------------------------------------------
    */

    Route::prefix('profil')
        ->name('profile.')
        ->group(function () {

            Route::get(
                '/',
                [ProfileController::class, 'edit']
            )->name('edit');

            Route::put(
                '/',
                [ProfileController::class, 'update']
            )->name('update');

            Route::put(
                '/kata-laluan',
                [ProfileController::class, 'updatePassword']
            )->name('password');

            // Tandatangan untuk surat yang diluluskan / dihantar (disimpan secara peribadi)
            Route::put('/tandatangan', [ProfileController::class, 'updateTandatangan'])->name('tandatangan');
            Route::get('/tandatangan/imej', [ProfileController::class, 'imejTandatangan'])->name('tandatangan.imej');
        });


    /*
    |--------------------------------------------------------------------------
    | MAKLUMAT SURAU (PENTADBIR SURAU)
    |--------------------------------------------------------------------------
    | Kemaskini terus rekod rasmi surau (jadual suraus) tanpa kelulusan.
    */

    Route::middleware(['role:surau', 'surau.maklumat.lengkap'])->group(function () {

        Route::get('/surau/maklumat', [SurauMaklumatController::class, 'edit'])
            ->name('surau.maklumat.edit');

        Route::put('/surau/maklumat', [SurauMaklumatController::class, 'update'])
            ->name('surau.maklumat.update');

        Route::get('/surau/jawatankuasa', [SurauJawatankuasaController::class, 'edit'])
            ->name('surau.jawatankuasa.edit');

        Route::put('/surau/jawatankuasa', [SurauJawatankuasaController::class, 'update'])
            ->name('surau.jawatankuasa.update');

        // Mesyuarat Agung Tahunan (AGM) mengikut sesi
        Route::get('/surau/agm', [SurauAgmController::class, 'index'])->name('surau.agm.index');
        Route::get('/surau/agm/rekod', [SurauAgmController::class, 'create'])->name('surau.agm.create');
        Route::post('/surau/agm', [SurauAgmController::class, 'store'])->name('surau.agm.store');
        Route::get('/surau/agm/{mesyuarat}/kemaskini', [SurauAgmController::class, 'edit'])->name('surau.agm.edit');
        Route::put('/surau/agm/{mesyuarat}', [SurauAgmController::class, 'update'])->name('surau.agm.update');
        Route::delete('/surau/agm/{mesyuarat}', [SurauAgmController::class, 'destroy'])->name('surau.agm.destroy');
        Route::delete('/surau/agm-sesi/{sesi}', [SurauAgmController::class, 'destroySesi'])->name('surau.agm.sesi.destroy');

        // Jemputan mesyuarat AGM (e-mel oleh sistem)
        Route::get('/surau/agm/{mesyuarat}/jemputan', [SurauJemputanAgmController::class, 'index'])->name('surau.agm.jemputan.index');
        Route::post('/surau/agm/{mesyuarat}/jemputan', [SurauJemputanAgmController::class, 'store'])->name('surau.agm.jemputan.store');
        Route::post('/surau/agm/{mesyuarat}/jemputan/import-ajk', [SurauJemputanAgmController::class, 'importAjk'])->name('surau.agm.jemputan.importAjk');
        Route::post('/surau/agm/{mesyuarat}/jemputan/import-jawi', [SurauJemputanAgmController::class, 'importJawi'])->name('surau.agm.jemputan.importJawi');
        Route::post('/surau/agm/{mesyuarat}/jemputan/hantar', [SurauJemputanAgmController::class, 'hantarPukal'])->name('surau.agm.jemputan.hantarPukal');
        Route::post('/surau/agm/{mesyuarat}/jemputan/{jemputan}/hantar', [SurauJemputanAgmController::class, 'hantar'])->name('surau.agm.jemputan.hantar');
        Route::delete('/surau/agm/{mesyuarat}/jemputan/{jemputan}', [SurauJemputanAgmController::class, 'destroy'])->name('surau.agm.jemputan.destroy');

        // Kehadiran mesyuarat AGM
        Route::get('/surau/agm/{mesyuarat}/kehadiran', [SurauKehadiranAgmController::class, 'index'])->name('surau.agm.kehadiran.index');
        Route::post('/surau/agm/{mesyuarat}/kehadiran', [SurauKehadiranAgmController::class, 'store'])->name('surau.agm.kehadiran.store');
        Route::post('/surau/agm/{mesyuarat}/kehadiran/jemputan', [SurauKehadiranAgmController::class, 'storeDariJemputan'])->name('surau.agm.kehadiran.dariJemputan');
        Route::post('/surau/agm/{mesyuarat}/kehadiran/ajk-penaja', [SurauKehadiranAgmController::class, 'storeDariAjk'])->name('surau.agm.kehadiran.dariAjk');
        Route::delete('/surau/agm/{mesyuarat}/kehadiran/{kehadiran}', [SurauKehadiranAgmController::class, 'destroy'])->name('surau.agm.kehadiran.destroy');

        // Keputusan mesyuarat AGM (minit, laporan kewangan, AJK & Pentadbir Surau)
        Route::get('/surau/agm/{mesyuarat}/keputusan', [SurauKeputusanAgmController::class, 'index'])->name('surau.agm.keputusan.index');
        Route::post('/surau/agm/{mesyuarat}/keputusan/dokumen', [SurauKeputusanAgmController::class, 'dokumen'])->name('surau.agm.keputusan.dokumen');
        Route::post('/surau/agm/{mesyuarat}/keputusan/pentadbir', [SurauKeputusanAgmController::class, 'pentadbir'])->name('surau.agm.keputusan.pentadbir');
        Route::post('/surau/agm/{mesyuarat}/keputusan/jana-laporan-kewangan', [SurauKeputusanAgmController::class, 'janaLaporanKewangan'])->name('surau.agm.keputusan.jana_laporan_kewangan');

        // Langkah 5: Status Pengesahan JAWI (serah tugas pentadbir dimulakan selepas disahkan)
        Route::get('/surau/agm/{mesyuarat}/pengesahan', [SurauPengesahanAgmController::class, 'index'])->name('surau.agm.pengesahan.index');
        Route::post('/surau/agm/{mesyuarat}/pengesahan', [SurauPengesahanAgmController::class, 'hantar'])->name('surau.agm.pengesahan.hantar');
        Route::post('/surau/agm/{mesyuarat}/pengesahan/serah-tugas/hantar-semula', [SurauPengesahanAgmController::class, 'hantarSemulaSerahTugas'])->name('surau.agm.pengesahan.hantarSemulaSerahTugas');
        Route::post('/surau/agm/{mesyuarat}/pengesahan/pilih-semula', [SurauPengesahanAgmController::class, 'pilihSemula'])->name('surau.agm.pengesahan.pilihSemula');
        Route::get('/surau/agm/{mesyuarat}/pengesahan/surat-pentauliahan', [SurauPengesahanAgmController::class, 'suratPentauliahan'])->name('surau.agm.pengesahan.surat');

        // Tukar surau aktif (pengguna yang mentadbir beberapa surau)
        Route::post('/surau/pilih/{surau}', [SurauJawatankuasaController::class, 'pilih'])
            ->name('surau.pilih');
    });

    /*
    |--------------------------------------------------------------------------
    | MODUL KEWANGAN & BUKU TUNAI (BENDAHARI & PENTADBIR SURAU)
    |--------------------------------------------------------------------------
    */
    /*
    |--------------------------------------------------------------------------
    | MODUL KEWANGAN & BUKU TUNAI (BENDAHARI & PENTADBIR SURAU) - ASAL
    |--------------------------------------------------------------------------
    */
    Route::middleware(['role:surau,bendahari', 'surau.maklumat.lengkap'])->group(function () {
        Route::get('/surau/kewangan', [KewanganBendahariController::class, 'index'])->name('surau.kewangan.index');
        Route::post('/surau/kewangan/transaksi', [KewanganBendahariController::class, 'storeTransaksi'])->name('surau.kewangan.transaksi.store');
        Route::delete('/surau/kewangan/transaksi/{transaksi}', [KewanganBendahariController::class, 'destroyTransaksi'])->name('surau.kewangan.transaksi.destroy');
        Route::post('/surau/kewangan/penyata-bank', [KewanganBendahariController::class, 'uploadPenyataBank'])->name('surau.kewangan.penyata_bank.upload');
        Route::delete('/surau/kewangan/penyata-bank/{penyataBank}', [KewanganBendahariController::class, 'destroyPenyataBank'])->name('surau.kewangan.penyata_bank.destroy');
        Route::post('/surau/kewangan/aliran/hantar', [KewanganBendahariController::class, 'hantarAliranTunai'])->name('surau.kewangan.aliran.hantar');
        Route::get('/surau/kewangan/aliran/{bulan}/pdf', [KewanganBendahariController::class, 'cetakAliranBulananPdf'])->name('surau.kewangan.aliran.pdf');
        Route::post('/surau/kewangan/penyata/{mesyuarat}/hantar', [KewanganBendahariController::class, 'hantarPenyataTahunan'])->name('surau.kewangan.penyata.hantar');
    });

    /*
    |--------------------------------------------------------------------------
    | MODUL PUSAT KEWANGAN PINTAR V2 (HARIAN, BULANAN, TAHUNAN) - BAHARU
    |--------------------------------------------------------------------------
    */
    Route::middleware(['role:surau,bendahari', 'surau.maklumat.lengkap'])->prefix('surau/kewangan-v2')->name('surau.kewangan_v2.')->group(function () {
        Route::get('/', [KewanganPintarController::class, 'index'])->name('index');
        Route::get('/tahunan', [KewanganPintarController::class, 'senaraiTahunan'])->name('tahunan.index');
        Route::get('/tahunan/{tahun}', [KewanganPintarController::class, 'showTahunan'])->name('tahunan.show');
        Route::get('/tahunan/{tahun}/lejar', [KewanganPintarController::class, 'lejarTahunan'])->name('tahunan.lejar');
        Route::post('/tetapan', [KewanganPintarController::class, 'simpanTetapan'])->name('tetapan.store');
        Route::delete('/tetapan/{tahun}', [KewanganPintarController::class, 'padamTetapan'])->name('tetapan.destroy');
        Route::post('/akaun-bank', [KewanganPintarController::class, 'updateAkaunBank'])->name('bank.update');
        Route::post('/transaksi', [KewanganPintarController::class, 'storeTransaksi'])->name('transaksi.store');
        Route::put('/transaksi/{transaksi}', [KewanganPintarController::class, 'updateTransaksi'])->name('transaksi.update');
        Route::delete('/transaksi/{transaksi}', [KewanganPintarController::class, 'destroyTransaksi'])->name('transaksi.destroy');
        Route::post('/penyata-bank', [KewanganPintarController::class, 'uploadPenyataBank'])->name('penyata_bank.upload');
        Route::delete('/penyata-bank/{bulan}', [KewanganPintarController::class, 'deletePenyataBank'])->name('penyata_bank.destroy');
        Route::post('/aliran/hantar', [KewanganPintarController::class, 'hantarSemakanBulanan'])->name('aliran.hantar');
        Route::post('/penyata/hantar', [KewanganPintarController::class, 'hantarPenyataTahunan'])->name('penyata.hantar');
    });

    // Laluan Akses Dokumen PDF Kewangan V2 (Dibenarkan untuk Bendahari, Pengerusi & Pemeriksa)
    Route::middleware(['role:surau,bendahari,pengerusi,pemeriksa', 'surau.maklumat.lengkap'])->prefix('surau/kewangan-v2')->name('surau.kewangan_v2.')->group(function () {
        Route::get('/aliran/{bulan}/pdf', [KewanganPintarController::class, 'cetakAliranPdf'])->name('aliran.pdf');
        Route::get('/penyata/pdf', [KewanganPintarController::class, 'cetakPenyataTahunanPdf'])->name('penyata.pdf');
    });

    Route::middleware(['role:surau,bendahari,pengerusi,pemeriksa', 'surau.maklumat.lengkap'])->group(function () {
        Route::get('/surau/kewangan/penyata-bank/{penyataBank}/fail', [KewanganBendahariController::class, 'muatTurunPenyataBank'])->name('surau.kewangan.penyata_bank.download');
        Route::get('/surau/kewangan/penyata/pdf', [KewanganBendahariController::class, 'cetakPenyataTahunan'])->name('surau.kewangan.penyata.pdf_tahunan');
        Route::get('/surau/kewangan/penyata/{mesyuarat}/pdf', [KewanganBendahariController::class, 'cetakPenyataTahunan'])->name('surau.kewangan.penyata.pdf');
    });

    /*
    |--------------------------------------------------------------------------
    | MODUL PENGESAHAN PENGERUSI SURAU
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:pengerusi')->prefix('pengerusi')->name('pengerusi.')->group(function () {
        Route::get('/dashboard', [PengesahanPengerusiController::class, 'index'])->name('dashboard');
        Route::get('/pengesahan', [PengesahanPengerusiController::class, 'pengesahanIndex'])->name('pengesahan.index');
        Route::get('/aliran/{bulan}', [PengesahanPengerusiController::class, 'showAliranTunai'])->name('aliran.show');
        Route::post('/aliran/{bulan}/sahkan', [PengesahanPengerusiController::class, 'sahkanAliranTunai'])->name('aliran.sahkan');
        Route::post('/aliran/{bulan}/kuiri', [PengesahanPengerusiController::class, 'kuiriAliranTunai'])->name('aliran.kuiri');
        Route::get('/penyata/{mesyuarat}', [PengesahanPengerusiController::class, 'showPenyataTahunan'])->name('penyata.show');
        Route::post('/penyata/{mesyuarat}/sahkan', [PengesahanPengerusiController::class, 'sahkanPenyataTahunan'])->name('penyata.sahkan');
        Route::post('/penyata/{mesyuarat}/kuiri', [PengesahanPengerusiController::class, 'kuiriPenyataTahunan'])->name('penyata.kuiri');

        // Pengesahan V2 Aliran Tunai & Penyata Tahunan Pengerusi
        Route::get('/aliran-v2/{bulan}', [PengesahanPengerusiV2Controller::class, 'showAliran'])->name('aliran_v2.show');
        Route::post('/aliran-v2/{bulan}/sahkan', [PengesahanPengerusiV2Controller::class, 'sahkanAliran'])->name('aliran_v2.sahkan');
        Route::post('/aliran-v2/{bulan}/kuiri', [PengesahanPengerusiV2Controller::class, 'kuiriAliran'])->name('aliran_v2.kuiri');
        Route::get('/penyata-v2/{tahun}', [PengesahanPengerusiV2Controller::class, 'showPenyata'])->name('penyata_v2.show');
        Route::post('/penyata-v2/{tahun}/sahkan', [PengesahanPengerusiV2Controller::class, 'sahkanPenyata'])->name('penyata_v2.sahkan');
        Route::post('/penyata-v2/{tahun}/kuiri', [PengesahanPengerusiV2Controller::class, 'kuiriPenyata'])->name('penyata_v2.kuiri');
    });

    /*
    |--------------------------------------------------------------------------
    | MODUL PENGAUDITAN DWI-PEMERIKSA KIRA-KIRA
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:pemeriksa')->prefix('pemeriksa')->name('pemeriksa.')->group(function () {
        Route::get('/dashboard', [AuditKewanganV2Controller::class, 'dashboard'])->name('dashboard');
        Route::get('/audit', [AuditKewanganController::class, 'auditIndex'])->name('audit.index');
        Route::get('/audit/{mesyuarat}', [AuditKewanganController::class, 'auditShow'])->name('audit.show');
        Route::post('/audit/{mesyuarat}/peraku', [AuditKewanganController::class, 'peraku'])->name('audit.peraku');
        Route::post('/audit/{mesyuarat}/kuiri', [AuditKewanganController::class, 'kuiri'])->name('audit.kuiri');

        // Audit V2 Pemeriksa Kira-Kira
        Route::get('/audit-v2', [AuditKewanganV2Controller::class, 'index'])->name('audit_v2.index');
        Route::get('/audit-v2/{tahun}', [AuditKewanganV2Controller::class, 'show'])->name('audit_v2.show');
        Route::post('/audit-v2/{tahun}/peraku', [AuditKewanganV2Controller::class, 'perakukan'])->name('audit_v2.peraku');
        Route::post('/audit-v2/{tahun}/kuiri', [AuditKewanganV2Controller::class, 'kuiri'])->name('audit_v2.kuiri');
    });

    /*
    |--------------------------------------------------------------------------
    | KEMASKINI MAKLUMAT SURAU (PENTADBIR SURAU)
    |--------------------------------------------------------------------------
    | Draf kemaskini tidak mengubah rekod yang telah diluluskan. Ia hanya
    | menjadi rekod rasmi selepas dihantar & diluluskan semula.
    */

    Route::prefix('surau/kemaskini')
        ->middleware(['role:surau', 'surau.maklumat.lengkap'])
        ->name('surau.kemaskini.')
        ->group(function () {

            Route::post(
                '/',
                [SurauKemaskiniController::class, 'start']
            )->name('start');

            Route::get(
                '/{id}',
                [SurauKemaskiniController::class, 'edit']
            )->name('edit');

            Route::post(
                '/{id}',
                [SurauKemaskiniController::class, 'update']
            )->name('update');

            Route::delete(
                '/{id}',
                [SurauKemaskiniController::class, 'destroy']
            )->name('destroy');
        });


    /*
    |--------------------------------------------------------------------------
    | 2FA
    |--------------------------------------------------------------------------
    */

    Route::prefix('2fa')
        ->name('2fa.')
        ->group(function () {

            Route::get(
                '/verify',
                [AuthController::class, 'show2faForm']
            )->name('index');

            Route::post(
                '/verify',
                [AuthController::class, 'verify2fa']
            )->name('verify');

            Route::get(
                '/setup',
                [AuthController::class, 'setup2fa']
            )->name('setup');

            Route::post(
                '/enable',
                [AuthController::class, 'enable2fa']
            )->name('enable');
        });


    /*
    |--------------------------------------------------------------------------
    | 6. ADMIN
    |--------------------------------------------------------------------------
    */

    Route::prefix('admin')
        ->name('admin.')
        ->group(function () {

            /*
            |--------------------------------------------------------------------------
            | AUDIT TRAIL
            |--------------------------------------------------------------------------
            */

            Route::get(
                '/audit-trail',
                [AuditLogController::class, 'index']
            )->middleware('role:admin')->name('audit-logs.index');


            /*
            |--------------------------------------------------------------------------
            | PENGURUSAN USER
            |--------------------------------------------------------------------------
            */

            Route::prefix('users')
                ->middleware('role:admin')
                ->name('users.')
                ->group(function () {

                    Route::get(
                        '/',
                        [UserController::class, 'index']
                    )->name('index');

                    Route::post(
                        '/',
                        [UserController::class, 'store']
                    )->name('store');

                    Route::put(
                        '/{user}',
                        [UserController::class, 'update']
                    )->name('update');

                    Route::patch(
                        '/{user}/toggle-status',
                        [UserController::class, 'toggleStatus']
                    )->name('toggleStatus');
                });


            /*
            |--------------------------------------------------------------------------
            | SEMAKAN PERMOHONAN
            | Pentadbir Sistem & Pentadbir JAWI
            |--------------------------------------------------------------------------
            */

            Route::prefix('permohonan')
                ->middleware('role:admin,jawi')
                ->name('permohonan.')
                ->group(function () {

                    Route::get(
                        '/',
                        [AdminPermohonanController::class, 'index']
                    )->name('index');

                    Route::get(
                        '/{id}',
                        [AdminPermohonanController::class, 'show']
                    )->name('show');

                    Route::put(
                        '/{id}/status',
                        [AdminPermohonanController::class, 'updateStatus']
                    )->name('updateStatus');

                    Route::post(
                        '/{id}/sahkan',
                        [PermohonanController::class, 'sahkanPermohonan']
                    )->name('sahkan');

                    Route::put(
                        '/minit/{minitId}/sahkan',
                        [AdminPermohonanController::class, 'sahkanMinit']
                    )->name('sahkanMinit');
                });


            /*
            |--------------------------------------------------------------------------
            | UPLOAD MINIT MESYUARAT
            |--------------------------------------------------------------------------
            */

            Route::post(
                '/minit-mesyuarat/upload',
                [AdminPermohonanController::class, 'uploadMinit']
            )->middleware(['role:surau', 'surau.maklumat.lengkap'])->name('minit.upload');


            /*
            |--------------------------------------------------------------------------
            | 7. PENTADBIR MASJID
            |--------------------------------------------------------------------------
            |
            | URL:
            | /admin/masjid/...
            |
            | Route name:
            | admin.masjid....
            |
            |--------------------------------------------------------------------------
            */

            Route::prefix('masjid')
                ->middleware('role:masjid')
                ->name('masjid.')
                ->group(function () {

                    /*
                    |--------------------------------------------------------------------------
                    | DASHBOARD MASJID
                    |--------------------------------------------------------------------------
                    |
                    | URL:
                    | /admin/masjid/dashboard
                    |
                    | Name:
                    | admin.masjid.dashboard
                    |--------------------------------------------------------------------------
                    */

                    Route::get(
                        '/dashboard',
                        [MasjidDashboardController::class, 'index']
                    )->name('dashboard');


                    /*
                    |--------------------------------------------------------------------------
                    | SENARAI PENGESAHAN
                    |--------------------------------------------------------------------------
                    |
                    | URL:
                    | /admin/masjid/pengesahan
                    |
                    | Name:
                    | admin.masjid.pengesahan.index
                    |--------------------------------------------------------------------------
                    */

                    Route::get(
                        '/pengesahan',
                        [PengesahanController::class, 'index']
                    )->name('pengesahan.index');


                    /*
                    |--------------------------------------------------------------------------
                    | DETAIL PERMOHONAN
                    |--------------------------------------------------------------------------
                    |
                    | URL:
                    | /admin/masjid/pengesahan/{id}
                    |
                    | Name:
                    | admin.masjid.pengesahan.show
                    |--------------------------------------------------------------------------
                    */

                    Route::get(
                        '/pengesahan/{id}',
                        [PengesahanController::class, 'show']
                    )->name('pengesahan.show');


                    /*
                    |--------------------------------------------------------------------------
                    | SAHKAN
                    |--------------------------------------------------------------------------
                    |
                    | URL:
                    | /admin/masjid/pengesahan/{id}/sahkan
                    |
                    | Name:
                    | admin.masjid.pengesahan.sahkan
                    |--------------------------------------------------------------------------
                    */

                    Route::post(
                        '/pengesahan/{id}/sahkan',
                        [PengesahanController::class, 'sahkan']
                    )->name('pengesahan.sahkan');


                    /*
                    |--------------------------------------------------------------------------
                    | TOLAK
                    |--------------------------------------------------------------------------
                    |
                    | URL:
                    | /admin/masjid/pengesahan/{id}/tolak
                    |
                    | Name:
                    | admin.masjid.pengesahan.tolak
                    |--------------------------------------------------------------------------
                    */

                    Route::post(
                        '/pengesahan/{id}/tolak',
                        [PengesahanController::class, 'tolak']
                    )->name('pengesahan.tolak');

                });

            


            /*
            |--------------------------------------------------------------------------
            | 8. PENTADBIR JAWI
            |--------------------------------------------------------------------------
            |
            | URL:
            | /admin/jawi/pengesahan
            |
            | Pentadbir JAWI boleh melihat SEMUA permohonan
            | dan status setiap peringkat pengesahan.
            |
            |--------------------------------------------------------------------------
            */

            Route::prefix('jawi')
                ->middleware('role:jawi')
                ->name('jawi.')
                ->group(function () {

                /*
                |--------------------------------------------------------------------------
                | SENARAI SEMUA PERMOHONAN
                |--------------------------------------------------------------------------
                */

                Route::get(
                    '/pengesahan',
                    [JawiPengesahanController::class, 'index']
                )->name('pengesahan.index');


                /*
                |--------------------------------------------------------------------------
                | DETAIL PERMOHONAN
                |--------------------------------------------------------------------------
                */

                Route::get(
                    '/pengesahan/{id}',
                    [JawiPengesahanController::class, 'show']
                )->name('pengesahan.show');

                Route::get(
                    '/pengesahan/{id}/cetak',
                    [JawiPengesahanController::class, 'cetakPermohonan']
                )->name('pengesahan.cetak');

                /*
                |--------------------------------------------------------------------------
                | SAHKAN / TOLAK MINIT MESYUARAT
                |--------------------------------------------------------------------------
                |
                | URL:
                | /admin/jawi/pengesahan/minit/{minitId}/sahkan
                |
                | Name:
                | admin.jawi.pengesahan.sahkanMinit
                |
                */

                Route::put(
                    '/pengesahan/minit/{minitId}/sahkan',
                    [JawiPengesahanController::class, 'sahkanMinit']
                )->name('pengesahan.sahkanMinit');


                /*
                |--------------------------------------------------------------------------
                | KEMASKINI / SIMPAN KEPUTUSAN JAWI
                |--------------------------------------------------------------------------
                */

                Route::put(
                    '/pengesahan/{id}/status',
                    [JawiPengesahanController::class, 'updateStatus']
                )->name('pengesahan.updateStatus');

                Route::put(
                    '/pengesahan/{id}/semak-dokumen',
                    [JawiPengesahanController::class, 'semakDokumen']
                )->name('pengesahan.semakDokumen');


                /*
                |--------------------------------------------------------------------------
                | TETAPKAN TEMUJANJI
                |--------------------------------------------------------------------------
                */

                Route::post(
                    '/pengesahan/{id}/temujanji',
                    [JawiPengesahanController::class, 'tetapkanTemujanji']
                )->name('pengesahan.temujanji');

                // Senarai & pendaftaran surau sedia ada
                Route::get('/surau', [JawiSurauController::class, 'index'])->name('surau.index');
                Route::get('/surau/daftar', [JawiSurauController::class, 'create'])->name('surau.create');
                Route::post('/surau', [JawiSurauController::class, 'store'])->name('surau.store');
                Route::get('/surau/{surau}', [JawiSurauController::class, 'show'])->name('surau.show');

                // Pengesahan Keputusan Mesyuarat AGM surau (minit, AJK, pentadbir / laporan kewangan)
                Route::get('/agm', [JawiPengesahanAgmController::class, 'index'])->name('agm.index');
                Route::get('/agm/{mesyuarat}', [JawiPengesahanAgmController::class, 'show'])->name('agm.show');
                Route::post('/agm/{mesyuarat}/keputusan', [JawiPengesahanAgmController::class, 'putuskan'])->name('agm.putuskan');
                Route::get('/agm/{mesyuarat}/surat-pentauliahan', [JawiPengesahanAgmController::class, 'suratPentauliahan'])->name('agm.surat');

                // Tetapan surat (kepala surat, no. rujukan fail, salinan kepada)
                Route::get('/tetapan-surat', [JawiTetapanSuratController::class, 'edit'])->name('tetapan-surat.edit');
                Route::put('/tetapan-surat', [JawiTetapanSuratController::class, 'update'])->name('tetapan-surat.update');

                // Keputusan akhir selepas lawatan tapak (menggantikan Pentadbir Zon)
                Route::put(
                    '/pengesahan/{id}/keputusan-akhir',
                    [JawiPengesahanController::class, 'keputusanAkhir']
                )->name('pengesahan.keputusanAkhir');

                Route::post(
                    '/pengesahan/{id}/sahkan',
                    [JawiPengesahanController::class, 'sahkan']
                )->name('pengesahan.sahkan');

                Route::post(
                    '/pengesahan/{id}/tolak',
                    [JawiPengesahanController::class, 'tolak']
                )->name('pengesahan.tolak');

            });

        });

});
