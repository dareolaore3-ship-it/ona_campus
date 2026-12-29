<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\RedirectResponse;

abstract class Controller
{
    protected function success(string $message, ?string $route = null): RedirectResponse
    {
        $redirect = $route ? redirect()->route($route) : back();

        return $redirect->with('success', $message);
    }

    protected function error(string $message): RedirectResponse
    {
        return back()->with('error', $message);
    }

    protected function logActivity(
        string $action,
        ?string $description = null,
        ?string $entityType = null,
        ?int $entityId = null,
        array $oldValues = [],
        array $newValues = []
    ): void {
        ActivityLog::log($action, $description, [
            'user_id' => auth()->id(),
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'old_values' => $oldValues ?: null,
            'new_values' => $newValues ?: null,
        ]);
    }
}
