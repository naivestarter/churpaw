<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Models\NewsletterSubscriber;
use App\Models\Order;
use App\Models\Post;
use App\Models\Product;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $days = collect(range(13, 0))->map(fn ($i) => Carbon::today()->subDays($i));
        $since = $days->first();

        $perDay = fn ($model) => $model::where('created_at', '>=', $since)->get(['created_at'])
            ->countBy(fn ($row) => $row->created_at->toDateString());
        $messages = $perDay(ContactMessage::class);
        $subs = $perDay(NewsletterSubscriber::class);

        $chart = $days->map(fn (Carbon $d) => [
            'label' => $d->format('M j'),
            'messages' => $messages[$d->toDateString()] ?? 0,
            'subscribers' => $subs[$d->toDateString()] ?? 0,
        ]);

        return view('admin.dashboard', [
            'stats' => [
                'orders' => ['total' => Order::where('status', 'pending')->count(), 'note' => Order::count().' in total'],
                'products' => ['total' => Product::count(), 'note' => Product::where('is_active', false)->count().' hidden'],
                'posts' => ['total' => Post::count(), 'note' => Post::where('is_published', false)->count().' drafts'],
                'messages' => ['total' => ContactMessage::whereNull('read_at')->count(), 'note' => ContactMessage::count().' in total'],
                'subscribers' => ['total' => NewsletterSubscriber::count(), 'note' => NewsletterSubscriber::where('created_at', '>=', now()->subDays(7))->count().' this week'],
            ],
            'chart' => $chart,
            'chartMax' => max(1, $chart->max(fn ($d) => max($d['messages'], $d['subscribers']))),
            'recentMessages' => ContactMessage::latest()->take(5)->get(),
            'recentPosts' => Post::orderByDesc('updated_at')->take(4)->get(),
        ]);
    }
}
