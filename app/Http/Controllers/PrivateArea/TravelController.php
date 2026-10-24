<?php

namespace App\Http\Controllers\PrivateArea;

use App\Http\Controllers\Controller;
use App\Models\PersonalExpense;
use App\Models\PersonalTrip;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class TravelController extends Controller
{
    /**
     * Tampilkan Travel & Life Planner
     */
    public function index(Request $request): View
    {
        $userId = Auth::id();

        $trips = PersonalTrip::where('user_id', $userId)
            ->with('expenses')
            ->orderBy('start_date', 'desc')
            ->paginate(10);

        $totalTrips = PersonalTrip::where('user_id', $userId)->count();
        $activeTrips = PersonalTrip::where('user_id', $userId)->whereIn('status', ['Planned', 'Ongoing'])->count();

        // Total personal expenses across all trips
        $tripExpenses = PersonalExpense::where('user_id', $userId)
            ->whereNotNull('personal_trip_id')
            ->get();

        $totalPersonalSpent = $tripExpenses->where('coverage_type', 'personal')->sum('amount');
        $totalSponsoredSpent = $tripExpenses->whereIn('coverage_type', ['sponsored', 'reimbursement'])->sum('amount');

        return view('private.travel.index', compact(
            'trips',
            'totalTrips',
            'activeTrips',
            'totalPersonalSpent',
            'totalSponsoredSpent'
        ));
    }

    /**
     * Simpan Perjalanan Baru
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'destination' => 'required|string|max:255',
            'purpose' => 'nullable|string|max:255',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'duration_days' => 'nullable|integer|min:1',
            'duration_nights' => 'nullable|integer|min:0',
            'transportation' => 'nullable|string|max:255',
            'accommodation' => 'nullable|string|max:255',
            'status' => 'required|in:Planned,Ongoing,Completed,Cancelled',
            'total_budget' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
        ]);

        $startDate = Carbon::parse($validated['start_date']);
        $endDate = ! empty($validated['end_date']) ? Carbon::parse($validated['end_date']) : $startDate->copy();

        $days = $validated['duration_days'] ?? max(1, $startDate->diffInDays($endDate) + 1);
        $nights = $validated['duration_nights'] ?? max(0, $days - 1);

        PersonalTrip::create([
            'user_id' => Auth::id(),
            'destination' => $validated['destination'],
            'purpose' => $validated['purpose'] ?? null,
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'] ?? $validated['start_date'],
            'duration_days' => $days,
            'duration_nights' => $nights,
            'transportation' => $validated['transportation'] ?? null,
            'accommodation' => $validated['accommodation'] ?? null,
            'status' => $validated['status'],
            'total_budget' => $validated['total_budget'] ?? 0,
            'notes' => $validated['notes'] ?? null,
        ]);

        return redirect()->route('private.travel.index')->with('success', 'Rencana perjalanan berhasil disimpan.');
    }

    /**
     * Detail Perjalanan & Itinerary
     */
    public function show(PersonalTrip $trip): View
    {
        $this->authorizeOwner($trip);

        $trip->load(['expenses' => function ($q) {
            $q->orderBy('expense_date', 'asc');
        }]);

        $personalExpenses = $trip->expenses->where('coverage_type', 'personal')->sum('amount');
        $sponsoredExpenses = $trip->expenses->whereIn('coverage_type', ['sponsored', 'reimbursement'])->sum('amount');
        $totalSpent = $trip->expenses->sum('amount');
        $remainingBudget = $trip->total_budget - $personalExpenses;

        return view('private.travel.show', compact(
            'trip',
            'personalExpenses',
            'sponsoredExpenses',
            'totalSpent',
            'remainingBudget'
        ));
    }

    /**
     * Tambah Pengeluaran di Perjalanan
     */
    public function addExpense(Request $request, PersonalTrip $trip): RedirectResponse
    {
        $this->authorizeOwner($trip);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'category' => 'required|in:Transportasi,Penginapan,Konsumsi,Tiket Acara,Belanja Pribadi,Operasional,Lainnya',
            'amount' => 'required|numeric|min:0',
            'coverage_type' => 'required|in:personal,sponsored,reimbursement',
            'expense_date' => 'required|date',
            'notes' => 'nullable|string',
        ]);

        PersonalExpense::create([
            'user_id' => Auth::id(),
            'personal_trip_id' => $trip->id,
            'title' => $validated['title'],
            'category' => $validated['category'],
            'amount' => $validated['amount'],
            'coverage_type' => $validated['coverage_type'],
            'expense_date' => $validated['expense_date'],
            'notes' => $validated['notes'] ?? null,
        ]);

        return redirect()->back()->with('success', 'Biaya pengeluaran berhasil dicatat ke perjalanan ini.');
    }

    /**
     * Hapus Perjalanan
     */
    public function destroy(PersonalTrip $trip): RedirectResponse
    {
        $this->authorizeOwner($trip);

        $trip->delete();

        return redirect()->route('private.travel.index')->with('success', 'Perjalanan berhasil dihapus.');
    }

    protected function authorizeOwner(PersonalTrip $trip): void
    {
        if ($trip->user_id !== Auth::id()) {
            abort(403, 'Akses data privat tidak diizinkan.');
        }
    }
}
