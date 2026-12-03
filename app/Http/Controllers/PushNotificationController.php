<?php

namespace App\Http\Controllers;

use App\Models\ChatReadState;
use App\Models\Message;
use App\Models\PushSubscription;
use App\Models\Setting;
use App\Services\WebPushService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class PushNotificationController extends Controller
{
    public function subscribe(Request $request)
    {
        $validated = $request->validate([
            'endpoint' => 'required|url|max:1500',
            'keys.p256dh' => 'required|string|max:255',
            'keys.auth' => 'required|string|max:255',
            'content_encoding' => 'nullable|string|max:32',
        ]);

        if (!Schema::hasTable('push_subscriptions')) {
            return response()->json(['success' => false, 'message' => 'Tabel push_subscriptions belum dimigrasi.'], 500);
        }

        $endpoint = $validated['endpoint'];
        $endpointHash = hash('sha256', $endpoint);

        PushSubscription::updateOrCreate(
            ['endpoint_hash' => $endpointHash],
            [
                'user_id' => Auth::id(),
                'endpoint' => $endpoint,
                'public_key' => $validated['keys']['p256dh'],
                'auth_token' => $validated['keys']['auth'],
                'content_encoding' => $validated['content_encoding'] ?? 'aes128gcm',
                'user_agent' => Str::limit($request->userAgent() ?? '', 250, ''),
                'last_used_at' => now(),
            ]
        );

        return response()->json(['success' => true]);
    }

    public function unsubscribe(Request $request)
    {
        $validated = $request->validate([
            'endpoint' => 'required|string|max:1500',
        ]);

        if (Schema::hasTable('push_subscriptions')) {
            PushSubscription::where('user_id', Auth::id())
                ->where('endpoint_hash', hash('sha256', $validated['endpoint']))
                ->delete();
        }

        return response()->json(['success' => true]);
    }

    public function test(WebPushService $webPush)
    {
        $appName = Schema::hasTable('settings')
            ? (Setting::where('key', 'app_name')->value('value') ?: 'Flobamorasi LMS')
            : 'Flobamorasi LMS';

        $result = $webPush->sendToUsers([Auth::id()], [
            'title' => $appName . ' — Notifikasi Aktif!',
            'body' => 'Perangkat Anda sudah terhubung untuk menerima notifikasi Live Chat & Forum Diskusi.',
            'url' => route('chat.index'),
            'tag' => 'flobamorasi-test-' . Auth::id(),
            'icon' => asset('favicon.ico'),
        ]);

        return response()->json([
            'success' => true,
            'result' => $result,
        ]);
    }

    public function unreadSummary()
    {
        $counts = self::getUnreadCountsForUser(Auth::user());

        return response()->json($counts);
    }

    public static function getUnreadCountsForUser($user): array
    {
        if (!$user) {
            return ['private_unread' => 0, 'group_unread' => 0, 'total_unread' => 0];
        }

        $privateUnread = 0;
        $groupUnread = 0;

        try {
            $privateUnread = Message::where('receiver_id', $user->id)
                ->where('is_read', false)
                ->count();

            if ($user->hasRole('Siswa') && $user->classroom_id) {
                $groupUnread = self::countUnreadForumForUser($user->id, $user->classroom_id, $user->created_at);
            } elseif ($user->hasRole('Superadmin') || $user->hasRole('Admin') || $user->hasRole('Guru')) {
                $classroomIds = \App\Models\Classroom::pluck('id');
                foreach ($classroomIds as $cid) {
                    $groupUnread += self::countUnreadForumForUser($user->id, (int) $cid, $user->created_at);
                }
            }
        } catch (\Throwable $e) {
            // Keep default 0 on missing table during setup
        }

        return [
            'private_unread' => $privateUnread,
            'group_unread' => $groupUnread,
            'total_unread' => $privateUnread + $groupUnread,
        ];
    }

    private static function countUnreadForumForUser(int $userId, int $classroomId, $fallbackSince): int
    {
        $readState = null;
        if (Schema::hasTable('chat_read_states')) {
            $readState = ChatReadState::where('user_id', $userId)
                ->where('room_type', 'group')
                ->where('room_id', $classroomId)
                ->first();
        }

        $query = Message::where('classroom_id', $classroomId)
            ->where('sender_id', '!=', $userId);

        if ($readState) {
            if ($readState->last_read_message_id !== null) {
                $query->where('id', '>', $readState->last_read_message_id);
            } elseif ($readState->last_read_at) {
                $query->where('created_at', '>', $readState->last_read_at);
            }
        } elseif ($fallbackSince) {
            $query->where('created_at', '>=', $fallbackSince);
        }

        return $query->count();
    }
}
