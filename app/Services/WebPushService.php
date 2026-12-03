<?php

namespace App\Services;

use App\Models\PushSubscription;
use App\Models\Setting;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Pure-PHP RFC 8291 (aes128gcm) + RFC 8292 (VAPID ES256) Web Push sender.
 * Does not require external Composer dependencies on shared hosting.
 */
class WebPushService
{
    private const P256_SPKI_PREFIX = '3059301306072a8648ce3d020106082a8648ce3d030107034200';
    private const P256_SEC1_PREFIX = '30770201010420';
    private const P256_SEC1_MID = 'a00a06082a8648ce3d030107a144034200';

    public function getOrGenerateVapidKeys(): array
    {
        $envPublic = env('VAPID_PUBLIC_KEY');
        $envPrivate = env('VAPID_PRIVATE_KEY');
        if ($envPublic && $envPrivate) {
            return [
                'public_key' => $envPublic,
                'private_key' => $envPrivate,
            ];
        }

        if (Schema::hasTable('settings')) {
            $pub = Setting::where('key', 'vapid_public_key')->value('value');
            $priv = Setting::where('key', 'vapid_private_key')->value('value');
            if ($pub && $priv) {
                return [
                    'public_key' => $pub,
                    'private_key' => $priv,
                ];
            }
        }

        $generated = $this->generateVapidKeyPair();

        if (Schema::hasTable('settings')) {
            Setting::updateOrCreate(
                ['key' => 'vapid_public_key'],
                ['group' => 'push', 'value' => $generated['public_key']]
            );
            Setting::updateOrCreate(
                ['key' => 'vapid_private_key'],
                ['group' => 'push', 'value' => $generated['private_key']]
            );
        }

        return $generated;
    }

    public function generateVapidKeyPair(): array
    {
        $ecKey = $this->createEcKey();
        $details = openssl_pkey_get_details($ecKey);
        if (!isset($details['ec']['x'], $details['ec']['y'], $details['ec']['d'])) {
            throw new \RuntimeException('Failed to extract EC key details for VAPID.');
        }

        $x = str_pad($details['ec']['x'], 32, "\x00", STR_PAD_LEFT);
        $y = str_pad($details['ec']['y'], 32, "\x00", STR_PAD_LEFT);
        $d = str_pad($details['ec']['d'], 32, "\x00", STR_PAD_LEFT);

        $publicRaw = "\x04" . $x . $y;

        return [
            'public_key' => self::base64UrlEncode($publicRaw),
            'private_key' => self::base64UrlEncode($d),
        ];
    }

    /**
     * Send Web Push payload to a list of user IDs concurrently using curl_multi.
     * Returns summary counts: ['sent' => int, 'failed' => int, 'expired' => int, 'total' => int].
     */
    public function sendToUsers(array $userIds, array $payload): array
    {
        $result = ['sent' => 0, 'failed' => 0, 'expired' => 0, 'total' => 0];

        if (empty($userIds) || !Schema::hasTable('push_subscriptions')) {
            return $result;
        }

        $subscriptions = PushSubscription::whereIn('user_id', array_values(array_unique($userIds)))->get();
        if ($subscriptions->isEmpty()) {
            return $result;
        }

        $keys = $this->getOrGenerateVapidKeys();
        $jsonPayload = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $subject = 'mailto:' . (Setting::where('key', 'contact_email')->value('value') ?: 'admin@flobamorasi.my.id');

        $multiHandle = curl_multi_init();
        $handles = [];

        foreach ($subscriptions as $subscription) {
            try {
                $parsed = parse_url($subscription->endpoint);
                if (!isset($parsed['scheme'], $parsed['host'])) {
                    continue;
                }
                $audience = $parsed['scheme'] . '://' . $parsed['host'] . (isset($parsed['port']) ? ':' . $parsed['port'] : '');

                $jwt = $this->createVapidJwt($audience, $subject, $keys['public_key'], $keys['private_key']);
                $encryptedBody = $this->encryptPayload(
                    $jsonPayload,
                    $subscription->public_key,
                    $subscription->auth_token
                );

                $ch = curl_init($subscription->endpoint);
                curl_setopt_array($ch, [
                    CURLOPT_POST => true,
                    CURLOPT_POSTFIELDS => $encryptedBody,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_TIMEOUT => 8,
                    CURLOPT_CONNECTTIMEOUT => 5,
                    CURLOPT_HTTPHEADER => [
                        'Authorization: vapid t=' . $jwt . ', k=' . $keys['public_key'],
                        'Content-Encoding: aes128gcm',
                        'Content-Type: application/octet-stream',
                        'TTL: 86400',
                        'Urgency: high',
                        'Content-Length: ' . strlen($encryptedBody),
                    ],
                ]);

                curl_multi_add_handle($multiHandle, $ch);
                $handles[(int) $ch] = [
                    'handle' => $ch,
                    'subscription' => $subscription,
                ];
            } catch (\Throwable $e) {
                $result['failed']++;
                Log::warning('WebPush preparation error: ' . $e->getMessage());
            }
        }

        $result['total'] = count($handles);

        if ($result['total'] > 0) {
            do {
                $status = curl_multi_exec($multiHandle, $active);
                if ($active) {
                    curl_multi_select($multiHandle, 0.2);
                }
            } while ($active && $status === CURLM_OK);

            foreach ($handles as $entry) {
                $ch = $entry['handle'];
                /** @var PushSubscription $sub */
                $sub = $entry['subscription'];
                $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);

                if ($httpCode >= 200 && $httpCode < 300) {
                    $result['sent']++;
                    $sub->forceFill(['last_used_at' => now()])->save();
                } elseif (in_array($httpCode, [404, 410], true)) {
                    $result['expired']++;
                    $sub->delete();
                } else {
                    $result['failed']++;
                }

                curl_multi_remove_handle($multiHandle, $ch);
                curl_close($ch);
            }
        }

