<?php

namespace App\Http\Controllers;

use App\Models\Equipment;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;

class EquipmentController extends Controller
{
    // Fetch all equipment for the inventory table
    public function index()
    {
        $equipment = Equipment::orderBy('equipment_id', 'desc')->get();

        return response()->json(['status' => 'success', 'data' => $equipment]);
    }

    // Add new equipment
    public function store(Request $request)
    {
        if (! User::canAddEquipment()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized. Only administrators and staff can add equipment.',
            ], 403);
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'category' => 'required|string|max:100',
            'serial_number' => 'nullable|string|max:100',
            'size' => 'nullable|string|max:50',
            'status' => 'required|string',
            'max_usage_limit' => 'required|integer|min:1',
            'geographical_area' => 'nullable|string',
            'proof' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp,doc,docx|max:10240',
        ]);

        try {
            $proof = $this->storeUploadedProof($request, 'proof', 'equipment-proofs');

            $attributes = [
                'name' => $request->name,
                'category' => $request->category,
                'status' => $request->status,
                'usage_count' => 0, // Starts at 0
                'max_usage_limit' => $request->max_usage_limit,
                'geographical_area' => $request->geographical_area ?? 'Main Facility',
            ];

            if (Schema::hasColumn('equipment', 'serial_number') && $request->filled('serial_number')) {
                $attributes['serial_number'] = $request->serial_number;
            }
            if (Schema::hasColumn('equipment', 'size') && $request->filled('size')) {
                $attributes['size'] = $request->size;
            }
            if (Schema::hasColumn('equipment', 'qr_token')) {
                $attributes['qr_token'] = Str::random(16);
            }

            if ($proof !== null) {
                $attributes['proof_path'] = $proof['path'];
                $attributes['proof_name'] = $proof['name'];
            }

            $equipment = Equipment::create($attributes);

            return response()->json(['status' => 'success', 'message' => 'Equipment added successfully!', 'data' => $equipment]);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => 'Database error: '.$e->getMessage()]);
        }
    }

    // Update existing equipment
    public function update(Request $request, $id)
    {
        $equipment = Equipment::find($id);
        if (! $equipment) {
            return response()->json(['status' => 'error', 'message' => 'Equipment not found']);
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'category' => 'required|string|max:100',
            'serial_number' => 'nullable|string|max:100',
            'size' => 'nullable|string|max:50',
            'status' => 'required|string',
            'max_usage_limit' => 'required|integer|min:1',
            'proof' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp,doc,docx|max:10240',
        ]);

        try {
            $fields = ['name', 'category', 'status', 'max_usage_limit', 'geographical_area'];
            if (Schema::hasColumn('equipment', 'serial_number')) {
                $fields[] = 'serial_number';
            }
            if (Schema::hasColumn('equipment', 'size')) {
                $fields[] = 'size';
            }

            $updateData = $request->only($fields);
            if (Schema::hasColumn('equipment', 'qr_token') && empty($equipment->qr_token)) {
                $updateData['qr_token'] = Str::random(16);
            }

            $proof = $this->storeUploadedProof($request, 'proof', 'equipment-proofs');
            if ($proof !== null) {
                $this->deleteStoredProof($equipment->proof_path);
                $updateData['proof_path'] = $proof['path'];
                $updateData['proof_name'] = $proof['name'];
            }

            $equipment->update($updateData);

            return response()->json(['status' => 'success', 'message' => 'Equipment updated successfully!']);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => 'Database error: '.$e->getMessage()]);
        }
    }

    // Delete equipment
    public function destroy($id)
    {
        $equipment = Equipment::find($id);
        if (! $equipment) {
            return response()->json(['status' => 'error', 'message' => 'Equipment not found']);
        }

        try {
            $this->deleteStoredProof($equipment->proof_path);
            $equipment->delete();

            return response()->json(['status' => 'success', 'message' => 'Equipment deleted successfully!']);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => 'Database error: '.$e->getMessage()]);
        }
    }

    // FR005 & FR006: Log usage and trigger maintenance alerts
    public function logUsage(Request $request, $id)
    {
        $request->validate([
            'added_usage' => 'required|integer|min:1',
        ]);

        $equipment = Equipment::find($id);
        if (! $equipment) {
            return response()->json(['status' => 'error', 'message' => 'Equipment not found']);
        }

        try {
            $alertTriggered = $this->applyUsageIncrement($equipment, (int) $request->added_usage);

            return response()->json([
                'status' => 'success',
                'message' => 'Usage logged successfully!',
                'alert' => $alertTriggered,
            ]);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => 'Database error: '.$e->getMessage()]);
        }
    }

    /**
     * Render the mobile-friendly scan-to-log usage page for a single equipment QR token.
     */
    public function showQrUsage(string $token): View|RedirectResponse
    {
        if (! Auth::check()) {
            return redirect()->guest('/');
        }

        $equipment = Equipment::where('qr_token', $token)->firstOrFail();

        return view('qr-usage', compact('equipment'));
    }

    /**
     * Log usage for an equipment item via its QR token.
     */
    public function logQrUsage(Request $request, string $token): JsonResponse
    {
        if (! Auth::check()) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized. Please log in.'], 403);
        }

        $request->validate([
            'added_usage' => 'required|integer|min:1|max:500',
        ]);

        $equipment = Equipment::where('qr_token', $token)->first();
        if (! $equipment) {
            return response()->json(['status' => 'error', 'message' => 'Equipment QR code not recognized.'], 404);
        }

        try {
            $alertTriggered = $this->applyUsageIncrement($equipment, (int) $request->added_usage);

            return response()->json([
                'status' => 'success',
                'message' => 'Usage logged via QR successfully!',
                'alert' => $alertTriggered,
                'data' => $equipment->fresh(),
            ]);
        } catch (\Throwable $e) {
            return response()->json(['status' => 'error', 'message' => 'Database error: '.$e->getMessage()], 500);
        }
    }

    /**
     * Render printable QR tags for a single item or filtered equipment batch.
     */
    public function qrTagsSheet(Request $request): View|RedirectResponse
    {
        if (! User::canAddEquipment()) {
            return redirect('/');
        }

        $query = Equipment::orderBy('category')->orderBy('name');

        $selectedId = $request->query('id');
        if ($selectedId !== null && $selectedId !== '') {
            $query->where('equipment_id', (int) $selectedId);
        }

        $selectedCategory = trim((string) $request->query('category', 'all'));
        if ($selectedCategory !== '' && strtolower($selectedCategory) !== 'all') {
            $query->where('category', $selectedCategory);
        }

        $equipment = $query->get();

        foreach ($equipment as $eq) {
            if (empty($eq->qr_token)) {
                $eq->qr_token = Str::random(16);
                $eq->save();
            }
        }

        $categories = Equipment::query()
            ->select('category')
            ->distinct()
            ->orderBy('category')
            ->pluck('category')
            ->filter()
            ->values();

        return view('equipment-qr-tags', [
            'equipment' => $equipment,
            'categories' => $categories,
            'selectedCategory' => $selectedCategory === '' ? 'all' : $selectedCategory,
            'selectedId' => $selectedId,
        ]);
    }

    /**
     * Render the in-browser QR scanner page.
     */
    public function qrScanner(): View|RedirectResponse
    {
        if (! Auth::check()) {
            return redirect()->guest('/');
        }

        return view('qr-scanner');
    }

    /**
     * Increment equipment usage and trigger an automated maintenance alert when threshold is reached.
     */
    private function applyUsageIncrement(Equipment $equipment, int $addedUsage): bool
    {
        $equipment->usage_count += $addedUsage;

        $alertTriggered = false;
        if ($equipment->usage_count >= $equipment->max_usage_limit && $equipment->status !== 'Maintenance Required') {
            $equipment->status = 'Maintenance Required';
            $alertTriggered = true;

            $requestId = DB::table('maintenance_requests')->insertGetId([
                'equipment_id' => $equipment->equipment_id,
                'submitted_by' => Auth::id() ?: 1,
                'description' => 'AUTOMATED ALERT: Usage threshold exceeded. Maintenance required.',
                'priority' => 'High',
                'status' => 'Pending',
                'created_at' => now(),
            ], 'request_id');

            NotificationService::notifyUsageLimitExceeded(
                $equipment,
                (int) $requestId,
                Auth::check() ? Auth::user()->username : null
            );
        }

        $equipment->save();

        return $alertTriggered;
    }
}
