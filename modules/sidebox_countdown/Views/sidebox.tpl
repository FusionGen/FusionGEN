<section
    class="sidebox-countdown"
    data-sidebox-countdown
    data-countdown-state="{if !$configured}unconfigured{elseif $completed}complete{else}active{/if}"
    data-target-timestamp="{$targetTimestamp}"
    data-server-timestamp="{$serverTimestamp}"
    data-show-seconds="{if $showSeconds}1{else}0{/if}"
    data-completed-message="{$completedMessage}"
    data-days-label="{$text.days}"
    data-hours-label="{$text.hours}"
    data-minutes-label="{$text.minutes}"
    data-seconds-label="{$text.seconds}"
>
    {if !$configured}
        <p class="sidebox-countdown__state">{$text.notConfigured}</p>
    {else}
        <p class="sidebox-countdown__message" data-countdown-message>
            {if $completed}{$completedMessage}{else}{$message}{/if}
        </p>
        <div
            class="sidebox-countdown__units"
            role="timer"
            aria-live="off"
            data-countdown-units
            {if $completed}hidden{/if}
        >
            <span class="sidebox-countdown__unit">
                <strong data-countdown-value="days">0</strong>
                <small>{$text.days}</small>
            </span>
            <span class="sidebox-countdown__unit">
                <strong data-countdown-value="hours">00</strong>
                <small>{$text.hours}</small>
            </span>
            <span class="sidebox-countdown__unit">
                <strong data-countdown-value="minutes">00</strong>
                <small>{$text.minutes}</small>
            </span>
            {if $showSeconds}
                <span class="sidebox-countdown__unit">
                    <strong data-countdown-value="seconds">00</strong>
                    <small>{$text.seconds}</small>
                </span>
            {/if}
        </div>
    {/if}
</section>
