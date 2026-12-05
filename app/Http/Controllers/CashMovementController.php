<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\CashMovement;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class CashMovementController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $query = CashMovement::with(['branch', 'user', 'order'])->latest();

        if (!$user->isOwner()) {
            $query->where('branch_id', $user->branch_id);
            $selectedBranch = $user->branch;
        } else {
            if ($request->filled('branch_id')) {
                $query->where('branch_id', $request->branch_id);
                $selectedBranch = Branch::find($request->branch_id);
            } else {
                $selectedBranch = null; // All branches
            }
        }

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }
        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }
        if ($request->filled('payment_method')) {
            $query->where('payment_method', $request->payment_method);
        }
        if ($request->filled('date')) {
            $query->whereDate('created_at', $request->date);
        }

        $movements = $query->paginate(20)->withQueryString();

        // Calculate summary stats synced with all active filters (branch, type, category, payment_method, date)
        $summary = (clone $query)
            ->reorder()
            ->selectRaw("
                COALESCE(SUM(CASE WHEN type = 'in' THEN amount ELSE 0 END), 0) as total_in,
                COALESCE(SUM(CASE WHEN type = 'out' THEN amount ELSE 0 END), 0) as total_out,
                COALESCE(SUM(CASE WHEN payment_method = 'cash' AND type = 'in' THEN amount WHEN payment_method = 'cash' AND type = 'out' THEN -amount ELSE 0 END), 0) as cash_balance,
                COALESCE(SUM(CASE WHEN payment_method IN ('qris', 'transfer') AND type = 'in' THEN amount WHEN payment_method IN ('qris', 'transfer') AND type = 'out' THEN -amount ELSE 0 END), 0) as non_cash_balance
            ")
            ->first();

        $totalIn = (float) ($summary->total_in ?? 0);
        $totalOut = (float) ($summary->total_out ?? 0);
        $currentBalance = (float) ($summary->cash_balance ?? 0);
        $nonCashBalance = (float) ($summary->non_cash_balance ?? 0);

        $branches = Branch::all();

        return view('cash.index', compact(
            'movements',
            'branches',
            'selectedBranch',
            'totalIn',
            'totalOut',
            'currentBalance',
            'nonCashBalance'
        ));
    }

    public function store(Request $request)
    {
        $user = Auth::user();

        if ($request->has('amount')) {
            $request->merge([
                'amount' => preg_replace('/[^\d]/', '', (string) $request->input('amount')),
            ]);
        }

        $validCategories = $request->input('type') === 'out'
            ? ['petty_cash_expense', 'order_refund', 'other_expense']
            : ['initial_balance', 'retail_pos', 'order_settlement', 'order_dp'];

        $rules = [
            'type' => 'required|in:in,out',
            'amount' => 'required|numeric|min:1',
            'payment_method' => 'required|in:cash,qris,transfer',
            'category' => ['required', Rule::in($validCategories)],
            'notes' => 'required|string|max:255',
        ];

        $messages = [
            'amount.required' => 'Nominal mutasi kas wajib diisi.',
            'amount.min' => 'Nominal mutasi kas minimal Rp 1.',
            'category.required' => 'Kategori mutasi kas wajib dipilih.',
            'category.in' => 'Kategori yang dipilih tidak sesuai dengan jenis mutasi kas (Masuk/Keluar).',
            'notes.required' => 'Keterangan mutasi kas wajib diisi.',
            'branch_id.required' => 'Cabang wajib dipilih.',
        ];

        if ($user->isOwner()) {
            $rules['branch_id'] = 'required|exists:branches,id';
        }

        $data = $request->validate($rules, $messages);
        $branchId = $user->isOwner() ? $data['branch_id'] : $user->branch_id;

        CashMovement::create([
            'branch_id' => $branchId,
            'user_id' => $user->id,
            'type' => $data['type'],
            'amount' => $data['amount'],
            'payment_method' => $data['payment_method'],
            'category' => $data['category'],
            'notes' => $data['notes'],
        ]);

        $actionText = $data['type'] === 'in' ? 'Kas Masuk' : 'Kas Keluar';
        return back()->with('success', "Transaksi {$actionText} sebesar Rp " . number_format($data['amount'], 0, ',', '.') . " berhasil dicatat.");
    }
}
