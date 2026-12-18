<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Services\CustomerDeletionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function show(Customer $customer): View
    {
        $customer->load('store');

        $transactions = $customer->transactions()
            ->with('user:id,name')
            ->latest()
            ->paginate(10);

        $totalSpent = (float) $customer->transactions()->sum('total_paid');
        $visitCount = $customer->transactions()->count();

        return view('customers.show', [
            'customer' => $customer,
            'transactions' => $transactions,
            'totalSpent' => $totalSpent,
            'visitCount' => $visitCount,
        ]);
    }

    public function destroy(Customer $customer, CustomerDeletionService $deletionService): RedirectResponse
    {
        $result = $deletionService->deleteWithNotification($customer);

        return redirect()
            ->route('customers.index')
            ->with($result['flash_type'], $result['message']);
    }
}