        curl_multi_close($multiHandle);

        return $result;
    }

    public function createVapidJwt(string $audience, string $subject, string $publicKeyB64, string $privateKeyB64): string
    {
        $header = self::base64UrlEncode(json_encode(['typ' => 'JWT', 'alg' => 'ES256']));
        $claims = self::base64UrlEncode(json_encode([
            'aud' => $audience,
            'exp' => time() + 43200, // 12 jam
            'sub' => $subject,
        ], JSON_UNESCAPED_SLASHES));

        $signingInput = $header . '.' . $claims;

        $pubRaw = self::base64UrlDecode($publicKeyB64);
        $dRaw = str_pad(self::base64UrlDecode($privateKeyB64), 32, "\x00", STR_PAD_LEFT);
        if (strlen($pubRaw) !== 65 || strlen($dRaw) !== 32) {
            throw new \InvalidArgumentException('Invalid VAPID key length.');
        }

        $sec1Der = hex2bin(self::P256_SEC1_PREFIX) . $dRaw . hex2bin(self::P256_SEC1_MID) . $pubRaw;
        $pem = "-----BEGIN EC PRIVATE KEY-----\n" . chunk_split(base64_encode($sec1Der), 64, "\n") . "-----END EC PRIVATE KEY-----\n";

        $privKey = openssl_pkey_get_private($pem);
        if ($privKey === false) {
            throw new \RuntimeException('Failed to parse VAPID private key.');
        }

        if (!openssl_sign($signingInput, $derSignature, $privKey, OPENSSL_ALGO_SHA256)) {
            throw new \RuntimeException('Failed to sign VAPID JWT.');
        }

        $rawSignature = self::derToRawSignature($derSignature, 32);

        return $signingInput . '.' . self::base64UrlEncode($rawSignature);
    }

    public function encryptPayload(string $payload, string $uaPublicKeyB64, string $authSecretB64): string
    {
        $uaPublic = self::base64UrlDecode($uaPublicKeyB64);
        $authSecret = self::base64UrlDecode($authSecretB64);

        if (strlen($uaPublic) !== 65 || $uaPublic[0] !== "\x04") {
            throw new \InvalidArgumentException('Invalid client P-256 public key.');
        }
        if (strlen($authSecret) !== 16) {
            throw new \InvalidArgumentException('Invalid client auth secret.');
        }

        $asKey = $this->createEcKey();
        $asDetails = openssl_pkey_get_details($asKey);
        $asPublic = "\x04"
            . str_pad($asDetails['ec']['x'], 32, "\x00", STR_PAD_LEFT)
            . str_pad($asDetails['ec']['y'], 32, "\x00", STR_PAD_LEFT);

        $spkiDer = hex2bin(self::P256_SPKI_PREFIX) . $uaPublic;
        $uaPem = "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($spkiDer), 64, "\n") . "-----END PUBLIC KEY-----\n";
        $uaPubKey = openssl_pkey_get_public($uaPem);
        if ($uaPubKey === false) {
            throw new \RuntimeException('Failed to load client public key.');
        }

        $sharedSecret = openssl_pkey_derive($uaPubKey, $asKey, 32);
        if ($sharedSecret === false || strlen($sharedSecret) !== 32) {
            throw new \RuntimeException('Failed ECDH key derivation.');
        }

        $salt = random_bytes(16);

        // RFC 8291 Section 3.3 Key Derivation
        $prkKey = hash_hmac('sha256', $sharedSecret, $authSecret, true);
        $keyInfo = "WebPush: info\x00" . $uaPublic . $asPublic;
        $ikm = substr(hash_hmac('sha256', $keyInfo . "\x01", $prkKey, true), 0, 32);

        $prk = hash_hmac('sha256', $ikm, $salt, true);
        $cek = substr(hash_hmac('sha256', "Content-Encoding: aes128gcm\x00\x01", $prk, true), 0, 16);
        $nonce = substr(hash_hmac('sha256', "Content-Encoding: nonce\x00\x01", $prk, true), 0, 12);

        // RFC 8188 single-record encryption (delimiter 0x02)
        $paddedPlaintext = $payload . "\x02";
        $tag = '';
        $ciphertext = openssl_encrypt($paddedPlaintext, 'aes-128-gcm', $cek, OPENSSL_RAW_DATA, $nonce, $tag, '', 16);
        if ($ciphertext === false) {
            throw new \RuntimeException('AES-128-GCM encryption failed.');
        }

        $recordSize = pack('N', 4096);
        $keyIdLen = chr(strlen($asPublic));

        return $salt . $recordSize . $keyIdLen . $asPublic . $ciphertext . $tag;
    }

    public static function derToRawSignature(string $der, int $partLength = 32): string
    {
        $offset = 0;
        if (ord($der[$offset++]) !== 0x30) {
            throw new \RuntimeException('Invalid DER sequence.');
        }
        $seqLen = ord($der[$offset++]);
        if ($seqLen & 0x80) {
            $offset += ($seqLen & 0x7F);
        }

        if (ord($der[$offset++]) !== 0x02) {
            throw new \RuntimeException('Invalid DER R integer.');
        }
        $rLen = ord($der[$offset++]);
        $r = substr($der, $offset, $rLen);
        $offset += $rLen;

        if (ord($der[$offset++]) !== 0x02) {
            throw new \RuntimeException('Invalid DER S integer.');
        }
        $sLen = ord($der[$offset++]);
        $s = substr($der, $offset, $sLen);

        $r = str_pad(ltrim($r, "\x00"), $partLength, "\x00", STR_PAD_LEFT);
        $s = str_pad(ltrim($s, "\x00"), $partLength, "\x00", STR_PAD_LEFT);

        return substr($r, -$partLength) . substr($s, -$partLength);
    }

    public static function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    public static function base64UrlDecode(string $data): string
    {
        $remainder = strlen($data) % 4;
        if ($remainder) {
            $data .= str_repeat('=', 4 - $remainder);
        }
        return base64_decode(strtr($data, '-_', '+/')) ?: '';
    }

    private function createEcKey()
    {
        $args = [
            'curve_name' => 'prime256v1',
            'private_key_type' => OPENSSL_KEYTYPE_EC,
        ];

        $key = @openssl_pkey_new($args);
        if ($key !== false) {
            return $key;
        }

        $candidates = array_filter([
            getenv('OPENSSL_CONF') ?: null,
            dirname(PHP_BINARY) . '/extras/ssl/openssl.cnf',
            dirname(PHP_BINARY) . '/extras/openssl.cnf',
            dirname(PHP_BINARY) . '/openssl.cnf',
        ]);

        foreach ($candidates as $cnfPath) {
            if (is_file($cnfPath)) {
                $key = @openssl_pkey_new($args + ['config' => $cnfPath]);
                if ($key !== false) {
                    return $key;
                }
            }
        }

        throw new \RuntimeException('Unable to initialize OpenSSL EC keypair.');
    }
}
