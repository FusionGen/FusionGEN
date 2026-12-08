<?php

namespace Modules\Auth\Infrastructure;

use CodeIgniter\Session\SessionInterface;
use FusionGen\Captcha\ImageCaptchaChallenge;

/** Server-side, one-time image CAPTCHA for the native Auth module login form. */
final class LoginCaptcha
{
    private readonly ImageCaptchaChallenge $challenge;

    public function __construct(SessionInterface $session)
    {
        $this->challenge = new ImageCaptchaChallenge(
            $session,
            'fusiongen.login_captcha',
        );
    }

    public function image(): string
    {
        return $this->challenge->image();
    }

    public function verify(string $answer): bool
    {
        return $this->challenge->verify($answer);
    }
}
