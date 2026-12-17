<?php

declare(strict_types=1);

namespace KenyaLocationsExample\Shipping;

use KenyaLocationsExample\Plugin;
use KenyaLocationsExample\Selection;

/**
 * Delivery rates keyed by place, parsed from plain text. No WordPress code.
 *
 * One rule per line, most specific match wins (area, then locality, then county):
 *
 *     # comment
 *     county: Nairobi = 300
 *     locality: Karen = 250             or  locality: Nairobi/Karen = 250
 *     area: Karen/Hardy = free          or  area: Nairobi/Karen/Hardy = free
 *     county: Lamu = unavailable
 *     Mombasa = 600                     (a bare name is a county)
 *
 * Cost is a number, `free` or `unavailable`.
 */
final class RateTable
{
    private const SCOPES = ['area' => 3, 'locality' => 2, 'county' => 1];

    /**
     * @param list<array{scope: string, county: ?string, locality: ?string, area: ?string, cost: ?float}> $rules
     * @param list<string> $errors
     */
    private function __construct(
        private readonly array $rules,
        private readonly array $errors,
    ) {
    }

    public static function fromText(string $text, ?\KenyaLocationsExample\Query $query = null): self
    {
        $query ??= Plugin::query();
        $rules = [];
        $errors = [];

        foreach (preg_split('/\R/', $text) ?: [] as $index => $raw) {
            $line = trim($raw);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }

            $number = $index + 1;
            $eq = strrpos($line, '=');
            if ($eq === false) {
                $errors[] = sprintf('Line %d: expected "place = cost".', $number);
                continue;
            }

            $left = trim(substr($line, 0, $eq));
            $costText = strtolower(trim(substr($line, $eq + 1)));

            $cost = self::parseCost($costText);
            if ($cost === false) {
                $errors[] = sprintf('Line %d: cost must be a number, "free" or "unavailable".', $number);
                continue;
            }

            [$scope, $path] = self::splitScope($left);
            if ($scope === null) {
                $errors[] = sprintf('Line %d: unknown scope "%s" (use county, locality or area).', $number, $path);
                continue;
            }

            $rule = self::resolve($scope, $path, $query);
            if (is_string($rule)) {
                $errors[] = sprintf('Line %d: %s', $number, $rule);
                continue;
            }

            $rules[] = $rule + ['cost' => $cost];
        }

        return new self($rules, $errors);
    }

    /**
     * The cost for a place, or null when no rule matches (use the fallback).
     * A returned Rate with a null cost means "not available here".
     */
    public function lookup(Selection $selection): ?Rate
    {
        if ($selection->isEmpty()) {
            return null;
        }

        $best = null;
        foreach ($this->rules as $rule) {
            if (!self::matches($rule, $selection)) {
                continue;
            }

            if ($best === null || self::SCOPES[$rule['scope']] > self::SCOPES[$best['scope']]) {
                $best = $rule;
            }
        }

        return $best === null ? null : new Rate($best['cost'], $best['scope']);
    }

    /** @return list<string> */
    public function errors(): array
    {
        return $this->errors;
    }

    public function count(): int
    {
        return count($this->rules);
    }

    /**
     * @param array{scope: string, county: ?string, locality: ?string, area: ?string, cost: ?float} $rule
     */
    private static function matches(array $rule, Selection $selection): bool
    {
        if ($rule['county'] !== null && $rule['county'] !== $selection->countyCode) {
            return false;
        }

        if ($rule['scope'] === 'county') {
            return true;
        }

        if ($selection->localityName === null || strcasecmp($rule['locality'] ?? '', $selection->localityName) !== 0) {
            return false;
        }

        if ($rule['scope'] === 'locality') {
            return true;
        }

        return $selection->areaName !== null && strcasecmp($rule['area'] ?? '', $selection->areaName) === 0;
    }

    /** @return float|null|false false when the text is not a valid cost */
    private static function parseCost(string $text): float|null|false
    {
        if ($text === 'unavailable' || $text === 'none') {
            return null;
        }

        if ($text === 'free') {
            return 0.0;
        }

        if (preg_match('/^\d+(\.\d+)?$/', $text) === 1) {
            return (float) $text;
        }

        return false;
    }

    /** @return array{0: ?string, 1: string} */
    private static function splitScope(string $left): array
    {
        if (!str_contains($left, ':')) {
            return ['county', $left];
        }

        [$scope, $path] = array_map('trim', explode(':', $left, 2));
        $scope = strtolower($scope);

        return [isset(self::SCOPES[$scope]) ? $scope : null, isset(self::SCOPES[$scope]) ? $path : $scope];
    }

    /**
     * @return array{scope: string, county: ?string, locality: ?string, area: ?string}|string an error message
     */
    private static function resolve(string $scope, string $path, \KenyaLocationsExample\Query $query): array|string
    {
        $parts = array_values(array_filter(array_map('trim', explode('/', $path)), static fn ($p) => $p !== ''));

        if ($scope === 'county') {
            $county = count($parts) === 1 ? $query->county($parts[0]) : null;

            return $county === null
                ? sprintf('unknown county "%s".', $path)
                : ['scope' => 'county', 'county' => $county->code, 'locality' => null, 'area' => null];
        }

        $max = $scope === 'locality' ? 2 : 3;
        if (count($parts) < $max - 1 || count($parts) > $max) {
            return $scope === 'locality'
                ? sprintf('locality must be "Name" or "County/Name", got "%s".', $path)
                : sprintf('area must be "Locality/Area" or "County/Locality/Area", got "%s".', $path);
        }

        $countyName = count($parts) === $max ? array_shift($parts) : null;
        $county = null;
        if ($countyName !== null) {
            $county = $query->county($countyName);
            if ($county === null) {
                return sprintf('unknown county "%s".', $countyName);
            }
        }

        $localityName = $parts[0];
        $locality = $query->locality($localityName, $county?->name);
        if ($locality === null) {
            return sprintf('unknown locality "%s"%s.', $localityName, $county ? ' in ' . $county->name : '');
        }

        if ($scope === 'locality') {
            return ['scope' => 'locality', 'county' => $county?->code, 'locality' => $locality->name, 'area' => null];
        }

        $area = $query->area($parts[1], $locality->name, $county?->name);
        if ($area === null) {
            return sprintf('unknown area "%s" in %s.', $parts[1], $locality->name);
        }

        return ['scope' => 'area', 'county' => $county?->code, 'locality' => $locality->name, 'area' => $area->name];
    }
}
