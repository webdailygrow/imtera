<?php

declare(strict_types=1);

class PushSender
{
    private array $config;

    public function __construct(array $config)
    {
        $this->config = $config;
    }

    public function vendorAvailable(): bool
    {
        return is_file(__DIR__ . '/../vendor/autoload.php');
    }

    public function sendToAll(array $payload): array
    {
        $subscriptions = load_push_subscriptions();
        if (!$subscriptions) {
            return [
                'ok' => true,
                'message' => 'Подписчиков пока нет.',
                'sent' => 0,
                'failed' => 0,
                'reports' => [],
            ];
        }

        $sent = 0;
        $failed = 0;
        $reports = [];
        $expiredEndpoints = [];

        foreach ($subscriptions as $subscription) {
            $endpoint = (string)($subscription['endpoint'] ?? '');
            try {
                $response = $this->sendWebPush($subscription, $payload);
                $status = (int)($response['status'] ?? 0);
                if ($status >= 200 && $status < 300) {
                    $sent++;
                    $reports[] = 'OK [' . $status . ']: ' . $endpoint;
                } else {
                    $failed++;
                    $reports[] = 'FAIL [' . $status . ']: ' . $endpoint . ' — ' . trim((string)($response['error'] ?? $response['body'] ?? 'unknown error'));
                    if (in_array($status, [404, 410], true)) {
                        $expiredEndpoints[] = $endpoint;
                    }
                }
            } catch (Throwable $e) {
                $failed++;
                $reports[] = 'FAIL [exception]: ' . $endpoint . ' — ' . $e->getMessage();
            }
        }

        if ($expiredEndpoints) {
            $all = load_push_subscriptions();
            $all = array_values(array_filter($all, static fn(array $item): bool => !in_array((string)($item['endpoint'] ?? ''), $expiredEndpoints, true)));
            save_push_subscriptions($all);
        }

        return [
            'ok' => true,
            'message' => 'Отправка завершена.',
            'sent' => $sent,
            'failed' => $failed,
            'reports' => $reports,
        ];
    }

