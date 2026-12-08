<?php

declare(strict_types=1);

use FusionGen\Emulators\AccountPasswordScheme;
use FusionGen\Emulators\BattleNetCredentialCodec;
use FusionGen\Emulators\EmulatorCredentialCodec;
use FusionGen\Emulators\EmulatorRegistry;
use FusionGen\Emulators\MangosSrp6HexCredentialCodec;
use FusionGen\Emulators\Srp6CredentialCodec;

require __DIR__ . '/../vendor/autoload.php';

$sha = [
    'azerothcore_old',
    'mangos_one_two',
    'mangos_three',
    'mangos_zero',
    'oregoncore',
    'skyfire_old',
    'trinity_old',
];
$srp = [
    'azerothcore',
    'skyfire',
    'trinity',
    'trinity_bfa',
    'trinity_cata',
    'trinity_cata_preservation',
    'trinity_cataclassic',
    'trinity_df',
    'trinity_forever',
    'trinity_legion',
    'trinity_mid',
    'trinity_sl',
    'trinity_tww',
    'trinity_wotlkclassic',
];

foreach ($sha as $slug) {
    $credentials = EmulatorRegistry::for($slug)->accountCredentials;
    if ($credentials?->scheme !== AccountPasswordScheme::ShaPassHash) {
        throw new RuntimeException('Current SHA account definition is invalid: ' . $slug);
    }
}
$shaCodec = new EmulatorCredentialCodec(
    EmulatorRegistry::for('trinity_old')->accountCredentials,
);
if (
    $shaCodec->create('TestUser', 'correct-horse')['sha_pass_hash']
    !== 'A15B70015A87726736C2D0E8DCCB122D0ACF79D8'
) {
    throw new RuntimeException('SHA account credentials must use the uppercase core format.');
}
foreach ($srp as $slug) {
    $credentials = EmulatorRegistry::for($slug)->accountCredentials;
    if (
        $credentials?->scheme !== AccountPasswordScheme::Srp6
        || $credentials->passwordColumn !== 'verifier'
        || $credentials->saltColumn !== 'salt'
    ) {
        throw new RuntimeException('Current SRP-6 account definition is invalid: ' . $slug);
    }
}
foreach (['cmangos', 'vmangos'] as $slug) {
    $credentials = EmulatorRegistry::for($slug)->accountCredentials;
    if (
        $credentials?->scheme !== AccountPasswordScheme::MangosSrp6Hex
        || $credentials->passwordColumn !== 'v'
        || $credentials->saltColumn !== 's'
    ) {
        throw new RuntimeException('Current hexadecimal SRP-6 account definition is invalid: ' . $slug);
    }
}

$credentials = (new Srp6CredentialCodec())->create(
    'TestUser',
    'correct-horse',
    str_repeat("\x01", 32),
);
if (bin2hex($credentials['verifier']) !== '51b442028b93cf8d8eee041ffc80cbe49d5c9c4945de03ecf0a9a44b63ee6709') {
    throw new RuntimeException('Native SRP-6 verifier differs from the tested emulator algorithm.');
}

$mangos = new MangosSrp6HexCredentialCodec();
$credentials = $mangos->create(
    'TestUser',
    'correct-horse',
    str_repeat('01', 32),
);
if (
    $credentials['salt'] !== str_repeat('01', 32)
    || $credentials['verifier'] !== '0967EE634BA4A9F0EC03DE45499C5C9DE4CB80FC1F04EE8E8DCF938B0242B451'
) {
    throw new RuntimeException('MaNGOS hexadecimal SRP-6 differs from the current core algorithm.');
}
$vmangosCredentials = $mangos->create(
    'TestAccount',
    'test-password',
    '0123456789ABCDEFFEDCBA98765432100123456789ABCDEFFEDCBA9876543210',
);
if (
    $vmangosCredentials['verifier']
    !== '516F5285AEC8D12C29C085FD3A51172671702A6F6B3E80F49D7A92DC3B1954DF'
) {
    throw new RuntimeException('VMaNGOS credential generation differs from its native SRP-6 byte order.');
}
if (
    !$mangos->matches(
        'TestUser',
        'correct-horse',
        strtolower($credentials['salt']),
        strtolower($credentials['verifier']),
    )
    || $mangos->matches(
        'TestUser',
        'wrong-password',
        $credentials['salt'],
        $credentials['verifier'],
    )
    || $mangos->matches('TestUser', 'correct-horse', 'not-hex', '1')
) {
    throw new RuntimeException('MaNGOS hexadecimal SRP-6 validation is not fail closed.');
}

