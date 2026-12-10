<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Symfony\Component\HttpFoundation\IpUtils;

/**
 * Networks (office IPs) from which non-admin agents may use the panel.
 * While the list is empty nobody is restricted, so a fresh install can't lock anyone out.
 */
class AllowedIp extends Model
{
    protected $fillable = ['ip', 'label', 'created_by'];

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public static function restrictionActive(): bool
    {
        return static::query()->exists();
    }

    public static function permits(?string $ip): bool
    {
        $list = static::query()->pluck('ip')->all();

        if ($list === []) {
            return true;
        }

        return $ip !== null && IpUtils::checkIp($ip, $list);
    }

    /** Accepts "203.0.113.7", "203.0.113.0/24" and the IPv6 equivalents. A /0 range (everybody) is refused. */
    public static function isValidEntry(string $value): bool
    {
        if (filter_var($value, FILTER_VALIDATE_IP)) {
            return true;
        }

        if (! str_contains($value, '/')) {
            return false;
        }

        [$address, $prefix] = explode('/', $value, 2);
        $isV4 = (bool) filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4);
        $isV6 = (bool) filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6);

        if (! ctype_digit($prefix) || (! $isV4 && ! $isV6)) {
            return false;
        }

        return (int) $prefix >= 1 && (int) $prefix <= ($isV4 ? 32 : 128);
    }
}
