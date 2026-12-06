<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['key', 'value'];

    public static function get(string $key, mixed $default = null): mixed
    {
        $value = static::query()->whereKey($key)->value('value');

        return $value === null ? $default : $value;
    }

    public static function put(string $key, mixed $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value === null ? null : (string) $value]);
    }

    /**
     * Public-facing settings used by the website.
     */
    public static function site(): array
    {
        return [
            'advisory_enabled' => (bool) static::get('advisory_enabled', false),
            'advisory_text' => static::get('advisory_text', ''),
            'messenger_url' => static::get('messenger_url', config('site.messenger')),
        ];
    }
}