foreach (['cmangos', 'vmangos'] as $slug) {
    $definition = EmulatorRegistry::for($slug)->accountCredentials;
    if ($definition === null) {
        throw new RuntimeException('MaNGOS account codec definition disappeared.');
    }
    $codec = new EmulatorCredentialCodec($definition);
    $record = $codec->create('TestUser', 'correct-horse');
    if (
        !$codec->matches($record, 'TestUser', 'correct-horse')
        || $codec->matches($record, 'TestUser', 'wrong-password')
    ) {
        throw new RuntimeException('Shared emulator credential encoding is inconsistent: ' . $slug);
    }
}

$battleNet = new BattleNetCredentialCodec();
$battleNetSalt = str_repeat("\x01", 32);
$battleNetSph = $battleNet->create(
    'sph',
    'test@example.com',
    'CorrectHorse42',
);
if (
    $battleNetSph['sha_pass_hash']
    !== 'F8F0B53B71E2C7DD314F6987F06F75C25B360AC684365BD18E180ABEA67D8465'
) {
    throw new RuntimeException('Battle.net SPH differs from the supported emulator algorithm.');
}

$battleNetV1 = $battleNet->create(
    'srp6_v1',
    'test@example.com',
    'CorrectHorse42',
    $battleNetSalt,
);
$expectedV1 =
    '7f6c8b1eb13471201f563d1e21deb33e641ce37338ef304de4dc6cdf4d196bad'
    . '5c52ea731f63f3ead48494c5df06ea34815e389d31033fc749ff3477608295f1c'
    . 'e7b6d2b56e5520b98085cae10e7e0827be2ceaca0abfc63a461d65728c486af9'
    . '1636a980a16bba249e215fec251664353881fc107b3c5ab39fea1e701692c7c';
if (
    $battleNetV1['srp_version'] !== 1
    || $battleNetV1['salt'] !== $battleNetSalt
    || bin2hex($battleNetV1['verifier']) !== $expectedV1
) {
    throw new RuntimeException('Battle.net SRP-6 v1 differs from the current algorithm.');
}

$battleNetV2 = $battleNet->create(
    'srp6_v2',
    'test@example.com',
    'CorrectHorse42',
    $battleNetSalt,
);
$expectedV2 =
    '0b1a0936a60c8f18a289747b09248c4fc71e9ae9661581c4c05efb6c1657cb66'
    . '1e7cdec96a51e507dd455cb4c711507e59c74c2a1031f88f2bdaf21e542860ea'
    . '7898ab22b7444fc33cc7dfd8659979449531b7b2cd4ee07459d5af9efa21cd545'
    . '35ee2389f2865c4e293d50cfaff8581da1b61fc260796ef5a2ca3ffde3688a395'
    . '98f93777ab27b4aec8834aea9186eb7b63f8861f2af70497cc250b9ba33c7695f'
    . '9c316883a21cd62b1a18fdaa5b06b3279ec5d10f792d161c13a65ad6e9e6749c'
    . 'a992618e1e801d73fc9bb75d75086b7d6434877f79eb319657a376471c0c166d3'
    . '24541c45a7d301f37729f79fbd257cac52f352564b093533434e232c5846';
if (
    $battleNetV2['srp_version'] !== 2
    || $battleNetV2['salt'] !== $battleNetSalt
    || bin2hex($battleNetV2['verifier']) !== $expectedV2
) {
    throw new RuntimeException('Battle.net SRP-6 v2 differs from the current algorithm.');
}

echo 'Emulator account contract passed.' . PHP_EOL;
