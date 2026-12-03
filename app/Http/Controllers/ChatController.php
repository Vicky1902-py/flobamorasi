<?php

namespace App\Http\Controllers;

use App\Models\ChatReadState;
use App\Models\Classroom;
use App\Models\Message;
use App\Models\User;
use App\Services\WebPushService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ChatController extends Controller
{
    /**
     * Broadcast real-time event ke Pusher via HTTP API tanpa paket JS/Node terpisah.
     */
    private function broadcastPusher(string $channel, string $event, array $data): void
    {
        $app_id = config('services.pusher.app_id');
        $key = config('services.pusher.key');
        $secret = config('services.pusher.secret');
        $cluster = config('services.pusher.cluster');

        if (!$app_id || !$key || !$secret || !$cluster) {
            return;
        }

        try {
            $body = json_encode([
                'name' => $event,
                'channels' => [$channel],
                'data' => json_encode($data),
            ]);

            $body_md5 = md5($body);
            $path = "/apps/{$app_id}/events";

            $params = [
                'auth_key' => $key,
                'auth_timestamp' => time(),
                'auth_version' => '1.0',
                'body_md5' => $body_md5,
            ];

            ksort($params);

            $queryString = urldecode(http_build_query($params));
            $signString = "POST\n{$path}\n{$queryString}";
            $auth_signature = hash_hmac('sha256', $signString, $secret);

            $url = "https://api-{$cluster}.pusher.com{$path}?{$queryString}&auth_signature={$auth_signature}";

            Http::timeout(5)->withBody($body, 'application/json')->post($url);
        } catch (\Throwable $e) {
            Log::warning('Pusher broadcast error: ' . $e->getMessage());
        }
    }

    /**
     * Tampilkan Halaman Utama Chat
     */
    public function index(Request $request)
    {
        $users = User::where('id', '!=', auth()->id())->get();

        $unreadPrivateSenders = Message::where('receiver_id', auth()->id())
            ->where('is_read', false)
            ->pluck('sender_id')
            ->unique()
            ->values()
            ->toArray();

        $initialChatType = $request->query('type');
        $initialTargetId = $request->query('target_id');

        return view('chat.index', compact('users', 'unreadPrivateSenders', 'initialChatType', 'initialTargetId'));
    }

    /**
     * Simpan Pesan ke Database, Broadcast Pusher, dan Kirim Web Push ke Perangkat Siswa/Guru
     */
    public function store(Request $request, WebPushService $webPush)
    {
        $request->validate([
            'body' => 'required|string',
            'classroom_id' => 'nullable|integer|exists:classrooms,id',
            'receiver_id' => 'nullable|integer|exists:users,id',
        ]);

        if (!$request->filled('classroom_id') && !$request->filled('receiver_id')) {
            return response()->json(['success' => false, 'message' => 'Target chat harus diisi.'], 422);
        }

        $sender = auth()->user();
        if ($request->filled('classroom_id') && $sender->hasRole('Siswa') && (int) $sender->classroom_id !== (int) $request->classroom_id) {
            return response()->json(['success' => false, 'message' => 'Akses forum kelas ditolak.'], 403);
        }

        $message = Message::create([
            'sender_id' => $sender->id,
            'classroom_id' => $request->classroom_id,
            'receiver_id' => $request->receiver_id,
            'body' => $request->body,
        ]);

        $isForum = (bool) $request->classroom_id;

        $chatData = [
            'id' => $message->id,
            'sender_id' => $sender->id,
            'sender_name' => $sender->name,
            'body' => $message->body,
            'created_at' => $message->created_at->format('H:i'),
            'is_forum' => $isForum,
            'type' => $isForum ? 'group' : 'private',
            'classroom_id' => $request->classroom_id ? (int) $request->classroom_id : null,
            'target_id' => $isForum ? (int) $request->classroom_id : (int) $sender->id,
        ];

        if ($request->classroom_id) {
            $channelName = 'kelas-' . $request->classroom_id;
            $classroom = Classroom::find($request->classroom_id);
            $roomLabel = $classroom ? ('Forum Kelas ' . $classroom->name) : 'Forum Diskusi Kelas';
            $chatData['room_label'] = $roomLabel;
            $chatData['url'] = route('chat.index', ['type' => 'group', 'target_id' => $request->classroom_id]);

            $this->broadcastPusher($channelName, 'pesan-baru', $chatData);
            $this->broadcastPusher('notifikasi-forum-admin', 'notif-chat', $chatData);

            // Kirim Web Push ke seluruh siswa di kelas + Guru/Admin (kecuali pengirim sendiri)
            $recipientIds = User::where('id', '!=', $sender->id)
                ->where('status', 'active')
                ->where(function ($q) use ($request) {
                    $q->where('classroom_id', $request->classroom_id)
                        ->orWhereHas('role', function ($r) {
                            $r->whereIn('name', ['Superadmin', 'Admin', 'Guru']);
                        });
                })
                ->pluck('id')
                ->toArray();

            $this->dispatchWebPush($webPush, $recipientIds, [
                'title' => $roomLabel . ' • ' . $sender->name,
                'body' => Str::limit($message->body, 140),
                'url' => $chatData['url'],
                'tag' => 'flobamorasi-msg-' . $message->id,
                'icon' => asset('favicon.ico'),
            ]);
        } else {
            $users = [$sender->id, (int) $request->receiver_id];
            sort($users);
            $channelName = 'japri-' . $users[0] . '-' . $users[1];
            $chatData['room_label'] = 'Pesan Pribadi';
            $chatData['url'] = route('chat.index', ['type' => 'private', 'target_id' => $sender->id]);

            $this->broadcastPusher($channelName, 'pesan-baru', $chatData);
            $this->broadcastPusher('notifikasi-user-' . (int) $request->receiver_id, 'notif-chat', $chatData);

            $this->dispatchWebPush($webPush, [(int) $request->receiver_id], [
                'title' => 'Pesan Baru dari ' . $sender->name,
                'body' => Str::limit($message->body, 140),
                'url' => $chatData['url'],
                'tag' => 'flobamorasi-msg-' . $message->id,
                'icon' => asset('favicon.ico'),
            ]);
        }

        return response()->json(['success' => true, 'message' => $chatData]);
    }

    /**
     * Ambil Riwayat Pesan Saat Chat Dibuka
     */
    public function getMessages(Request $request)
    {
        $type = $request->query('type');
        $targetId = $request->query('target_id');
        $myId = auth()->id();

        if ($type === 'group') {
            if (auth()->user()->hasRole('Siswa') && (int) auth()->user()->classroom_id !== (int) $targetId) {
                return response()->json(['success' => false, 'message' => 'Akses forum kelas ditolak.'], 403);
            }
            $this->markRoomRead($myId, 'group', (int) $targetId);
            $messages = Message::with('sender')->where('classroom_id', $targetId)->orderBy('created_at', 'asc')->get();
        } else {
            try {
                Message::where('sender_id', $targetId)
                    ->where('receiver_id', $myId)
                    ->where('is_read', false)
                    ->update(['is_read' => true]);
            } catch (\Throwable $e) {
            }

            $this->markRoomRead($myId, 'private', (int) $targetId);

            $messages = Message::with('sender')
                ->whereNull('classroom_id')
                ->where(function ($q) use ($myId, $targetId) {
                    $q->where(function ($q1) use ($myId, $targetId) {
                        $q1->where('sender_id', $myId)->where('receiver_id', $targetId);
                    })->orWhere(function ($q2) use ($myId, $targetId) {
                        $q2->where('sender_id', $targetId)->where('receiver_id', $myId);
                    });
                })->orderBy('created_at', 'asc')->get();
        }

        $formatted = $messages->map(function ($msg) {
            return [
                'id' => $msg->id,
                'sender_id' => $msg->sender_id,
                'sender_name' => $msg->sender->name ?? 'Pengguna',
                'body' => $msg->body,
                'created_at' => $msg->created_at->format('H:i'),
                'is_forum' => $msg->classroom_id ? true : false,
            ];
        });

        return response()->json(['messages' => $formatted]);
    }

    /**
     * Sinyal Indikator Sedang Mengetik
     */
    public function typing(Request $request)
    {
        $type = $request->type;
        $targetId = $request->target_id;
        $myId = auth()->id();

        if ($type === 'group') {
            $channelName = 'kelas-' . $targetId;
        } else {
            $ids = [$myId, $targetId];
            sort($ids);
            $channelName = 'japri-' . $ids[0] . '-' . $ids[1];
        }

        $this->broadcastPusher($channelName, 'mengetik', [
            'sender_id' => $myId,
            'sender_name' => auth()->user()->name,
        ]);

        return response()->json(['success' => true]);
    }

    /**
     * Hapus Pesan (Hanya Admin / Guru)
     */
    public function destroy($id)
    {
        $message = Message::findOrFail($id);

        if (!auth()->user()->hasRole('Superadmin') && !auth()->user()->hasRole('Admin') && !auth()->user()->hasRole('Guru')) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak'], 403);
        }

        if ($message->classroom_id) {
            $channelName = 'kelas-' . $message->classroom_id;
        } else {
            $ids = [$message->sender_id, $message->receiver_id];
            sort($ids);
            $channelName = 'japri-' . $ids[0] . '-' . $ids[1];
        }

        $message->delete();
        $this->broadcastPusher($channelName, 'pesan-dihapus', ['id' => $id]);

        return response()->json(['success' => true]);
    }

    /**
     * Edit Pesan (Hanya Pengirim Asli)
     */
    public function update(Request $request, $id)
    {
        $request->validate(['body' => 'required|string']);
        $message = Message::findOrFail($id);

        if ($message->sender_id !== auth()->id()) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak'], 403);
        }

        $message->update(['body' => $request->body]);

        if ($message->classroom_id) {
            $channelName = 'kelas-' . $message->classroom_id;
        } else {
            $ids = [$message->sender_id, $message->receiver_id];
            sort($ids);
            $channelName = 'japri-' . $ids[0] . '-' . $ids[1];
        }

        $this->broadcastPusher($channelName, 'pesan-diedit', [
            'id' => $id,
            'body' => $message->body,
        ]);

        return response()->json(['success' => true]);
    }

    private function markRoomRead(int $userId, string $roomType, int $roomId): void
    {
        if (!Schema::hasTable('chat_read_states') || $roomId <= 0) {
            return;
        }

        try {
            $maxMessageId = $roomType === 'group'
                ? Message::where('classroom_id', $roomId)->max('id')
                : Message::whereNull('classroom_id')
                    ->where(function ($q) use ($userId, $roomId) {
                        $q->where(function ($q1) use ($userId, $roomId) {
                            $q1->where('sender_id', $userId)->where('receiver_id', $roomId);
                        })->orWhere(function ($q2) use ($userId, $roomId) {
                            $q2->where('sender_id', $roomId)->where('receiver_id', $userId);
                        });
                    })->max('id');

            ChatReadState::updateOrCreate(
                [
                    'user_id' => $userId,
                    'room_type' => $roomType,
                    'room_id' => $roomId,
                ],
                [
                    'last_read_message_id' => $maxMessageId,
                    'last_read_at' => now(),
                ]
            );
        } catch (\Throwable $e) {
            Log::warning('ChatReadState update error: ' . $e->getMessage());
        }
    }

    private function dispatchWebPush(WebPushService $webPush, array $recipientIds, array $payload): void
    {
        try {
            $webPush->sendToUsers($recipientIds, $payload);
        } catch (\Throwable $e) {
            Log::warning('WebPush dispatch error: ' . $e->getMessage());
        }
    }
}
