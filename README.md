# seatsio-php, the official Seats.io PHP SDK

[![Build](https://github.com/seatsio/seatsio-php/workflows/Build/badge.svg)](https://github.com/seatsio/seatsio-php/actions/workflows/build.yml)
[![Latest Stable Version](https://poser.pugx.org/seatsio/seatsio-php/v/stable)](https://packagist.org/packages/seatsio/seatsio-php)

This is the official PHP client library for the [Seats.io V2 REST API](https://docs.seats.io/docs/api-overview).

## Installing seatsio-php

The recommended way to install seatsio-php is through [Composer](http://getcomposer.org).

```bash
composer require seatsio/seatsio-php
```

The minimum required PHP version is 8.1.

## Versioning

seatsio-php follows semver since v62.3.0.

## Usage

### General instructions

To use this library, you'll need to create a `SeatsioClient`:

```php
require 'vendor/autoload.php';

use Seatsio\Region;
use Seatsio\SeatsioClient;

$seatsio = new SeatsioClient(Region::EU(), <WORKSPACE SECRET KEY>);
...
```

You can find your _workspace secret key_ in the [settings section of the workspace](https://app.seats.io/workspace-settings).

The region should correspond to the region of your account:

- `Region::EU()`: Europe
- `Region::NA()`: North-America
- `Region::SA()`: South-America
- `Region::OC()`: Oceania

If you're unsure about your region, have a look at your [company settings page](https://app.seats.io/company-settings).

### Creating a chart and an event

```php
require 'vendor/autoload.php';

use Seatsio\Region;
use Seatsio\SeatsioClient;

$seatsio = new SeatsioClient(Region::EU(), <WORKSPACE SECRET KEY>);
$chart = $seatsio->charts->create();
$event = $seatsio->events->create($chart->key);
echo 'Created event with key ' . $event->key;
```

### Booking objects

Changes the object status to ‘booked’. Booked seats are not selectable on a rendered chart.

[https://docs.seats.io/docs/api-book-objects](https://docs.seats.io/docs/api-book-objects)

```php
require 'vendor/autoload.php';

use Seatsio\Region;
use Seatsio\SeatsioClient;

$seatsio = new SeatsioClient(Region::EU(), <WORKSPACE SECRET KEY>);
$seatsio->events->book(<AN EVENT KEY>, ["A-1", "A-2"]);
```

### Booking objects that have been held

```php
require 'vendor/autoload.php';

use Seatsio\Region;
use Seatsio\SeatsioClient;

$seatsio = new SeatsioClient(Region::EU(), <WORKSPACE SECRET KEY>);
$seatsio->events->book(<AN EVENT KEY>, ["A-1", "A-2"], <A HOLD TOKEN>);
```

### Booking general admission areas

Either

```php
require 'vendor/autoload.php';

use Seatsio\Region;
use Seatsio\SeatsioClient;

$seatsio = new SeatsioClient(Region::EU(), <WORKSPACE SECRET KEY>);
$seatsio->events->book(<AN EVENT KEY>, ["GA1", "GA1", "GA1"]);
```

Or

```php
require 'vendor/autoload.php';

use Seatsio\Region;
use Seatsio\SeatsioClient;

$seatsio = new SeatsioClient(Region::EU(), <WORKSPACE SECRET KEY>);
$seatsio->events->book(<AN EVENT KEY>, [["objectId" => "GA1", "quantity" => 3]]);
```

### Releasing objects

Changes the object status to ‘free’. Free seats are selectable on a rendered chart.

[https://docs.seats.io/docs/api-release-objects](https://docs.seats.io/docs/api-release-objects)

```php
require 'vendor/autoload.php';

use Seatsio\Region;
use Seatsio\SeatsioClient;

$seatsio = new SeatsioClient(Region::EU(), <WORKSPACE SECRET KEY>);
$seatsio->events->release(<AN EVENT KEY>, ["A-1", "A-2"]);
```

### Changing object status

Changes the object status to a custom status of your choice. If you need more statuses than just booked and free, you can use this to change the status of a seat, table or booth to your own custom status.

[https://docs.seats.io/docs/api-custom-object-status](https://docs.seats.io/docs/api-custom-object-status)

```php
require 'vendor/autoload.php';

use Seatsio\Region;
use Seatsio\SeatsioClient;

$seatsio = new SeatsioClient(Region::EU(), <WORKSPACE SECRET KEY>);
$seatsio->events->changeObjectStatus(<AN EVENT KEY>, ["A-1", "A-2"], "unavailable");
```

### Retrieving object category and status (and other information)

```php
require 'vendor/autoload.php';

use Seatsio\Region;
use Seatsio\SeatsioClient;

$seatsio = new SeatsioClient(Region::EU(), <WORKSPACE SECRET KEY>);
$objectInfos = $seatsio->events->retrieveObjectInfos($event->key, ["A-1", "A-2"]);

print_r($objectInfos["A-1"]->categoryKey)
print_r($objectInfos["A-1"]->categoryLabel)
print_r($objectInfos["A-1"]->status)

print_r($objectInfos["A-2"]->categoryKey)
print_r($objectInfos["A-2"]->categoryLabel)
print_r($objectInfos["A-2"]->status)
```

### Event reports

Want to know which seats of an event are booked, and which ones are free? That’s where reporting comes in handy.

The report types you can choose from are:
- byStatus
- byCategoryLabel
- byCategoryKey
- byLabel
- byOrderId

[https://docs.seats.io/docs/api-event-reports](https://docs.seats.io/docs/api-event-reports)

```php
require 'vendor/autoload.php';

use Seatsio\Region;
use Seatsio\SeatsioClient;

$seatsio = new SeatsioClient(Region::EU(), <WORKSPACE SECRET KEY>);
$seatsio->eventReports->byStatus(<AN EVENT KEY>, <OPTIONAL FILTER>);
```

### Listing all charts

```php
require 'vendor/autoload.php';

use Seatsio\Region;
use Seatsio\SeatsioClient;

$seatsio = new SeatsioClient(Region::EU(), <WORKSPACE SECRET KEY>);

$charts = $seatsio->charts->listAll();
foreach($charts as $chart) {
    echo 'Chart ' . $chart->key;
}
```

Note: `listAll()` returns an iterator, which under the hood calls the seats.io API to fetch charts page by page. So multiple API calls may be done underneath to fetch all charts.

### Listing charts page by page

E.g. to show charts in a paginated list on a dashboard.

Each page contains an `items` array of charts, and `nextPageStartsAfter` and `previousPageEndsBefore` properties. Those properties are the chart IDs after which the next page starts or the previous page ends.

```php
// ... user initially opens the screen ...

$firstPage = $seatsio->charts->listFirstPage();
foreach($firstPage->items as $chart) {
    echo 'Chart ' . $chart->key;
}
```

```php
// ... user clicks on 'next page' button ...

$nextPage = $seatsio->charts->listPageAfter($firstPage->nextPageStartsAfter);
foreach($nextPage->items as $chart) {
    echo 'Chart ' . $chart->key;
}
```

```php
// ... user clicks on 'previous page' button ...

$previousPage = $seatsio->charts->listPageBefore($nextPage->previousPageEndsBefore);
foreach($page->items as $chart) {
    echo 'Chart ' . $chart->key;
}
```

### Creating a workspace

```php
require 'vendor/autoload.php';

use Seatsio\Region;
use Seatsio\SeatsioClient;

// company admin key can be found on https://app.seats.io/company-settings
$seatsio = new SeatsioClient(Region::EU(), <COMPANY ADMIN KEY>);
$seatsio->workspaces->create("a workspace");
```

### Creating a chart and an event with the company admin key

```php
require 'vendor/autoload.php';

use Seatsio\Region;
use Seatsio\SeatsioClient;

// company admin key can be found on https://app.seats.io/company-settings
// workspace public key can be found on https://app.seats.io/workspace-settings
$seatsio = new SeatsioClient(Region::EU(), <COMPANY ADMIN KEY>, <WORKSPACE PUBLIC KEY>);
$chart = $seatsio->charts->create();
$event = $seatsio->events->create($chart->key);
echo 'Created event with key ' . $event->key;
```

## Error handling

When an API call results in a 4xx or 5xx error (e.g. when a chart could not be found), a SeatsioException is thrown.

This exception contains a message string describing what went wrong, and also these properties:

- `errors`: an array of errors that the server returned. In most cases, this array will contain only one element, an instance of `ApiError`, containing an error `code` and a `message`.
- `requestId`: the identifier of the request you made. Please mention this to us when you have questions, as it will make debugging easier.
- `idempotencyKey`: the `Idempotency-Key` sent with a `POST`, `PUT` or `DELETE` request (see [Idempotency](#idempotency)), or `null` for other requests.
- `idempotencyKeyHonored`: whether the server honored that key, according to the `Idempotency-Key-Status` header of the response; `null` when there was no response or the response didn't say.
- `replayed`: `true` when the server didn't execute the request again, but replayed the response of an earlier request with the same key.

`outcomeIsUnknown()` tells you whether the request may or may not have been executed: it's `true` when the response was lost after the request was sent (a timeout, a connection reset), when the server answered with a 5xx, when the server (or a proxy in between) answered a `POST`, `PUT` or `DELETE` with a 3xx redirect (the client doesn't follow redirects for these, since the request may already have been executed), or when it answered `409` with error code `IDEMPOTENCY_KEY_IN_USE` after the client ran out of retries (an earlier request with the same key was still being processed). It stays `true` when one of those happened on an earlier attempt and a retry then failed differently, such as with a `429` or because the retry never reached the server, unless the server replayed the response of the earlier attempt. Otherwise it's `false` when the request never reached the server (connection refused, DNS or TLS failure) and for every other 4xx.

`isSafeToRetryWithSameKey()` tells you whether you can make the same call again with the same key (see [Idempotency](#idempotency)) without risking executing it twice.

If the server returns an error response that isn't a JSON object, `errors` is empty, `requestId` is `null`, and the message contains the HTTP status and the response body. If it is a JSON object whose `errors` array is empty, missing or malformed, `errors` is empty but the exception keeps the server's `messages` (as its message) and `requestId`; if there are no `messages` either, the message contains the HTTP status and the response body.

## Idempotency

**NOTE**: Idempotency is currently in a soft launch: it is enabled per company and not yet publicly available. Contact seats.io support to have it enabled for your company.

Every `POST`, `PUT` and `DELETE` request is sent with an `Idempotency-Key` header (a v4 UUID, generated by the client). If idempotency is enabled for your company, the server executes a request with a given key only once, and replays the original response when it receives the same request again. The server keeps a key for 10 minutes. The server only uses keys on `POST` and `DELETE` routes: it ignores a key on a `PUT` and doesn't send an `Idempotency-Key-Status` for it, so a `PUT` is retried when it was never sent or after a `429`, but not after a lost response.

Each response to a `POST` or `DELETE` says what the server did with the key, in the `Idempotency-Key-Status` header: `executed`, `replayed`, `in-use` (an earlier request with the same key is still being processed), `reused` (the key was used for a different request) or `ignored` (the server executed the request without looking at the key: idempotency isn't enabled for your company, or the operation doesn't support keys).

If the connection fails after the server executed a request but before you received the response, you don't know whether the operation succeeded. The exception contains the key, and tells you whether retrying with that key is safe:

```php
try {
    $seatsio->events->book($eventKey, ['A-1', 'A-2']);
} catch (SeatsioException $e) {
    // true when the request never reached the server, or when its outcome is unknown (a lost response, a 5xx,
    // a 409 IDEMPOTENCY_KEY_IN_USE) and the server honors idempotency keys for it
    if ($e->isSafeToRetryWithSameKey()) {
        $seatsio->withIdempotencyKey($e->idempotencyKey)->events->book($eventKey, ['A-1', 'A-2']);
    }
}
```

Retry promptly: after 10 minutes, the server has forgotten the key. The retried request must be identical to the original one, otherwise the server returns an error `422`. Every `POST`, `PUT` and `DELETE` made with the client returned by `withIdempotencyKey()` sends that key, so use it for one operation only. You can also supply your own key; it must be a v4 UUID, otherwise `withIdempotencyKey()` throws an `InvalidArgumentException`.

### Automatic retries

The client retries a `POST`, `PUT` or `DELETE` with the same key:

- when the server answers `429`, or `409` with error code `IDEMPOTENCY_KEY_IN_USE`;
- when the request never reached the server (connection refused, connect timeout, DNS or TLS failure);
- when the response was lost after the request was sent, but only if the server has confirmed that it honors idempotency keys for that operation. The client remembers the `Idempotency-Key-Status` of the last response for each operation (for example "book objects in an event", whatever the event), so the first call of an operation is never retried after a lost response, and calls of an operation that answered `ignored` aren't either.

All these retries count against the `$maxRetries` constructor argument (see [Rate limiting](#rate-limiting---exponential-backoff)). Once a request may have reached the server, the client doesn't start a retry more than 5 minutes after the first attempt, well within the lifetime of the key. A `422` and an invalid key are never retried. The clients returned by `withIdempotencyKey()` share the settings and the memory of the client they were made from.

There is a small remaining risk: if idempotency is switched off for your company between the last response that said an operation honors keys and a lost response, the retry can execute the operation a second time. The next response with `ignored` corrects the client's memory, so this window is short.

## Rate limiting - exponential backoff

This library supports [exponential backoff](https://en.wikipedia.org/wiki/Exponential_backoff).

When you send too many concurrent requests, the server returns an error `429 - Too Many Requests`. The client reacts to this by waiting for a while, and then retrying the request.
If the request still fails with an error `429`, it waits a little longer, and try again. By default the client retries 5 times (so it makes at most 6 attempts) before giving up, after waiting approximately 12 seconds in total.

We throw a `RateLimitExceededException` (which is a subclass of `SeatsioException`) when exponential backoff eventually fails.

To change the maximum number of retries, create the `SeatsioClient` as follows:

```php
require 'vendor/autoload.php';

use Seatsio\Region;
use Seatsio\SeatsioClient;

$seatsio = new SeatsioClient(Region::EU(), <WORKSPACE SECRET KEY>, null, 3);
```

`$maxRetries` is the number of retries after the first attempt, and it limits all retries the client makes of a call: after a `429`, after a `409` with error code `IDEMPOTENCY_KEY_IN_USE`, and after a connection failure (see [Automatic retries](#automatic-retries)). Passing in 0 disables retries completely. In that case, the client makes every request once.


## Upgrading

### v98 -> v100
- `$maxRetries` (the last constructor argument of `SeatsioClient`) is now the number of retries after the first attempt, instead of the total number of attempts. The default of 5 now means at most 6 attempts, and passing 1 means one retry (pass 0 for a single attempt). It limits all retries of a call: after a `429`, after a `409` with error code `IDEMPOTENCY_KEY_IN_USE`, and after a connection failure (see [Automatic retries](#automatic-retries)).
- `POST`, `PUT` and `DELETE` requests are now retried after a connection failure, with the same `Idempotency-Key`, when the request never reached the server, or when the response was lost on an operation the server has confirmed honors idempotency keys.

### v93 -> v94
- An event's chart key can no longer be changed

### v92 -> v93
- Removed StatusChangeRequest constructor. Use setters instead.

### v91 -> v92
- No breaking changes.

### v90 -> v91
- Only PHP 8.1 and newer are supported (older versions have reached end of life).

### v89 -> v90
- `$client->usageReports->summaryForAllMonths()` now returns a `UsageSummaryForAllMonths` object

### v88 -> v89
- if you're using `$seatsioClient->subaccounts`, you should switch to `$seatsioClient->workspaces`

### v87 -> v88
- social distancing got removed. There is no alternative for those API calls.

### v86 -> v87
- `$seatsioClient->events->create()` now takes a `CreateEventParams` object
- `$seatsioClient->events->update()` now takes an `UpdateEventParams` object

### v85 -> v86
- `$seatsioClient->events->channels->replace()` now takes a normal array instead of an associative array. If you want to just replace the channel metadata but keep the objects (like replace() used to do), you have to explicitly pass in the objects.
- Removed `$seatsioClient->events->channels->setObjects()` in favor of `$seatsioClient->events->channels->replace()`

### v84 -> v85
- Usage report format changed

### v83 -> v84
- Fields returned by usage reports have changed

### v82 -> v83
- signature of `$seatsioClient->events->markAsForSale()` and `$seatsioClient->events->markAsNotForSale()` changed. Added new parameter `$areaPlaces`, between `$objects` and `$categories`.
- added `$seatsioClient->charts->listCategories(string $chartKey)` to retrieve an array of `Category` instances for a specified chart.

### v81 -> v82
- removed fields from usage report by month: `$numFirstBookingsOrSelections`, `$numGASelectionsWithoutBooking`, `$numNonGASelectionsWithoutBooking`. Instead
of `$numFirstBookingsOrSelections`, use `$numUsedObjects`.

### v80 -> v81
- oldest supported PHP version is now PHP 7.4

### v79 -> v80
- `$seatsioClient->seasons->createEvents()` returns an array of Event objects now, instead of the Season object

### v76 -> v77

- Renamed `$seatsioClient->events->retrieveObjectStatus()` to `$seatsioClient->events->retrieveObjectInfo()`
- Renamed `\Seatsio\Reports\Events\EventReportItem` to `\Seatsio\Events\EventObjectInfo`
- Renamed `\Seatsio\Events\ObjectStatus` to `\Seatsio\Events\EventObjectInfo`
- Renamed `\Seatsio\Reports\Charts\ChartReportItem` to `\Seatsio\Charts\ChartObjectInfo`
- Renamed `ObjectStatus->quantity` to `EventObjectInfo->numBooked`

### v72 -> v73

The `SeatsioClient` now takes a region as first parameter. This is the region of your account.

### v69 -> v70

Switched to builder pattern for creating social distancing rulesets. Removed constructor of `SocialDistancingRuleset` class.

Rule-based rulesets:

```php
$ruleset = SocialDistancingRuleset::ruleBased("My first ruleset")
    ->setIndex(0)
    ->setNumberOfDisabledSeatsToTheSides(1)
    ->setDisableSeatsInFrontAndBehind(true)
    ->setDisableDiagonalSeatsInFrontAndBehind(true)
    ->setNumberOfDisabledAisleSeats(2)
    ->setMaxGroupSize(1)
    ->setMaxOccupancyAbsolute(10)
    ->setOneGroupPerTable(true)
    ->setDisabledSeats(["A-1"])
    ->setEnabledSeats(["A-2"])
    ->build();
```

Fixed rulesets:

```php
$ruleset = SocialDistancingRuleset::fixed("My second ruleset")
    ->setIndex(1)
    ->setDisabledSeats(["A-1"])
    ->build();
```

### v68 -> v69

Replaced `SeatsioException->$messages` by `SeatsioException->$errors`. An error contains both a `$code` and a `$message`.

To implement logic based on the exception type, use the techincal `$code` instead of the human-readable `$message`.

### v67 -> v68

#### Retrieving an event

The `Event` class does not have `$bookWholeTables` and `$tableBookingModes` properties anymore. Those are replaced by a single
`$tableBookingConfig` property:

- `$bookWholeTables` equal to `true` corresponds to a `$tableBookingConfig` with `$mode` equal to `ALL_BY_TABLE`
- `$bookWholeTables` equal to `false` corresponds to a `$tableBookingConfig` with `$mode` either `ALL_BY_SEAT`, `INHERIT` or `CUSTOM`
- The list of tables in `$tableBookingModes` is now `$tableBookingConfig->tables` (but only if `$mode` equals `CUSTOM`)

#### Creating an event

When creating an event, you now pass in an (optional) `$tableBookingConfig` instead of `$bookWholeTablesOrTableBookingModes`:

```php
$seatsioClient->events->create(
  "4250fffc-e41f-c7cb-986a-2c5e728b8c28", null,
  TableBookingConfig::custom(["T1" => "BY_TABLE", "T2" => "BY_SEAT"])
);
```

#### Creating multiple events

When creating multiple events, you now pass in an (optional) `$tableBookingConfig` instead of `$bookWholeTables` and `$tableBookingModes`:

```php
$params = [
    CreateEventParams::create()
    ->setEventKey("event34")
    ->setTableBookingConfig(TableBookingConfig::allByTable(),
    CreateEventParams::create()
    ->setEventKey("event35")
    ->setTableBookingConfig(TableBookingConfig::allBySeat()
];

$events = $seatsioClient->events->createMultiple("4250fffc-e41f-c7cb-986a-2c5e728b8c28", $params);
```

### v66 -> v67

No migration needed

### v65 -> v66

You now need to be on PHP 7.1 or newer to use this library.

### v64 -> v65

Added boolean parameter `$oneGroupPerTable` to the constructor of `SocialDistancingRuleset`. Pass in `false` to not force only one group
to sit at a table.

Also added this parameter to `SocialDistancingRuleset::ruleBased()`

### v63 -> v64

Added `$maxOccupancyAbsolute`, `$maxOccupancyPercentage` and `$fixedGroupLayout` to the constructor of `SocialDistancingRuleset`.

To keep the default behaviour, pass in the following:

- `$maxOccupancyAbsolute = 0`
- `$maxOccupancyPercentage = 0`
- `$fixedGroupLayout = false`

### v62 -> v63

`events->bookBestAvailable()`, `events->holdBestAvailable()` and `events->changeBestAvailableObjectStatus()` take optional `$extraData` and
`$ticketTypes` parameters. Pass in `null` to keep the default behaviour.
