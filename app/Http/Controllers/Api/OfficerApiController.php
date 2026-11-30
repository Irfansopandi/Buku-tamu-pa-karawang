<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Visit;
use App\Http\Resources\VisitResource;
use Illuminate\Support\Facades\DB;

class OfficerApiController extends Controller
{
    public function scan(Request $request)
    {
        $request->validate(['qr_token' => 'required|string']);

        $tokenHash = hash('sha256', $request->qr_token);
        
        $visit = Visit::with(['visitor', 'service', 'members'])
            ->where('qr_token_hash', $tokenHash)
            ->orWhere('visit_number', $request->qr_token)
            ->first();

        if (!$visit) {
            return response()->json(['message' => 'Tiket tidak ditemukan / QR Code tidak valid.'], 404);
        }

        $isAlreadyCheckedIn = ($visit->status === 'checked_in');
        $checkInTime = ($isAlreadyCheckedIn && $visit->checked_in_at)
            ? \Carbon\Carbon::parse($visit->checked_in_at)->timezone('Asia/Jakarta')->format('H:i') . ' WIB'
            : null;

        $message = null;
        if ($isAlreadyCheckedIn) {
            $message = 'Tiket ini SUDAH CHECK-IN sebelumnya' . ($checkInTime ? ' pada pukul ' . $checkInTime : '') . '.';
        } elseif ($visit->status === 'completed') {
            $message = 'Kunjungan untuk tiket ini telah SELESAI.';
        } elseif ($visit->status === 'cancelled') {
            $message = 'Tiket ini telah DIBATALKAN.';
        }

        return response()->json([
            'data' => new \App\Http\Resources\OfficerScanResource($visit),
            'already_checked_in' => $isAlreadyCheckedIn,
            'checked_in_time' => $checkInTime,
            'message' => $message,
        ]);
    }

    public function checkIn(Request $request, Visit $id)
    {
        $visit = $id;
        
        if ($visit->status !== 'pending') {
            $checkInTime = $visit->checked_in_at
                ? \Carbon\Carbon::parse($visit->checked_in_at)->timezone('Asia/Jakarta')->format('H:i') . ' WIB'
                : null;

            if ($visit->status === 'checked_in') {
                return response()->json([
                    'message' => 'Tiket ini sudah pernah di-check-in sebelumnya' . ($checkInTime ? ' pada pukul ' . $checkInTime : '') . '.',
                    'already_checked_in' => true,
                    'checked_in_time' => $checkInTime,
                    'data' => new \App\Http\Resources\OfficerScanResource($visit->load(['visitor', 'service', 'members']))
                ], 422);
            }

            return response()->json([
                'message' => 'Tiket tidak dapat di-check-in. Status tiket saat ini: ' . $visit->status,
                'data' => new \App\Http\Resources\OfficerScanResource($visit->load(['visitor', 'service', 'members']))
            ], 422);
        }

        $today = \Carbon\Carbon::today('Asia/Jakarta')->format('Y-m-d');
        $visitDate = \Carbon\Carbon::parse($visit->visit_date)->format('Y-m-d');
        if ($visitDate !== $today) {
            return response()->json([
                'message' => 'Tiket hanya dapat digunakan pada tanggal kunjungan (' . $visitDate . ').'
            ], 422);
        }

        $nowJakarta = \Carbon\Carbon::now('Asia/Jakarta');

        $visit->update([
            'status' => 'checked_in',
            'checked_in_at' => $nowJakarta
        ]);

        return response()->json([
            'message' => 'Successfully checked in.',
            'data' => new \App\Http\Resources\OfficerScanResource($visit->load(['visitor', 'service', 'members']))
        ]);
    }

    public function getVisits(Request $request)
    {
        $todayJakarta = \Carbon\Carbon::today('Asia/Jakarta');
        $todayDate = $todayJakarta->format('Y-m-d');
        
        // Formatted strings (Y-m-d H:i:s) to prevent ISO8601 'T'/'Z' string comparison bugs in MySQL
        $startOfDayStr = $todayJakarta->copy()->startOfDay()->format('Y-m-d H:i:s');
        $endOfDayStr = $todayJakarta->copy()->endOfDay()->format('Y-m-d H:i:s');
        
        $startOfDayUtcStr = $todayJakarta->copy()->startOfDay()->setTimezone('UTC')->format('Y-m-d H:i:s');
        $endOfDayUtcStr = $todayJakarta->copy()->endOfDay()->setTimezone('UTC')->format('Y-m-d H:i:s');
        $todayDateUtc = $todayJakarta->copy()->setTimezone('UTC')->format('Y-m-d');
        
        $query = Visit::with(['visitor', 'service', 'members'])
            ->where(function($q) use ($todayDate, $todayDateUtc, $startOfDayStr, $endOfDayStr, $startOfDayUtcStr, $endOfDayUtcStr) {
                $q->where(function($sub) use ($todayDate) {
                    $sub->whereDate('visit_date', $todayDate)
                        ->whereIn('status', ['checked_in', 'completed']);
                })
                ->orWhereBetween('checked_in_at', [$startOfDayStr, $endOfDayStr])
                ->orWhereBetween('checked_in_at', [$startOfDayUtcStr, $endOfDayUtcStr])
                ->orWhereDate('checked_in_at', $todayDate)
                ->orWhereDate('checked_in_at', $todayDateUtc);
            });
            
        $totalVisits = clone $query;
        $totalVisitsCount = $totalVisits->count();
        
        $totalMembersCount = \Illuminate\Support\Facades\DB::table('visit_members')
            ->join('visits', 'visit_members.visit_id', '=', 'visits.id')
            ->where(function($q) use ($todayDate, $todayDateUtc, $startOfDayStr, $endOfDayStr, $startOfDayUtcStr, $endOfDayUtcStr) {
                $q->where(function($sub) use ($todayDate) {
                    $sub->whereDate('visits.visit_date', $todayDate)
                        ->whereIn('visits.status', ['checked_in', 'completed']);
                })
                ->orWhereBetween('visits.checked_in_at', [$startOfDayStr, $endOfDayStr])
                ->orWhereBetween('visits.checked_in_at', [$startOfDayUtcStr, $endOfDayUtcStr])
                ->orWhereDate('visits.checked_in_at', $todayDate)
                ->orWhereDate('visits.checked_in_at', $todayDateUtc);
            })
            ->count();
            
        $totalPeople = $totalVisitsCount + $totalMembersCount;
        
        $paginator = $query
            ->orderBy('checked_in_at', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(10);
        
        return VisitResource::collection($paginator)->additional([
            'meta' => [
                'total_people' => (int) $totalPeople
            ]
        ]);
    }
}
