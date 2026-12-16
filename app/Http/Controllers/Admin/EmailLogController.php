<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EmailLog;
use Illuminate\Http\Request;

class EmailLogController extends Controller
{
    /**
     * Senarai Log Penghantaran E-Mel Sistem.
     */
    public function index(Request $request)
    {
        $query = EmailLog::with('application');

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('to_email', 'like', "%{$search}%")
                  ->orWhere('subject', 'like', "%{$search}%")
                  ->orWhere('mail_type', 'like', "%{$search}%")
                  ->orWhere('error_message', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status') && in_array($request->input('status'), ['SENT', 'FAILED'], true)) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('mail_type')) {
            $query->where('mail_type', $request->input('mail_type'));
        }

        $perPage = (int) $request->input('per_page', 15);
        if (!in_array($perPage, [15, 30, 50, 100], true)) {
            $perPage = 15;
        }

        $logs = $query->latest()->paginate($perPage)->withQueryString();

        $summary = [
            'total'  => EmailLog::count(),
            'sent'   => EmailLog::where('status', 'SENT')->count(),
            'failed' => EmailLog::where('status', 'FAILED')->count(),
        ];

        $mailTypes = EmailLog::select('mail_type')
            ->distinct()
            ->orderBy('mail_type')
            ->pluck('mail_type');

        return view('admin.email_logs.index', compact('logs', 'summary', 'mailTypes'));
    }
}
