<?php

namespace App\Http\Middleware;

use App\Models\DocumentVersion;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAssignedClientAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $staff = $request->user('web');
        if (! $staff->isAdmin()) {
            foreach ($request->route()->parameters() as $value) {
                // Legacy document routes contain a version rather than a scoped client/engagement.
                if ($value instanceof DocumentVersion) {
                    abort_unless($value->deliverable?->engagement?->client, 404);
                }
            }
        }

        return $next($request);
    }
}
