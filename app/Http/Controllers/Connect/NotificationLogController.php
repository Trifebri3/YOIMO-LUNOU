<?php

namespace App\Http\Controllers\Connect;

use App\Http\Controllers\Controller;
use App\Models\ConnectMessage;
use App\Services\Connect\ConnectNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationLogController extends Controller
{
    public function __construct(
        protected ConnectNotificationService $notifications,
    ) {}

    public function index(Request $request): View
    {
        $query = ConnectMessage::with(['workspace', 'revision', 'contact'])->latest();

        if ($request->filled('channel')) {
            $query->where('channel', $request->string('channel'));
        }
        if ($request->filled('delivery_status')) {
            $query->where('delivery_status', $request->string('delivery_status'));
        }
        if ($request->filled('direction')) {
            $query->where('direction', $request->string('direction'));
        }

        $messages = $query->paginate(30)->withQueryString();

        return view('connect.notifications.index', compact('messages'));
    }

    public function retry(ConnectMessage $message): RedirectResponse
    {
        if ($message->direction !== 'outbound') {
            return back()->with('error', 'Hanya pesan keluar (outbound) yang dapat dikirim ulang.');
        }

        $this->notifications->retryMessage($message);

        return back()->with('success', 'Pesan berhasil dimasukkan kembali ke antrean pengiriman.');
    }
}
