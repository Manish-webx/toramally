<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $primaryKey = 'k';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = ['k', 'v'];

    protected static ?array $cached = null;

    public static function get(string $key, $default = '')
    {
        if (static::$cached === null) {
            static::$cached = static::pluck('v', 'k')->all();
        }
        return (isset(static::$cached[$key]) && static::$cached[$key] !== '') ? static::$cached[$key] : $default;
    }

    public static function clearCache(): void
    {
        static::$cached = null;
    }
}
