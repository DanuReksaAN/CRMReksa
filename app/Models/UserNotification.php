<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserNotification extends Model
{
    /**
     * Nama tabel (jika tidak mengikuti konvensi Laravel)
     */
    protected $table = 'user_notifications';

    /**
     * Primary key
     */
    protected $primaryKey = 'id';

    /**
     * Kolom yang bisa diisi massal (mass assignable)
     */
    protected $fillable = [
        'user_id',
        'title',
        'message',
        'is_read',
        'type',
        'icon',
        'metadata',
        'read_at'
    ];

    /**
     * Kolom yang harus disembunyikan dari JSON
     */
    protected $hidden = [];

    /**
     * Tipe casting untuk kolom tertentu
     */
    protected $casts = [
        'is_read' => 'boolean',
        'metadata' => 'array',
        'read_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];

    /**
     * Nilai default untuk kolom
     */
    protected $attributes = [
        'is_read' => false,
        'type' => 'info'
    ];

    /**
     * Relasi ke model User
     * Parameter: 
     * 1. Model target (User::class)
     * 2. Foreign key di tabel user_notifications (user_id)
     * 3. Local key di tabel users (user_id)
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    /**
     * Scope: Notifikasi belum dibaca
     */
    public function scopeUnread($query)
    {
        return $query->where('is_read', false);
    }

    /**
     * Scope: Notifikasi sudah dibaca
     */
    public function scopeRead($query)
    {
        return $query->where('is_read', true);
    }

    /**
     * Scope: Untuk user tertentu
     */
    public function scopeForUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Scope: Urutkan terbaru
     */
    public function scopeLatest($query)
    {
        return $query->orderBy('created_at', 'desc');
    }

    /**
     * Method: Tandai sebagai sudah dibaca
     */
    public function markAsRead()
    {
        $this->update([
            'is_read' => true,
            'read_at' => now()
        ]);
        
        return $this;
    }

    /**
     * Method: Tandai sebagai belum dibaca
     */
    public function markAsUnread()
    {
        $this->update([
            'is_read' => false,
            'read_at' => null
        ]);
        
        return $this;
    }

    /**
     * Method: Cek apakah belum dibaca
     */
    public function isUnread()
    {
        return !$this->is_read;
    }

    /**
     * Method: Format untuk response API
     */
    public function toApiFormat()
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'message' => $this->message,
            'type' => $this->type,
            'icon' => $this->icon,
            'is_read' => $this->is_read,
            'created_at' => $this->created_at->format('Y-m-d H:i:s'),
            'created_at_human' => $this->created_at->diffForHumans(),
            'read_at' => $this->read_at?->format('Y-m-d H:i:s'),
            'metadata' => $this->metadata
        ];
    }
}