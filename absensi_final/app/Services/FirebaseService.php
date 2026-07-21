<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * FirebaseService Kirim push notification via FCM
 *
 * Mendukung dua mode (dipilih otomatis):
 * Mode A FCM HTTP v1 (pakai firebase_credentials.json)
 * Mode B FCM Legacy API (pakai FIREBASE_SERVER_KEY di .env)
 *
 * Jika keduanya tidak dikonfigurasi, notifikasi di-skip dan dicatat ke log.
 */
class FirebaseService
{
 // Mode A: FCM HTTP v1
 protected ?string $credentialsPath;
 protected ?string $projectId = null;

 // Mode B: FCM Legacy
 protected ?string $serverKey;

 public function __construct()
 {
 // Mode A: cek keberadaan file credentials
 $path = base_path('firebase_credentials.json');
 if (file_exists($path)) {
 $json = json_decode(file_get_contents($path), true);
 if (isset($json['project_id'], $json['private_key'], $json['client_email'])) {
 $this->credentialsPath = $path;
 $this->projectId = $json['project_id'];
 }
 }

 // Mode B: ambil server key dari .env
 $this->serverKey = config('services.firebase.server_key')
 ?? env('FIREBASE_SERVER_KEY');
 }

 /**
 * Kirim push notification ke satu device token.
 *
 * @param string $token FCM device token penerima
 * @param string $title Judul notifikasi
 * @param string $body Isi notifikasi
 * @param array $data Data tambahan (opsional)
 */
 public function sendNotification(string $token, string $title, string $body, array $data = []): mixed
 {
 if (empty($token)) {
 Log::warning('FCM: token kosong, notifikasi dilewati.');
 return null;
 }

 // Pilih mode
 if ($this->credentialsPath && $this->projectId) {
 return $this->sendViaV1($token, $title, $body, $data);
 }

 if ($this->serverKey) {
 return $this->sendViaLegacy($token, $title, $body, $data);
 }

 // Tidak ada konfigurasi log saja agar alur utama tidak crash
 Log::info("FCM (no-config) token={$token} | {$title}: {$body}");
 return null;
 }

 //
 // Mode A: FCM HTTP v1 (pakai firebase_credentials.json)
 //
 protected function sendViaV1(string $token, string $title, string $body, array $data): mixed
 {
 try {
 $accessToken = $this->getV1AccessToken();

 $payload = [
 'message' => [
 'token' => $token,
 'notification' => [
 'title' => $title,
 'body' => $body,
 ],
 'android' => [
 'priority' => 'high',
 'notification' => [
 'sound' => 'default',
 'click_action' => 'FLUTTER_NOTIFICATION_CLICK',
 ],
 ],
 ],
 ];

 if (!empty($data)) {
 $payload['message']['data'] = array_map('strval', $data);
 }

 $response = Http::withHeaders([
 'Authorization' => 'Bearer ' . $accessToken,
 'Content-Type' => 'application/json',
 ])->post(
 "https://fcm.googleapis.com/v1/projects/{$this->projectId}/messages:send",
 $payload
 );

 if ($response->failed()) {
 Log::error('FCM v1 error: ' . $response->body());
 }

 return $response->json();

 } catch (\Throwable $e) {
 Log::error('FCM v1 exception: ' . $e->getMessage());
 return null;
 }
 }

 /**
 * Buat OAuth2 access token dari Service Account JSON
 * tanpa dependency package tambahan (murni PHP + openssl).
 */
 protected function getV1AccessToken(): string
 {
 $creds = json_decode(file_get_contents($this->credentialsPath), true);

 $now = time();
 $header = $this->base64url(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
 $payload = $this->base64url(json_encode([
 'iss' => $creds['client_email'],
 'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
 'aud' => 'https://oauth2.googleapis.com/token',
 'iat' => $now,
 'exp' => $now + 3600,
 ]));

 $toSign = $header . '.' . $payload;
 $key = openssl_pkey_get_private($creds['private_key']);
 openssl_sign($toSign, $signature, $key, OPENSSL_ALGO_SHA256);
 $jwt = $toSign . '.' . $this->base64url($signature);

 $response = Http::asForm()->post('https://oauth2.googleapis.com/token', [
 'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
 'assertion' => $jwt,
 ]);

 $result = $response->json();

 if (empty($result['access_token'])) {
 throw new \RuntimeException('FCM v1: gagal mendapatkan access token. ' . json_encode($result));
 }

 return $result['access_token'];
 }

 private function base64url(string $data): string
 {
 return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
 }

 //
 // Mode B: FCM Legacy API (pakai FIREBASE_SERVER_KEY)
 //
 protected function sendViaLegacy(string $token, string $title, string $body, array $data): mixed
 {
 try {
 $payload = [
 'to' => $token,
 'priority' => 'high',
 'notification' => [
 'title' => $title,
 'body' => $body,
 'sound' => 'default',
 ],
 'data' => array_merge([
 'title' => $title,
 'body' => $body,
 ], $data)
 ];

 $response = Http::withHeaders([
 'Authorization' => 'key=' . $this->serverKey,
 'Content-Type' => 'application/json',
 ])->post('https://fcm.googleapis.com/fcm/send', $payload);

 if ($response->failed()) {
 Log::error('FCM legacy error: ' . $response->body());
 }

 return $response->json();

 } catch (\Throwable $e) {
 Log::error('FCM legacy exception: ' . $e->getMessage());
 return null;
 }
 }
}
