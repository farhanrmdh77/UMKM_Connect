<?php

namespace App\Http\Controllers;

use App\Jobs\SendEmailReceiptJob;
use App\Models\Customer;
use App\Models\Transaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TransactionController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $dateFrom = $request->query('date_from');
        $dateTo = $request->query('date_to');

        $transactions = Transaction::query()
            ->with(['customer:id,name,whatsapp_number,email', 'user:id,name'])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($sub) use ($search): void {
                    $sub->where('invoice_code', 'like', "%{$search}%")
                        ->orWhereHas('customer', function ($cq) use ($search): void {
                            $cq->where('name', 'like', "%{$search}%")
                                ->orWhere('whatsapp_number', 'like', "%{$search}%");
                        });
                });
            })
            ->when($dateFrom, fn ($q) => $q->whereDate('created_at', '>=', $dateFrom))
            ->when($dateTo, fn ($q) => $q->whereDate('created_at', '<=', $dateTo))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('transactions.index', [
            'transactions' => $transactions,
            'search' => $search,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'hasTransactions' => Transaction::query()->exists(),
        ]);
    }

    public function show(Transaction $transaction): View
    {
        $transaction->load(['store', 'customer', 'user']);

        return view('transactions.show', [
            'transaction' => $transaction,
        ]);
    }

    public function resendReceipt(Transaction $transaction): RedirectResponse
    {
        $transaction->load('customer');

        if (! $transaction->customer_id) {
            return back()->with('error', 'Transaksi Pelanggan Umum (Walk-in) tidak memiliki akun atau email pelanggan.');
        }

        if (! $transaction->customer || $transaction->customer->trashed()) {
            return back()->with('error', 'Akun pelanggan pada transaksi ini telah dihapus.');
        }

        if (empty($transaction->customer->email)) {
            return back()->with('error', 'Pelanggan pada transaksi ini belum memiliki alamat email.');
        }

        SendEmailReceiptJob::dispatch($transaction->id);

        return back()->with('success', "Nota digital {$transaction->invoice_code} sedang dikirim ulang ke {$transaction->customer->email}.");
    }

    public function reset(Request $request): RedirectResponse
    {
        $storeId = $request->user()->store_id;

        $deletedCount = DB::transaction(function () use ($storeId): int {
            $count = Transaction::query()
                ->where('store_id', $storeId)
                ->delete();

            Customer::withTrashed()
                ->where('store_id', $storeId)
                ->update([
                    'total_points' => 0,
                    'lifetime_points' => 0,
                    'total_spent' => 0,
                    'last_visit_at' => null,
                ]);

            return $count;
        });

        if ($deletedCount === 0) {
            return redirect()
                ->route('transactions.index')
                ->with('success', 'Riwayat transaksi toko sudah kosong.');
        }

        return redirect()
            ->route('transactions.index')
            ->with('success', "Berhasil mereset {$deletedCount} riwayat transaksi dan mengembalikan poin pelanggan ke 0.");
    }
}
