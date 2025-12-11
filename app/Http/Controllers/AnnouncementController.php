<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\AnnouncementRecipient;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class AnnouncementController extends Controller
{
    /**
     * ✅ HALAMAN MANAGEMENT (CRUD) - TAMBAHKAN INI
     */
    public function indexManagement()
    {
        return view('pages.announcement'); // atau sesuaikan dengan view kamu
    }

    /**
     * ✅ HALAMAN PUBLIK UNTUK GUEST (TANPA LOGIN) - PERBAIKI
     */
    public function publicIndex()
    {
        $announcements = Announcement::with(['user:user_id,username'])
            ->where('is_active', true)
            ->where('publish_date', '<=', now())
            ->where(function ($query) {
                $query->where('expiry_date', '>=', now())
                      ->orWhereNull('expiry_date');
            })
            ->orderBy('publish_date', 'desc')
            ->paginate(10);

        return view('announcements.public.index', compact('announcements'));
    }

    /**
     * ✅ DETAIL PENGUMUMAN UNTUK GUEST
     */
    public function publicShow($id)
    {
        $announcement = Announcement::with(['user:user_id,username'])
            ->where('is_active', true)
            ->where('publish_date', '<=', now())
            ->where(function ($query) {
                $query->where('expiry_date', '>=', now())
                      ->orWhereNull('expiry_date');
            })
            ->findOrFail($id);

        $related = Announcement::with(['user:user_id,username'])
            ->where('is_active', true)
            ->where('id', '!=', $id)
            ->where('publish_date', '<=', now())
            ->where(function ($query) {
                $query->where('expiry_date', '>=', now())
                      ->orWhereNull('expiry_date');
            })
            ->orderBy('publish_date', 'desc')
            ->limit(5)
            ->get();

        return view('announcements.public.show', compact('announcement', 'related'));
    }

    /**
     * ✅ HALAMAN PUBLIC UNTUK USER LOGIN (INTERNAL)
     */
    public function publicAnnouncements()
    {
        $user = Auth::user();
        
        if (!$user) {
            return redirect()->route('login');
        }
        
        $announcements = Announcement::with(['user:user_id,username'])
            ->whereHas('announcementRecipients', function($query) use ($user) {
                $query->where('user_id', $user->user_id);
            })
            ->where('is_active', true)
            ->where('publish_date', '<=', now())
            ->where(function($query) {
                $query->where('expiry_date', '>=', now())
                      ->orWhereNull('expiry_date');
            })
            ->orderBy('publish_date', 'desc')
            ->paginate(10);
        
        return view('pages.announcements.public', compact('announcements'));
    }

    /**
     * ✅ HALAMAN MANAGEMENT (CRUD) - DEPRECATED, GUNAKAN indexManagement()
     */
    public function index()
    {
        // Redirect ke indexManagement untuk backward compatibility
        return $this->indexManagement();
        // atau: return redirect()->route('announcement');
    }

    /**
     * ✅ API LIST (UNTUK DATATABLE / AJAX) - DIPERBAIKI
     */
    public function getList()
    {
        try {
            $announcements = Announcement::with(['user:user_id,username', 'recipientUsers:user_id,username'])
                ->orderBy('publish_date', 'desc')
                ->get()
                ->map(function ($item) {
                    return [
                        'id'           => $item->id,
                        'title'        => $item->title,
                        'content'      => $item->content,
                        'recipients'   => $item->recipient_names,
                        'recipient_count' => $item->recipient_count,
                        'publish_date' => $item->publish_date ? $item->publish_date->format('Y-m-d H:i:s') : null,
                        'expiry_date'  => $item->expiry_date ? $item->expiry_date->format('Y-m-d H:i:s') : null,
                        'is_active'    => (bool) $item->is_active,
                        'user_name'    => $item->user ? $item->user->username : 'Unknown',
                        'created_by'   => $item->user_id,
                    ];
                });

            return response()->json([
                'success' => true,
                'data'    => $announcements,
            ]);
        } catch (\Exception $e) {
            Log::error('Error getting announcement list: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to load announcement list',
            ], 500);
        }
    }

    /**
     * ✅ API DETAIL SATU DATA - DIPERBAIKI
     */
    public function getOne($id)
    {
        try {
            $announcement = Announcement::with(['user:user_id,username', 'recipientUsers:user_id,username'])->findOrFail($id);

            $recipientIds = $announcement->recipientUsers->pluck('user_id')->toArray();

            return response()->json([
                'success' => true,
                'data'    => [
                    'id'           => $announcement->id,
                    'title'        => $announcement->title,
                    'content'      => $announcement->content,
                    'recipients'   => $announcement->recipient_names,
                    'recipient_ids' => $recipientIds,
                    'publish_date' => $announcement->publish_date ? $announcement->publish_date->format('Y-m-d') : null,
                    'expiry_date'  => $announcement->expiry_date ? $announcement->expiry_date->format('Y-m-d') : null,
                    'is_active'    => (bool) $announcement->is_active,
                    'user_name'    => $announcement->user ? $announcement->user->username : 'Unknown',
                    'created_by'   => $announcement->user_id,
                ],
            ]);
        } catch (\Exception $e) {
            Log::error('Error getting announcement detail: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Announcement not found',
            ], 404);
        }
    }

    /**
     * ✅ SIMPAN PENGUMUMAN BARU - DIPERBAIKI
     */
    public function storeApi(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'title'        => 'required|string|max:255',
            'content'      => 'required|string',
            'recipients'   => 'required|array|min:1',
            'recipients.*' => 'integer|exists:users,user_id',
            'publish_date' => 'required|date',
            'expiry_date'  => 'nullable|date|after:publish_date',
            'is_active'    => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors'  => $validator->errors(),
            ], 422);
        }

        DB::beginTransaction();
        try {
            $authUser = Auth::user();
            
            if (!$authUser) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not authenticated',
                ], 401);
            }

            $selectedUserIds = array_unique($request->recipients);
            
            $publishDate = Carbon::parse($request->publish_date);
            $expiryDate = $request->expiry_date ? Carbon::parse($request->expiry_date) : null;
            
            $announcement = Announcement::create([
                'title'        => $request->title,
                'content'      => $request->content,
                'publish_date' => $publishDate,
                'expiry_date'  => $expiryDate,
                'is_active'    => $request->is_active ?? false,
                'user_id'      => $authUser->user_id,
            ]);

            $recipientData = [];
            foreach ($selectedUserIds as $userId) {
                $recipientData[] = [
                    'announcement_id' => $announcement->id,
                    'user_id' => $userId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
            
            AnnouncementRecipient::insert($recipientData);

            DB::commit();

            Log::info('Announcement created successfully', [
                'id' => $announcement->id,
                'title' => $announcement->title,
                'created_by' => $authUser->user_id,
                'recipients_count' => count($selectedUserIds),
            ]);

            return response()->json([
                'success' => true,
                'data'    => $announcement,
                'message' => 'Pengumuman berhasil dibuat'
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error creating announcement: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat menyimpan pengumuman: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * ✅ UPDATE PENGUMUMAN - DIPERBAIKI
     */
    public function updateApi(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'title'        => 'required|string|max:255',
            'content'      => 'required|string',
            'recipients'   => 'required|array|min:1',
            'recipients.*' => 'integer|exists:users,user_id',
            'publish_date' => 'required|date',
            'expiry_date'  => 'nullable|date|after:publish_date',
            'is_active'    => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors'  => $validator->errors(),
            ], 422);
        }

        DB::beginTransaction();
        try {
            $announcement = Announcement::findOrFail($id);
            $selectedUserIds = array_unique($request->recipients);

            $publishDate = Carbon::parse($request->publish_date);
            $expiryDate = $request->expiry_date ? Carbon::parse($request->expiry_date) : null;

            $announcement->update([
                'title'        => $request->title,
                'content'      => $request->content,
                'publish_date' => $publishDate,
                'expiry_date'  => $expiryDate,
                'is_active'    => $request->is_active ?? $announcement->is_active,
            ]);

            AnnouncementRecipient::where('announcement_id', $announcement->id)->delete();
            
            $recipientData = [];
            foreach ($selectedUserIds as $userId) {
                $recipientData[] = [
                    'announcement_id' => $announcement->id,
                    'user_id' => $userId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
            
            AnnouncementRecipient::insert($recipientData);

            DB::commit();

            Log::info('Announcement updated successfully', [
                'id' => $announcement->id,
                'title' => $announcement->title,
                'updated_by' => Auth::id(),
                'recipients_count' => count($selectedUserIds)
            ]);

            return response()->json([
                'success' => true,
                'data'    => $announcement,
                'message' => 'Pengumuman berhasil diperbarui'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error updating announcement: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengupdate pengumuman: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * ✅ DELETE PENGUMUMAN - DIPERBAIKI
     */
    public function destroyApi($id)
    {
        DB::beginTransaction();
        try {
            $announcement = Announcement::findOrFail($id);
            
            AnnouncementRecipient::where('announcement_id', $id)->delete();
            $announcement->delete();

            DB::commit();

            Log::info('Announcement deleted', [
                'id' => $id,
                'deleted_by' => Auth::id()
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Pengumuman berhasil dihapus'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error deleting announcement: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat menghapus pengumuman: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * ✅ GET ALL USERS UNTUK CHECKBOX - DIPINDAHKAN KE UserController
     */
    public function getAllUsers()
    {
        return response()->json([
            'success' => false,
            'message' => 'Method ini sudah dipindah ke UserController',
            'suggested_endpoint' => '/api/users/for-announcement'
        ], 410);
    }

    /**
     * ✅ API UNTUK DASHBOARD - JUMLAH PENGUMUMAN UNTUK USER
     */
    public function getUnreadCount()
    {
        try {
            $user = Auth::user();
            
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not authenticated',
                ], 401);
            }
            
            $now = Carbon::now();
            
            $count = DB::table('announcement_recipients as ar')
                ->join('announcements as a', 'a.id', '=', 'ar.announcement_id')
                ->where('ar.user_id', $user->user_id)
                ->where('a.is_active', true)
                ->where('a.publish_date', '<=', $now)
                ->where(function($query) use ($now) {
                    $query->where('a.expiry_date', '>=', $now)
                          ->orWhereNull('a.expiry_date');
                })
                ->count();
            
            return response()->json([
                'success' => true,
                'data' => [
                    'unread_count' => $count,
                    'total_announcements' => $count,
                ],
            ]);
            
        } catch (\Exception $e) {
            Log::error('Error getting unread announcement count: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan',
            ], 500);
        }
    }
    
    /**
     * ✅ API UNTUK DASHBOARD - PENGUMUMAN TERBARU UNTUK USER
     */
    public function getUserAnnouncements(Request $request)
    {
        try {
            $user = Auth::user();
            
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not authenticated',
                ], 401);
            }
            
            $limit = $request->input('limit', 5);
            $now = Carbon::now();
            
            $announcements = Announcement::with('user:user_id,username')
                ->whereHas('announcementRecipients', function($query) use ($user) {
                    $query->where('user_id', $user->user_id);
                })
                ->where('is_active', true)
                ->where('publish_date', '<=', $now)
                ->where(function($query) use ($now) {
                    $query->where('expiry_date', '>=', $now)
                          ->orWhereNull('expiry_date');
                })
                ->orderBy('publish_date', 'desc')
                ->limit($limit)
                ->get(['id', 'title', 'content', 'publish_date', 'user_id']);
            
            $formatted = $announcements->map(function ($announcement) {
                return [
                    'id' => $announcement->id,
                    'title' => $announcement->title,
                    'content' => $announcement->content,
                    'excerpt' => strlen($announcement->content) > 80 
                        ? substr(strip_tags($announcement->content), 0, 80) . '...' 
                        : strip_tags($announcement->content),
                    'publish_date' => $announcement->publish_date->format('d/m/Y'),
                    'author' => $announcement->user ? $announcement->user->username : 'Unknown',
                ];
            });
            
            return response()->json([
                'success' => true,
                'data' => $formatted,
                'total' => $announcements->count(),
            ]);
            
        } catch (\Exception $e) {
            Log::error('Error getting user announcements: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan',
            ], 500);
        }
    }

    /**
     * ✅ API UNTUK GET USERS UNTUK PENGUMUMAN - ALTERNATIF
     */
    public function getAnnouncementUsers()
    {
        try {
            $users = User::where('is_active', true)
                ->orderBy('username')
                ->get(['user_id', 'username', 'email', 'role_name'])
                ->map(function($user) {
                    return [
                        'user_id' => $user->user_id,
                        'username' => $user->username,
                        'email' => $user->email,
                        'role_name' => $user->role_name
                    ];
                })
                ->values();

            return response()->json([
                'success' => true,
                'data'    => $users,
                'total'   => $users->count(),
                'message' => 'Users retrieved successfully'
            ]);
        } catch (\Exception $e) {
            Log::error('Error getting users for announcement: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengambil data user'
            ], 500);
        }
    }
}