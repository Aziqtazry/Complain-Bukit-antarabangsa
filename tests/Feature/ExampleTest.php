<?php

namespace Tests\Feature;

use App\Models\Complaint;
use App\Models\EmailVerification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_resident_must_verify_email_and_can_only_submit_once(): void
    {
        $payload = $this->report();
        $this->postJson('/api/aduan', $payload)->assertForbidden();
        $this->assertDatabaseCount('complaints', 0);

        $this->postJson('/api/pengesahan/hantar', ['email' => 'warga@example.test'])
            ->assertOk()->assertExactJson(['message' => 'Kod pengesahan telah dihantar.']);

        $this->postJson('/api/pengesahan/hantar', ['email' => 'warga@example.test'])->assertTooManyRequests();
        $code = $this->sentCode();
        $wrongCode = $code === '100000' ? '100001' : '100000';

        $this->postJson('/api/pengesahan/sah', ['code' => $wrongCode])->assertUnprocessable();
        $this->postJson('/api/pengesahan/sah', ['code' => $code])->assertOk();

        $reference = $this->postJson('/api/aduan', $payload)->assertCreated()
            ->assertJsonPath('status', 'sent')->assertJsonCount(1, 'updates')->json('reference');
        $this->postJson('/api/aduan', $payload)->assertOk()->assertJsonPath('reference', $reference);
        $this->postJson('/api/aduan', $this->report())->assertForbidden();
        $this->assertDatabaseCount('complaints', 1);
        $this->assertDatabaseCount('complaint_updates', 1);

        $this->postJson('/api/semak', ['reference' => strtolower(str_replace('-', '', $reference))])
            ->assertOk()->assertJsonMissingPath('location')->assertJsonMissingPath('description')
            ->assertJsonMissingPath('submission_id')->assertJsonMissingPath('updates.0.user_id');
        $this->getJson('/api/petugas/aduan')->assertUnauthorized();
        $this->patchJson('/api/petugas/aduan/1/status', ['status' => 'verified'])->assertUnauthorized();
    }

    public function test_an_email_code_expires_and_is_locked_after_five_wrong_attempts(): void
    {
        $this->postJson('/api/pengesahan/hantar', ['email' => 'warga@example.test'])->assertOk();
        $code = $this->sentCode();
        $wrongCode = $code === '100000' ? '100001' : '100000';

        for ($index = 0; $index < 5; $index++) {
            $this->postJson('/api/pengesahan/sah', ['code' => $wrongCode])->assertUnprocessable();
        }

        $this->postJson('/api/pengesahan/sah', ['code' => $code])->assertUnprocessable();
        $this->assertDatabaseHas('email_verifications', ['attempts' => 5, 'verified' => false]);

        $this->travel(2)->minutes();
        $this->postJson('/api/pengesahan/hantar', ['email' => 'warga@example.test'])->assertOk();
        $code = $this->sentCode();
        $this->travel(11)->minutes();
        $this->postJson('/api/pengesahan/sah', ['code' => $code])->assertUnprocessable();
    }

    public function test_staff_must_replace_temporary_password_and_can_only_advance_in_order(): void
    {
        $password = Str::random(18);
        User::factory()->create(['email' => 'staff@example.test', 'password' => $password, 'is_staff' => true, 'must_change_password' => true]);

        $challenge = EmailVerification::create([
            'id' => (string) Str::uuid(),
            'code_digest' => str_repeat('a', 64),
            'expires_at' => now()->addMinutes(30),
            'verified' => true,
        ]);
        $reference = $this->withSession(['complaint_challenge' => $challenge->id])
            ->postJson('/api/aduan', $this->report())->assertCreated()->json('reference');
        $id = Complaint::where('reference', $reference)->firstOrFail()->id;

        $this->postJson('/api/petugas/log-masuk', ['email' => 'staff@example.test', 'password' => $password])
            ->assertOk()->assertJsonPath('staff.must_change_password', true)->assertJsonMissingPath('staff.password');
        $this->getJson('/api/petugas/aduan')->assertForbidden();
        $this->patchJson("/api/petugas/aduan/{$id}/status", ['status' => 'verified'])->assertForbidden();

        $new = Str::random(18);
        $this->postJson('/api/petugas/kata-laluan', [
            'current_password' => $password,
            'password' => $new,
            'password_confirmation' => $new,
        ])->assertOk()->assertJsonPath('staff.must_change_password', false);

        $this->getJson('/api/petugas/aduan')->assertOk()->assertJsonPath('data.0.reference', $reference);
        $this->patchJson("/api/petugas/aduan/{$id}/status", ['status' => 'action_taken'])->assertConflict();
        $this->patchJson("/api/petugas/aduan/{$id}/status", ['status' => 'verified'])->assertOk();
        $this->patchJson("/api/petugas/aduan/{$id}/status", ['status' => 'verified'])->assertOk();
        $this->patchJson("/api/petugas/aduan/{$id}/status", ['status' => 'action_taken'])->assertOk();
        $this->postJson('/api/petugas/log-keluar')->assertOk()->assertJsonPath('staff', null);

        $this->postJson('/api/semak', ['reference' => $reference])->assertOk()
            ->assertJsonPath('status', 'action_taken')->assertJsonCount(3, 'updates');
    }

    public function test_non_staff_account_cannot_log_in_or_edit_status(): void
    {
        $password = Str::random(18);
        $user = User::factory()->create(['password' => $password]);

        $this->postJson('/api/petugas/log-masuk', ['email' => $user->email, 'password' => $password])->assertUnprocessable();
        $this->actingAs($user)->getJson('/api/petugas/aduan')->assertForbidden();
    }

    private function report(): array
    {
        return [
            'submission_id' => (string) Str::uuid(),
            'category' => 'roads',
            'location' => 'Hadapan taman permainan',
            'description' => 'Terdapat lubang yang dalam di jalan utama.',
        ];
    }

    private function sentCode(): string
    {
        $body = Mail::mailer()->getSymfonyTransport()->messages()->last()->getOriginalMessage()->getTextBody();
        $this->assertMatchesRegularExpression('/\b[0-9]{6}\b/', $body);
        preg_match('/\b[0-9]{6}\b/', $body, $matches);

        return $matches[0];
    }
}
