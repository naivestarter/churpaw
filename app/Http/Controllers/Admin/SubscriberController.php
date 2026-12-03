<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NewsletterSubscriber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SubscriberController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $subscribers = NewsletterSubscriber::latest()
            ->when($q !== '', fn ($w) => $w->where('email', 'like', '%'.addcslashes($q, '%_\\').'%'))
            ->paginate(20)->withQueryString();

        return view('admin.subscribers.index', ['subscribers' => $subscribers, 'q' => $q, 'total' => NewsletterSubscriber::count()]);
    }

    public function export(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['email', 'subscribed_at']);
            NewsletterSubscriber::orderBy('id')->each(function ($s) use ($out) {
                $email = preg_match('/^[=+\-@\t\r]/', $s->email) ? "'".$s->email : $s->email;   // guard against spreadsheet formula injection
                fputcsv($out, [$email, $s->created_at->toDateTimeString()]);
            });
            fclose($out);
        }, 'churpaw-subscribers-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv']);
    }

    public function destroy(NewsletterSubscriber $subscriber): RedirectResponse
    {
        $subscriber->delete();

        return back()->with('status', 'Subscriber removed.');
    }
}
