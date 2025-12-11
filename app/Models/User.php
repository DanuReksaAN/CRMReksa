<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    protected $table = 'users';
    
    // ✅ PRIMARY KEY SUDAH BENAR
    protected $primaryKey = 'user_id';
    public $incrementing = true;
    protected $keyType = 'int';
    
    public $timestamps = true;

    protected $fillable = [
        'username', 
        'role_id',
        'is_active', 
        'email',
        'password_hash',
        'phone',
        'address',
        'birth_date',
        'province_id',
        'regency_id',
        'district_id',
        'village_id'
    ];

    protected $hidden = ['password_hash'];

    protected $casts = [
        'is_active' => 'boolean',
        'birth_date' => 'date',
    ];

    /**
     * MUTATOR: Format username saat disimpan
     */
    public function setUsernameAttribute($value)
    {
        $this->attributes['username'] = strtolower(str_replace(' ', '_', $value));
    }

    /**
     * ACCESSOR: Format username saat ditampilkan
     */
    public function getUsernameAttribute($value)
    {
        return strtoupper(str_replace('_', ' ', $value));
    }

    /**
     * RELATIONSHIPS
     */
    public function province()
    {
        return $this->belongsTo(Province::class, 'province_id', 'id');
    }

    public function regency()
    {
        return $this->belongsTo(Regency::class, 'regency_id', 'id');
    }

    public function district()
    {
        return $this->belongsTo(District::class, 'district_id', 'id');
    }

    public function village()
    {
        return $this->belongsTo(Village::class, 'village_id', 'id');
    }

    /**
     * Authentication method
     */
    public function getAuthPassword()
    {
        return $this->password_hash;
    }

    /**
     * Role relationship
     */
    public function role()
    {
        return $this->belongsTo(Role::class, 'role_id', 'role_id');
    }

    /**
     * ✅ TAMBAHKAN RELASI KE ANNOUNCEMENTS YANG DIBUAT
     */
    public function announcements()
    {
        return $this->hasMany(Announcement::class, 'user_id', 'user_id');
    }

    /**
     * ✅ TAMBAHKAN RELASI KE ANNOUNCEMENTS YANG DITERIMA
     */
    public function receivedAnnouncements()
    {
        return $this->belongsToMany(
            Announcement::class,
            'announcement_recipients',  // Tabel pivot
            'user_id',                  // Foreign key di pivot (user_id di announcement_recipients)
            'announcement_id',          // Foreign key ke announcements (announcement_id di announcement_recipients)
            'user_id',                  // Local key di users
            'id'                        // Local key di announcements
        )->withTimestamps();
    }

    /**
     * ✅ TAMBAHKAN RELASI KE ANNOUNCEMENT_RECIPIENTS
     */
    public function announcementRecipients()
    {
        return $this->hasMany(AnnouncementRecipient::class, 'user_id', 'user_id');
    }

    /**
     * Permission checking
     */
    public function canAccess($menuId, $action)
    {
        if ($this->role && $this->role->role_name === 'superadmin') {
            return true;
        }

        if (!$this->role) return false;

        $roleMenu = $this->role->menus()
                            ->where('menu.menu_id', $menuId)
                            ->first();

        if (!$roleMenu) return false;

        return match($action) {
            'view' => (bool) $roleMenu->pivot->can_view,
            'create' => (bool) $roleMenu->pivot->can_create,
            'edit' => (bool) $roleMenu->pivot->can_edit,
            'delete' => (bool) $roleMenu->pivot->can_delete,
            'assign' => (bool) $roleMenu->pivot->can_assign,
            default => false
        };
    }

    public function canAccessCurrent($action)
    {
        $menuId = currentMenuId();
        if (!$menuId) return false;
        return $this->canAccess($menuId, $action);
    }

    public function hasAnyAccess($menuId)
    {
        return $this->canAccess($menuId, 'view') || 
                $this->canAccess($menuId, 'create') || 
                $this->canAccess($menuId, 'edit') || 
                $this->canAccess($menuId, 'delete');
    }

    /**
     * ✅ HELPER: Cek apakah user adalah superadmin
     */
    public function isSuperAdmin()
    {
        return $this->role && $this->role->role_name === 'superadmin';
    }

    /**
     * ✅ HELPER: Cek apakah user aktif
     */
    public function isActive()
    {
        return $this->is_active === true;
    }

    /**
     * ✅ HELPER: Untuk query scope
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * ✅ HELPER: Untuk query scope by role
     */
    public function scopeByRole($query, $roleId)
    {
        return $query->where('role_id', $roleId);
    }
}