    private function sendWebPush(array $subscription, array $payload): array
    {
        $endpoint = (string)($subscription['endpoint'] ?? '');
        $p256dh = (string)($subscription['keys']['p256dh'] ?? '');
        $auth = (string)($subscription['keys']['auth'] ?? '');
        if ($endpoint === '' || $p256dh === '' || $auth === '') {
            throw new RuntimeException('В подписке не хватает endpoint / p256dh / auth.');
        }

        $body = $this->encryptPayload(
            json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            $p256dh,
            $auth
        );

        $vapid = $this->buildVapidHeaders($endpoint);
        $headers = [
            'TTL: 86400',
            'Content-Encoding: aes128gcm',
            'Content-Type: application/octet-stream',
            'Authorization: ' . $vapid['authorization'],
            'Content-Length: ' . strlen($body),
        ];

        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_CONNECTTIMEOUT => 15,
        ]);

        $raw = curl_exec($ch);
        $errno = curl_errno($ch);
        $error = curl_error($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $headerSize = (int)curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        curl_close($ch);

        if ($raw === false) {
            return ['status' => 0, 'body' => '', 'error' => $error ?: ('curl_errno=' . $errno)];
        }

        return [
            'status' => $status,
            'headers' => substr($raw, 0, $headerSize),
            'body' => substr($raw, $headerSize),
            'error' => $error,
        ];
    }

    private function encryptPayload(string $json, string $userPublicKeyB64Url, string $authSecretB64Url): string
    {
        $userPublicRaw = $this->base64UrlDecode($userPublicKeyB64Url);
        $authSecret = $this->base64UrlDecode($authSecretB64Url);
        if (strlen($userPublicRaw) !== 65 || $userPublicRaw[0] !== "\x04") {
            throw new RuntimeException('Некорректный p256dh ключ подписчика.');
        }
        if (strlen($authSecret) < 16) {
            throw new RuntimeException('Некорректный auth secret подписчика.');
        }

        $ephemeral = openssl_pkey_new([
            'private_key_type' => OPENSSL_KEYTYPE_EC,
            'curve_name' => 'prime256v1',
        ]);
        if ($ephemeral === false) {
            throw new RuntimeException('Не удалось создать временный EC-ключ.');
        }

        $ephemeralDetails = openssl_pkey_get_details($ephemeral);
        if (!is_array($ephemeralDetails) || !isset($ephemeralDetails['ec']['x'], $ephemeralDetails['ec']['y'])) {
            throw new RuntimeException('Не удалось прочитать временный EC-ключ.');
        }

        $serverPublicRaw = "\x04" . $ephemeralDetails['ec']['x'] . $ephemeralDetails['ec']['y'];
        $userPublicPem = $this->publicKeyPemFromUncompressedPoint($userPublicRaw);
        $sharedSecret = openssl_pkey_derive($userPublicPem, $ephemeral, 32);
        if ($sharedSecret === false || strlen($sharedSecret) !== 32) {
            throw new RuntimeException('Не удалось вычислить ECDH shared secret.');
        }

        $salt = random_bytes(16);
        $prkKey = hash_hmac('sha256', $sharedSecret, $authSecret, true);
        $keyInfo = "WebPush: info\x00" . $userPublicRaw . $serverPublicRaw;
        $ikm = hash_hmac('sha256', $keyInfo . "\x01", $prkKey, true);
        $prk = hash_hmac('sha256', $ikm, $salt, true);
        $cek = substr(hash_hmac('sha256', "Content-Encoding: aes128gcm\x00\x01", $prk, true), 0, 16);
        $nonce = substr(hash_hmac('sha256', "Content-Encoding: nonce\x00\x01", $prk, true), 0, 12);

        $recordSize = 4096;
        $plaintext = $json . "\x02";
        $tag = '';
        $ciphertext = openssl_encrypt($plaintext, 'aes-128-gcm', $cek, OPENSSL_RAW_DATA, $nonce, $tag, '', 16);
        if ($ciphertext === false || strlen($tag) !== 16) {
            throw new RuntimeException('Не удалось зашифровать payload.');
        }

        $header = $salt . pack('N', $recordSize) . chr(strlen($serverPublicRaw)) . $serverPublicRaw;
        return $header . $ciphertext . $tag;
    }

    private function buildVapidHeaders(string $endpoint): array
    {
        $publicRaw = $this->base64UrlDecode((string)$this->config['vapid_public_key']);
        $privateRaw = $this->base64UrlDecode((string)$this->config['vapid_private_key']);
        if (strlen($publicRaw) !== 65 || strlen($privateRaw) !== 32) {
            throw new RuntimeException('Некорректные VAPID-ключи в config.php.');
        }

        $aud = $this->audienceFromEndpoint($endpoint);
        $jwtHeader = ['typ' => 'JWT', 'alg' => 'ES256'];
        $jwtPayload = [
            'aud' => $aud,
            'exp' => time() + 12 * 60 * 60,
            'sub' => (string)$this->config['vapid_subject'],
        ];

        $segments = [
            $this->base64UrlEncode(json_encode($jwtHeader, JSON_UNESCAPED_SLASHES)),
            $this->base64UrlEncode(json_encode($jwtPayload, JSON_UNESCAPED_SLASHES)),
        ];
        $signingInput = implode('.', $segments);

        $privatePem = $this->privateKeyPemFromScalar($privateRaw, $publicRaw);
        $signatureDer = '';
        $ok = openssl_sign($signingInput, $signatureDer, $privatePem, OPENSSL_ALGO_SHA256);
        if (!$ok) {
            throw new RuntimeException('Не удалось подписать VAPID JWT.');
        }

        $segments[] = $this->base64UrlEncode($this->ecdsaDerToJose($signatureDer, 64));
        $jwt = implode('.', $segments);

        return [
            'authorization' => 'vapid t=' . $jwt . ', k=' . $this->base64UrlEncode($publicRaw),
        ];
    }

    private function audienceFromEndpoint(string $endpoint): string
    {
        $parts = parse_url($endpoint);
        if (!$parts || empty($parts['scheme']) || empty($parts['host'])) {
            throw new RuntimeException('Некорректный endpoint push-сервиса.');
        }
        $aud = $parts['scheme'] . '://' . $parts['host'];
        if (!empty($parts['port'])) {
            $port = (int)$parts['port'];
            $isDefault = ($parts['scheme'] === 'https' && $port === 443) || ($parts['scheme'] === 'http' && $port === 80);
            if (!$isDefault) {
                $aud .= ':' . $port;
            }
        }
        return $aud;
    }

    private function publicKeyPemFromUncompressedPoint(string $point): string
    {
        $derPrefix = hex2bin('3059301306072A8648CE3D020106082A8648CE3D030107034200');
        $der = $derPrefix . $point;
        return "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($der), 64, "\n") . "-----END PUBLIC KEY-----\n";
    }

    private function privateKeyPemFromScalar(string $privateScalar, string $publicPoint): string
    {
        $ecPrivateKey = $this->asn1Sequence(
            $this->asn1Integer("\x01") .
            $this->asn1OctetString($privateScalar) .
            $this->asn1ContextSpecific(1, $this->asn1BitString($publicPoint))
        );

        $algorithmIdentifier = $this->asn1Sequence(
            $this->asn1ObjectIdentifier('1.2.840.10045.2.1') .
            $this->asn1ObjectIdentifier('1.2.840.10045.3.1.7')
        );

        $privateKeyInfo = $this->asn1Sequence(
            $this->asn1Integer("\x00") .
            $algorithmIdentifier .
            $this->asn1OctetString($ecPrivateKey)
        );

        return "-----BEGIN PRIVATE KEY-----\n" . chunk_split(base64_encode($privateKeyInfo), 64, "\n") . "-----END PRIVATE KEY-----\n";
    }

    private function ecdsaDerToJose(string $der, int $partLength): string
    {
        $offset = 0;
        if (ord($der[$offset++]) !== 0x30) {
            throw new RuntimeException('Некорректная DER-подпись (SEQUENCE).');
        }
        $this->readDerLength($der, $offset);
        $r = $this->readDerInteger($der, $offset);
        $s = $this->readDerInteger($der, $offset);
        return str_pad(ltrim($r, "\x00"), $partLength / 2, "\x00", STR_PAD_LEFT)
             . str_pad(ltrim($s, "\x00"), $partLength / 2, "\x00", STR_PAD_LEFT);
    }

    private function readDerInteger(string $der, int &$offset): string
    {
        if (ord($der[$offset++]) !== 0x02) {
            throw new RuntimeException('Некорректная DER-подпись (INTEGER).');
        }
        $len = $this->readDerLength($der, $offset);
        $value = substr($der, $offset, $len);
        $offset += $len;
        return $value;
    }

    private function readDerLength(string $der, int &$offset): int
    {
        $length = ord($der[$offset++]);
        if (($length & 0x80) === 0) {
            return $length;
        }
        $numBytes = $length & 0x7F;
        $length = 0;
        for ($i = 0; $i < $numBytes; $i++) {
            $length = ($length << 8) | ord($der[$offset++]);
        }
        return $length;
    }

    private function asn1Sequence(string $value): string
    {
        return "\x30" . $this->asn1Length(strlen($value)) . $value;
    }

    private function asn1Integer(string $value): string
    {
        if ($value === '' || (ord($value[0]) & 0x80)) {
            $value = "\x00" . $value;
        }
        return "\x02" . $this->asn1Length(strlen($value)) . $value;
    }

    private function asn1OctetString(string $value): string
    {
        return "\x04" . $this->asn1Length(strlen($value)) . $value;
    }

    private function asn1BitString(string $value): string
    {
        return "\x03" . $this->asn1Length(strlen($value) + 1) . "\x00" . $value;
    }

    private function asn1ContextSpecific(int $tagNumber, string $value): string
    {
        return chr(0xA0 + $tagNumber) . $this->asn1Length(strlen($value)) . $value;
    }

    private function asn1ObjectIdentifier(string $oid): string
    {
        $parts = array_map('intval', explode('.', $oid));
        $first = (40 * $parts[0]) + $parts[1];
        $encoded = chr($first);
        foreach (array_slice($parts, 2) as $part) {
            $segment = '';
            do {
                $segment = chr($part & 0x7F) . $segment;
                $part >>= 7;
            } while ($part > 0);
            $len = strlen($segment);
            for ($i = 0; $i < $len - 1; $i++) {
                $segment[$i] = chr(ord($segment[$i]) | 0x80);
            }
            $encoded .= $segment;
        }
        return "\x06" . $this->asn1Length(strlen($encoded)) . $encoded;
    }

    private function asn1Length(int $length): string
    {
        if ($length < 128) {
            return chr($length);
        }
        $temp = '';
        while ($length > 0) {
            $temp = chr($length & 0xFF) . $temp;
            $length >>= 8;
        }
        return chr(0x80 | strlen($temp)) . $temp;
    }

    private function base64UrlDecode(string $value): string
    {
        $remainder = strlen($value) % 4;
        if ($remainder > 0) {
            $value .= str_repeat('=', 4 - $remainder);
        }
        $decoded = base64_decode(strtr($value, '-_', '+/'), true);
        if ($decoded === false) {
            throw new RuntimeException('Ошибка base64url decoding.');
        }
        return $decoded;
    }

    private function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
