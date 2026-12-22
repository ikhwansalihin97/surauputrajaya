<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use App\Models\User;

use App\Http\Controllers\PortalController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\PermohonanController;
use App\Http\Controllers\AdminPermohonanController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ActivationController;
use App\Http\Controllers\AgmKehadiranAwamController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\ProfileController;

use App\Http\Controllers\Masjid\PengesahanController;
use App\Http\Controllers\Admin\MasjidDashboardController;
use App\Http\Controllers\Admin\RujukanController;
use App\Http\Controllers\Admin\EmailLogController;
use App\Http\Controllers\Admin\TetapanSistemController;
use App\Http\Controllers\Admin\KesihatanSistemController;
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
use App\Http\Controllers\Surau\KewanganPintarController;
use App\Http\Controllers\Pengerusi\PengesahanPengerusiController;
use App\Http\Controllers\Pengerusi\PengesahanPengerusiV2Controller;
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

        Route::post('/semak', [PermohonanController::class, 'prosesSemakStatus'])
            ->middleware('throttle:10,1')
            ->name('semak.submit');

        Route::get('/semak/surat-pengesahan-pendaftaran', [PermohonanController::class, 'cetakSuratPengesahanPendaftaran'])
            ->name('semak.surat-pendaftaran');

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

// Mohon semula pautan pengaktifan baharu (layan diri apabila pautan tamat tempoh)
Route::get('/activate-resend', [ActivationController::class, 'showResendForm'])
    ->name('account.activate.resend.form');

Route::post('/activate-resend', [ActivationController::class, 'resend'])
    ->middleware('throttle:5,10')
    ->name('account.activate.resend.send');

// Paparkan borang penetapan kata laluan
Route::get('/activate/{token}', [ActivationController::class, 'showForm'])
    ->middleware('throttle:10,1')
    ->name('account.activate');

// Proses simpan kata laluan & aktifkan akaun
Route::post('/activate/{token}', [ActivationController::class, 'setPassword'])
    ->middleware('throttle:10,1')
    ->name('account.activate.set');

// Pendaftaran kehadiran awam AGM melalui Kod QR / pautan unik (tanpa log masuk)
Route::get('/agm/kehadiran/{token}', [AgmKehadiranAwamController::class, 'show'])
    ->name('agm.kehadiran.awam.show');

