<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class InspectionController extends Controller
{
    /**
     * Display the annual external inspection management page (Admin only).
     */
    public function index(): View|RedirectResponse
    {
        if (User::activeRole() !== 'admin') {
            return redirect('/');
        }

        return view('inspections');
    }

    /**
     * List all external annual inspection records (Admin only).
     */
    public function list(): JsonResponse
    {
        if (User::activeRole() !== 'admin') {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized. Only administrators can view external inspections.',
            ], 403);
        }

        $inspections = DB::table('inspections')
            ->orderBy('inspection_year', 'desc')
            ->orderBy('inspection_date', 'desc')
            ->orderBy('inspection_id', 'desc')
            ->get();

        return response()->json([
            'status' => 'success',
            'data' => $inspections,
        ]);
    }

    /**
     * Store a new annual external inspection record with optional certificate upload (Admin only).
     */
    public function store(Request $request): JsonResponse
    {
        if (User::activeRole() !== 'admin') {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized. Only administrators can record external inspections.',
            ], 403);
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'inspector_organization' => 'required|string|max:255',
            'inspection_year' => 'required|integer|min:2000|max:2100',
            'inspection_date' => 'required|date',
            'expiry_date' => 'nullable|date|after_or_equal:inspection_date',
            'status' => 'required|string|max:100',
            'notes' => 'nullable|string',
            'certificate' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp,doc,docx|max:10240',
        ]);

        try {
            $cert = $this->storeUploadedProof($request, 'certificate', 'inspection-certs');

            $id = DB::table('inspections')->insertGetId([
                'title' => $validated['title'],
                'inspector_organization' => $validated['inspector_organization'],
                'inspection_year' => (int) $validated['inspection_year'],
                'inspection_date' => $validated['inspection_date'],
                'expiry_date' => $validated['expiry_date'] ?? null,
                'status' => $validated['status'],
                'notes' => $validated['notes'] ?? null,
                'certificate_path' => $cert['path'] ?? null,
                'certificate_name' => $cert['name'] ?? null,
                'uploaded_by' => Auth::id(),
                'created_at' => now(),
                'updated_at' => now(),
            ], 'inspection_id');

            $created = DB::table('inspections')->where('inspection_id', $id)->first();

            return response()->json([
                'status' => 'success',
                'message' => 'External inspection recorded successfully!',
                'data' => $created,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Database error: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Delete an external inspection record and its stored certificate (Admin only).
     */
    public function destroy(int $id): JsonResponse
    {
        if (User::activeRole() !== 'admin') {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized. Only administrators can delete external inspections.',
            ], 403);
        }

        $inspection = DB::table('inspections')->where('inspection_id', $id)->first();
        if (! $inspection) {
            return response()->json([
                'status' => 'error',
                'message' => 'Inspection record not found.',
            ], 404);
        }

        $this->deleteStoredProof($inspection->certificate_path ?? null);
        DB::table('inspections')->where('inspection_id', $id)->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Inspection record deleted successfully!',
        ]);
    }
}
