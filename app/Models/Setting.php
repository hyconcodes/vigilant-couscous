<?php

namespace App\Models;

use App\Enums\SettingKey;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

#[Fillable(['key', 'value'])]
class Setting extends Model
{
    public $incrementing = false;

    protected $primaryKey = 'key';

    protected $keyType = 'string';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'value' => 'json',
        ];
    }

    public static function get(SettingKey|string $key, mixed $default = null): mixed
    {
        $keyValue = $key instanceof SettingKey ? $key->value : $key;
        $values = self::allValues();

        if (array_key_exists($keyValue, $values)) {
            return $values[$keyValue];
        }

        if ($default !== null) {
            return $default;
        }

        return $key instanceof SettingKey ? $key->default() : null;
    }

    public static function set(SettingKey|string $key, mixed $value): void
    {
        $keyValue = $key instanceof SettingKey ? $key->value : $key;

        self::query()->updateOrCreate(['key' => $keyValue], ['value' => $value]);

        Cache::forget(self::cacheKey());
    }

    /**
     * @return array<string, mixed>
     */
    public static function allValues(): array
    {
        return Cache::rememberForever(
            self::cacheKey(),
            fn (): array => self::query()
                ->get(['key', 'value'])
                ->mapWithKeys(fn (self $setting) => [$setting->key => $setting->value])
                ->all(),
        );
    }

    private static function cacheKey(): string
    {
        return 'settings.all';
    }
}
