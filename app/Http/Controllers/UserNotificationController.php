<?php

namespace App\Http\Controllers;

use App\Models\UserNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class UserNotificationController extends Controller
{
    /**
     * API: Ambil jumlah notifikasi belum dibaca (UNTUK KPI CARD)
     * GET /api/notifications/unread-count
     */
    public function getUnreadCount(Request $request)
    {
        try {
            $user = Auth::user();
            $count = $user->notifications()->where('is_read', false)->count();
            
            return response()->json([
                'success' => true,
                'count' => $count,
                'message' => 'Berhasil mengambil jumlah notifikasi'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'count' => 0,
                'message' => 'Gagal mengambil jumlah notifikasi: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * API: Ambil semua notifikasi user (UNTUK PANEL NOTIFIKASI)
     * GET /api/notifications/user
     */
    public function getUserNotifications(Request $request)
    {
        try {
            $user = Auth::user();
            
            // Notifikasi personal user
            $userNotifications = $user->notifications()
                ->orderBy('created_at', 'desc')
                ->get()
                ->map(function ($notification) {
                    return $notification->toApiFormat(); // pakai method dari model
                });
            
            // Pengumuman umum dari Announcement model
            $announcements = [];
            if (class_exists('App\Models\Announcement')) {
                $announcements = \App\Models\Announcement::where('is_active', true)
                    ->orderBy('created_at', 'desc')
                    ->get(['id', 'title', 'description as message', 'created_at'])
                    ->map(function ($announcement) {
                        return [
                            'id' => $announcement->id,
                            'title' => $announcement->title,
                            'message' => $announcement->message,
                            'type' => 'announcement',
                            'icon' => 'bullhorn',
                            'is_read' => true, // announcement selalu dianggap "read"
                            'created_at' => $announcement->created_at->format('Y-m-d H:i:s'),
                            'created_at_human' => $announcement->created_at->diffForHumans()
                        ];
                    });
            }
            
            return response()->json([
                'success' => true,
                'data' => [
                    'user_notifications' => $userNotifications,
                    'announcements' => $announcements,
                    'total_unread' => $user->notifications()->where('is_read', false)->count()
                ],
                'message' => 'Berhasil mengambil notifikasi'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'data' => [],
                'message' => 'Gagal mengambil notifikasi: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * API: Tandai notifikasi sebagai sudah dibaca
     * POST /api/notifications/mark-read
     */
    public function markAsRead(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'notification_id' => 'nullable|exists:user_notifications,id',
            'mark_all' => 'boolean'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $user = Auth::user();
            
            if ($request->mark_all) {
                // Tandai SEMUA notifikasi user sebagai dibaca
                $updated = $user->notifications()
                    ->where('is_read', false)
                    ->update([
                        'is_read' => true,
                        'read_at' => now()
                    ]);
                
                return response()->json([
                    'success' => true,
                    'message' => "{$updated} notifikasi ditandai sebagai dibaca",
                    'count' => $updated
                ]);
            } 
            
            elseif ($request->notification_id) {
                // Tandai SATU notifikasi sebagai dibaca
                $notification = $user->notifications()
                    ->findOrFail($request->notification_id);
                
                $notification->markAsRead();
                
                return response()->json([
                    'success' => true,
                    'message' => 'Notifikasi ditandai sebagai dibaca',
                    'data' => $notification->toApiFormat()
                ]);
            }
            
            else {
                return response()->json([
                    'success' => false,
                    'message' => 'Harap berikan notification_id atau set mark_all=true'
                ], 400);
            }
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menandai notifikasi: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * API: Buat notifikasi baru (UNTUK ADMIN/SISTEM)
     * POST /api/notifications
     */
    public function store(Request $request)
    {
        // Cek permission (optional)
        if (!Auth::user()->can('manage_notifications')) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki izin'
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'user_id' => 'required|exists:users,user_id',
            'title' => 'required|string|max:255',
            'message' => 'required|string',
            'type' => 'nullable|in:info,warning,success,error',
            'icon' => 'nullable|string',
            'metadata' => 'nullable|json'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $notification = UserNotification::create([
                'user_id' => $request->user_id,
                'title' => $request->title,
                'message' => $request->message,
                'type' => $request->type ?? 'info',
                'icon' => $request->icon,
                'metadata' => $request->metadata ? json_decode($request->metadata, true) : null,
                'is_read' => false
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Notifikasi berhasil dibuat',
                'data' => $notification->toApiFormat()
            ], 201);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal membuat notifikasi: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * API: Hapus notifikasi
     * DELETE /api/notifications/{id}
     */
    public function destroy($id)
    {
        try {
            $user = Auth::user();
            $notification = $user->notifications()->findOrFail($id);
            
            $notification->delete();
            
            return response()->json([
                'success' => true,
                'message' => 'Notifikasi berhasil dihapus'
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus notifikasi: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * API: Hapus semua notifikasi yang sudah dibaca
     * DELETE /api/notifications/clear-read
     */
    public function clearReadNotifications()
    {
        try {
            $user = Auth::user();
            $deleted = $user->notifications()
                ->where('is_read', true)
                ->delete();
            
            return response()->json([
                'success' => true,
                'message' => "{$deleted} notifikasi yang sudah dibaca berhasil dihapus",
                'count' => $deleted
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus notifikasi: ' . $e->getMessage()
            ], 500);
        }
    }
}