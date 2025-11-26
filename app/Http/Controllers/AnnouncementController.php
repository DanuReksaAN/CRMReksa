<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class AnnouncementController extends Controller
{
    /**
     * Display public announcement page
     */
    public function index()
    {
        $announcements = Announcement::with(['user' => function($query) {
            $query->select('id', 'username');
        }])
        ->where('is_active', true)
        ->where('publish_date', '<=', now())
        ->where(function($query) {
            $query->where('expiry_date', '>=', now())
                  ->orWhereNull('expiry_date');
        })
        ->orderBy('publish_date', 'desc')
        ->get();

        return view('pages.announcement', compact('announcements'));
    }

    /**
     * Display management page (untuk CRUD)
     */
    public function indexManagement()
    {
        return view('pages.announcement');
    }

    /**
     * Get all announcements for API (JSON response)
     */
    public function getList()
    {
        try {
            $announcements = Announcement::with('user')
                ->orderBy('publish_date', 'desc')
                ->get()
                ->map(function($item) {
                    return [
                        'id' => $item->id,
                        'title' => $item->title,
                        'content' => $item->content,
                        'recipients' => $item->recipients ?? '', // ✅ Ambil dari DB
                        'publish_date' => $item->publish_date,
                        'expiry_date' => $item->expiry_date,
                        'is_active' => $item->is_active ? 1 : 0,
                        'active' => $item->is_active ? 1 : 0,
                        'user_name' => $item->user ? $item->user->name : 'Unknown'
                    ];
                });

            return response()->json([
                'success' => true,
                'data' => $announcements
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error fetching announcements: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get single announcement for API
     */
    public function getOne($id)
    {
        try {
            $announcement = Announcement::with('user')->findOrFail($id);
            
            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $announcement->id,
                    'title' => $announcement->title,
                    'content' => $announcement->content,
                    'recipients' => $announcement->recipients ?? '', // ✅ Ambil dari DB
                    'publish_date' => $announcement->publish_date,
                    'expiry_date' => $announcement->expiry_date,
                    'is_active' => $announcement->is_active ? 1 : 0,
                    'active' => $announcement->is_active ? 1 : 0,
                    'user_name' => $announcement->user ? $announcement->user->name : 'Unknown'
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Announcement not found'
            ], 404);
        }
    }

    /**
     * Store announcement via API
     */
    public function storeApi(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'recipients' => 'nullable|string', // ✅ Bisa kosong
            'publish_date' => 'required|date',
            'expiry_date' => 'nullable|date|after:publish_date',
            'is_active' => 'boolean',
            'active' => 'boolean', // ✅ Tambah ini jika ada di frontend
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $announcement = Announcement::create([
                'title' => $request->title,
                'content' => $request->content,
                'recipients' => $request->recipients, // ✅ FIXED - pakai $request bukan $validated
                'publish_date' => $request->publish_date,
                'expiry_date' => $request->expiry_date,
                'is_active' => $request->is_active ?? true,
                'user_id' => auth()->id(),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Announcement created successfully',
                'data' => $announcement
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error creating announcement: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update announcement via API
     */
    public function updateApi(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'recipients' => 'nullable|string', // ✅ Bisa kosong
            'publish_date' => 'required|date',
            'expiry_date' => 'nullable|date|after:publish_date',
            'is_active' => 'boolean',
            'active' => 'boolean', // ✅ Tambah ini jika ada di frontend
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $announcement = Announcement::findOrFail($id);
            
            $announcement->update([
                'title' => $request->title,
                'content' => $request->content,
                'recipients' => $request->recipients, // ✅ FIXED - pakai $request bukan $validated
                'publish_date' => $request->publish_date,
                'expiry_date' => $request->expiry_date,
                'is_active' => $request->is_active ?? true,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Announcement updated successfully',
                'data' => $announcement
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error updating announcement: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Delete announcement via API
     */
    public function destroyApi($id)
    {
        try {
            $announcement = Announcement::findOrFail($id);
            $announcement->delete();

            return response()->json([
                'success' => true,
                'message' => 'Announcement deleted successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error deleting announcement: ' . $e->getMessage()
            ], 500);
        }
    }

    // Methods lama tetap dipertahankan untuk kompatibilitas
    public function create()
    {
        return view('announcements.create');
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'recipients' => 'nullable|string', // ✅ Tambah ini
            'publish_date' => 'required|date',
            'expiry_date' => 'nullable|date|after:publish_date',
            'is_active' => 'boolean',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        Announcement::create([
            'title' => $request->title,
            'content' => $request->content,
            'recipients' => $request->recipients, // ✅ FIXED - tambah ini
            'publish_date' => $request->publish_date,
            'expiry_date' => $request->expiry_date,
            'is_active' => $request->is_active ?? true,
            'user_id' => auth()->id(),
        ]);

        return redirect()->route('announcements.index')
            ->with('success', 'Announcement created successfully.');
    }

    public function show(Announcement $announcement)
    {
        return view('announcements.show', compact('announcement'));
    }

    public function edit(Announcement $announcement)
    {
        return view('announcements.edit', compact('announcement'));
    }

    public function update(Request $request, Announcement $announcement)
    {
        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'recipients' => 'nullable|string', // ✅ Tambah ini
            'publish_date' => 'required|date',
            'expiry_date' => 'nullable|date|after:publish_date',
            'is_active' => 'boolean',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $announcement->update([
            'title' => $request->title,
            'content' => $request->content,
            'recipients' => $request->recipients, // ✅ FIXED - tambah ini
            'publish_date' => $request->publish_date,
            'expiry_date' => $request->expiry_date,
            'is_active' => $request->is_active ?? true,
        ]);

        return redirect()->route('announcements.index')
            ->with('success', 'Announcement updated successfully.');
    }

    public function destroy(Announcement $announcement)
    {
        $announcement->delete();

        return redirect()->route('announcements.index')
            ->with('success', 'Announcement deleted successfully.');
    }
}