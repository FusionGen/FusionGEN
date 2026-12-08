<?php

return [
    'currency_sign' => [
        'file' => 'Config/DonationGoal.php',
        'type' => 'string',
        'label' => 'SideboxDonationGoal.currencySign',
    ],
    'goal' => [
        'file' => 'Config/DonationGoal.php',
        'type' => 'integer',
        'label' => 'SideboxDonationGoal.goalAmount',
        'min' => 1,
        'max' => 100000000,
    ],
];
