<?php

namespace App\Support\Ops;

use App\Models\ServerMetricSample;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

final class ChartSeries
{
    /**
     * Bucket samples into a fixed number of evenly spaced averages.
     *
     * @param  Collection<int, ServerMetricSample>  $samples
     * @return list<array{at: Carbon, value: float|null}>
     */
    public static function buckets(
        Collection $samples,
        string $column,
        CarbonInterface $from,
        CarbonInterface $to,
        int $buckets = 48,
    ): array {
        $buckets = max(1, $buckets);
        $span = max(1, $from->diffInSeconds($to));
        $size = max(60, (int) ceil($span / $buckets));

        /** @var array<int, list<float>> $grouped */
        $grouped = [];

        foreach ($samples as $sample) {
            $value = $sample->getAttribute($column);

            if (! is_numeric($value)) {
                continue;
            }

            $offset = $from->diffInSeconds($sample->captured_at, true);
            $index = (int) floor($offset / $size);

            if ($index < 0 || $index >= $buckets) {
                continue;
            }

            $grouped[$index][] = (float) $value;
        }

        $series = [];

        for ($index = 0; $index < $buckets; $index++) {
            $values = $grouped[$index] ?? [];

            $series[] = [
                'at' => Carbon::instance($from)->addSeconds($index * $size),
                'value' => $values === [] ? null : round(array_sum($values) / count($values), 2),
            ];
        }

        return $series;
    }

    /**
     * @param  list<array{at: Carbon, value: float|null}>  $series
     */
    public static function latest(array $series): ?float
    {
        foreach (array_reverse($series) as $point) {
            if ($point['value'] !== null) {
                return (float) $point['value'];
            }
        }

        return null;
    }

    /**
     * @param  list<array{at: Carbon, value: float|null}>  $series
     */
    public static function peak(array $series): ?float
    {
        $values = array_filter(array_column($series, 'value'), fn ($value) => $value !== null);

        return $values === [] ? null : (float) max($values);
    }

    /**
     * @param  list<array{at: Carbon, value: float|null}>  $series
     * @return list<float|null>
     */
    public static function values(array $series): array
    {
        return array_map(fn (array $point): ?float => $point['value'], $series);
    }
}
