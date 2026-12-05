<?php

namespace App\Http\Controllers;

use App\Enums\ComplaintStatus;
use App\Models\Complaint;
use App\Models\EmailVerification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ComplaintController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'submission_id' => ['required', 'uuid'],
            'category' => ['required', Rule::in(Complaint::CATEGORIES)],
            'location' => ['required', 'string', 'max:200'],
            'description' => ['required', 'string', 'min:10', 'max:2000'],
        ], [
            'category.*' => 'Pilih kategori aduan.',
            'location.required' => 'Masukkan lokasi kejadian.',
            'location.max' => 'Had lokasi ialah 200 aksara.',
            'description.required' => 'Terangkan masalah yang berlaku.',
            'description.min' => 'Masukkan sekurang-kurangnya 10 aksara.',
            'description.max' => 'Had keterangan ialah 2,000 aksara.',
        ]);

        $challengeId = $request->session()->get('complaint_challenge');

        $complaint = DB::transaction(function () use ($data, $challengeId) {
            $challenge = EmailVerification::lockForUpdate()->find($challengeId);

            abort_unless($challenge?->verified && $challenge->expires_at->isFuture(), 403,
                'Sahkan alamat e-mel anda sebelum menghantar aduan.');

            if ($challenge->submission_id !== null) {
                abort_unless($challenge->submission_id === $data['submission_id'], 403,
                    'Sahkan alamat e-mel anda semula untuk menghantar aduan baharu.');

                return Complaint::where('submission_id', $challenge->submission_id)->firstOrFail();
            }

            $code = str_split(strtoupper(bin2hex(random_bytes(10))), 5);
            $complaint = Complaint::firstOrCreate(
                ['submission_id' => $data['submission_id']],
                [
                    'reference' => 'BA-'.implode('-', $code),
                    'category' => $data['category'],
                    'location' => $data['location'],
                    'description' => $data['description'],
                    'status' => ComplaintStatus::Sent,
                ],
            );

            abort_unless($complaint->wasRecentlyCreated, 409, 'Mulakan aduan baharu dan cuba lagi.');

            $complaint->updates()->create(['status' => ComplaintStatus::Sent->value]);
            $challenge->update(['submission_id' => $data['submission_id']]);

            return $complaint;
        }, attempts: 3);

        return response()->json($complaint->trackingSummary(), $complaint->wasRecentlyCreated ? 201 : 200);
    }

    public function track(Request $request): JsonResponse
    {
        $data = $request->validate(['reference' => ['required', 'string', 'max:60']]);
        $compact = strtoupper(preg_replace('/[\s-]+/', '', $data['reference']));

        abort_unless(preg_match('/^BA[A-F0-9]{20}$/D', $compact), 422, 'Masukkan nombor rujukan yang lengkap.');

        $reference = 'BA-'.implode('-', str_split(substr($compact, 2), 5));
        $complaint = Complaint::with('updates')->where('reference', $reference)->first();

        abort_if($complaint === null, 404, 'Aduan tidak ditemui. Semak nombor rujukan dan cuba lagi.');

        return response()->json($complaint->trackingSummary());
    }
}