Route::post('/agm/kehadiran/{token}', [AgmKehadiranAwamController::class, 'store'])
    ->middleware('throttle:30,1')
    ->name('agm.kehadiran.awam.store');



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

    Route::get('/lupa-kata-laluan', [PasswordResetController::class, 'showForgotForm'])
        ->name('password.request');

    Route::post('/lupa-kata-laluan', [PasswordResetController::class, 'sendResetLink'])
        ->middleware('throttle:5,1')
        ->name('password.email');

    Route::get('/tetapkan-semula-kata-laluan/{token}', [PasswordResetController::class, 'showResetForm'])
        ->name('password.reset');

    Route::post('/tetapkan-semula-kata-laluan', [PasswordResetController::class, 'resetPassword'])
        ->middleware('throttle:5,1')
        ->name('password.update');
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

    // Pusat Laporan Bersepadu Mengikut Peranan Aktif
    Route::get('/laporan', [LaporanController::class, 'index'])->middleware('surau.maklumat.lengkap')->name('laporan.index');
    Route::get('/laporan/senarai/{bahagian}/pdf', [LaporanController::class, 'cetakSenaraiPdf'])->middleware('surau.maklumat.lengkap')->name('laporan.senarai.pdf');
    Route::get('/laporan/senarai/{bahagian}/excel', [LaporanController::class, 'eksportSenaraiExcel'])->middleware('surau.maklumat.lengkap')->name('laporan.senarai.excel');
    Route::get('/laporan/permohonan/{application}/pdf', [LaporanController::class, 'cetakPermohonan'])->name('laporan.permohonan.pdf');
    Route::get('/laporan/permohonan/{application}/surat-pengesahan-pendaftaran', [LaporanController::class, 'cetakSuratPengesahanPendaftaran'])->name('laporan.permohonan.surat-pendaftaran');
    Route::get('/laporan/agm/{mesyuarat}/surat-pentauliahan', [LaporanController::class, 'cetakSuratTauliah'])->name('laporan.agm.surat');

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

    // Muat turun salinan surat pendaftaran lama JAWI (terkawal mengikut peranan: JAWI/Admin, Masjid Kariah, Surau sendiri)
    Route::get('/surau/{surau}/surat-pendaftaran-lama', [JawiSurauController::class, 'muatTurunSuratLama'])
        ->name('surau.surat-pendaftaran-lama');

    // Muat turun salinan surat pentauliahan AJK sedia ada (bawa ke hadapan) - terkawal mengikut peranan
    Route::get('/surau/agm/{mesyuarat}/surat-pentauliahan-lama', [SurauJawatankuasaController::class, 'muatTurunSuratPentauliahanLama'])
        ->name('surau.agm.surat-pentauliahan-lama');

    Route::middleware(['role:surau', 'surau.maklumat.lengkap'])->group(function () {

        Route::get('/surau/maklumat', [SurauMaklumatController::class, 'edit'])
            ->name('surau.maklumat.edit');

        Route::put('/surau/maklumat', [SurauMaklumatController::class, 'update'])
            ->name('surau.maklumat.update');

        Route::get('/surau/jawatankuasa', [SurauJawatankuasaController::class, 'edit'])
            ->name('surau.jawatankuasa.edit');

        Route::put('/surau/jawatankuasa', [SurauJawatankuasaController::class, 'update'])
            ->name('surau.jawatankuasa.update');

        Route::post('/surau/jawatankuasa/sedia-ada', [SurauJawatankuasaController::class, 'storeSediaAda'])
            ->name('surau.jawatankuasa.sedia-ada.store');

        // Mesyuarat Agung Tahunan (AGM) mengikut sesi
        Route::get('/surau/agm', [SurauAgmController::class, 'index'])->name('surau.agm.index');
        Route::get('/surau/agm/rekod', [SurauAgmController::class, 'create'])->name('surau.agm.create');
        Route::post('/surau/agm', [SurauAgmController::class, 'store'])->name('surau.agm.store');
        Route::get('/surau/agm/{mesyuarat}/kemaskini', [SurauAgmController::class, 'edit'])->name('surau.agm.edit');
        Route::put('/surau/agm/{mesyuarat}', [SurauAgmController::class, 'update'])->name('surau.agm.update');
        Route::delete('/surau/agm/{mesyuarat}', [SurauAgmController::class, 'destroy'])->name('surau.agm.destroy');
        Route::delete('/surau/agm-sesi/{sesi}', [SurauAgmController::class, 'destroySesi'])->name('surau.agm.sesi.destroy');

        // Jemputan mesyuarat AGM (e-mel oleh sistem + surat panggilan umum)
        Route::get('/surau/agm/{mesyuarat}/jemputan', [SurauJemputanAgmController::class, 'index'])->name('surau.agm.jemputan.index');
        Route::get('/surau/agm/{mesyuarat}/jemputan/surat-umum', [SurauJemputanAgmController::class, 'suratUmum'])->name('surau.agm.jemputan.suratUmum');
        Route::post('/surau/agm/{mesyuarat}/jemputan', [SurauJemputanAgmController::class, 'store'])->name('surau.agm.jemputan.store');
        Route::post('/surau/agm/{mesyuarat}/jemputan/import-ajk', [SurauJemputanAgmController::class, 'importAjk'])->name('surau.agm.jemputan.importAjk');
        Route::post('/surau/agm/{mesyuarat}/jemputan/import-jawi', [SurauJemputanAgmController::class, 'importJawi'])->name('surau.agm.jemputan.importJawi');
        Route::post('/surau/agm/{mesyuarat}/jemputan/hantar', [SurauJemputanAgmController::class, 'hantarPukal'])->name('surau.agm.jemputan.hantarPukal');
        Route::post('/surau/agm/{mesyuarat}/jemputan/{jemputan}/hantar', [SurauJemputanAgmController::class, 'hantar'])->name('surau.agm.jemputan.hantar');
        Route::delete('/surau/agm/{mesyuarat}/jemputan/{jemputan}', [SurauJemputanAgmController::class, 'destroy'])->name('surau.agm.jemputan.destroy');

        // Kehadiran mesyuarat AGM (manual + jemputan + AJK + QR awam + import Excel/CSV)
        Route::get('/surau/agm/{mesyuarat}/kehadiran', [SurauKehadiranAgmController::class, 'index'])->name('surau.agm.kehadiran.index');
        Route::post('/surau/agm/{mesyuarat}/kehadiran', [SurauKehadiranAgmController::class, 'store'])->name('surau.agm.kehadiran.store');
        Route::post('/surau/agm/{mesyuarat}/kehadiran/jemputan', [SurauKehadiranAgmController::class, 'storeDariJemputan'])->name('surau.agm.kehadiran.dariJemputan');
        Route::post('/surau/agm/{mesyuarat}/kehadiran/ajk-penaja', [SurauKehadiranAgmController::class, 'storeDariAjk'])->name('surau.agm.kehadiran.dariAjk');
        Route::post('/surau/agm/{mesyuarat}/kehadiran/qr-toggle', [SurauKehadiranAgmController::class, 'toggleQr'])->name('surau.agm.kehadiran.qrToggle');
        Route::get('/surau/agm/{mesyuarat}/kehadiran/poster-qr', [SurauKehadiranAgmController::class, 'posterQr'])->name('surau.agm.kehadiran.posterQr');
        Route::post('/surau/agm/{mesyuarat}/kehadiran/import', [SurauKehadiranAgmController::class, 'importFail'])->name('surau.agm.kehadiran.import');
        Route::get('/surau/agm/{mesyuarat}/kehadiran/templat/{format}', [SurauKehadiranAgmController::class, 'muatTurunTemplat'])
            ->whereIn('format', ['xlsx', 'csv'])
            ->name('surau.agm.kehadiran.templat');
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

    /*
    |--------------------------------------------------------------------------
    | MODUL PENGESAHAN PENGERUSI SURAU
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:pengerusi')->prefix('pengerusi')->name('pengerusi.')->group(function () {
        Route::get('/dashboard', [PengesahanPengerusiController::class, 'index'])->name('dashboard');
        Route::get('/pengesahan', [PengesahanPengerusiController::class, 'pengesahanIndex'])->name('pengesahan.index');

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

                    Route::patch(
                        '/{user}/reset-2fa',
                        [UserController::class, 'reset2fa']
                    )->name('reset2fa');

                    Route::patch(
                        '/{user}/enable-2fa',
                        [UserController::class, 'enable2fa']
                    )->name('enable2fa');

                    Route::post(
                        '/{user}/resend-activation',
                        [UserController::class, 'resendActivation']
                    )->name('resendActivation');
                });


            /*
            |--------------------------------------------------------------------------
            | PENYELENGGARAAN JADUAL RUJUKAN (TABLE LOOKUP)
            |--------------------------------------------------------------------------
            */

            Route::prefix('rujukan')
                ->middleware('role:admin')
                ->name('rujukan.')
                ->group(function () {

                    Route::get('/', [RujukanController::class, 'index'])->name('index');

                    Route::post('/masjid', [RujukanController::class, 'storeMasjid'])->name('masjid.store');
                    Route::put('/masjid/{masjid}', [RujukanController::class, 'updateMasjid'])->name('masjid.update');
                    Route::patch('/masjid/{masjid}/toggle', [RujukanController::class, 'toggleMasjid'])->name('masjid.toggle');

                    Route::post('/agensi', [RujukanController::class, 'storeAgensi'])->name('agensi.store');
                    Route::put('/agensi/{agency}', [RujukanController::class, 'updateAgensi'])->name('agensi.update');
                    Route::patch('/agensi/{agency}/toggle', [RujukanController::class, 'toggleAgensi'])->name('agensi.toggle');

                    Route::post('/jabatan', [RujukanController::class, 'storeJabatan'])->name('jabatan.store');
                    Route::put('/jabatan/{department}', [RujukanController::class, 'updateJabatan'])->name('jabatan.update');
                    Route::patch('/jabatan/{department}/toggle', [RujukanController::class, 'toggleJabatan'])->name('jabatan.toggle');

                    Route::put('/peranan/{role}', [RujukanController::class, 'updatePeranan'])->name('peranan.update');
                });


            /*
            |--------------------------------------------------------------------------
            | LOG E-MEL, TETAPAN PORTAL & KESIHATAN SISTEM
            |--------------------------------------------------------------------------
            */

            Route::middleware('role:admin')->group(function () {

                Route::get('/email-logs', [EmailLogController::class, 'index'])
                    ->name('email-logs.index');

                Route::get('/tetapan', [TetapanSistemController::class, 'index'])
                    ->name('tetapan.index');
                Route::put('/tetapan', [TetapanSistemController::class, 'update'])
                    ->name('tetapan.update');

                Route::get('/kesihatan-sistem', [KesihatanSistemController::class, 'index'])
                    ->name('kesihatan.index');
                Route::post('/kesihatan-sistem/clear-cache', [KesihatanSistemController::class, 'clearCache'])
                    ->name('kesihatan.clearCache');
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
                Route::put('/surau/{surau}/identiti', [JawiSurauController::class, 'updateIdentiti'])->name('surau.update-identiti');
                Route::post('/surau/{surau}/hantar-peringatan', [JawiSurauController::class, 'hantarPeringatan'])->name('surau.hantar-peringatan');

                // Pengesahan Keputusan Mesyuarat AGM surau (minit, AJK, pentadbir / laporan kewangan)
                Route::get('/agm', [JawiPengesahanAgmController::class, 'index'])->name('agm.index');
                Route::get('/agm/{mesyuarat}', [JawiPengesahanAgmController::class, 'show'])->name('agm.show');
                Route::post('/agm/{mesyuarat}/keputusan', [JawiPengesahanAgmController::class, 'putuskan'])->name('agm.putuskan');
                Route::get('/agm/{mesyuarat}/surat-pentauliahan', [JawiPengesahanAgmController::class, 'suratPentauliahan'])->name('agm.surat');

                // Tetapan surat (kepala surat, no. rujukan fail, salinan kepada)
                Route::get('/tetapan-surat', [JawiTetapanSuratController::class, 'edit'])->name('tetapan-surat.edit');
                Route::put('/tetapan-surat', [JawiTetapanSuratController::class, 'update'])->name('tetapan-surat.update');
                Route::get('/tetapan-surat/pratonton-pendaftaran', [JawiTetapanSuratController::class, 'pratontonPendaftaran'])->name('tetapan-surat.pratonton-pendaftaran');
                Route::post('/tetapan-surat/reset-pendaftaran', [JawiTetapanSuratController::class, 'resetPendaftaran'])->name('tetapan-surat.reset-pendaftaran');
                Route::get('/tetapan-surat/pratonton-pentauliahan', [JawiTetapanSuratController::class, 'pratontonPentauliahan'])->name('tetapan-surat.pratonton-pentauliahan');
                Route::post('/tetapan-surat/reset-pentauliahan', [JawiTetapanSuratController::class, 'resetPentauliahan'])->name('tetapan-surat.reset-pentauliahan');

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
