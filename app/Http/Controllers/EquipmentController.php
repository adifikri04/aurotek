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
    /**
     * Fetch all equipment for inventory and usage tables along with attached proof files.
     */
    public function index(): JsonResponse
    {
        $equipment = Equipment::orderBy('equipment_id', 'desc')->get();
        $proofsByEquipment = $this->loadProofsMap($equipment->pluck('equipment_id')->all());

        $payload = $equipment->map(function (Equipment $eq) use ($proofsByEquipment): array {
            return $this->serializeEquipment($eq, $proofsByEquipment[$eq->equipment_id] ?? []);
        });

        return response()->json(['status' => 'success', 'data' => $payload]);
    }

    /**
     * Add new equipment with optional single or multiple purchase proof files.
     */
    public function store(Request $request): JsonResponse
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
            'group_size' => 'nullable|integer|min:1|max:500',
            'proof' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp,doc,docx|max:10240',
            'proofs' => 'nullable|array',
            'proofs.*' => 'file|mimes:pdf,jpg,jpeg,png,webp,doc,docx|max:10240',
        ]);

        try {
            $uploadedProofs = $this->storeUploadedProofFiles($request, 'equipment-proofs');

            $attributes = [
                'name' => $request->name,
                'category' => $request->category,
                'status' => $request->status,
                'usage_count' => 0,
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
            if (Schema::hasColumn('equipment', 'group_size') && $request->filled('group_size')) {
                $attributes['group_size'] = (int) $request->group_size;
            }

            if ($uploadedProofs !== []) {
                $attributes['proof_path'] = $uploadedProofs[0]['path'];
                $attributes['proof_name'] = $uploadedProofs[0]['name'];
            }

            $equipment = Equipment::create($attributes);
            $this->persistEquipmentProofs($equipment->equipment_id, $uploadedProofs);

            return response()->json([
                'status' => 'success',
                'message' => 'Equipment added successfully!',
                'data' => $this->serializeEquipment($equipment->fresh()),
            ]);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => 'Database error: '.$e->getMessage()]);
        }
    }

    /**
     * Update existing equipment and append any newly uploaded proof files.
     */
    public function update(Request $request, $id): JsonResponse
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
            'group_size' => 'nullable|integer|min:1|max:500',
            'proof' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp,doc,docx|max:10240',
            'proofs' => 'nullable|array',
            'proofs.*' => 'file|mimes:pdf,jpg,jpeg,png,webp,doc,docx|max:10240',
        ]);

        try {
            $fields = ['name', 'category', 'status', 'max_usage_limit', 'geographical_area'];
            if (Schema::hasColumn('equipment', 'serial_number')) {
                $fields[] = 'serial_number';
            }
            if (Schema::hasColumn('equipment', 'size')) {
                $fields[] = 'size';
            }
            if (Schema::hasColumn('equipment', 'group_size') && $request->filled('group_size')) {
                $fields[] = 'group_size';
            }

            $updateData = $request->only($fields);
            if (Schema::hasColumn('equipment', 'qr_token') && empty($equipment->qr_token)) {
                $updateData['qr_token'] = Str::random(16);
            }

            $uploadedProofs = $this->storeUploadedProofFiles($request, 'equipment-proofs');
            if ($uploadedProofs !== []) {
                if (Schema::hasTable('equipment_proofs')) {
                    $this->persistEquipmentProofs($equipment->equipment_id, $uploadedProofs);
                    if (empty($equipment->proof_path)) {
                        $updateData['proof_path'] = $uploadedProofs[0]['path'];
                        $updateData['proof_name'] = $uploadedProofs[0]['name'];
                    }
                } else {
                    $this->deleteStoredProof($equipment->proof_path);
                    $updateData['proof_path'] = $uploadedProofs[0]['path'];
                    $updateData['proof_name'] = $uploadedProofs[0]['name'];
                }
            }

            $equipment->update($updateData);

            return response()->json([
                'status' => 'success',
                'message' => 'Equipment updated successfully!',
                'data' => $this->serializeEquipment($equipment->fresh()),
            ]);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => 'Database error: '.$e->getMessage()]);
        }
    }

    /**
     * Delete an individual attachment from an equipment item.
     */
    public function destroyProof(int $id, int $proofId): JsonResponse
    {
        if (! User::canAddEquipment()) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized.'], 403);
        }

        $equipment = Equipment::find($id);
        if (! $equipment || ! Schema::hasTable('equipment_proofs')) {
            return response()->json(['status' => 'error', 'message' => 'Proof not found.'], 404);
        }

        $proof = DB::table('equipment_proofs')
            ->where('proof_id', $proofId)
            ->where('equipment_id', $id)
            ->first();

        if (! $proof) {
            return response()->json(['status' => 'error', 'message' => 'Proof not found.'], 404);
        }

        $this->deleteStoredProof($proof->file_path);
        DB::table('equipment_proofs')->where('proof_id', $proofId)->delete();

        $nextProof = DB::table('equipment_proofs')
            ->where('equipment_id', $id)
            ->orderBy('proof_id')
            ->first();

        $equipment->update([
            'proof_path' => $nextProof?->file_path,
            'proof_name' => $nextProof?->file_name,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Attachment removed.',
            'data' => $this->serializeEquipment($equipment->fresh()),
        ]);
    }

    /**
     * Delete an equipment record and all its stored proof attachments.
     */
    public function destroy($id): JsonResponse
    {
        $equipment = Equipment::find($id);
        if (! $equipment) {
            return response()->json(['status' => 'error', 'message' => 'Equipment not found']);
        }

        try {
            $this->deleteStoredProof($equipment->proof_path);
            if (Schema::hasTable('equipment_proofs')) {
                $proofs = DB::table('equipment_proofs')->where('equipment_id', $id)->get();
                foreach ($proofs as $proof) {
                    $this->deleteStoredProof($proof->file_path);
                }
                DB::table('equipment_proofs')->where('equipment_id', $id)->delete();
            }
            $equipment->delete();

            return response()->json(['status' => 'success', 'message' => 'Equipment deleted successfully!']);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => 'Database error: '.$e->getMessage()]);
        }
    }

    /**
     * FR005 & FR006: Log manual usage with optional date and trigger maintenance alerts.
     */
    public function logUsage(Request $request, $id): JsonResponse
    {
        $request->validate([
            'added_usage' => 'required|integer|min:1',
            'activity_date' => 'nullable|date',
        ]);

        $equipment = Equipment::find($id);
        if (! $equipment) {
            return response()->json(['status' => 'error', 'message' => 'Equipment not found']);
        }

        try {
            $alertTriggered = $this->applyUsageIncrement($equipment, (int) $request->added_usage, [
                'source' => 'manual',
                'activity_date' => $request->input('activity_date') ?: now()->toDateString(),
            ]);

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
     * Look up an equipment record by QR token for continuous multi-QR batch scanning.
     */
    public function lookupQrToken(string $token): JsonResponse
    {
        if (! Auth::check()) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized. Please log in.'], 403);
        }

        $equipment = Equipment::where('qr_token', $token)->first();
        if (! $equipment) {
            return response()->json(['status' => 'error', 'message' => 'Equipment QR code not recognized.'], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => $this->serializeEquipment($equipment),
        ]);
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
            'activity_date' => 'nullable|date',
        ]);

        $equipment = Equipment::where('qr_token', $token)->first();
        if (! $equipment) {
            return response()->json(['status' => 'error', 'message' => 'Equipment QR code not recognized.'], 404);
        }

        try {
            $alertTriggered = $this->applyUsageIncrement($equipment, (int) $request->added_usage, [
                'source' => 'qr_direct',
                'activity_date' => $request->input('activity_date') ?: now()->toDateString(),
            ]);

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
     * Log batch QR usage tied to one Borang Aktiviti Program (Bahagian A & C).
     */
    public function batchQrUsage(Request $request): JsonResponse
    {
        if (! Auth::check()) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized. Please log in.'], 403);
        }

        $validated = $request->validate([
            'agency_name' => 'required|string|max:255',
            'program_name' => 'required|string|max:255',
            'activity_date' => 'required|date',
            'participant_count' => 'required|integer|min:1|max:10000',
            'activity_schedule' => 'required|string|max:5000',
            'items' => 'required|array|min:1',
            'items.*.qr_token' => 'required|string',
            'items.*.added_usage' => 'required|integer|min:1|max:500',
        ]);

        $context = [
            'source' => 'qr_batch',
            'activity_date' => $validated['activity_date'],
            'agency_name' => $validated['agency_name'],
            'program_name' => $validated['program_name'],
            'participant_count' => (int) $validated['participant_count'],
            'activity_schedule' => $validated['activity_schedule'],
        ];

        $results = DB::transaction(function () use ($validated, $context): array {
            $processed = [];
            foreach ($validated['items'] as $item) {
                $equipment = Equipment::where('qr_token', $item['qr_token'])->first();
                if (! $equipment) {
                    abort(422, 'Unknown QR token: '.$item['qr_token']);
                }

                $added = (int) $item['added_usage'];
                $alertTriggered = $this->applyUsageIncrement($equipment, $added, $context);
                $fresh = $equipment->fresh();
                $groupSize = max(1, (int) ($fresh->group_size ?? 1));

                $processed[] = [
                    'equipment_id' => $fresh->equipment_id,
                    'name' => $fresh->name,
                    'serial_number' => $fresh->serial_number,
                    'group_size' => $groupSize,
                    'added_usage' => $added,
                    'units_logged' => $groupSize * $added,
                    'usage_count' => $fresh->usage_count,
                    'max_usage_limit' => $fresh->max_usage_limit,
                    'status' => $fresh->status,
                    'alert' => $alertTriggered,
                ];
            }

            return $processed;
        });

        $totalUnits = array_sum(array_column($results, 'units_logged'));
        $alertsCount = count(array_filter($results, fn (array $row): bool => $row['alert']));

        return response()->json([
            'status' => 'success',
            'message' => 'Program batch usage logged successfully!',
            'logged_count' => count($results),
            'total_units' => $totalUnits,
            'alerts_triggered' => $alertsCount,
            'results' => $results,
        ]);
    }

    /**
     * List dated usage history logs (manual, QR single scan, and QR program batch).
     */
    public function listUsageLogs(Request $request): JsonResponse
    {
        if (! Auth::check()) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized. Please log in.'], 403);
        }

        if (! Schema::hasTable('usage_logs')) {
            return response()->json(['status' => 'success', 'data' => []]);
        }

        $query = DB::table('usage_logs as u')
            ->leftJoin('equipment as e', 'u.equipment_id', '=', 'e.equipment_id')
            ->leftJoin('users as u_log', 'u.logged_by', '=', 'u_log.user_id')
            ->select(
                'u.*',
                'e.name as equipment_name',
                'e.category as equipment_category',
                'e.serial_number',
                'e.group_size',
                DB::raw('COALESCE(u.logged_by_name, u_log.username) as logged_by_display'),
                'u_log.role as logged_by_role'
            );

        if ($request->filled('start_date')) {
            $query->whereDate('u.activity_date', '>=', (string) $request->query('start_date'));
        }
        if ($request->filled('end_date')) {
            $query->whereDate('u.activity_date', '<=', (string) $request->query('end_date'));
        }
        if ($request->filled('category') && strtolower((string) $request->query('category')) !== 'all') {
            $query->where('e.category', (string) $request->query('category'));
        }
        if ($request->filled('source') && strtolower((string) $request->query('source')) !== 'all') {
            $query->where('u.source', (string) $request->query('source'));
        }

        $logs = $query
            ->orderBy('u.activity_date', 'desc')
            ->orderBy('u.usage_log_id', 'desc')
            ->limit(250)
            ->get();

        return response()->json([
            'status' => 'success',
            'data' => $logs,
        ]);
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
     * Increment equipment usage, record a dated usage_logs entry, and trigger alerts if limit is hit.
     *
     * @param  array{
     *     source?: string,
     *     activity_date?: string,
     *     agency_name?: string|null,
     *     program_name?: string|null,
     *     participant_count?: int|null,
     *     activity_schedule?: string|null
     * }  $context
     */
    private function applyUsageIncrement(Equipment $equipment, int $addedUsage, array $context = []): bool
    {
        $usageBefore = (int) $equipment->usage_count;
        $equipment->usage_count = $usageBefore + $addedUsage;

        $alertTriggered = false;
        if ($equipment->usage_count >= $equipment->max_usage_limit && $equipment->status !== 'Poor') {
            $equipment->status = 'Poor';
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

        if (Schema::hasTable('usage_logs')) {
            $groupSize = max(1, (int) ($equipment->group_size ?? 1));
            DB::table('usage_logs')->insert([
                'equipment_id' => $equipment->equipment_id,
                'logged_by' => Auth::id(),
                'logged_by_name' => Auth::check() ? Auth::user()->username : null,
                'added_usage' => $addedUsage,
                'usage_before' => $usageBefore,
                'usage_after' => $equipment->usage_count,
                'units_count' => $groupSize * $addedUsage,
                'source' => $context['source'] ?? 'manual',
                'activity_date' => $context['activity_date'] ?? now()->toDateString(),
                'agency_name' => $context['agency_name'] ?? null,
                'program_name' => $context['program_name'] ?? null,
                'participant_count' => $context['participant_count'] ?? null,
                'activity_schedule' => $context['activity_schedule'] ?? null,
                'logged_at' => now(),
            ]);
        }

        return $alertTriggered;
    }

    /**
     * Persist newly uploaded proofs into equipment_proofs when the table exists.
     *
     * @param  array<int, array{path: string, name: string}>  $proofs
     */
    private function persistEquipmentProofs(int $equipmentId, array $proofs): void
    {
        if ($proofs === [] || ! Schema::hasTable('equipment_proofs')) {
            return;
        }

        $rows = [];
        $now = now();
        $userId = Auth::id();
        foreach ($proofs as $proof) {
            $rows[] = [
                'equipment_id' => $equipmentId,
                'file_path' => $proof['path'],
                'file_name' => $proof['name'],
                'uploaded_by' => $userId,
                'created_at' => $now,
            ];
        }

        DB::table('equipment_proofs')->insert($rows);
    }

    /**
     * Load equipment_proofs grouped by equipment_id.
     *
     * @param  array<int, int>  $equipmentIds
     * @return array<int, array<int, array{proof_id: int|null, file_path: string, file_name: string}>>
     */
    private function loadProofsMap(array $equipmentIds): array
    {
        if ($equipmentIds === [] || ! Schema::hasTable('equipment_proofs')) {
            return [];
        }

        $rows = DB::table('equipment_proofs')
            ->whereIn('equipment_id', $equipmentIds)
            ->orderBy('proof_id')
            ->get();

        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row->equipment_id][] = [
                'proof_id' => (int) $row->proof_id,
                'file_path' => $row->file_path,
                'file_name' => $row->file_name,
            ];
        }

        return $map;
    }

    /**
     * Serialize an Equipment model with normalized group_size, group_items, and proofs array.
     *
     * @param  array<int, array{proof_id: int|null, file_path: string, file_name: string}>|null  $preloadedProofs
     * @return array<string, mixed>
     */
    private function serializeEquipment(Equipment $eq, ?array $preloadedProofs = null): array
    {
        $data = $eq->toArray();
        $proofs = $preloadedProofs;

        if ($proofs === null && Schema::hasTable('equipment_proofs')) {
            $proofs = $this->loadProofsMap([$eq->equipment_id])[$eq->equipment_id] ?? [];
        }

        if (($proofs === null || $proofs === []) && ! empty($eq->proof_path)) {
            $proofs = [[
                'proof_id' => null,
                'file_path' => $eq->proof_path,
                'file_name' => $eq->proof_name ?: basename((string) $eq->proof_path),
            ]];
        }

        $data['proofs'] = $proofs ?? [];
        $data['group_size'] = max(1, (int) ($eq->group_size ?? 1));
        $data['group_items'] = is_array($eq->group_items) ? $eq->group_items : [];

        return $data;
    }
}
