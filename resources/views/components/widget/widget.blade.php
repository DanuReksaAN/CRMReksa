<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Pengumuman</title>
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: {
                            500: '#3b82f6',
                            600: '#2563eb',
                        }
                    }
                }
            }
        }
    </script>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #f8fafc;
        }
    </style>
</head>
<body class="min-h-screen p-4">
    
    <!-- Main Container -->
    <div class="max-w-4xl mx-auto">
        
        <!-- Header -->
        <div class="bg-gradient-to-r from-blue-600 to-blue-800 rounded-2xl shadow-xl p-6 mb-6 text-white">
            <div class="flex justify-between items-center mb-4">
                <a href="/dashboard" 
                   class="inline-flex items-center px-4 py-2 bg-white/20 backdrop-blur-sm text-white rounded-lg hover:bg-white/30 transition-all">
                    <i class="fas fa-arrow-left mr-2"></i>
                    Kembali
                </a>
                
                <div class="text-sm">
                    <i class="fas fa-circle text-green-300 mr-1"></i>
                    <span>Online</span>
                </div>
            </div>
            
            <h1 class="text-3xl font-bold mb-2">Detail Pengumuman</h1>
            <p class="opacity-90">Informasi lengkap berdasarkan ID</p>
        </div>
        
        <!-- Loading State -->
        <div id="loadingState" class="text-center py-12">
            <div class="inline-flex items-center justify-center w-16 h-16 bg-blue-100 rounded-full mb-4">
                <i class="fas fa-spinner fa-spin text-blue-600 text-xl"></i>
            </div>
            <h3 class="text-xl font-semibold text-gray-700 mb-2">Memuat pengumuman...</h3>
            <p class="text-gray-500">Sedang mengambil data dari server</p>
        </div>
        
        <!-- Single Announcement Card -->
        <div id="announcementContainer" class="hidden">
            <div class="bg-white rounded-2xl shadow-lg overflow-hidden">
                <!-- Header -->
                <div class="bg-gradient-to-r from-blue-500 to-blue-600 p-6 text-white">
                    <div class="mb-4">
                        <div id="announcementBadge" class="inline-flex items-center px-3 py-1 bg-white/20 rounded-full text-sm font-medium mb-3">
                            <i class="fas fa-tag mr-1"></i>
                            <span id="announcementCategory">Informasi</span>
                        </div>
                        <h2 id="announcementTitle" class="text-2xl font-bold"></h2>
                    </div>
                    
                    <!-- Metadata -->
                    <div class="flex flex-wrap gap-4 text-sm">
                        <div class="flex items-center">
                            <i class="fas fa-user-circle mr-2"></i>
                            <span id="announcementAuthor">Admin</span>
                        </div>
                        <div class="flex items-center">
                            <i class="far fa-calendar-alt mr-2"></i>
                            <span id="announcementDate">-</span>
                        </div>
                        <div class="flex items-center">
                            <i class="fas fa-hashtag mr-2"></i>
                            <span id="announcementId">ID: -</span>
                        </div>
                    </div>
                </div>
                
                <!-- Content -->
                <div class="p-6">
                    <div id="announcementContent" class="prose max-w-none text-gray-700">
                        <!-- Content will be loaded here -->
                    </div>
                    
                    <!-- Footer Actions -->
                    <div class="mt-8 pt-6 border-t border-gray-200">
                        <div class="flex justify-end">
                            <a href="/pengumuman" 
                               class="px-5 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-all flex items-center">
                                <i class="fas fa-list mr-2"></i>
                                Semua Pengumuman
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Related Info -->
            <div class="mt-6 grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="bg-white rounded-xl p-4 shadow border border-gray-200">
                    <div class="flex items-center">
                        <div class="w-10 h-10 flex items-center justify-center bg-blue-100 text-blue-600 rounded-lg mr-3">
                            <i class="fas fa-eye"></i>
                        </div>
                        <div>
                            <div class="text-sm text-gray-500">Status</div>
                            <div id="announcementStatus" class="font-medium">Aktif</div>
                        </div>
                    </div>
                </div>
                <div class="bg-white rounded-xl p-4 shadow border border-gray-200">
                    <div class="flex items-center">
                        <div class="w-10 h-10 flex items-center justify-center bg-green-100 text-green-600 rounded-lg mr-3">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <div>
                            <div class="text-sm text-gray-500">Prioritas</div>
                            <div id="announcementPriority" class="font-medium">Normal</div>
                        </div>
                    </div>
                </div>
                <div class="bg-white rounded-xl p-4 shadow border border-gray-200">
                    <div class="flex items-center">
                        <div class="w-10 h-10 flex items-center justify-center bg-purple-100 text-purple-600 rounded-lg mr-3">
                            <i class="fas fa-users"></i>
                        </div>
                        <div>
                            <div class="text-sm text-gray-500">Target</div>
                            <div id="announcementTarget" class="font-medium">Semua</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Error State -->
        <div id="errorState" class="hidden bg-white rounded-2xl shadow-lg p-8 text-center">
            <div class="inline-flex items-center justify-center w-16 h-16 bg-red-100 rounded-full mb-4">
                <i class="fas fa-exclamation-triangle text-red-600 text-xl"></i>
            </div>
            <h3 class="text-xl font-semibold text-gray-700 mb-2" id="errorTitle">Terjadi Kesalahan</h3>
            <p class="text-gray-500 mb-6" id="errorMessage">Gagal memuat pengumuman</p>
            <div class="flex justify-center gap-3">
                <button onclick="loadAnnouncement()" 
                        class="px-5 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-all">
                    <i class="fas fa-redo mr-2"></i>Coba Lagi
                </button>
                <a href="/pengumuman" 
                   class="px-5 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition-all">
                    Kembali ke Daftar
                </a>
            </div>
        </div>
        
        <!-- Footer -->
        <div class="mt-8 text-center text-gray-500 text-sm">
            <p>© 2025 Sistem Pengumuman • ID yang dimuat: <span id="currentId" class="font-medium">-</span></p>
        </div>
    </div>
    
    <!-- JavaScript -->
    <script>
        // Ambil ID dari URL atau parameter
        function getAnnouncementId() {
            const urlParams = new URLSearchParams(window.location.search);
            const idFromUrl = urlParams.get('id');
            
            if (idFromUrl) {
                return parseInt(idFromUrl);
            }
            
            const pathParts = window.location.pathname.split('/');
            const idFromPath = parseInt(pathParts[pathParts.length - 1]);
            
            if (!isNaN(idFromPath)) {
                return idFromPath;
            }
            
            return 1;
        }
        
        // Format tanggal
        function formatDate(dateString) {
            if (!dateString) return '-';
            
            const date = new Date(dateString);
            if (isNaN(date.getTime())) return '-';
            
            return date.toLocaleDateString('id-ID', {
                weekday: 'long',
                day: 'numeric',
                month: 'long',
                year: 'numeric'
            });
        }
        
        // Load pengumuman
        async function loadAnnouncement() {
            const announcementId = getAnnouncementId();
            
            document.getElementById('currentId').textContent = announcementId;
            
            document.getElementById('loadingState').classList.remove('hidden');
            document.getElementById('announcementContainer').classList.add('hidden');
            document.getElementById('errorState').classList.add('hidden');
            
            try {
                console.log(`Memuat pengumuman ID: ${announcementId}`);
                
                // Ganti dengan endpoint API yang sesuai
                const response = await fetch(`/api/announcements/${announcementId}`, {
                    headers: {
                        'Accept': 'application/json'
                    }
                });
                
                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}`);
                }
                
                const data = await response.json();
                
                if (data.success && data.data) {
                    displayAnnouncement(data.data);
                } else {
                    throw new Error(data.message || 'Format data tidak valid');
                }
                
            } catch (error) {
                console.error('Error:', error);
                showError('Gagal memuat pengumuman', error.message);
            }
        }
        
        // Tampilkan pengumuman
        function displayAnnouncement(announcement) {
            // Isi data
            document.getElementById('announcementTitle').textContent = 
                announcement.title || 'Tanpa Judul';
            
            document.getElementById('announcementAuthor').textContent = 
                announcement.author || announcement.user_name || 'Admin';
            
            document.getElementById('announcementDate').textContent = 
                formatDate(announcement.publish_date || announcement.created_at);
            
            document.getElementById('announcementId').textContent = 
                `ID: ${announcement.id || announcement.announcement_id}`;
            
            // Isi konten
            const contentElement = document.getElementById('announcementContent');
            if (announcement.content) {
                let content = announcement.content
                    .replace(/<script\b[^<]*(?:(?!<\/script>)<[^<]*)*<\/script>/gi, '')
                    .replace(/<style\b[^<]*(?:(?!<\/style>)<[^<]*)*<\/style>/gi, '');
                
                contentElement.innerHTML = content;
            } else {
                contentElement.innerHTML = '<p class="text-gray-500 italic">Tidak ada konten tersedia.</p>';
            }
            
            // Isi informasi tambahan
            document.getElementById('announcementStatus').textContent = 
                announcement.status || 'Aktif';
            
            document.getElementById('announcementPriority').textContent = 
                announcement.priority === 'high' ? 'Tinggi' : 
                announcement.priority === 'low' ? 'Rendah' : 'Normal';
            
            document.getElementById('announcementTarget').textContent = 
                announcement.target_audience || 'Semua';
            
            document.getElementById('announcementCategory').textContent = 
                announcement.category || 'Informasi';
            
            // Tampilkan container, sembunyikan loading
            document.getElementById('loadingState').classList.add('hidden');
            document.getElementById('announcementContainer').classList.remove('hidden');
        }
        
        // Tampilkan error
        function showError(title, message) {
            document.getElementById('errorTitle').textContent = title;
            document.getElementById('errorMessage').textContent = message;
            
            document.getElementById('loadingState').classList.add('hidden');
            document.getElementById('errorState').classList.remove('hidden');
        }
        
        // Load saat halaman siap
        document.addEventListener('DOMContentLoaded', function() {
            loadAnnouncement();
            
            // Refresh setiap 30 detik
            setInterval(loadAnnouncement, 30000);
        });
    </script>
</body>
</html>