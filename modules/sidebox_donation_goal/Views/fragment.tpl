<h3>{lang key=$monthKey file='sidebox_donation_goal'} {$year}</h3>
<p>{lang('raised', 'sidebox_donation_goal')}: {$currencySign}{$current}</p>
<p>{lang('goal', 'sidebox_donation_goal')}: {$currencySign}{$goal}</p>
<progress
    class="sidebox-donation-goal__bar"
    max="100"
    value="{$percentage}"
>{$percentage}%</progress>
