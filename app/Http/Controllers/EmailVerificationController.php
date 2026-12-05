<?php

namespace App\Http\Controllers;

use App\Models\EmailVerification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class EmailVerificationController extends Controller
{
    public function send(Request $request): JsonResponse
    {
        $data = $request->validate(['email' => ['required', 'email:rfc', 'max:254']], [
            'email.*' => 'Masukkan alamat e-mel yang sah.',
        ]);

        $mailer = config('mail.default');
        abort_if(
            app()->isProduction() && ($mailer !== 'smtp' || ! config('mail.mailers.smtp.host')
                || ! config('mail.mailers.smtp.username') || ! config('mail.from.address')),
            503,
            'Penghantaran kod e-mel belum tersedia. Sila cuba lagi kemudian.',
        );

        $email = strtolower($data['email']);
        $emailKey = $this->emailKey($email);

        $accepted = Cache::lock('otp-budget-lock', 10)->get(function () use ($emailKey) {
            $budgets = [
                ['otp-minute:'.$emailKey, 1, 60],
                ['otp-day:'.$emailKey, 5, 86400],
                ['otp-global', 120, 3600],
            ];

            foreach ($budgets as [$key, $limit]) {
                if (RateLimiter::tooManyAttempts($key, $limit)) {
                    return false;
                }
            }

            foreach ($budgets as [$key, , $seconds]) {
                RateLimiter::hit($key, $seconds);
            }

            return true;
        });

        abort_unless($accepted, 429, 'Had penghantaran kod dicapai. Sila cuba lagi kemudian.');

        $id = (string) Str::uuid();
        $code = (string) random_int(100000, 999999);

        try {
            Mail::raw("Kod pengesahan anda ialah {$code}.\n\nKod ini sah selama 10 minit. Gunakan kod ini untuk menghantar aduan melalui Portal Aduan Bukit Antarabangsa.", function ($message) use ($email) {
                $message->to($email)->subject('Kod pengesahan Portal Aduan Bukit Antarabangsa');
            });
        } catch (TransportExceptionInterface $exception) {
            Log::warning('Complaint verification email delivery failed.', ['transport' => $exception::class]);

            abort(503, 'Kami tidak dapat menghantar kod e-mel. Sila cuba lagi kemudian.');
        }

        DB::transaction(function () use ($id, $code, $request) {
            if ($previous = $request->session()->get('complaint_challenge')) {
                EmailVerification::whereKey($previous)->delete();
            }

            EmailVerification::create([
                'id' => $id,
                'code_digest' => $this->digest($id, $code),
                'expires_at' => now()->addMinutes(10),
            ]);
        });

        $request->session()->put('complaint_challenge', $id);

        if (random_int(1, 20) === 1) {
            EmailVerification::where('expires_at', '<', now()->subDay())->delete();
        }

        return response()->json(['message' => 'Kod pengesahan telah dihantar.']);
    }

    public function verify(Request $request): JsonResponse
    {
        $data = $request->validate(['code' => ['required', 'digits:6']], [
            'code.*' => 'Masukkan kod enam angka daripada e-mel anda.',
        ]);

        $id = $request->session()->get('complaint_challenge');
        $verified = DB::transaction(function () use ($id, $data) {
            $challenge = EmailVerification::lockForUpdate()->find($id);

            if (! $challenge || $challenge->expires_at->isPast() || $challenge->attempts >= 5 || $challenge->submission_id !== null) {
                return false;
            }

            if (! hash_equals($challenge->code_digest, $this->digest($challenge->id, (string) $data['code']))) {
                $challenge->increment('attempts');

                return false;
            }

            if (! $challenge->verified) {
                $challenge->update(['verified' => true, 'expires_at' => now()->addMinutes(30)]);
            }

            return true;
        }, attempts: 3);

        abort_unless($verified, 422, 'Kod tidak sah atau sudah tamat. Semak kod atau minta kod baharu.');

        return response()->json(['message' => 'E-mel disahkan.']);
    }

    private function digest(string $id, string $code): string
    {
        return hash_hmac('sha256', $id.':'.$code, config('app.key'));
    }

    private function emailKey(string $email): string
    {
        [$mailbox, $domain] = explode('@', $email, 2);

        if (in_array($domain, ['gmail.com', 'googlemail.com'], true)) {
            $mailbox = str_replace('.', '', explode('+', $mailbox, 2)[0]);
            $email = $mailbox.'@gmail.com';
        }

        return hash_hmac('sha256', $email, config('app.key'));
    }
}
