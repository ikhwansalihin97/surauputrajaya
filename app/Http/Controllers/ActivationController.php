<?php

namespace App\Http\Controllers;

use App\Mail\HantarSemulaPengaktifanMail;
use App\Models\EmailLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class ActivationController extends Controller
{
    /**
     * Paparkan borang penetapan kata laluan & pengesahan identiti untuk pengaktifan akaun.
     */
    public function showForm(string $token)
    {
        $user = User::where('activation_token', $token)->first();

        if (!$user) {
            return redirect()->route('account.activate.resend.form')
                ->with('error', 'Pautan pengaktifan akaun tidak sah atau telah digunakan. Jika akaun anda belum diaktifkan, sila mohon pautan pengaktifan baharu di bawah.');
        }

        if (!$user->is_first_login && empty($user->activation_token)) {
            return redirect()->route('login')
                ->with('info', 'Akaun anda telah pun diaktifkan. Sila log masuk menggunakan e-mel dan kata laluan anda.');
        }

        if ($user->isActivationTokenExpired()) {
            return redirect()->route('account.activate.resend.form')
                ->with('warning', 'Pautan pengaktifan akaun anda telah tamat tempoh (sah selama ' . User::ACTIVATION_TOKEN_TTL_DAYS . ' hari). Sila mohon pautan pengaktifan baharu di bawah.');
        }

        $requiresIc = $user->requiresIcForActivation();

        return view('auth.activate', compact('user', 'token', 'requiresIc'));
    }

    /**
     * Proses pengesahan identiti, penetapan kata laluan, dan aktifkan akaun.
     */
    public function setPassword(Request $request, string $token)
    {
        $user = User::where('activation_token', $token)->first();

        if (!$user) {
            return redirect()->route('account.activate.resend.form')
                ->with('error', 'Pautan pengaktifan akaun tidak sah atau telah digunakan. Sila mohon pautan pengaktifan baharu di bawah.');
        }

        if ($user->isActivationTokenExpired()) {
            return redirect()->route('account.activate.resend.form')
                ->with('warning', 'Pautan pengaktifan akaun anda telah tamat tempoh. Sila mohon pautan pengaktifan baharu di bawah.');
        }

        $requiresIc = $user->requiresIcForActivation();

        $rules = [
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ];
        $messages = [
            'password.required'  => 'Kata laluan baharu wajib diisi.',
            'password.min'       => 'Kata laluan mestilah sekurang-kurangnya 8 aksara.',
            'password.confirmed' => 'Pengesahan kata laluan tidak sepadan.',
        ];

        if ($requiresIc) {
            $rules['no_kad_pengenalan'] = ['required', 'string', 'max:20'];
            $messages['no_kad_pengenalan.required'] = 'No. Kad Pengenalan wajib diisi untuk pengesahan identiti.';
        } else {
            $rules['email'] = ['required', 'email'];
            $messages['email.required'] = 'Alamat e-mel berdaftar wajib diisi untuk pengesahan identiti.';
            $messages['email.email'] = 'Format alamat e-mel tidak sah.';
        }

        $request->validate($rules, $messages);

        // Sahkan identiti pemilik akaun sebelum membenarkan penetapan kata laluan
        if ($requiresIc) {
            $inputIc = preg_replace('/\D/', '', (string) $request->input('no_kad_pengenalan'));
            $rekodIc = preg_replace('/\D/', '', (string) $user->no_kad_pengenalan);

            if ($inputIc === '' || !hash_equals($rekodIc, $inputIc)) {
                return back()
                    ->withInput($request->only('no_kad_pengenalan'))
                    ->withErrors(['no_kad_pengenalan' => 'No. Kad Pengenalan tidak sepadan dengan rekod akaun anda.']);
            }
        } else {
            $inputEmail = strtolower(trim((string) $request->input('email')));
            $rekodEmail = strtolower(trim((string) $user->email));

            if (!hash_equals($rekodEmail, $inputEmail)) {
                return back()
                    ->withInput($request->only('email'))
                    ->withErrors(['email' => 'Alamat e-mel tidak sepadan dengan rekod akaun anda.']);
            }
        }

        // Kemaskini kata laluan & bersihkan token pengaktifan
        $user->password                    = Hash::make($request->password);
        $user->activation_token            = null;
        $user->activation_token_expires_at = null;
        $user->is_first_login              = false;
        $user->is_active                   = true;
        $user->save();

        // Log masuk user secara automatik & jana semula ID sesi (elak session fixation)
        Auth::login($user);
        $request->session()->regenerate();

        // Tetapkan sesi peranan & bypass 2FA untuk sesi pengaktifan ini
        $firstRole = $user->roles()->first();
        session([
            'active_role' => $firstRole ? $firstRole->slug : 'surau',
            '2fa_passed'  => true,
        ]);

        // Rakam aktiviti log
        activity()
            ->useLog('kawalan_keselamatan')
            ->causedBy($user)
            ->withProperties(['ip_address' => $request->ip()])
            ->log("Pengguna '{$user->name}' telah berjaya mengaktifkan akaun selepas pengesahan identiti dan menetapkan kata laluan baharu.");

        return redirect()->route('dashboard')
            ->with('success', 'Selamat datang! Akaun anda telah berjaya diaktifkan. Sila semak maklumat surau anda di bawah.');
    }

    /**
     * Paparkan borang layan diri untuk memohon semula pautan pengaktifan baharu.
     */
    public function showResendForm()
    {
        return view('auth.activate-resend');
    }

    /**
     * Jana semula token pengaktifan 7 hari & hantar semula e-mel pengaktifan (anti-enumeration).
     */
    public function resend(Request $request)
    {
        $request->validate([
            'email'             => ['required', 'email'],
            'no_kad_pengenalan' => ['nullable', 'string', 'max:20'],
        ], [
            'email.required' => 'Sila masukkan alamat e-mel berdaftar anda.',
            'email.email'    => 'Format alamat e-mel tidak sah.',
        ]);

        $email = strtolower(trim((string) $request->input('email')));
        $inputIc = preg_replace('/\D/', '', (string) $request->input('no_kad_pengenalan'));

        $user = User::whereRaw('LOWER(email) = ?', [$email])
            ->whereNotNull('activation_token')
            ->where('is_active', true)
            ->first();

        if ($user) {
            $sepadanIdentiti = true;
            if ($user->requiresIcForActivation()) {
                $rekodIc = preg_replace('/\D/', '', (string) $user->no_kad_pengenalan);
                $sepadanIdentiti = $inputIc !== '' && hash_equals($rekodIc, $inputIc);
            }

            if ($sepadanIdentiti) {
                $tokenBaharu = $user->issueActivationToken();
                $activationUrl = route('account.activate', ['token' => $tokenBaharu]);
                $mailable = new HantarSemulaPengaktifanMail($user, $activationUrl);
                $subjek = $mailable->envelope()->subject;

                try {
                    Mail::to($user->email)->send($mailable);

                    EmailLog::create([
                        'recipient_email' => $user->email,
                        'subject'         => $subjek,
                        'mail_type'       => 'PENGAKTIFAN_AKAUN_SEMULA',
                        'status'          => 'SENT',
                        'sent_at'         => now(),
                    ]);
                } catch (\Throwable $e) {
                    Log::error('Gagal menghantar semula e-mel pengaktifan (layan diri): ' . $e->getMessage());

                    EmailLog::create([
                        'recipient_email' => $user->email,
                        'subject'         => $subjek,
                        'mail_type'       => 'PENGAKTIFAN_AKAUN_SEMULA',
                        'status'          => 'FAILED',
                        'error_message'   => $e->getMessage(),
                        'sent_at'         => now(),
                    ]);
                }

                activity()
                    ->useLog('kawalan_keselamatan')
                    ->causedBy($user)
                    ->performedOn($user)
                    ->withProperties(['ip_address' => $request->ip()])
                    ->log("Pautan pengaktifan akaun baharu (sah 7 hari) telah dimohon dan dihantar semula kepada '{$user->email}'.");
            }
        }

        // Mesej generik (anti-enumeration) supaya status kewujudan akaun tidak didedahkan
        return redirect()->route('account.activate.resend.form')
            ->with('status', 'Jika alamat e-mel dan No. Kad Pengenalan sepadan dengan akaun yang belum diaktifkan, pautan pengaktifan baharu (sah 7 hari) telah dihantar ke e-mel anda. Sila semak peti masuk atau folder spam.');
    }
}
