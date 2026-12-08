<?php

declare(strict_types=1);

namespace Modules\Auth\Infrastructure;

use CodeIgniter\Session\SessionInterface;
use FusionGen\Captcha\ImageCaptchaChallenge;

final class RecoveryCaptcha
{
    private readonly ImageCaptchaChallenge $challenge;

    public function __construct(SessionInterface $session)
    {
        $this->challenge = new ImageCaptchaChallenge(
            $session,
            'fusiongen.recovery_captcha',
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
