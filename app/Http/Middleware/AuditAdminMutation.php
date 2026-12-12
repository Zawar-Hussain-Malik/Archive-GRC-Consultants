<?php

namespace App\Http\Middleware;

use App\Models\AuditLog;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class AuditAdminMutation
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true) || $response->getStatusCode() >= 400) {
            return $response;
        }

        $subject = collect($request->route()?->parameters() ?? [])->first(fn ($value) => $value instanceof Model);
        $routeName = $request->route()?->getName();
        $action = str($routeName ?: $request->path())->afterLast('.')->replace('-', ' ')->toString();

        try {
            if (Schema::hasTable('audit_logs')) {
                AuditLog::create([
                    'user_id' => $request->user()?->id,
                    'action' => $action,
                    'route_name' => $routeName,
                    'method' => $request->method(),
                    'subject_type' => $subject ? class_basename($subject) : null,
                    'subject_id' => $subject?->getKey(),
                    'subject_label' => $subject ? ($subject->company ?? $subject->name ?? $subject->title ?? $subject->reference ?? null) : null,
                    'description' => sprintf('%s completed %s.', $request->user()?->name ?? 'System', str($routeName ?: $request->path())->replace(['admin.', '.', '-'], ['', ' ', ' '])->toString()),
                    'metadata' => ['status_code' => $response->getStatusCode()],
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                ]);
            }
        } catch (Throwable $exception) {
            report($exception);
        }

        return $response;
    }
}
