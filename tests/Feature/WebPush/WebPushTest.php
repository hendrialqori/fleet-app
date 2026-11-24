<?php

use App\Support\WebPush;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;

// Kunci browser dari test vector RFC 8291 lampiran A
const UA_PRIVATE = 'q1dXpw3UpT5VOmu_cf_v6ih07Aems3njxI-JWgLcM94';
const UA_PUBLIC = 'BCVxsr7N_eNgVRqvHtD0zTZsEc6-VV-JvLexhqUzORcxaOzi6-AYWXvTBHm4bjyPjs7Vd8pZGH6SRpkNtoIAiw4';
const AUTH_SECRET = 'BTBZMqHH6r4Tts7J_aSIgg';

function b64u(string $value): string
{
    return base64_decode(strtr($value, '-_', '+/'));
}

function p256PublicKey(string $point): OpenSSLAsymmetricKey
{
    return openssl_pkey_get_public("-----BEGIN PUBLIC KEY-----\n"
        .chunk_split(base64_encode(hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200').$point), 64, "\n")
        ."-----END PUBLIC KEY-----\n");
}

/**
 * Dekripsi seperti yang dilakukan browser penerima (aes128gcm), untuk membuktikan pesan bisa dibaca.
 */
function decryptAsBrowser(string $body): string
{
    $salt = substr($body, 0, 16);
    $asPublic = substr($body, 21, 65);
    $uaPublic = b64u(UA_PUBLIC);

    $der = "\x30\x77\x02\x01\x01\x04\x20".b64u(UA_PRIVATE)."\xa0\x0a\x06\x08".hex2bin('2a8648ce3d030107')."\xa1\x44\x03\x42\x00".$uaPublic;
    $uaPrivate = openssl_pkey_get_private("-----BEGIN EC PRIVATE KEY-----\n".chunk_split(base64_encode($der), 64, "\n")."-----END EC PRIVATE KEY-----\n");

    $secret = openssl_pkey_derive(p256PublicKey($asPublic), $uaPrivate, 32);
    $ikm = hash_hkdf('sha256', $secret, 32, "WebPush: info\x00".$uaPublic.$asPublic, b64u(AUTH_SECRET));
    $cek = hash_hkdf('sha256', $ikm, 16, "Content-Encoding: aes128gcm\x00", $salt);
    $nonce = hash_hkdf('sha256', $ikm, 12, "Content-Encoding: nonce\x00", $salt);
    $plain = openssl_decrypt(substr($body, 86, -16), 'aes-128-gcm', $cek, OPENSSL_RAW_DATA, $nonce, substr($body, -16));

    // Buang padding: penanda 0x02 lalu nol di belakang
    return substr($plain, 0, strrpos($plain, "\x02"));
}

afterEach(fn () => WebPush::fakeHttp(null));

function configureVapid(): array
{
    $keys = WebPush::generateKeys();
    config([
        'webpush.enabled' => true,
        'webpush.public_key' => $keys['publicKey'],
        'webpush.private_key' => $keys['privateKey'],
        'webpush.subject' => 'mailto:fleet@example.test',
    ]);

    return $keys;
}

it('is disabled until keys and a subject are configured', function () {
    configureVapid();
    expect(WebPush::enabled())->toBeTrue()
        ->and(WebPush::publicKey())->toBe(config('webpush.public_key'));

    config(['webpush.subject' => null]);
    expect(WebPush::enabled())->toBeFalse();

    configureVapid();
    config(['webpush.enabled' => false]);
    expect(WebPush::enabled())->toBeFalse();
});

it('accepts only official push service endpoints', function (string $url, bool $valid) {
    expect(WebPush::isValidEndpoint($url))->toBe($valid);
})->with([
    ['https://fcm.googleapis.com/fcm/send/abc', true],
    ['https://updates.push.services.mozilla.com/wpush/v2/abc', true],
    ['https://web.push.apple.com/QGx', true],
    ['https://wns2-par02p.notify.windows.com/w/?token=abc', true],
    ['http://fcm.googleapis.com/fcm/send/abc', false],
    ['https://fcm.googleapis.com:8443/fcm/send/abc', false],
    ['https://user:pass@fcm.googleapis.com/fcm/send/abc', false],
    ['https://fcm.googleapis.com.evil.test/x', false],
    ['https://push.apple.com/x', false],
    ['https://127.0.0.1/x', false],
    ['https://fcm.googleapis.com', false],
]);

it('validates the shape of subscription keys', function () {
    expect(WebPush::isValidKeys(UA_PUBLIC, AUTH_SECRET))->toBeTrue()
        ->and(WebPush::isValidKeys(UA_PUBLIC, 'c2hvcnQ'))->toBeFalse()
        ->and(WebPush::isValidKeys('BCVx', AUTH_SECRET))->toBeFalse()
        ->and(WebPush::isValidKeys('bukan base64!', AUTH_SECRET))->toBeFalse()
        ->and(WebPush::isValidKeys(null, null))->toBeFalse();
});

it('sends encrypted messages and reports expired subscriptions', function () {
    configureVapid();
    $sent = [];
    $handler = HandlerStack::create(new MockHandler([new Response(201), new Response(410, [], 'gone')]));
    $handler->push(Middleware::history($sent));
    WebPush::fakeHttp($handler);

    $results = WebPush::send([
        'hp-a' => ['endpoint' => 'https://fcm.googleapis.com/fcm/send/a', 'p256dh' => UA_PUBLIC, 'auth' => AUTH_SECRET],
        'hp-b' => ['endpoint' => 'https://evil.test/b', 'p256dh' => UA_PUBLIC, 'auth' => AUTH_SECRET],
        'hp-c' => (object) ['endpoint' => 'https://updates.push.services.mozilla.com/wpush/v2/c', 'keys' => ['p256dh' => UA_PUBLIC, 'auth' => AUTH_SECRET]],
    ], ['title' => 'Pengingat', 'body' => 'Isi log hari ini'], ['TTL' => 600, 'urgency' => 'high']);

    expect(array_keys($results))->toBe(['hp-a', 'hp-b', 'hp-c'])
        ->and($results['hp-a'])->toMatchArray(['ok' => true, 'expired' => false, 'status' => 201])
        ->and($results['hp-b'])->toMatchArray(['ok' => false, 'expired' => false, 'status' => 0])
        ->and($results['hp-c'])->toMatchArray(['ok' => false, 'expired' => true, 'status' => 410])
        ->and($sent)->toHaveCount(2);

    $request = $sent[0]['request'];
    expect((string) $request->getUri())->toBe('https://fcm.googleapis.com/fcm/send/a')
        ->and($request->getHeaderLine('TTL'))->toBe('600')
        ->and($request->getHeaderLine('Urgency'))->toBe('high')
        ->and($request->getHeaderLine('Content-Encoding'))->toBe('aes128gcm')
        ->and($request->getHeaderLine('Authorization'))->toStartWith('vapid t=')->toEndWith('k='.config('webpush.public_key'))
        ->and(json_decode(decryptAsBrowser((string) $request->getBody()), true))->toBe(['title' => 'Pengingat', 'body' => 'Isi log hari ini'])
        ->and((string) $sent[1]['request']->getUri())->toBe('https://updates.push.services.mozilla.com/wpush/v2/c');
});

it('refuses to send when web push is not configured', function () {
    config(['webpush.public_key' => null]);

    WebPush::send([], ['title' => 'x']);
})->throws(RuntimeException::class);
