<?php

namespace App\Http\Controllers;

use App\Models\Folder;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;

class FolderController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): JsonResponse
    {
        $folders = Folder::where('user_id', request()->user()->id)
            ->orderBy('name')
            ->paginate(20);

        return response()->json($folders);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $folder = Folder::create([
            'name' => $request->name,
            'user_id' => request()->user()->id,
        ]);

        return response()->json($folder, 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id): JsonResponse
    {
        $folder = Folder::where('user_id', request()->user()->id)->find($id);

        if (!$folder) {
            return response()->json([
                'message' => 'Folder not found'
            ], 404);
        }

        return response()->json($folder);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $folder = Folder::where('user_id', request()->user()->id)->find($id);

        if (!$folder) {
            return response()->json([
                'message' => 'Folder not found'
            ], 404);
        }

        $folder->update([
            'name' => $request->name,
        ]);

        return response()->json($folder);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id): JsonResponse
    {
        $folder = Folder::where('user_id', request()->user()->id)->find($id);

        if (!$folder) {
            return response()->json([
                'message' => 'Folder not found'
            ], 404);
        }

        // Set folder_id to null for all todos in this folder
        $folder->todos()->update(['folder_id' => null]);

        $folder->delete();

        return response()->json(null, 204);
    }
}
