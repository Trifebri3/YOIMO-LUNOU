<?php

namespace App\Http\Controllers\PrivateArea;

use App\Http\Controllers\Controller;
use App\Models\PersonalAgenda;
use App\Models\PersonalExpense;
use App\Models\PersonalTrip;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class FinanceController extends Controller
{
    /**
     * Tampilkan Personal Finance Tracker
     */
    public function index(Request $request): View
    {
        $userId = Auth::id();
        $month = $request->input('month', now()->format('Y-m'));

        $carbonMonth = Carbon::parse($month.'-01');
        $startOfMonth = $carbonMonth->copy()->startOfMonth()->toDateString();
        $endOfMonth = $carbonMonth->copy()->endOfMonth()->toDateString();

        $query = PersonalExpense::where('user_id', $userId)
            ->with(['trip', 'agenda']);

        if ($request->filled('category')) {
            $query->where('category', $request->input('category'));
        }

        if ($request->filled('coverage_type')) {
            $query->where('coverage_type', $request->input('coverage_type'));
        }

        // Filter bulan
        $query->whereBetween('expense_date', [$startOfMonth, $endOfMonth]);

        $expenses = $query->orderBy('expense_date', 'desc')->paginate(15)->withQueryString();

        // Total bulanan
        $monthExpenses = PersonalExpense::where('user_id', $userId)
            ->whereBetween('expense_date', [$startOfMonth, $endOfMonth])
            ->get();

        $totalPersonal = $monthExpenses->where('coverage_type', 'personal')->sum('amount');
        $totalSponsored = $monthExpenses->where('coverage_type', 'sponsored')->sum('amount');
        $totalReimbursement = $monthExpenses->where('coverage_type', 'reimbursement')->sum('amount');
        $grandTotal = $monthExpenses->sum('amount');

        // Rekap per kategori
        $categoryBreakdown = $monthExpenses->groupBy('category')->map(function ($items) {
            return $items->sum('amount');
        });

        $trips = PersonalTrip::where('user_id', $userId)->latest()->get();
        $agendas = PersonalAgenda::where('user_id', $userId)->latest()->take(15)->get();

        return view('private.finance.index', compact(
            'expenses',
            'month',
            'totalPersonal',
            'totalSponsored',
            'totalReimbursement',
            'grandTotal',
            'categoryBreakdown',
            'trips',
            'agendas'
        ));
    }

    /**
     * Simpan Pengeluaran Baru
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'category' => 'required|in:Transportasi,Penginapan,Konsumsi,Tiket Acara,Belanja Pribadi,Operasional,Lainnya',
            'amount' => 'required|numeric|min:0',
            'coverage_type' => 'required|in:personal,sponsored,reimbursement',
            'expense_date' => 'required|date',
            'personal_trip_id' => 'nullable|exists:personal_trips,id',
            'personal_agenda_id' => 'nullable|exists:personal_agendas,id',
            'notes' => 'nullable|string',
        ]);

        PersonalExpense::create([
            'user_id' => Auth::id(),
            'personal_trip_id' => $validated['personal_trip_id'] ?? null,
            'personal_agenda_id' => $validated['personal_agenda_id'] ?? null,
            'title' => $validated['title'],
            'category' => $validated['category'],
            'amount' => $validated['amount'],
            'coverage_type' => $validated['coverage_type'],
            'expense_date' => $validated['expense_date'],
            'notes' => $validated['notes'] ?? null,
        ]);

        return redirect()->back()->with('success', 'Catatan pengeluaran berhasil disimpan.');
    }

    /**
     * Hapus Pengeluaran
     */
    public function destroy(PersonalExpense $expense): RedirectResponse
    {
        if ($expense->user_id !== Auth::id()) {
            abort(403);
        }

        $expense->delete();

        return redirect()->back()->with('success', 'Pengeluaran berhasil dihapus.');
    }
}
