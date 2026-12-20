<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class LogApiRequest
{
    private const SENSITIVE = [
        'password', 'password_confirmation', 'token', 'access_token',
        'refresh_token', 'secret', 'api_key', 'authorization', 'cookie',
    ];

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->is('api/*')) {
            return $next($request);
        }

        $requestId = (string) Str::uuid();
        Context::add('request_id', $requestId);

        $response = $next($request);
        $response->headers->set('X-Request-Id', $requestId);

        return $response;
    }

    public function terminate(Request $request, Response $response): void
    {
        if (!$request->is('api/*')) {
            return;
        }

        $status = $response->getStatusCode();
        $context = [
            'method'        => $request->method(),
            'url'           => $request->fullUrl(),
            'status'        => $status,
            'duration_ms'   => round((microtime(true) - $request->server('REQUEST_TIME_FLOAT')) * 1000),
            'ip'            => $request->ip(),
            'user_id'       => rescue(fn () => auth('api')->id(), null, false),
            'user_agent'    => $request->userAgent(),
            'input'         => $this->redact($request->all()),
        ];

        if ($status >= 400 && $status < 500) {
            $context['response'] = $this->redact(json_decode($response->getContent(), true) ?? []);
        }

        $level = match (true) {
            $status >= 500  => 'error',
            $status >= 400  => 'warning',
            default         => 'info',
        };

        Log::channel('api')->log(
            $level,
            "{$request->method()} /{$request->path()} {$status}",
            $context
        );
    }

    private function redact(array $data): array
    {
        foreach ($data as $key => $value) {
            if (in_array(strtolower((string) $key), self::SENSITIVE, true)) {
                $data[$key] = '[REDACTED]';
            }
            elseif (is_array($value)) {
                $data[$key] = $this->redact($value);
            }
        }

        return $data;
    }
}
