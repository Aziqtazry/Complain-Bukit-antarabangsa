<?php

namespace App\Http\Controllers;

use App\Enums\ComplaintStatus;
use App\Models\Complaint;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class StaffController extends Controller
{
    public function session(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'token' => $request->session()->token(),
            'staff' => $user?->is_staff ? [
                'name' => $user->name,
                'must_change_password' => (bool) $user->must_change_password,
            ] : null,
        ]);
    }

    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:254'],
            'password' => ['required', 'string', 'max:72'],
        ], [
            'email.*' => 'Masukkan alamat e-mel petugas yang sah.',
            'password.required' => 'Masukkan kata laluan anda.',
            'password.max' => 'Kata laluan mesti mempunyai maksimum 72 bait.',
        ]);

        $credentials['email'] = strtolower($credentials['email']);
        $credentials['is_staff'] = true;

        abort_if(strlen($credentials['password']) > 72, 422, 'E-mel atau kata laluan tidak sepadan.');

        abort_unless(Auth::attempt($credentials), 422, 'E-mel atau kata laluan tidak sepadan.');

        $request->session()->regenerate();

        return $this->session($request);
    }

    public function changePassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:12', 'different:current_password', 'confirmed'],
        ], [
            'current_password.*' => 'Semak kata laluan semasa anda.',
            'password.min' => 'Gunakan sekurang-kurangnya 12 aksara.',
            'password.different' => 'Pilih kata laluan yang berbeza daripada kata laluan semasa.',
            'password.confirmed' => 'Pengesahan kata laluan tidak sepadan.',
        ]);

        abort_if(strlen($data['password']) > 72, 422, 'Kata laluan mesti mempunyai maksimum 72 bait.');

        DB::transaction(function () use ($request, $data) {
            $user = $request->user()->newQuery()->lockForUpdate()->findOrFail($request->user()->id);

            abort_unless(Hash::check($data['current_password'], $user->password), 409, 'Kata laluan telah berubah. Log masuk semula.');

            $user->forceFill(['password' => $data['password'], 'must_change_password' => false, 'remember_token' => null])->save();
            Auth::setUser($user);
            $request->session()->regenerate(true);
        });

        return $this->session($request);
    }

    public function logout(Request $request): JsonResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $this->session($request);
    }

    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'status' => ['nullable', Rule::enum(ComplaintStatus::class)],
            'page' => ['nullable', 'integer', 'min:1', 'max:10000'],
        ]);

        $complaints = Complaint::query()
            ->when($data['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->orderByDesc('id')
            ->simplePaginate(20, ['id', 'reference', 'category', 'location', 'description', 'status', 'created_at']);

        return response()->json([
            'data' => $complaints->items(),
            'has_more' => $complaints->hasMorePages(),
        ]);
    }

    public function advance(Request $request, int $complaint): JsonResponse
    {
        $data = $request->validate(['status' => ['required', Rule::enum(ComplaintStatus::class)]]);
        $target = ComplaintStatus::from($data['status']);

        $report = DB::transaction(function () use ($complaint, $target, $request) {
            $report = Complaint::lockForUpdate()->findOrFail($complaint);

            if ($report->status === $target) {
                return $report;
            }

            abort_unless($report->status->next() === $target, 409, 'Status telah berubah. Muat semula senarai.');

            $report->update(['status' => $target]);
            $report->updates()->create(['status' => $target->value, 'user_id' => $request->user()->id]);

            return $report;
        }, attempts: 3);

        return response()->json(['status' => $report->status]);
    }
}
