<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class MessageController extends Controller
{
    public function index(Request $request)
    {
        $filter = $request->query('filter') === 'unread' ? 'unread' : 'all';
        $q = trim((string) $request->query('q'));

        $messages = ContactMessage::latest()
            ->when($filter === 'unread', fn ($w) => $w->whereNull('read_at'))
            ->when($q !== '', function ($w) use ($q) {
                $like = '%'.addcslashes($q, '%_\\').'%';
                $w->where(fn ($x) => $x->where('name', 'like', $like)->orWhere('email', 'like', $like)->orWhere('subject', 'like', $like)->orWhere('message', 'like', $like));
            })
            ->paginate(15)->withQueryString();

        return view('admin.messages.index', [
            'messages' => $messages, 'filter' => $filter, 'q' => $q,
            'unread' => ContactMessage::whereNull('read_at')->count(), 'total' => ContactMessage::count(),
        ]);
    }

    public function show(ContactMessage $message)
    {
        $message->read_at ??= now();
        $message->save();

        return view('admin.messages.show', ['message' => $message]);
    }

    public function toggleRead(ContactMessage $message): RedirectResponse
    {
        $message->update(['read_at' => $message->read_at ? null : now()]);

        return back()->with('status', $message->read_at ? 'Marked as read.' : 'Marked as unread.');
    }

    public function markAllRead(): RedirectResponse
    {
        ContactMessage::whereNull('read_at')->update(['read_at' => now()]);

        return back()->with('status', 'All messages marked as read.');
    }

    public function destroy(ContactMessage $message): RedirectResponse
    {
        $message->delete();

        return redirect()->route('admin.messages.index')->with('status', 'Message deleted.');
    }
}
