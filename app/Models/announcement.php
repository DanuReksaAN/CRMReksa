<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Announcement extends Model
{
    protected $table = 'announcements';
    
    protected $fillable = [
        'title',
        'content',
        'publish_date',
        'expiry_date',
        'is_active',  // ✅ HANYA is_active
        'user_id'
        // ❌ HAPUS 'active' dari sini
    ];
    
    protected $casts = [
        'publish_date' => 'datetime',
        'expiry_date' => 'datetime',
        'is_active' => 'boolean',
        // ❌ HAPUS 'active' => 'boolean', dari sini
    ];
    
    protected $appends = [
        'recipient_names',
        'recipient_ids',
        'recipient_count'
    ];
    
    /**
     * User yang membuat pengumuman
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }
    
    /**
     * Relasi ke tabel pivot announcement_recipients
     */
    public function announcementRecipients()
    {
        return $this->hasMany(AnnouncementRecipient::class, 'announcement_id');
    }
    
    /**
     * Users yang menerima pengumuman (through pivot)
     */
    public function recipientUsers()
    {
        return $this->belongsToMany(
            User::class,
            'announcement_recipients',
            'announcement_id',
            'user_id',
            'id',
            'user_id'
        );
    }
    
    /**
     * ✅ FIXED: Accessor untuk nama-nama penerima
     */
    public function getRecipientNamesAttribute()
    {
        if (!$this->relationLoaded('recipientUsers')) {
            $this->load('recipientUsers:user_id,username');
        }
        
        if ($this->recipientUsers->isEmpty()) {
            return 'Tidak ada penerima';
        }
        
        return $this->recipientUsers
            ->pluck('username')
            ->filter()
            ->implode(', ');
    }
    
    /**
     * ✅ FIXED: Accessor untuk ID penerima
     */
    public function getRecipientIdsAttribute()
    {
        if (!$this->relationLoaded('recipientUsers')) {
            $this->load('recipientUsers:user_id');
        }
        
        return $this->recipientUsers->pluck('user_id')->toArray();
    }
    
    /**
     * ✅ FIXED: Accessor untuk jumlah penerima
     */
    public function getRecipientCountAttribute()
    {
        if (!$this->relationLoaded('recipientUsers')) {
            $this->load('recipientUsers');
        }
        
        return $this->recipientUsers->count();
    }
}