<?php

namespace App\Http\Controllers;

use App\Mail\TetapanSemulaKataLaluanMail;
use App\Models\EmailLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class PasswordResetController extends Controller
{
    /**
     * Paparkan borang permintaan tetapan semula kata laluan (Lupa Kata Laluan).
     */
    public function showForgotForm()
    {
        return view('auth.forgot-password');
    }

    /**
     * Hantar pautan tetapan semula kata laluan ke e-mel berdaftar.
     */
    public function sendResetLink(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ], [
            'email.required' => 'Alamat e-mel wajib diisi.',
            'email.email'    => 'Sila masukkan format alamat e-mel yang sah.',
        ]);

        $email = trim(strtolower($validated['email']));
        $user = User::whereRaw('LOWER(email) = ?', [$email])->first();

        // Mesej generik bagi mengelakkan pendedahan kewujudan akaun (account enumeration)
        $genericSuccess = 'Jika alamat e-mel tersebut berdaftar dan aktif dalam sistem, pautan tetapan semula kata laluan telah dihantar ke peti masuk anda. Sila semak e-mel anda (termasuk folder Spam).';

        if (!$user || !$user->is_active || !empty($user->activation_token)) {
            return back()->with('status', $genericSuccess);
        }

        $broker = Password::broker();
        $repository = $broker->getRepository();

        // Sekatan kekerapan (throttle 60 saat ikut config/auth.php)
        if ($repository->recentlyCreatedToken($user)) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors([
                    'email' => 'Permintaan baru sahaja dihantar. Sila tunggu sekurang-kurangnya 1 minit sebelum mencuba semula.',
                ]);
        }

        $token = $broker->createToken($user);
        $expireMinutes = (int) config('auth.passwords.users.expire', 60);
        $resetUrl = route('password.reset', [
            'token' => $token,
            'email' => $user->email,
        ]);

        $mail = new TetapanSemulaKataLaluanMail($user, $resetUrl, $expireMinutes);
        $status = 'SENT';
        $error = null;

        try {
            Mail::to($user->email)->send($mail);
        } catch (\Throwable $e) {
            $status = 'FAILED';
            $error = $e->getMessage();
            Log::error('Gagal menghantar e-mel tetapan semula kata laluan: ' . $e->getMessage(), [
                'user_id' => $user->id,
                'email'   => $user->email,
            ]);
        }

        EmailLog::create([
            'application_id' => null,
            'mail_type'      => 'TETAPAN_SEMULA_KATA_LALUAN',
            'to_email'       => json_encode([$user->email]),
            'cc_email'       => null,
            'bcc_email'      => null,
            'subject'        => $mail->envelope()->subject,
            'status'         => $status,
            'error_message'  => $error,
            'sent_at'        => $status === 'SENT' ? now() : null,
        ]);

        if ($status === 'FAILED') {
            return back()
                ->withInput($request->only('email'))
                ->withErrors([
                    'email' => 'Sistem gagal menghantar e-mel tetapan semula buat masa ini. Sila cuba sebentar lagi atau hubungi Pentadbir Sistem JAWI.',
                ]);
        }

        activity()
            ->useLog('kawalan_keselamatan')
            ->causedBy($user)
            ->withProperties([
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ])
            ->log("Pautan tetapan semula kata laluan telah dihantar ke e-mel pengguna '{$user->name}' ({$user->email}).");

        return back()->with('status', $genericSuccess);
    }

    /**
     * Paparkan borang menetapkan kata laluan baharu melalui pautan token e-mel.
     */
    public function showResetForm(Request $request, string $token)
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email', ''),
        ]);
    }

    /**
     * Sahkan token dan simpan kata laluan baharu.
     */
    public function resetPassword(Request $request)
    {
        $request->validate([
            'token'    => ['required', 'string'],
            'email'    => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'email.required'     => 'Alamat e-mel wajib diisi.',
            'email.email'        => 'Sila masukkan format alamat e-mel yang sah.',
            'password.required'  => 'Kata laluan baharu wajib diisi.',
            'password.min'       => 'Kata laluan mestilah sekurang-kurangnya 8 aksara.',
            'password.confirmed' => 'Pengesahan kata laluan tidak sepadan.',
        ]);

        $email = trim(strtolower($request->input('email')));
        $user = User::whereRaw('LOWER(email) = ?', [$email])->first();

        if (!$user || !$user->is_active || !empty($user->activation_token)) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors([
                    'email' => 'Pautan tetapan semula kata laluan tidak sah atau akaun tidak aktif.',
                ]);
        }

        $status = Password::broker()->reset(
            [
                'email'                 => $user->email,
                'password'              => $request->input('password'),
                'password_confirmation' => $request->input('password_confirmation'),
                'token'                 => $request->input('token'),
            ],
            function (User $resetUser, string $password) use ($request) {
                $resetUser->forceFill([
                    'password'       => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                activity()
                    ->useLog('kawalan_keselamatan')
                    ->causedBy($resetUser)
                    ->withProperties([
                        'ip_address' => $request->ip(),
                        'user_agent' => $request->userAgent(),
                    ])
                    ->log("Pengguna '{$resetUser->name}' berjaya menetapkan semula kata laluan melalui pautan e-mel.");
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()
                ->route('login')
                ->with('status', 'Kata laluan anda berjaya ditetapkan semula. Sila log masuk menggunakan kata laluan baharu anda.');
        }

        return back()
            ->withInput($request->only('email'))
            ->withErrors([
                'email' => 'Pautan tetapan semula kata laluan tidak sah atau telah tamat tempoh. Sila mohon pautan baharu.',
            ]);
    }
}
