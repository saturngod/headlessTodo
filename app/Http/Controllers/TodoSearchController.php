<?php

namespace App\Http\Controllers;

use App\Models\Todo;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class TodoSearchController extends Controller
{
    /**
     * Search todos based on various criteria
     */
    public function search(Request $request): JsonResponse
    {
        $query = Todo::where('user_id', request()->user()->id);

        // Search by title (case-insensitive LIKE matching)
        if ($request->has('title') && $request->title) {
            $query->where('title', 'LIKE', '%' . $request->title . '%');
        }

        // Search by due date range
        if ($request->has('due_date_from') && $request->due_date_from) {
            $query->whereDate('due_date', '>=', $request->due_date_from);
        }

        if ($request->has('due_date_to') && $request->due_date_to) {
            $query->whereDate('due_date', '<=', $request->due_date_to);
        }

        // Search by priority
        if ($request->has('priority') && $request->priority) {
            $query->where('priority', $request->priority);
        }

        // Search by folder
        if ($request->has('folder_id') && $request->folder_id !== null) {
            if ($request->folder_id === 'null') {
                $query->whereNull('folder_id');
            } else {
                $query->where('folder_id', $request->folder_id);
            }
        }

        // Search by completion status
        if ($request->has('completed') && $request->completed !== null) {
            $completed = $request->completed === 'true' || $request->completed === '1' || $request->completed === 1;
            $query->where('completed', $completed);
        }

        $todos = $query->with('folder')
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return response()->json($todos);
    }
}
