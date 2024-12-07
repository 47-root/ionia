<?php

namespace App\Helpers;

use DateTime;

class JWT
{
    public static function encode($data = array(), $ttl = '') {
        try {
            // TODO: Fix error handling
            $authSign = env('JWT_SECRET') ?? '';
            if (!$authSign) {
                throw new \Exception('Missing signature environment');
            }
            $authTTL = new \DateInterval('PT' . strtoupper( env('JWT_TTL') ?? '24h'));
            if(!empty($ttl)) {
                $authTTL = new \DateInterval($ttl);
            }

            $authExp = (new \DateTime())->add($authTTL);
        } catch (\Exception $e) {
            return ['status' => 'error', 'errors' => ['Invalid auth token settings'], 'message' => $e->getMessage()];
        }

        $header = json_encode(['typ' => 'JWT', 'alg' => 'HS256']);
        $base64UrlHeader = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($header));

        $data['exp'] = $authExp->getTimestamp();

        $payload = json_encode($data);

        $base64UrlPayload = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($payload));
        $signature = hash_hmac('sha256', $base64UrlHeader . '.' . $base64UrlPayload, $authSign, true);
        $base64UrlSignature = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($signature));
        $jwt = $base64UrlHeader . '.' . $base64UrlPayload . '.' . $base64UrlSignature;

        return ['status' => "success", 'token' => $jwt];
    }

    public static function decode($token = "") {
        if(!empty($token)) {
            return json_decode(base64_decode(str_replace('_', '/', str_replace('-','+',explode('.', $token)[1]))));
        } else {
            return false;
        }
    }

    public static function validate($token = "")
    {

        if (!empty($token)) {

            $parts = explode('.', $token);
            if (count($parts) !== 3) {
                return false;
            }

            list($header, $payload, $signature) = $parts;
            $decodedPayload = self::decode($token);
            if (!$decodedPayload) {
                return false;
            }

            $expectedSignature = self::base64UrlEncode(
                hash_hmac('sha256', "$header.$payload", env('JWT_SECRET'), true)
            );

            $currentTimestamp = (new DateTime())->getTimestamp();

            if ($expectedSignature === $signature && $currentTimestamp < $decodedPayload->exp) {
                return true;
            }

        }

        return false;
    }

    protected static function base64UrlEncode($data)
    {
        return str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($data));
    }
}
