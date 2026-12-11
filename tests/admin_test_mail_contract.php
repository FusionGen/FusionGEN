<?php
declare(strict_types=1);
require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../app/FusionGen/Identity/Principal.php';
require __DIR__ . '/../app/FusionGen/Email/EmailMessage.php';
require __DIR__ . '/../modules/admin/Controllers/SettingsAdminController.php';
function service(string $name): object { return $GLOBALS['mailTestServices'][$name]; }
function config(string $name): object { return $GLOBALS['mailTestConfig'][$name]; }
function csrf_token(): string { return 'csrf_test'; }
function csrf_hash(): string { return 'fresh'; }
function lang(string $key): string { return $key; }
function log_message(...$args): void {
    if (str_contains(json_encode($args), 'PRIVATE')) throw new RuntimeException('Secret logged.');
}
final class SmtpTestRequest extends CodeIgniter\HTTP\IncomingRequest {
    public mixed $email = '';
    public function __construct() {}
    public function getPost($index = null, $filter = null, $flags = null) { return $this->email; }
    public function getLocale(): string { return 'en'; }
}
final class SmtpTestResponse extends CodeIgniter\HTTP\Response {
    public array $payload = [];
    public function __construct() {}
    public function setJSON($body, bool $unencoded = false) { $this->payload = $body; return $this; }
}
$identity = new class { public ?object $principal; public function current(): ?object { return $this->principal; } };
$identity->principal = new FusionGen\Identity\Principal(1, 'ADMIN', 'Admin', 'en');
$throttle = new class { public bool $allow = true; public function check($key, $count, $seconds): bool {
    if ($key !== 'admin-smtp-test-1' || $count !== 3 || $seconds !== 60) throw new RuntimeException('Missing per-account limit.'); return $this->allow;
} };
$delivery = new class { public array $messages = []; public bool $sent = true; public bool $fail = false;
    public function sendTest($message): bool { $this->messages[] = $message; if ($this->fail) throw new RuntimeException('PRIVATE transport credentials'); return $this->sent; }
};
$GLOBALS['mailTestServices'] = ['identity' => $identity, 'throttler' => $throttle, 'fusionMailDispatcher' => $delivery];
$site = (object) ['hasSmtp' => true]; $mail = (object) ['sender' => 'sender@example.test'];
$GLOBALS['mailTestConfig'] = [Config\Site::class => $site, Config\MailSettings::class => $mail];
$request = new SmtpTestRequest(); $controller = new Modules\Admin\Controllers\SettingsAdminController(); $reflection = new ReflectionClass($controller);
$reflection->getProperty('request')->setValue($controller, $request);
$tokenResponse = new SmtpTestResponse();
$reflection->getProperty('response')->setValue($controller, $tokenResponse);
if ($controller->testMailToken()->payload !== ['status' => 'success', 'csrfName' => 'csrf_test', 'csrfHash' => 'fresh']) throw new RuntimeException('Unlocked ACP preflight must not require a pending PIN session.');
$run = static function ($email, int $status) use ($controller, $reflection, $request): void {
    $request->email = $email; $response = new SmtpTestResponse();
    $reflection->getProperty('response')->setValue($controller, $response);
    $result = $controller->testMail();
    if ($result->getStatusCode() !== $status || $result->payload['ok'] !== ($status === 200) || $result->payload['csrfHash'] !== 'fresh') throw new RuntimeException('Unexpected mail test response: ' . $result->getStatusCode());
    if (str_contains(json_encode($result->payload), 'PRIVATE')) throw new RuntimeException('Secret in response.');
};
foreach (['', 'broken', 'one@example.test,two@example.test', "one@example.test\r\nBcc: other@example.test", ['email@example.test'], str_repeat('a', 255) . '@example.test'] as $invalid) $run($invalid, 422);
if ($delivery->messages !== []) throw new RuntimeException('Invalid recipients reached transport.');
$site->hasSmtp = false; $run('test@example.test', 422); $site->hasSmtp = true;
$throttle->allow = false; $run('test@example.test', 429); $throttle->allow = true;
$principal = $identity->principal; $identity->principal = null; $run('test@example.test', 403); $identity->principal = $principal;
$run(' test@example.test ', 200);
if (count($delivery->messages) !== 1 || $delivery->messages[0]->recipient !== 'test@example.test' || $delivery->messages[0]->accountId !== 1) throw new RuntimeException('Recipient or acting account changed.');
$delivery->sent = false; $run('test@example.test', 503); $delivery->fail = true; $run('test@example.test', 503);
$routes = file_get_contents(__DIR__ . '/../modules/admin/Config/Routes.php');
if (!str_contains($routes, "'permission:admin.manage_settings'") || !str_contains($routes, "::testMail', \$settingsOptions")) throw new RuntimeException('Test mail route lacks ACP permission contract.');
if (!str_contains($routes, "::testMailToken', \$settingsOptions") || !str_contains(file_get_contents(__DIR__ . '/../modules/admin/Controllers/SettingsAdminController.php'), "'mailTestTokenUrl' => site_url('admin/settings/mail/test/token')")) throw new RuntimeException('Mail token must use its own unlocked ACP permission-filtered route.');
echo "ACP test mail passed: identity, single-recipient validation, configured transport, rate limit, success, failures, CSRF fields and secret safety.\n";
