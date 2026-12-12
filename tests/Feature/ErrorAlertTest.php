<?php

namespace Tests\Feature;

use App\Mail\SystemErrorAlertMail;
use App\Models\SystemErrorLog;
use App\Services\ErrorAlertService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class ErrorAlertTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        config([
            'error_alert.enabled' => true,
            'error_alert.recipient' => 'randyfauzi24@gmail.com',
            'error_alert.cooldown_minutes' => 30,
            'error_alert.max_per_hour' => 5,
            'error_alert.max_per_day' => 20,
            'error_alert.prune_days' => 30,
        ]);
    }

    public function test_ignores_http_404_422_and_transport_exceptions(): void
    {
        Mail::fake();
        $service = app(ErrorAlertService::class);

        $service->handle(new NotFoundHttpException('Not found'));
        $service->handle(ValidationException::withMessages(['field' => 'Invalid']));
        $service->handle(new TransportException('SMTP connection refused'));

        Mail::assertNothingQueued();
        $this->assertDatabaseCount('system_error_logs', 0);
    }

    public function test_deduplicates_same_error_within_cooldown_and_increments_occurrences(): void
    {
        Mail::fake();
        $service = app(ErrorAlertService::class);
        $request = Request::create('/admin/pos/orders', 'POST', ['amount' => 15000]);

        $throwAtSameLine = fn (): RuntimeException => new RuntimeException('Database deadlock');

        $service->handle($throwAtSameLine(), $request);
        $service->handle($throwAtSameLine(), $request);
        $service->handle($throwAtSameLine(), $request);

        Mail::assertQueued(SystemErrorAlertMail::class, 1);

        $log = SystemErrorLog::firstOrFail();
        $this->assertSame(3, $log->occurrences);
        $this->assertNotNull($log->last_emailed_at);
    }

    public function test_respects_hourly_and_daily_hard_caps(): void
    {
        Mail::fake();
        $service = app(ErrorAlertService::class);

        config(['error_alert.max_per_hour' => 2, 'error_alert.max_per_day' => 10]);

        $service->handle(new RuntimeException('Error 1'));
        $service->handle(new \LogicException('Error 2'));
        $service->handle(new \InvalidArgumentException('Error 3'));

        Mail::assertQueuedCount(2);
        $this->assertDatabaseCount('system_error_logs', 3);

        Cache::flush();
        Mail::fake();
        config(['error_alert.max_per_hour' => 10, 'error_alert.max_per_day' => 1]);

        $service->handle(new \DomainException('Day Error 1'));
        $service->handle(new \OverflowException('Day Error 2'));

        Mail::assertQueuedCount(1);
    }

    public function test_sanitizes_sensitive_keys_and_truncates_long_payloads(): void
    {
        $service = app(ErrorAlertService::class);

        $longNotes = str_repeat('A', 700);
        $sanitized = $service->sanitizePayload([
            'password' => 'secret123',
            'crew_pin' => '123456',
            'supervisor_pin' => '654321',
            'authorization' => 'Bearer abc',
            'cookie' => 'laravel_session=xyz',
            'api_key' => 'key_12345',
            'signature' => 'sha256=deadbeef',
            'nested' => ['token' => 'nested_tok'],
            'notes' => $longNotes,
        ]);

        $this->assertSame('[REDACTED]', $sanitized['password']);
        $this->assertSame('[REDACTED]', $sanitized['crew_pin']);
        $this->assertSame('[REDACTED]', $sanitized['supervisor_pin']);
        $this->assertSame('[REDACTED]', $sanitized['authorization']);
        $this->assertSame('[REDACTED]', $sanitized['cookie']);
        $this->assertSame('[REDACTED]', $sanitized['api_key']);
        $this->assertSame('[REDACTED]', $sanitized['signature']);
        $this->assertSame('[REDACTED]', $sanitized['nested']['token']);
        $this->assertStringEndsWith('...[truncated]', $sanitized['notes']);
        $this->assertLessThanOrEqual(520, strlen($sanitized['notes']));
    }

    public function test_prunable_deletes_system_error_logs_older_than_30_days(): void
    {
        $old = SystemErrorLog::create([
            'fingerprint' => hash('sha256', 'old'),
            'exception_class' => RuntimeException::class,
            'message' => 'Old error',
            'file' => 'app/Test.php',
            'line' => 10,
            'last_seen_at' => now()->subDays(31),
        ]);

        $recent = SystemErrorLog::create([
            'fingerprint' => hash('sha256', 'recent'),
            'exception_class' => RuntimeException::class,
            'message' => 'Recent error',
            'file' => 'app/Test.php',
            'line' => 20,
            'last_seen_at' => now()->subDays(5),
        ]);

        $this->artisan('model:prune', ['--model' => [SystemErrorLog::class]])
            ->assertSuccessful();

        $this->assertDatabaseMissing('system_error_logs', ['id' => $old->id]);
        $this->assertDatabaseHas('system_error_logs', ['id' => $recent->id]);
    }
}
