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

When an API call results in a 4xx or 5xx error (e.g. when a chart could not be found), or when no response arrives (e.g. a connection failure or a timeout), a SeatsioException is thrown.

This exception contains a message string describing what went wrong, and also these properties:

- `errors`: an array of errors that the server returned, each with a `code` and a `message`. In most cases, this array will contain only one element.
- `requestId`: the identifier of the request you made. Please mention this to us when you have questions, as it will make debugging easier.
- `status`: the HTTP status of the response, or `null` when no complete response arrived (for example, the connection failed, or the body was cut off after the headers). When no complete response arrived, `getPrevious()` returns the Guzzle exception.
- `idempotencyKey`: for a `POST`, `PUT`, `PATCH` or `DELETE` request, the key the request was sent with (see [Idempotency](#idempotency)); `null` for a `GET`.
- `outcomeIsUnknown`: see [Unknown outcome](#unknown-outcome).

## Idempotency

Every `POST`, `PUT`, `PATCH` and `DELETE` request is sent with an `Idempotency-Key` header, a v4 UUID generated by the client. When idempotency is turned on for your company, the server executes a request with a given key at most once, and replays the original response when it receives the same request with the same key again. The server keeps a key for 10 minutes. When idempotency is off, the server ignores the key and says so in the `Idempotency-Key-Status: ignored` response header. Idempotency can be turned on or off at any time, so the client never assumes that the server honours the key.

## Automatic retries

The client retries a request automatically, with the same idempotency key, when:

- the request didn't reach the server (for example, the connection was refused, the host was unknown, or connecting timed out);
- the server was rate limiting (`429 - Too Many Requests`);
- an earlier request with the same key was still being executed (`409` with error code `IDEMPOTENCY_KEY_IN_USE`);
- the server had an internal error (`5xx`): a `GET` always, a `POST`, `PUT`, `PATCH` or `DELETE` only when the response has `Idempotency-Key-Status: executed`, which means the server ran the write under its key and will replay or run it once on a retry;
- the response to a `GET` was lost (for example, a connection reset). A `GET` that hits the client's timeout after connecting is not retried: a query that took too long once will most likely take too long again.

A `POST`, `PUT`, `PATCH` or `DELETE` is not retried after a lost response, or after a `5xx` without `Idempotency-Key-Status: executed` (for example, a `502` or `504` from a load balancer, or a `5xx` marked `ignored`). The write may have run, and if the server didn't honour the key, a retry would run it again. The exception is thrown at once with `outcomeIsUnknown` set to `true`. For the same reason, once a write may have run, the client stops retrying it as soon as a response says `Idempotency-Key-Status: ignored`, even a `429`.

Other errors are not retried. A redirect on a `POST`, `PUT`, `PATCH` or `DELETE` is not followed: a `SeatsioException` is thrown with the `3xx` status.

The wait between retries grows exponentially and is randomized (jitter), so that concurrent clients don't retry in lockstep. When the response has a `Retry-After` header in seconds, the client waits at least that long. When `Retry-After` asks for more than 30 seconds (a daily limit can ask for hours), the client doesn't retry and throws at once.

By default the client retries 5 times before giving up (after 6 to 12 seconds of waiting, unless `Retry-After` asks for longer). Only a `429` or an `IDEMPOTENCY_KEY_IN_USE` can use all 5 retries. Any other failure (a request that didn't reach the server, a `5xx` or a lost response) is retried at most 2 times, so that a call makes at most 3 attempts while the server is having problems. Both kinds of retry count towards the 5. The waits of one request add up to at most 60 seconds: when that limit is reached, the client gives up even if retries are left. When it gives up, it throws the exception of the last attempt. A `429` throws a `RateLimitExceededException` (which is a subclass of `SeatsioException`).

To change the maximum number of retries, create the `SeatsioClient` as follows. The maximum can't be more than 5: a higher value counts as 5, so every retry of a write is sent well within the 10 minutes the server keeps its key. A maximum below 2 also lowers the retries after other failures; a higher maximum doesn't raise them.

```php
require 'vendor/autoload.php';

use Seatsio\Region;
use Seatsio\SeatsioClient;

$seatsio = new SeatsioClient(Region::EU(), <WORKSPACE SECRET KEY>, null, 3);
```

Passing in 0 disables automatic retries completely. In that case, the client will never retry a failed request.

### Unknown outcome

If a `SeatsioException` has `outcomeIsUnknown` set to `true`, the `POST`, `PUT`, `PATCH` or `DELETE` may or may not have been executed. Check whether it was (for example, look the event up) before you call it again: a new call gets a new key, so the server executes it again.

`outcomeIsUnknown` is `true` when an attempt's response was lost, or was a `5xx`, a redirect or `IDEMPOTENCY_KEY_IN_USE`, and no later attempt got a definite answer from a server that honoured the key. It is `false` when the server decided on the request (for example, a validation error), or when no attempt can have reached the server. A `401`, `403` or `407` on a retry leaves it `true`: an authentication check or a proxy answered before the request reached the write. So does any other `4xx` on a retry that has no `Idempotency-Key-Status` header, or has it set to `ignored`: such an answer doesn't come from a server that checked the key, so it says nothing about the earlier attempt. For a `GET`, it is always `false`.

## Upgrading

### v99 -> v100
- Every `POST`, `PUT`, `PATCH` and `DELETE` request is sent with an `Idempotency-Key` header. A key you set on a request through `$seatsioClient->client` is replaced. See [Idempotency](#idempotency).
- Requests are retried after more failures than a `429`, see [Automatic retries](#automatic-retries). The wait between retries is now randomized.
- The maximum number of retries passed to `SeatsioClient` now counts retries, not attempts, so a request is retried one more time than before. `1` used to mean no retries and now means one; the default of 5 used to give 4 retries and now gives 5. Pass `0` to turn retries off.
- A connection failure, a timeout or a cut-off response now throws a `SeatsioException` (with the Guzzle exception as `getPrevious()`). Before, only a connection failure did; a timeout or a cut-off response failed with a PHP `Error`.
- A `POST`, `PUT`, `PATCH` or `DELETE` no longer follows redirects: a `3xx` throws a `SeatsioException`.
- `SeatsioException` has new properties `status`, `idempotencyKey` and `outcomeIsUnknown`.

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
