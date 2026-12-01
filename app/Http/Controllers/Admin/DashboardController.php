<?php

namespace App\Http\Controllers\Admin;

use App\Actions\ActivityLogs\ListActivityLogs;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function getLogs(Request $request, ListActivityLogs $listLogs): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ]);

        return response()->json($listLogs->execute($request->user(), $filters));
    }
}
