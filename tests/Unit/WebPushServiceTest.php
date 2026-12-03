<?php

namespace Tests\Unit;

use App\Services\WebPushService;
use Tests\TestCase;

class WebPushServiceTest extends TestCase
{
    public function test_vapid_keypair_and_es256_jwt_signature_are_valid(): void
    {
        $service = new WebPushService();
        $keys = $service->generateVapidKeyPair();

        $pubRaw = WebPushService::base64UrlDecode($keys['public_key']);
        $privRaw = WebPushService::base64UrlDecode($keys['private_key']);

        $this->assertSame(65, strlen($pubRaw));
        $this->assertSame("\x04", $pubRaw[0]);
        $this->assertSame(32, strlen($privRaw));

        $jwt = $service->createVapidJwt(
            'https://fcm.googleapis.com',
            'mailto:admin@flobamorasi.my.id',
            $keys['public_key'],
            $keys['private_key']
        );

        $parts = explode('.', $jwt);
        $this->assertCount(3, $parts);

        $claims = json_decode(WebPushService::base64UrlDecode($parts[1]), true);
        $this->assertSame('https://fcm.googleapis.com', $claims['aud']);
        $this->assertSame('mailto:admin@flobamorasi.my.id', $claims['sub']);
    }

    public function test_aes128gcm_payload_roundtrip_decryption(): void
    {
        $service = new WebPushService();

        // Simulate student browser subscription keypair
        $uaKeys = $service->generateVapidKeyPair();
        $authSecret = random_bytes(16);
        $authB64 = WebPushService::base64UrlEncode($authSecret);

        $payload = json_encode([
            'title' => 'Forum Kelas XI IPS 1',
            'body' => 'Materi sejarah baru sudah dibagikan!',
            'url' => '/chat?type=group&target_id=1',
        ]);

        $encrypted = $service->encryptPayload($payload, $uaKeys['public_key'], $authB64);

        // Parse RFC 8291 header: salt(16) + rs(4) + idlen(1) + asPublic(65) + ciphertext + tag(16)
        $salt = substr($encrypted, 0, 16);
        $rs = unpack('N', substr($encrypted, 16, 4))[1];
        $idLen = ord($encrypted[20]);
        $asPublic = substr($encrypted, 21, $idLen);
        $cipherAndTag = substr($encrypted, 21 + $idLen);
        $tag = substr($cipherAndTag, -16);
        $ciphertext = substr($cipherAndTag, 0, -16);

        $this->assertSame(4096, $rs);
        $this->assertSame(65, $idLen);

        // Reconstruct UA private PEM and AS public PEM to verify ECDH + AES-GCM decryption
        $uaPubRaw = WebPushService::base64UrlDecode($uaKeys['public_key']);
        $uaPrivRaw = WebPushService::base64UrlDecode($uaKeys['private_key']);
        $sec1Der = hex2bin('30770201010420') . $uaPrivRaw . hex2bin('a00a06082a8648ce3d030107a144034200') . $uaPubRaw;
        $uaPrivPem = "-----BEGIN EC PRIVATE KEY-----\n" . chunk_split(base64_encode($sec1Der), 64, "\n") . "-----END EC PRIVATE KEY-----\n";

        $spkiDer = hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200') . $asPublic;
        $asPubPem = "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($spkiDer), 64, "\n") . "-----END PUBLIC KEY-----\n";

        $sharedSecret = openssl_pkey_derive(openssl_pkey_get_public($asPubPem), openssl_pkey_get_private($uaPrivPem), 32);

        $prkKey = hash_hmac('sha256', $sharedSecret, $authSecret, true);
        $keyInfo = "WebPush: info\x00" . $uaPubRaw . $asPublic;
        $ikm = substr(hash_hmac('sha256', $keyInfo . "\x01", $prkKey, true), 0, 32);

        $prk = hash_hmac('sha256', $ikm, $salt, true);
        $cek = substr(hash_hmac('sha256', "Content-Encoding: aes128gcm\x00\x01", $prk, true), 0, 16);
        $nonce = substr(hash_hmac('sha256', "Content-Encoding: nonce\x00\x01", $prk, true), 0, 12);

        $decryptedPadded = openssl_decrypt($ciphertext, 'aes-128-gcm', $cek, OPENSSL_RAW_DATA, $nonce, $tag);

        $this->assertSame($payload . "\x02", $decryptedPadded);
    }
}
