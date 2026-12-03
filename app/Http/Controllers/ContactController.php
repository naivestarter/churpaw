<?php

namespace App\Http\Controllers;

use App\Http\Requests\ContactRequest;
use App\Models\ContactMessage;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class ContactController extends Controller
{
    public function show(): View
    {
        return view('pages.contact');
    }

    public function store(ContactRequest $request): RedirectResponse
    {
        ContactMessage::create($request->safe()->only(['name', 'email', 'subject', 'message']) + ['ip' => $request->ip()]);

        return redirect()->to(route('contact').'#contact-form')
            ->with('status', "Thanks! We'll get back to you soon.");
    }
}
