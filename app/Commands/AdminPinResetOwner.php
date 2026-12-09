<?php

declare(strict_types=1);

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Config\Owner;
use Throwable;

/** Local break-glass recovery when the owner cannot use UCP or SMTP. */
final class AdminPinResetOwner extends BaseCommand
{
    protected $group = 'FusionGEN';
    protected $name = 'admin-pin:reset-owner';
    protected $usage = 'admin-pin:reset-owner';
    protected $description = 'Invalidate the owner ACP password and all owner sessions.';

    public function run(array $params)
    {
        if ($params !== []) {
            CLI::error('This command accepts no arguments.');

            return EXIT_USER_INPUT;
        }
        $ownerId = config(Owner::class)->accountId;
        if ($ownerId <= 0) {
            CLI::error('No valid FusionGEN owner is configured.');

            return EXIT_ERROR;
        }
        $expected = 'RESET ' . $ownerId;
        $confirmation = CLI::prompt(
            'Type "' . $expected . '" to invalidate the owner ACP password',
        );
        if (!hash_equals($expected, $confirmation)) {
            CLI::error('Confirmation did not match. Nothing was changed.');

            return EXIT_USER_INPUT;
        }

        try {
            if (!service('adminPinService')->resetFor($ownerId)) {
                CLI::error('The owner sessions could not be invalidated.');

                return EXIT_ERROR;
            }
            service('cmsAuditLogger')->record(
                'admin',
                'security',
                'owner_admin_pin_cli_reset',
                'The owner ACP password was invalidated through the local CLI.',
                ['target_account_id' => $ownerId],
            );
        } catch (Throwable $exception) {
            CLI::error('The owner ACP password could not be reset: ' . $exception->getMessage());

            return EXIT_ERROR;
        }

        CLI::write(
            'Owner ACP password invalidated. A new ACP password is required on the next ACP visit.',
            'green',
        );

        return EXIT_SUCCESS;
    }
}
