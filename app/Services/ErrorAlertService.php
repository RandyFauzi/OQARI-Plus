<?php

namespace App\Services;

use App\Mail\SystemErrorAlertMail;
use App\Models\SystemErrorLog;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Throwable;

class ErrorAlertService
{
    /**
     * @var list<string>
     */
    private const REDACTED_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        'crew_pin',
        'supervisor_pin',
        'pin',
        'token',
        '_token',
        'secret',
        'authorization',
        'cookie',
        'api_key',
        'signature',
    ];

    public function handle(Throwable $exception, ?Request $request = null): void
    {
        try {
            if (! config('error_alert.enabled', false)) {
                return;
            }

            if (! $this->shouldAlert($exception)) {
                return;
            }

            $request ??= app()->bound('request') ? request() : null;
            $appFrame = $this->firstAppFrame($exception);
            $fingerprint = $this->fingerprint($exception, $appFrame);
            $context = $this->buildContext($exception, $request, $appFrame, $fingerprint);

            $errorLog = $this->recordToDatabase($context);
            if ($errorLog !== null) {
                $context['occurrences'] = $errorLog->occurrences;
            }

            if ($this->acquireSendSlot($fingerprint)) {
                $recipient = (string) config('error_alert.recipient', 'randyfauzi24@gmail.com');
                if ($recipient !== '') {
                    Mail::to($recipient)->queue(new SystemErrorAlertMail($context));
                    if ($errorLog !== null) {
                        $errorLog->update(['last_emailed_at' => now()]);
                    }
                }
            }
        } catch (Throwable $internal) {
            Log::warning('ErrorAlertService silent-fail: '.$internal->getMessage());
        }
    }

    public function shouldAlert(Throwable $exception): bool
    {
        if ($exception instanceof TransportExceptionInterface) {
            return false;
        }

        if ($exception instanceof ValidationException
            || $exception instanceof AuthenticationException
            || $exception instanceof AuthorizationException
            || $exception instanceof ModelNotFoundException
            || $exception instanceof TokenMismatchException
            || $exception instanceof HttpResponseException) {
            return false;
        }

        if ($exception instanceof HttpExceptionInterface && $exception->getStatusCode() < 500) {
            return false;
        }

        return true;
    }

    public function fingerprint(Throwable $exception, ?string $appFrame = null): string
    {
        $appFrame ??= $this->firstAppFrame($exception);

        return hash('sha256', implode('|', [
            $exception::class,
            $exception->getFile(),
            (string) $exception->getLine(),
            $appFrame ?? '',
        ]));
    }

    public function firstAppFrame(Throwable $exception): ?string
    {
        $appRoot = str_replace('\\', '/', app_path()).'/';
        $baseRoot = str_replace('\\', '/', base_path()).'/';

        $exceptionFile = str_replace('\\', '/', $exception->getFile());
        if (str_starts_with($exceptionFile, $appRoot)) {
            return Str::after($exceptionFile, $baseRoot).':'.$exception->getLine();
        }

        foreach ($exception->getTrace() as $frame) {
            if (empty($frame['file'])) {
                continue;
            }
            $frameFile = str_replace('\\', '/', (string) $frame['file']);
            if (str_starts_with($frameFile, $appRoot)) {
                return Str::after($frameFile, $baseRoot).':'.($frame['line'] ?? 0);
            }
        }

        return null;
    }

    /**
     * @param  array<mixed>  $payload
     * @return array<mixed>
     */
    public function sanitizePayload(array $payload): array
    {
        $sanitized = [];

        foreach ($payload as $key => $value) {
            $normalizedKey = strtolower((string) $key);
            $isSensitive = false;
            foreach (self::REDACTED_KEYS as $sensitiveKey) {
                if ($normalizedKey === $sensitiveKey || str_contains($normalizedKey, $sensitiveKey)) {
                    $isSensitive = true;
                    break;
                }
            }

            if ($isSensitive) {
                $sanitized[$key] = '[REDACTED]';

                continue;
            }

            if (is_array($value)) {
                $sanitized[$key] = $this->sanitizePayload($value);
            } elseif (is_string($value)) {
                $sanitized[$key] = Str::limit($value, 500, '...[truncated]');
            } else {
                $sanitized[$key] = $value;
            }
        }

        return $sanitized;
    }

    public function acquireSendSlot(string $fingerprint): bool
    {
        $cooldownMinutes = max(1, (int) config('error_alert.cooldown_minutes', 30));
        $lockKey = 'error_alert:fp:'.$fingerprint;

        if (! Cache::add($lockKey, now()->toIso8601String(), now()->addMinutes($cooldownMinutes))) {
            return false;
        }

        $maxPerHour = max(1, (int) config('error_alert.max_per_hour', 5));
        $hourKey = 'error_alert:hour:'.now()->format('YmdH');
        Cache::add($hourKey, 0, now()->addHours(2));
        if ((int) Cache::increment($hourKey) > $maxPerHour) {
            return false;
        }

        $maxPerDay = max(1, (int) config('error_alert.max_per_day', 20));
        $dayKey = 'error_alert:day:'.now()->format('Ymd');
        Cache::add($dayKey, 0, now()->addHours(26));
        if ((int) Cache::increment($dayKey) > $maxPerDay) {
            return false;
        }

        return true;
    }

    /**
     * @return array<string, mixed>
     */
    private function buildContext(Throwable $exception, ?Request $request, ?string $appFrame, string $fingerprint): array
    {
        $user = $request?->user();
        $shop = $user?->shop;
        $branchId = app()->bound(BranchContext::class) ? app(BranchContext::class)->id() : null;

        $traceLines = array_slice(explode("\n", $exception->getTraceAsString()), 0, 18);

        return [
            'fingerprint' => $fingerprint,
            'environment' => (string) app()->environment(),
            'exception_class' => $exception::class,
            'message' => Str::limit($exception->getMessage(), 2000),
            'file' => Str::after(str_replace('\\', '/', $exception->getFile()), str_replace('\\', '/', base_path()).'/'),
            'line' => $exception->getLine(),
            'app_frame' => $appFrame,
            'url' => $request?->fullUrl(),
            'method' => $request?->method(),
            'route_name' => $request?->route()?->getName(),
            'ip_address' => $request?->ip(),
            'user_agent' => $request ? Str::limit((string) $request->userAgent(), 255) : null,
            'shop_id' => $user?->shop_id,
            'shop_name' => $shop?->name,
            'branch_id' => $branchId,
            'user_id' => $user?->id,
            'user_role' => $user?->role,
            'request_payload' => $request ? $this->sanitizePayload($request->all()) : [],
            'trace_excerpt' => implode("\n", $traceLines),
            'occurrences' => 1,
            'occurred_at' => now()->toDateTimeString(),
        ];
    }

    /**
     * @param  array<string, mixed>  $context
     */
    private function recordToDatabase(array $context): ?SystemErrorLog
    {
        if (! Schema::hasTable('system_error_logs')) {
            return null;
        }

        return DB::transaction(function () use ($context): SystemErrorLog {
            $existing = SystemErrorLog::where('fingerprint', $context['fingerprint'])->lockForUpdate()->first();
            if ($existing) {
                $existing->update([
                    'message' => $context['message'],
                    'url' => $context['url'],
                    'method' => $context['method'],
                    'route_name' => $context['route_name'],
                    'shop_id' => $context['shop_id'],
                    'shop_name' => $context['shop_name'],
                    'branch_id' => $context['branch_id'],
                    'user_id' => $context['user_id'],
                    'user_role' => $context['user_role'],
                    'ip_address' => $context['ip_address'],
                    'request_payload' => $context['request_payload'],
                    'trace_excerpt' => $context['trace_excerpt'],
                    'occurrences' => $existing->occurrences + 1,
                    'last_seen_at' => now(),
                    'resolved_at' => null,
                ]);

                return $existing->fresh();
            }

            return SystemErrorLog::create([
                'fingerprint' => $context['fingerprint'],
                'exception_class' => $context['exception_class'],
                'message' => $context['message'],
                'file' => $context['file'],
                'line' => $context['line'],
                'app_frame' => $context['app_frame'],
                'url' => $context['url'],
                'method' => $context['method'],
                'route_name' => $context['route_name'],
                'shop_id' => $context['shop_id'],
                'shop_name' => $context['shop_name'],
                'branch_id' => $context['branch_id'],
                'user_id' => $context['user_id'],
                'user_role' => $context['user_role'],
                'ip_address' => $context['ip_address'],
                'request_payload' => $context['request_payload'],
                'trace_excerpt' => $context['trace_excerpt'],
                'occurrences' => 1,
                'last_seen_at' => now(),
            ]);
        });
    }
}
