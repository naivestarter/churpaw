<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:150'],
            'phone' => ['required', 'string', 'max:25', 'regex:/^[0-9+()\s.\-]{6,25}$/'],
            'address' => ['required', 'string', 'max:200'],
            'address2' => ['nullable', 'string', 'max:200'],
            'city' => ['required', 'string', 'max:100'],
            'region' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['required', 'string', 'max:20'],
            'country' => ['required', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:500'],
            'payment_method' => ['required', 'in:cod'],
            'cart' => ['required', 'string', 'max:4000'],       // JSON {slug: quantity}; prices are never read from the browser
            'expected_total' => ['nullable', 'numeric'],
            'website' => ['prohibited'],                        // honeypot
        ];
    }

    public function messages(): array
    {
        return [
            'phone.regex' => 'Enter a phone number we can reach you on (digits, spaces, + and - only).',
            'cart.required' => 'Your cart is empty.',
            'website.prohibited' => 'Your order could not be placed.',
            'payment_method.in' => 'Please choose how you would like to pay.',
        ];
    }
}
