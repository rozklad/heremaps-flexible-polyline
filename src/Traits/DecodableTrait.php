<?php

/**
 * Flexible Polyline Decoder
 *
 * @package FlexiblePolyline
 */

namespace Heremaps\FlexiblePolyline\Traits;

use InvalidArgumentException;

trait DecodableTrait
{
   
    public static function decode(string $encoded): array
    {
        $values = self::decodeUnsignedValues($encoded);
        $header = self::decodeHeaderValues($values);

        $factorDegree = 10 ** $header['precision'];
        $factorZ = 10 ** $header['thirdDimPrecision'];
        $thirdDim = $header['thirdDim'];
        $dimensions = $thirdDim ? 3 : 2;

        if ((count($values) - 2) % $dimensions !== 0) {
            throw new InvalidArgumentException('Invalid encoding. Premature ending reached');
        }

        // Sum the integer deltas and divide last, so that floating point errors do not add up.
        $lat = 0;
        $lng = 0;
        $z = 0;
        $polyline = [];

        for ($i = 2; $i < count($values); $i += $dimensions) {
            $lat += (int)self::toSigned($values[$i]);
            $lng += (int)self::toSigned($values[$i + 1]);
            $point = [$lat / $factorDegree, $lng / $factorDegree];

            if ($thirdDim) {
                $z += (int)self::toSigned($values[$i + 2]);
                $point[] = $z / $factorZ;
            }

            $polyline[] = $point;
        }

        return [
            'precision' => $header['precision'],
            'thirdDim' => $header['thirdDim'],
            'thirdDimPrecision' => $header['thirdDimPrecision'],
            'polyline' => $polyline
        ];
    }

    public static function decodeHeader(int $version, int $encodedHeader): array
    {
        if ($version !== self::FORMAT_VERSION) {
            throw new InvalidArgumentException('Invalid format version');
        }
        $headerNumber = (string)+$encodedHeader;
        $precision = $headerNumber & 15;
        $thirdDim = ($headerNumber >> 4) & 7;
        $thirdDimPrecision = ($headerNumber >> 7) & 15;
        return compact('precision', 'thirdDim', 'thirdDimPrecision');
    }

    public static function toSigned(int $val): string
    {
        $res = $val;
        if ($res & 1) {
            $res = ~$res;
        }
        $res >>= 1;
        return (string)+$res;
    }

    public static function decodeUnsignedValues(string $encoded): array
    {
        $result = 0;
        $shift = 0;
        $resList = [];

        $characters = str_split($encoded);
        
        foreach ($characters as $char) {
            $value = self::decodeChar($char);
            $result |= ($value & 0x1F) << $shift;

            if (($value & 0x20) === 0) {
                $resList[] = $result;
                $result = 0;
                $shift = 0;
            } else {
                $shift += 5;
            }
        }
    
        if ($shift > 0) {
            throw new InvalidArgumentException('Invalid encoding');
        }
        
        return $resList;
    }

    public static function decodeChar(string $char): string
    {
        $decoded = self::DECODING_TABLE[ord($char) - 45] ?? -1;

        if ($decoded === -1) {
            throw new InvalidArgumentException('Invalid encoding. Unexpected character');
        }

        return $decoded;
    }

    public static function getThirdDimension(string $encoded): int
    {
        return self::decodeHeaderValues(self::decodeUnsignedValues($encoded))['thirdDim'];
    }

    private static function decodeHeaderValues(array $values): array
    {
        if (count($values) < 2) {
            throw new InvalidArgumentException('Invalid encoding. Missing header');
        }

        return self::decodeHeader($values[0], $values[1]);
    }
}
