<?php

namespace App\Http\Controllers;

use App\Models\NewsletterSubscriber;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NewsletterController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate(['email' => ['required', 'email:rfc', 'max:150']], [
            'email.required' => 'Please enter a valid email.',
            'email.email' => 'Please enter a valid email.',
        ]);

        // firstOrCreate: re-subscribing is harmless and doesn't reveal who is already on the list
        NewsletterSubscriber::firstOrCreate(['email' => strtolower($data['email'])]);

        return response()->json(['message' => 'Thanks! Check your inbox for your code.']);
    }
}
