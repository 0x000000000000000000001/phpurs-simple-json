<?php
declare(strict_types=1);

namespace Simple\JSON;

function undefinedSentinel(): \stdClass
{
    if (\function_exists('\\Foreign\\Ffi\\undefinedSentinel')) {
        return \Foreign\Ffi\undefinedSentinel();
    }
    if (\function_exists('\\Foreign\\undefinedSentinel')) {
        return \Foreign\undefinedSentinel();
    }
    static $fallback = null;
    return $fallback ??= new \stdClass();
}

function _parseJSON(string $str): mixed
{
    return \json_decode($str, false, 512, \JSON_THROW_ON_ERROR);
}

function _undefined(): \stdClass
{
    return undefinedSentinel();
}

function stripUndefined(mixed $val, \stdClass $undef): mixed
{
    if (\is_array($val)) {
        if (\array_is_list($val)) {
            $result = [];
            foreach ($val as $v) {
                $result[] = $v === $undef ? null : stripUndefined($v, $undef);
            }
            return $result;
        }
        $result = [];
        $hasElements = false;
        foreach ($val as $k => $v) {
            if ($v !== $undef) {
                $result[$k] = stripUndefined($v, $undef);
                $hasElements = true;
            }
        }
        if (!$hasElements) {
            return new \stdClass();
        }
        return $result;
    }
    if (\is_object($val) && !($val instanceof \Closure)) {
        if ($val === $undef) {
            return $val;
        }
        $result = clone $val;
        foreach ($val as $k => $v) {
            $prop = (string) $k;
            if ($v === $undef) {
                unset($result->$prop);
            } else {
                $result->$prop = stripUndefined($v, $undef);
            }
        }
        return $result;
    }
    return $val;
}

function _unsafeStringify(mixed $val): string
{
    $encoded = \json_encode(stripUndefined($val, undefinedSentinel()));
    return $encoded === false ? 'null' : $encoded;
}
