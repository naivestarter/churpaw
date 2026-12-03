<?php

namespace App\Http\Controllers;

use App\Http\Requests\CheckoutRequest;
use App\Models\Order;
use App\Support\Cart;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;

class CheckoutController extends Controller
{
    /** The cart lives in the browser; the page script fills in the summary and the hidden cart field. */
    public function cart(): View
    {
        return view('pages.cart');
    }

    public function show(): View
    {
        return view('pages.checkout');
    }

    public function store(CheckoutRequest $request): RedirectResponse
    {
        $cart = new Cart(Cart::parse($request->input('cart')));

        if ($cart->lines->isEmpty() || count($cart->lines) > config('shop.max_lines')) {
            return back()->withInput()->withErrors(['cart' => 'Your cart is empty, or those products are no longer available.']);
        }
        if ($cart->missing) {
            return back()->withInput()->withErrors(['cart' => 'Some items are no longer available and were left out. Please review your order and place it again.']);
        }
        // the page showed the customer a total; if a sale started or ended meanwhile, ask them to confirm the new one
        if ($request->filled('expected_total') && abs((float) $request->input('expected_total') - $cart->total) > 0.009) {
            return back()->withInput()->withErrors(['cart' => 'Prices changed while you were checking out. We updated your order summary, so please review it and place your order again.']);
        }

        $order = DB::transaction(function () use ($request, $cart) {
            $order = Order::create($request->safe()->only([
                'name', 'email', 'phone', 'address', 'address2', 'city', 'region', 'postal_code', 'country', 'notes', 'payment_method',
            ]) + [
                'number' => Order::newNumber(),
                'status' => 'pending',
                'subtotal' => $cart->subtotal,
                'discount_total' => $cart->discount,
                'shipping' => $cart->shipping,
                'total' => $cart->total,
                'ip' => $request->ip(),
            ]);

            foreach ($cart->lines as $l) {
                $order->items()->create([
                    'product_id' => $l['product']->id,
                    'name' => $l['product']->name,
                    'image' => $l['product']->image,
                    'unit_price' => $l['unit_price'],
                    'original_price' => $l['original_price'],
                    'discount_percent' => $l['discount_percent'],
                    'quantity' => $l['quantity'],
                    'line_total' => $l['line_total'],
                ]);
            }

            return $order;
        });

        return redirect(URL::signedRoute('checkout.complete', $order));
    }

    /** Signed link: only the person who placed the order (and anyone they share it with) can open it. */
    public function complete(Order $order): View
    {
        return view('pages.order-complete', ['order' => $order->loadMissing('items')]);
    }
}
