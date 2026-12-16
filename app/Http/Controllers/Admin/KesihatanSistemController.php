<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EmailLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class KesihatanSistemController extends Controller
{
    /**
     * Paparkan status teknikal & utiliti penyelenggaraan selamat sistem.
     */
    public function index()
    {
        // Semak sambungan pangkalan data
        $dbConnected = false;
        $dbDriver = config('database.default');
        $dbName = config("database.connections.{$dbDriver}.database");
        try {
            DB::connection()->getPdo();
            $dbConnected = true;
        } catch (\Throwable $e) {
            $dbConnected = false;
        }

        // Semak queue & sessions
        $pendingJobs = Schema::hasTable('jobs') ? DB::table('jobs')->count() : 0;
        $failedJobs = Schema::hasTable('failed_jobs') ? DB::table('failed_jobs')->count() : 0;
        $activeSessions = Schema::hasTable('sessions') ? DB::table('sessions')->count() : 0;
        $failedEmails = Schema::hasTable('email_logs') ? EmailLog::where('status', 'FAILED')->count() : 0;

        // Saiz fail log Laravel
        $logPath = storage_path('logs/laravel.log');
        $logSizeBytes = file_exists($logPath) ? filesize($logPath) : 0;
        $logSizeFormatted = $this->formatBytes((int) $logSizeBytes);

        // Status symlink storage awam
        $storageLinkExists = file_exists(public_path('storage'));

        $info = [
            'php_version'      => PHP_VERSION,
            'laravel_version'  => app()->version(),
            'app_env'          => config('app.env'),
            'app_debug'        => config('app.debug'),
            'app_timezone'     => config('app.timezone'),
            'db_connected'     => $dbConnected,
            'db_driver'        => $dbDriver,
            'db_name'          => $dbName,
            'mail_mailer'      => config('mail.default'),
            'mail_host'        => config('mail.mailers.' . config('mail.default') . '.host') ?? '—',
            'mail_from'        => config('mail.from.address'),
            'queue_driver'     => config('queue.default'),
            'cache_driver'     => config('cache.default'),
            'session_driver'   => config('session.driver'),
            'pending_jobs'     => $pendingJobs,
            'failed_jobs'      => $failedJobs,
            'active_sessions'  => $activeSessions,
            'failed_emails'    => $failedEmails,
            'log_size'         => $logSizeFormatted,
            'storage_link'     => $storageLinkExists,
        ];

        return view('admin.kesihatan.index', compact('info'));
    }

    /**
     * Bersihkan cache aplikasi & view secara selamat.
     */
    public function clearCache(Request $request)
    {
        Artisan::call('cache:clear');
        Artisan::call('view:clear');

        activity()
            ->useLog('penyelenggaraan_sistem')
            ->causedBy($request->user())
            ->withProperties(['ip_address' => $request->ip()])
            ->log("Pentadbir Sistem '{$request->user()->name}' menjalankan pembersihan cache aplikasi dan templat paparan (view).");

        return redirect()
            ->route('admin.kesihatan.index')
            ->with('success', 'Cache aplikasi dan templat paparan (view) berjaya dibersihkan.');
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes <= 0) {
            return '0 KB';
        }
        $units = ['B', 'KB', 'MB', 'GB'];
        $pow = (int) floor(log($bytes, 1024));
        $pow = min($pow, count($units) - 1);

        return number_format($bytes / (1024 ** $pow), 2) . ' ' . $units[$pow];
    }
}
