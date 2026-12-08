<?php

namespace Modules\Register\Infrastructure;

use CodeIgniter\Session\SessionInterface;
use FusionGen\Captcha\ImageCaptchaChallenge;

/** Server-side, one-time image CAPTCHA for registration. */
final class RegistrationCaptcha
{
    private readonly ImageCaptchaChallenge $challenge;

    public function __construct(SessionInterface $session)
    {
        $this->challenge = new ImageCaptchaChallenge(
            $session,
            'fusiongen.registration_captcha',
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
