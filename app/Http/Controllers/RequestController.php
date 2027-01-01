<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class RequestController extends Controller
{
    // Fetch equipment for dropdowns
    public function getEquipment()
    {
        $equipment = DB::table('equipment')->orderBy('name', 'asc')->get();

        return response()->json(['status' => 'success', 'data' => $equipment]);
    }

    // Submit a new maintenance request
    public function storeRequest(Request $request)
    {
        if (! Auth::check()) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized. Please log in.']);
        }

        $request->validate([
            'equipment_id' => 'required|integer',
            'description' => 'required|string',
            'priority' => 'nullable|string',
        ]);

        try {
            $priority = $request->priority ?? 'Medium';
            $requestId = DB::table('maintenance_requests')->insertGetId([
                'equipment_id' => $request->equipment_id,
                'submitted_by' => Auth::id(), // Get current logged-in Laravel user
                'description' => $request->description,
                'priority' => $priority,
                'status' => 'Pending',
                'created_at' => now(),
            ], 'request_id');

            $equipmentName = DB::table('equipment')
                ->where('equipment_id', $request->equipment_id)
                ->value('name') ?? "Equipment #EQ-{$request->equipment_id}";

            NotificationService::notifyRequestSubmitted(
                (int) $request->equipment_id,
                (string) $equipmentName,
                (int) $requestId,
                (string) $priority,
                (string) $request->description,
                Auth::check() ? Auth::user()->username : null
            );

            return response()->json(['status' => 'success', 'message' => 'Maintenance ticket submitted successfully!']);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => 'Database error: '.$e->getMessage()]);
        }
    }

    // Fetch maintenance requests for the dashboard
    public function getRequests(Request $request)
    {
        try {
            $query = DB::table('maintenance_requests as m')
                ->leftJoin('equipment as e', 'm.equipment_id', '=', 'e.equipment_id')
                ->leftJoin('users as u_tech', 'm.technician_id', '=', 'u_tech.user_id')
                ->leftJoin('users as u_sub', 'm.submitted_by', '=', 'u_sub.user_id')
                ->select(
                    'm.request_id',
                    'm.equipment_id',
                    'm.description',
                    'm.status',
                    'm.priority',
                    'm.technician_notes',
                    'm.technician_id',
                    'm.proof_path',
                    'm.proof_name',
                    'm.created_at',
                    'm.completed_at',
                    'e.name as equipment_name',
                    'e.category as equipment_category',
                    'e.geographical_area',
                    'e.status as equipment_status',
                    'u_tech.username as technician_name',
                    'u_sub.username as submitted_by_name'
                );

            if ($request->has('status') && $request->status !== 'all') {
                if ($request->status === 'active') {
                    $query->whereIn('m.status', ['Pending', 'In Progress', 'Waiting for Parts']);
                } else {
                    $query->where('m.status', $request->status);
                }
            }

            $requests = $query->orderBy('m.created_at', 'desc')->get();

            return response()->json(['status' => 'success', 'data' => $requests]);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()]);
        }
    }

    // Technician / Admin maintain and update request status
    public function updateStatus(Request $request, $id)
    {
        if (! User::canMaintainRequests()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized. Only technicians can maintain requests.',
            ], 403);
        }

        $request->validate([
            'status' => 'required|string',
            'priority' => 'nullable|string',
            'technician_notes' => 'nullable|string',
            'proof' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp,doc,docx|max:10240',
        ]);

        $maintenanceReq = DB::table('maintenance_requests')->where('request_id', $id)->first();
        if (! $maintenanceReq) {
            return response()->json(['status' => 'error', 'message' => 'Request not found.'], 404);
        }

        $updateData = [
            'status' => $request->status,
        ];

        if ($request->has('priority') && ! empty($request->priority)) {
            $updateData['priority'] = $request->priority;
        }

        if ($request->has('technician_notes')) {
            $updateData['technician_notes'] = $request->technician_notes;
        }

        $proof = $this->storeUploadedProof($request, 'proof', 'maintenance-proofs');
        if ($proof !== null) {
            $this->deleteStoredProof($maintenanceReq->proof_path ?? null);
            $updateData['proof_path'] = $proof['path'];
            $updateData['proof_name'] = $proof['name'];
        }

        if (Auth::check()) {
            $updateData['technician_id'] = Auth::id();
        }

        if (in_array($request->status, ['Completed', 'Resolved'])) {
            $updateData['completed_at'] = now();

            // When maintenance is resolved, restore equipment to 'Good' and reset usage_count for the next cycle
            if ($maintenanceReq->equipment_id) {
                DB::table('equipment')
                    ->where('equipment_id', $maintenanceReq->equipment_id)
                    ->update([
                        'status' => 'Good',
                        'usage_count' => 0,
                    ]);
            }
        } elseif ($request->status === 'In Progress') {
            if ($maintenanceReq->equipment_id) {
                DB::table('equipment')
                    ->where('equipment_id', $maintenanceReq->equipment_id)
                    ->update(['status' => 'Under Maintenance']);
            }
        }

        try {
            DB::table('maintenance_requests')
                ->where('request_id', $id)
                ->update($updateData);

            $equipmentName = $maintenanceReq->equipment_id
                ? DB::table('equipment')->where('equipment_id', $maintenanceReq->equipment_id)->value('name')
                : null;

            NotificationService::notifyRequestUpdated(
                $maintenanceReq,
                is_string($equipmentName) ? $equipmentName : null,
                (string) $request->status,
                Auth::check() ? Auth::user()->username : null,
                $request->technician_notes
            );

            return response()->json([
                'status' => 'success',
                'message' => 'Maintenance record updated successfully!',
            ]);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => 'Database error: '.$e->getMessage()]);
        }
    }

    // Fetch completed maintenance logs for maintenance history
    public function getHistory()
    {
        try {
            $history = DB::table('maintenance_requests as m')
                ->leftJoin('equipment as e', 'm.equipment_id', '=', 'e.equipment_id')
                ->leftJoin('users as u', 'm.technician_id', '=', 'u.user_id')
                ->select(
                    'm.request_id',
                    'm.description',
                    'm.status',
                    'm.priority',
                    'm.technician_notes',
                    'm.proof_path',
                    'm.proof_name',
                    'm.created_at',
                    'm.completed_at',
                    'e.name as equipment_name',
                    'e.geographical_area',
                    'e.category as equipment_category',
                    'u.username as technician_username'
                )
                ->whereIn('m.status', ['Completed', 'Resolved'])
                ->orderBy('m.completed_at', 'desc')
                ->get();

            return response()->json(['status' => 'success', 'data' => $history]);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()]);
        }
    }
}
