<?php

namespace App\Models;

use Database\Factories\ServerMetricSampleFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ServerMetricSample extends Model
{
    /** @use HasFactory<ServerMetricSampleFactory> */
    use HasFactory;

    protected $fillable = [
        'captured_at',
        'source',
        'cpu_percent',
        'mem_used_mb',
        'mem_limit_mb',
        'io_kbps',
        'iops',
        'processes',
        'entry_processes',
        'disk_used_mb',
        'inodes_used',
        'ttfb_ms',
        'ssl_days_left',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'captured_at' => 'datetime',
            'cpu_percent' => 'float',
        ];
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeSince(Builder $query, \DateTimeInterface $since): void
    {
        $query->where('captured_at', '>=', $since);
    }

    public static function prune(): int
    {
        return self::query()
            ->where('captured_at', '<', now()->subDays((int) config('ops.sampling.retention_days')))
            ->delete();
    }
}
