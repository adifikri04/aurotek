<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Auth;

class User extends Authenticatable
{
    use Notifiable;

    protected $table = 'users';

    protected $primaryKey = 'user_id';

    public $timestamps = false; // We don't have created_at/updated_at by default in our custom users table

    protected $fillable = [
        'username',
        'password_hash',
        'role',
    ];

    protected $hidden = [
        'password_hash',
    ];

    // Laravel's auth system expects the password field to be named 'password'.
    // We override this method to tell it to look at 'password_hash' instead.
    public function getAuthPassword()
    {
        return $this->password_hash;
    }

    /**
     * Resolve the currently authenticated user's active role in lowercase.
     */
    public static function activeRole(): string
    {
        if (! Auth::check()) {
            return '';
        }

        $sessionRole = session('active_role');
        if (is_string($sessionRole) && $sessionRole !== '') {
            return strtolower($sessionRole);
        }

        return strtolower((string) Auth::user()->role);
    }

    public static function canExportReports(): bool
    {
        return self::activeRole() === 'admin';
    }

    public static function canMaintainRequests(): bool
    {
        return self::activeRole() === 'technician';
    }

    public static function canAddEquipment(): bool
    {
        return in_array(self::activeRole(), ['admin', 'staff'], true);
    }
}
