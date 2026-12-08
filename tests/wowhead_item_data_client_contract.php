<?php

declare(strict_types=1);

use CodeIgniter\HTTP\CURLRequest;
use FusionGen\Wow\WowheadItemDataClient;

require dirname(__DIR__) . '/vendor/autoload.php';
require dirname(__DIR__) . '/app/FusionGen/Wow/WowheadItemDataClient.php';

$http = (new ReflectionClass(CURLRequest::class))->newInstanceWithoutConstructor();
$client = new WowheadItemDataClient($http, 'https://www.wowhead.com/');
$parse = new ReflectionMethod($client, 'parse');
$endpoint = new ReflectionMethod($client, 'endpoint');

$xml = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<wowhead>
    <item id="19019">
        <name><![CDATA[Safe <item>]]></name>
        <level>29</level>
        <quality id="5">Legendary</quality>
        <class id="2">Weapons</class>
        <subclass id="7">Swords</subclass>
        <icon displayId="30606">inv_sword_39</icon>
        <inventorySlot id="13">One-Hand</inventorySlot>
        <htmlTooltip><![CDATA[<span class="whtt-maxstack">Max Stack: 20</span><script>alert(1)</script>]]></htmlTooltip>
    </item>
</wowhead>
XML;

$item = $parse->invoke($client, $xml, 19019);
if (
    !is_array($item)
    || $item['name'] !== 'Safe'
    || $item['icon'] !== 'inv_sword_39'
    || $item['stackable'] !== 20
    || str_contains((string) $item['htmlTooltip'], '<')
) {
    throw new RuntimeException('Validated Wowhead item parsing failed.');
}
if ($endpoint->invoke($client, 19019, null) !== 'https://www.wowhead.com/item=19019&xml') {
    throw new RuntimeException('Wowhead endpoint construction is invalid.');
}
if ($client->fetch(4_294_967_296) !== null) {
    throw new RuntimeException('An out-of-range item ID was accepted.');
}

$unsafe = new WowheadItemDataClient($http, 'https://127.0.0.1/');
try {
    (new ReflectionMethod($unsafe, 'endpoint'))->invoke($unsafe, 19019, null);
    throw new RuntimeException('A private item-data endpoint was accepted.');
} catch (RuntimeException $exception) {
    if ($exception->getMessage() === 'A private item-data endpoint was accepted.') {
        throw $exception;
    }
}

echo 'Wowhead item data client contract passed.' . PHP_EOL;
