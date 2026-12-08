<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    /** Compteur de la cloche (interrogé par JS avec l'en-tête X-Poll : ne compte pas comme une activité). */
    public function count(Request $request): JsonResponse
    {
        return response()->json(['unread' => $request->user()->unreadNotifications()->count()]);
    }

    /** Marque lue puis ouvre la cible ; seule une URL interne est suivie (SL-45). */
    public function open(Request $request, string $id): RedirectResponse
    {
        $notification = $request->user()->notifications()->whereKey($id)->firstOrFail();
        $notification->markAsRead();
        $url = (string) ($notification->data['url'] ?? '');
        $host = parse_url($url, PHP_URL_HOST);

        return $host === null || $host === $request->getHost() ? redirect($url ?: route('admin.notifications.index')) : redirect()->route('admin.notifications.index');
    }

    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back()->with('toast', ['type' => 'success', 'title' => 'Tout est marqué comme lu.']);
    }
}
