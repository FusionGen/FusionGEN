<?php

declare(strict_types=1);

namespace FusionGen\Captcha;

use CodeIgniter\Session\SessionInterface;
use RuntimeException;

/** One-time, expiring server-side image challenge used by native modules. */
final class ImageCaptchaChallenge
{
    private const LIFETIME = 300;

    public function __construct(
        private readonly SessionInterface $session,
        private readonly string $sessionKey,
    ) {
        if (preg_match('/^fusiongen\.[a-z_]+_captcha$/D', $this->sessionKey) !== 1) {
            throw new RuntimeException('Image CAPTCHA session key is invalid.');
        }
    }

    public function image(): string
    {
        if (!function_exists('imagepng')) {
            throw new RuntimeException('GD is required for the image CAPTCHA.');
        }

        $answer = $this->answer();
        $hash = password_hash($answer, PASSWORD_DEFAULT);
        if (!is_string($hash)) {
            throw new RuntimeException('Image CAPTCHA challenge could not be secured.');
        }
        $this->session->set($this->sessionKey, [
            'hash' => $hash,
            'expiresAt' => time() + self::LIFETIME,
        ]);

        $image = imagecreatetruecolor(180, 56);
        if ($image === false) {
            throw new RuntimeException('Image CAPTCHA could not be created.');
        }

        try {
            $background = imagecolorallocate($image, 250, 251, 252);
            $foreground = imagecolorallocate($image, 32, 48, 64);
            $noise = imagecolorallocate($image, 195, 204, 214);
            imagefill($image, 0, 0, $background);
            for ($line = 0; $line < 8; ++$line) {
                imageline(
                    $image,
                    random_int(0, 179),
                    random_int(0, 55),
                    random_int(0, 179),
                    random_int(0, 55),
                    $noise,
                );
            }
            imagestring($image, 5, 29, 19, $answer, $foreground);

            ob_start();
            imagepng($image);
            $png = ob_get_clean();
        } finally {
            imagedestroy($image);
        }

        if (!is_string($png)) {
            throw new RuntimeException('Image CAPTCHA could not be encoded.');
        }

        return $png;
    }

    public function verify(string $answer): bool
    {
        $challenge = $this->session->get($this->sessionKey);
        $this->session->remove($this->sessionKey);
        $answer = strtoupper(trim($answer));

        return is_array($challenge)
            && is_string($challenge['hash'] ?? null)
            && is_int($challenge['expiresAt'] ?? null)
            && $challenge['expiresAt'] >= time()
            && preg_match('/^[A-HJ-NP-Z2-9]{6}$/D', $answer) === 1
            && password_verify($answer, $challenge['hash']);
    }

    private function answer(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $answer = '';
        for ($position = 0; $position < 6; ++$position) {
            $answer .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }

        return $answer;
    }
}
