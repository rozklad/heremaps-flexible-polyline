# Flexible Polyline for PHP

[![Latest version](https://img.shields.io/packagist/v/rozklad/heremaps-flexible-polyline)](https://packagist.org/packages/rozklad/heremaps-flexible-polyline)
[![Downloads](https://img.shields.io/packagist/dt/rozklad/heremaps-flexible-polyline)](https://packagist.org/packages/rozklad/heremaps-flexible-polyline)
[![CI](https://github.com/rozklad/heremaps-flexible-polyline/actions/workflows/ci.yml/badge.svg)](https://github.com/rozklad/heremaps-flexible-polyline/actions/workflows/ci.yml)
[![License](https://img.shields.io/packagist/l/rozklad/heremaps-flexible-polyline)](LICENSE)

Encodes and decodes the [flexible polyline format](https://github.com/heremaps/flexible-polyline) used by HERE APIs: a compact, URL-safe string holding a list of coordinates, optionally with a third dimension such as altitude.

The format is not compatible with Google's Encoded Polyline. No runtime dependencies.

## Installation

```bash
composer require rozklad/heremaps-flexible-polyline
```

Requires PHP 8.2 or newer. On older versions of PHP, Composer installs 1.0.4.

## Usage

```php
use Heremaps\FlexiblePolyline\FlexiblePolyline;

$encoded = FlexiblePolyline::encode([
    [50.10228, 8.69821],
    [50.10201, 8.69567],
    [50.10063, 8.6915],
]);
// BFoz5xJ67i1B1B7PzIha

$points = FlexiblePolyline::decode($encoded)['polyline'];
// [[50.10228, 8.69821], [50.10201, 8.69567], [50.10063, 8.6915]]
```

### Encode

```php
FlexiblePolyline::encode(
    array $coordinates,
    ?int $precision = null,
    ?int $thirdDim = null,
    int $thirdDimPrecision = 0
): string
```

| Parameter | Description |
|---|---|
| `$coordinates` | List of `[lat, lng]`, or `[lat, lng, z]` when `$thirdDim` is set |
| `$precision` | Decimal places of latitude and longitude, 0 to 15, default 5 |
| `$thirdDim` | Meaning of the third value, see below, default `ABSENT` |
| `$thirdDimPrecision` | Decimal places of the third value, 0 to 15 |

```php
FlexiblePolyline::encode([
    [50.10228, 8.69821, 10],
    [50.10201, 8.69567, 20],
    [50.10063, 8.6915, 30],
    [50.09878, 8.68752, 40],
], 5, FlexiblePolyline::ALTITUDE);
// BlBoz5xJ67i1BU1B7PUzIhaUxL7YU
```

### Decode

```php
FlexiblePolyline::decode('BlBoz5xJ67i1BU1B7PUzIhaUxL7YU');
// [
//     'precision' => 5,
//     'thirdDim' => 2,
//     'thirdDimPrecision' => 0,
//     'polyline' => [
//         [50.10228, 8.69821, 10],
//         [50.10201, 8.69567, 20],
//         [50.10063, 8.6915, 30],
//         [50.09878, 8.68752, 40],
//     ],
// ]
```

### Third dimension

| Constant | Value |
|---|---|
| `FlexiblePolyline::ABSENT` | 0 |
| `FlexiblePolyline::LEVEL` | 1 |
| `FlexiblePolyline::ALTITUDE` | 2 |
| `FlexiblePolyline::ELEVATION` | 3 |
| `FlexiblePolyline::CUSTOM1` | 6 |
| `FlexiblePolyline::CUSTOM2` | 7 |

Values 4 and 5 are reserved by the format and cannot be encoded.

```php
FlexiblePolyline::getThirdDimension('BlBoz5xJ67i1BU') === FlexiblePolyline::ALTITUDE; // true
```

### Errors

Invalid input throws `\InvalidArgumentException`: a malformed string, an option out of range, or a point with a missing coordinate.

## Example: HERE route to GeoJSON

[HERE Routing API v8](https://www.here.com/docs/category/routing-api-v8) returns one polyline per route section. GeoJSON expects `[lng, lat]`, the opposite order.

```php
use Heremaps\FlexiblePolyline\FlexiblePolyline;

$response = file_get_contents('https://router.hereapi.com/v8/routes?' . http_build_query([
    'transportMode' => 'car',
    'origin' => '50.10228,8.69821',
    'destination' => '50.09878,8.68752',
    'return' => 'polyline',
    'apiKey' => getenv('HERE_API_KEY'),
]));
$route = json_decode($response, true, flags: JSON_THROW_ON_ERROR)['routes'][0];

$geoJson = [
    'type' => 'FeatureCollection',
    'features' => array_map(static fn (array $section): array => [
        'type' => 'Feature',
        'properties' => ['sectionId' => $section['id']],
        'geometry' => [
            'type' => 'LineString',
            'coordinates' => array_map(
                static fn (array $point): array => [$point[1], $point[0]],
                FlexiblePolyline::decode($section['polyline'])['polyline']
            ),
        ],
    ], $route['sections']),
];

echo json_encode($geoJson);
```

## Development

```bash
composer install
composer check      # code style, static analysis and tests
composer fix-style  # fix code style
```

The tests run against the fixtures of the [reference implementations](https://github.com/heremaps/flexible-polyline/tree/master/test).

## Support

The library is free. If it saved you some work, you can [buy me a coffee](https://buymeacoffee.com/rozklad).

## License

[MIT](LICENSE)
