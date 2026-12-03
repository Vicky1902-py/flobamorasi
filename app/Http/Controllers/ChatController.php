<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use App\Models\Message;
use App\Models\User;

class ChatController extends Controller
{
    /**
     * TRIK NINJA: Fungsi broadcast ke Pusher tanpa Composer/Terminal
     */
    private function broadcastPusher($channel, $event, $data)
    {
        $app_id = env('PUSHER_APP_ID');
        $key = env('PUSHER_APP_KEY');
        $secret = env('PUSHER_APP_SECRET');
        $cluster = env('PUSHER_APP_CLUSTER');

        // Pusher mewajibkan isi pesan di-encode JSON dua kali
        $body = json_encode([
            'name' => $event,
            'channels' => [$channel],
            'data' => json_encode($data) 
        ]);

        $body_md5 = md5($body);
        $path = "/apps/{$app_id}/events";
        
        $params = [
            'auth_key' => $key,
            'auth_timestamp' => time(),
            'auth_version' => '1.0',
            'body_md5' => $body_md5,
        ];
        
        // Parameter WAJIB diurutkan sesuai abjad untuk sistem keamanan (Signature) Pusher
        ksort($params);

        $queryString = urldecode(http_build_query($params));
        $signString = "POST\n{$path}\n{$queryString}";
        $auth_signature = hash_hmac('sha256', $signString, $secret);

        $url = "https://api-{$cluster}.pusher.com{$path}?{$queryString}&auth_signature={$auth_signature}";

        // Tembak pesan kilat menggunakan HTTP bawaan Laravel!
        Http::withBody($body, 'application/json')->post($url);
    }

    /**
     * Tampilkan Halaman Utama Chat
     */
    public function index()
    {
        // Ambil data untuk sidebar chat (daftar siswa/guru & kelas)
        $users = User::where('id', '!=', auth()->id())->get();
        return view('chat.index', compact('users'));
    }

    /**
     * Simpan Pesan ke Database & Tembak ke Pusher
     */
    public function store(Request $request)
    {
        $request->validate(['body' => 'required|string']);

        // 1. Simpan ke database kita
        $message = Message::create([
            'sender_id' => auth()->id(),
            'classroom_id' => $request->classroom_id, // Terisi jika chat grup
            'receiver_id' => $request->receiver_id,   // Terisi jika chat japri
            'body' => $request->body,
        ]);

        // 2. Siapkan data yang akan muncul di layar lawan bicara
        $chatData = [
            'id' => $message->id,
            'sender_id' => auth()->id(),
            'sender_name' => auth()->user()->name,
            'body' => $message->body,
            'created_at' => $message->created_at->format('H:i'),
            'is_forum' => $request->classroom_id ? true : false
        ];

        // 3. Tentukan saluran/kamar obrolan (Channel)
        if ($request->classroom_id) {
            $channelName = 'kelas-' . $request->classroom_id;
        } else {
            // Logika kamar Japri (menggabungkan ID yang terkecil dan terbesar agar salurannya sama)
            $users = [auth()->id(), $request->receiver_id];
            sort($users);
            $channelName = 'japri-' . $users[0] . '-' . $users[1];
        }

        // 4. Eksekusi tembakan pesan!
        $this->broadcastPusher($channelName, 'pesan-baru', $chatData);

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
            // Ambil riwayat chat forum kelas
            $messages = Message::with('sender')->where('classroom_id', $targetId)->orderBy('created_at', 'asc')->get();
        } else {
            // --- FITUR BARU: Tandai pesan telah dibaca (Agar Notif Hilang) ---
            try {
                Message::where('sender_id', $targetId)
                       ->where('receiver_id', $myId)
                       ->where('is_read', false)
                       ->update(['is_read' => true]);
            } catch(\Exception $e) {}
            // -----------------------------------------------------------

            // Ambil riwayat chat Japri antara saya dan target
            $messages = Message::with('sender')
                ->whereNull('classroom_id')
                ->where(function($q) use ($myId, $targetId) {
                    $q->where(function($q1) use ($myId, $targetId) {
                        $q1->where('sender_id', $myId)->where('receiver_id', $targetId);
                    })->orWhere(function($q2) use ($myId, $targetId) {
                        $q2->where('sender_id', $targetId)->where('receiver_id', $myId);
                    });
                })->orderBy('created_at', 'asc')->get();
        }

        // Format datanya agar rapi saat diterima Javascript
        $formatted = $messages->map(function($msg) {
            return [
                'id' => $msg->id,
                'sender_id' => $msg->sender_id,
                'sender_name' => $msg->sender->name ?? 'Pengguna',
                'body' => $msg->body,
                'created_at' => $msg->created_at->format('H:i'),
                'is_forum' => $msg->classroom_id ? true : false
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

        // Tembakkan sinyal 'mengetik' ke saluran yang sesuai
        $this->broadcastPusher($channelName, 'mengetik', [
            'sender_id' => $myId,
            'sender_name' => auth()->user()->name
        ]);

        return response()->json(['success' => true]);
    }

    /**
     * Hapus Pesan (Hanya Admin / Guru)
     */
    public function destroy($id)
    {
        $message = Message::findOrFail($id);
        
        if (!auth()->user()->hasRole('Superadmin') && !auth()->user()->hasRole('Guru')) {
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
            'body' => $message->body
        ]);

        return response()->json(['success' => true]);
    }
}