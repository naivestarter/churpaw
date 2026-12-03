<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $status = array_key_exists($request->query('status'), Order::STATUSES) ? $request->query('status') : 'all';
        $q = trim((string) $request->query('q'));

        $orders = Order::withCount('items')->latest()
            ->when($status !== 'all', fn ($w) => $w->where('status', $status))
            ->when($q !== '', function ($w) use ($q) {
                $like = '%'.addcslashes($q, '%_\\').'%';
                $w->where(fn ($x) => $x->where('number', 'like', $like)->orWhere('name', 'like', $like)->orWhere('email', 'like', $like)->orWhere('phone', 'like', $like));
            })
            ->paginate(15)->withQueryString();

        return view('admin.orders.index', [
            'orders' => $orders, 'status' => $status, 'q' => $q,
            'counts' => Order::selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status'),
        ]);
    }

    public function show(Order $order)
    {
        return view('admin.orders.show', ['order' => $order->load('items')]);
    }

    public function status(Request $request, Order $order): RedirectResponse
    {
        $order->update($request->validate(['status' => ['required', 'in:'.implode(',', array_keys(Order::STATUSES))]]));

        return back()->with('status', 'Order marked as '.strtolower($order->status_label).'.');
    }
}
