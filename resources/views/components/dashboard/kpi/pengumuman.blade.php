<!-- Announcements Widget dengan Link ke Halaman Terpisah -->
<div class="bg-white rounded-xl shadow-lg p-6">
    <div class="flex items-center justify-between mb-6">
        <h3 class="text-lg font-semibold text-gray-800">Pengumuman</h3>
        <span class="announcement-badge px-3 py-1 bg-blue-100 text-blue-800 text-xs rounded-full font-medium" 
              id="announcement-badge">
            <i class="fas fa-bullhorn mr-1"></i>
            <span id="announcement-count">0</span> New
        </span>
    </div>
    
    <!-- Announcements List -->
    <div class="space-y-3" id="announcements-list">
        <!-- Loading State -->
        <div class="text-center py-8" id="announcements-loading">
            <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-500 mx-auto"></div>
            <p class="text-sm text-gray-500 mt-3">Memuat announcements...</p>
        </div>
        
        <!-- Empty State -->
        <div class="hidden text-center py-8" id="announcements-empty">
            <div class="mb-3">
                <i class="fas fa-bell-slash text-gray-300 text-3xl"></i>
            </div>
            <p class="text-sm text-gray-600 font-medium">No Announcements</p>
            <p class="text-xs text-gray-500 mt-1">Tidak ada pengumuman baru</p>
        </div>
        
        <!-- Error State -->
        <div class="hidden text-center py-8" id="announcements-error">
            <div class="mb-3">
                <i class="fas fa-exclamation-triangle text-red-400 text-3xl"></i>
            </div>
            <p class="text-sm text-gray-600 font-medium">Koneksi error</p>
            <button onclick="window.announcementsWidget.loadAnnouncements()" 
                    class="mt-3 px-4 py-2 bg-blue-500 text-white text-sm rounded-lg hover:bg-blue-600 transition-colors">
                <i class="fas fa-redo mr-2"></i>Coba Lagi
            </button>
        </div>
        
        <!-- Data akan diisi di sini -->
    </div>
    
    <!-- View All Link -->
    <div class="mt-6 pt-5 border-t border-gray-100">
        <a href="/announcements" 
           class="text-sm text-blue-600 hover:text-blue-800 font-medium flex items-center gap-2 hover:underline">
            <i class="fas fa-list mr-1"></i>
            <span>Lihat Semua Pengumuman</span>
            <i class="fas fa-arrow-right text-xs ml-auto"></i>
        </a>
    </div>
</div>

<script>
// ===================================
// ANNOUNCEMENTS WIDGET - FINAL SOLUTION
// ===================================

class AnnouncementsWidget {
    constructor() {
        this.container = document.getElementById('announcements-list');
        this.countElement = document.getElementById('announcement-count');
        this.loadingElement = document.getElementById('announcements-loading');
        this.emptyElement = document.getElementById('announcements-empty');
        this.errorElement = document.getElementById('announcements-error');
        
        // Ambil user ID dari global variable atau meta tag
        this.userId = this.getUserId();
        this.readStatusKey = `announcements_read_status_${this.userId}`;
        
        this.initialize();
    }
    
    // METHOD UNTUK AMBIL USER ID
    getUserId() {
        // Cara 1: Dari meta tag
        const userIdMeta = document.querySelector('meta[name="user-id"]');
        if (userIdMeta) return userIdMeta.content;
        
        // Cara 2: Dari global variable
        if (window.currentUser && window.currentUser.id) {
            return window.currentUser.id;
        }
        
        // Cara 3: Dari data attribute di body
        const body = document.body;
        if (body.dataset.userId) return body.dataset.userId;
        
        // Cara 4: Dari API endpoint (fallback)
        return 'guest'; // atau generate random ID untuk guest
    }
    
    initialize() {
        this.loadAnnouncements();
        
        // Auto refresh setiap 30 detik
        setInterval(() => this.loadAnnouncements(), 30000);
    }
    
    async loadAnnouncements() {
        try {
            this.showLoading();
            
            const response = await fetch('/api/announcements/user-announcements', {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            
            if (!response.ok) throw new Error('API Error');
            
            const data = await response.json();
            
            if (data.success) {
                const announcements = data.data || [];
                this.renderAnnouncements(announcements);
            } else {
                this.showError();
            }
            
        } catch (error) {
            console.error('Error:', error);
            this.showError();
        }
    }
    
    renderAnnouncements(announcements) {
        this.hideAllStates();
        
        if (!announcements || announcements.length === 0) {
            this.emptyElement.classList.remove('hidden');
            return;
        }
        
        let html = '';
        let unreadCount = 0;
        
        announcements.forEach((announcement) => {
            const timeAgo = this.getTimeAgo(announcement.publish_date);
            const excerpt = this.createExcerpt(announcement.content, 100);
            
            // CEK STATUS BACA: kombinasi API + localStorage per user
            let isRead = announcement.is_read || false;
            
            // Tambahkan cek di localStorage khusus user ini
            if (!isRead) {
                const readStatus = this.getReadStatus();
                isRead = readStatus[announcement.id] || false;
            }
            
            if (!isRead) unreadCount++;
            
            // URL untuk detail
            const detailUrl = `/announcements/user/${announcement.id}`;
            
            html += `
                <div class="announcement-item block p-3 border border-gray-200 rounded-lg hover:bg-blue-50 transition-all duration-200 cursor-pointer ${isRead ? 'opacity-75' : ''}"
                     onclick="handleAnnouncementClick(${announcement.id}, ${isRead}, this)">
                    <div class="flex items-start">
                        <!-- Icon -->
                        <div class="mr-3 mt-1">
                            <div class="w-10 h-10 rounded-full ${isRead ? 'bg-gray-100' : 'bg-blue-100'} flex items-center justify-center">
                                <i class="fas fa-bullhorn ${isRead ? 'text-gray-400' : 'text-blue-600'}"></i>
                            </div>
                        </div>
                        
                        <!-- Content -->
                        <div class="flex-1">
                            <!-- Title -->
                            <div class="flex items-center justify-between mb-1">
                                <h4 class="font-medium ${isRead ? 'text-gray-600' : 'text-gray-800'} hover:text-blue-600 transition-colors">
                                    ${announcement.title || 'Tanpa Judul'}
                                </h4>
                                <span class="text-xs text-gray-500 whitespace-nowrap ml-2">${timeAgo}</span>
                            </div>
                            
                            <!-- Excerpt -->
                            <p class="text-gray-600 text-sm">${excerpt}</p>
                            
                            <!-- Meta info -->
                            <div class="flex items-center justify-between mt-2">
                                <div class="flex items-center">
                                    <span class="text-xs text-gray-500">
                                        <i class="fas fa-user-circle mr-1"></i>
                                        ${announcement.author || 'Admin'}
                                    </span>
                                    ${!isRead ? `
                                        <span class="ml-3 px-2 py-0.5 bg-red-100 text-red-800 text-xs rounded-full announcement-badge-${announcement.id}">
                                            Baru
                                        </span>
                                    ` : `
                                        <span class="ml-3 px-2 py-0.5 bg-green-100 text-green-800 text-xs rounded-full announcement-badge-${announcement.id} hidden">
                                            Sudah dibaca
                                        </span>
                                    `}
                                </div>
                                <div>
                                    <a href="${detailUrl}" class="text-xs text-blue-600 hover:text-blue-800" onclick="event.stopPropagation();">
                                        Baca selengkapnya →
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            `;
        });
        
        this.container.innerHTML = html;
        this.updateBadgeCount(unreadCount);
        
        // Juga update KPI card jika ada
        this.updateKpiCard(unreadCount);
    }
    
    // MARK AS READ FUNCTION - PER USER
    markAsRead(announcementId, element) {
        // 1. Update UI langsung
        if (element) {
            element.classList.add('opacity-75');
            
            // Ubah icon
            const iconDiv = element.querySelector('.bg-blue-100');
            if (iconDiv) {
                iconDiv.classList.replace('bg-blue-100', 'bg-gray-100');
            }
            
            const icon = element.querySelector('.text-blue-600');
            if (icon) {
                icon.classList.replace('text-blue-600', 'text-gray-400');
            }
            
            // Ubah title
            const title = element.querySelector('.text-gray-800');
            if (title) {
                title.classList.replace('text-gray-800', 'text-gray-600');
            }
            
            // Ganti badge "Baru" jadi "Sudah dibaca"
            const newBadge = element.querySelector(`.announcement-badge-${announcementId}`);
            if (newBadge) {
                newBadge.textContent = 'Sudah dibaca';
                newBadge.classList.replace('bg-red-100', 'bg-green-100');
                newBadge.classList.replace('text-red-800', 'text-green-800');
            }
        }
        
        // 2. Simpan status PER USER di localStorage
        this.saveReadStatus(announcementId);
        
        // 3. Update badge count
        const currentCount = parseInt(this.countElement.textContent) || 0;
        const newCount = Math.max(0, currentCount - 1);
        this.updateBadgeCount(newCount);
        
        // 4. Update KPI card juga
        this.updateKpiCard(newCount);
        
        // 5. Kirim ke server (async)
        this.sendToServer(announcementId);
        
        return newCount;
    }
    
    // Simpan ke localStorage dengan USER SPECIFIC key
    saveReadStatus(announcementId) {
        try {
            const readStatus = JSON.parse(localStorage.getItem(this.readStatusKey)) || {};
            readStatus[announcementId] = true;
            readStatus[`${announcementId}_timestamp`] = new Date().toISOString();
            readStatus[`${announcementId}_user`] = this.userId; // Simpan user ID juga
            localStorage.setItem(this.readStatusKey, JSON.stringify(readStatus));
        } catch (error) {
            console.error('Error saving to localStorage:', error);
        }
    }
    
    // Ambil dari localStorage USER SPECIFIC
    getReadStatus() {
        try {
            return JSON.parse(localStorage.getItem(this.readStatusKey)) || {};
        } catch (error) {
            return {};
        }
    }
    
    // Kirim ke server (background) - USER SPECIFIC
    async sendToServer(announcementId) {
        try {
            await fetch(`/api/announcements/${announcementId}/mark-read`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                },
                body: JSON.stringify({
                    user_id: this.userId // Kirim user ID ke server
                })
            });
        } catch (error) {
            console.warn('Failed to sync with server:', error);
            // Status tetap disimpan di localStorage untuk user ini
        }
    }
    
    // Update KPI Card jika ada
    updateKpiCard(count) {
        // Cari KPI card di halaman
        const kpiCardCount = document.getElementById('announcementCount');
        const kpiCardStatus = document.getElementById('announcementStatus');
        const kpiCardBadge = document.getElementById('announcementBadge');
        
        if (kpiCardCount) {
            kpiCardCount.textContent = count;
        }
        
        if (kpiCardStatus) {
            if (count === 0) {
                kpiCardStatus.textContent = 'Tidak ada pengumuman';
                kpiCardStatus.className = 'text-xs text-gray-500 mt-1';
            } else {
                kpiCardStatus.textContent = `${count} pengumuman belum dibaca`;
                kpiCardStatus.className = 'text-xs text-red-600 font-medium mt-1';
            }
        }
        
        if (kpiCardBadge) {
            if (count > 0) {
                kpiCardBadge.classList.remove('hidden');
            } else {
                kpiCardBadge.classList.add('hidden');
            }
        }
    }
    
    createExcerpt(text, length = 100) {
        if (!text) return '';
        const cleanText = text.replace(/<[^>]*>/g, '');
        return cleanText.length > length ? cleanText.substring(0, length) + '...' : cleanText;
    }
    
   getTimeAgo(dateString) {
    console.log('Widget - getTimeAgo Input:', dateString);
    
    if (!dateString) return 'Belum ada tanggal';
    
    let date;
    
    // Coba parsing dengan LOGIKA DD/MM/YYYY
    if (dateString.includes('/')) {
        // Format dengan slash: DD/MM/YYYY
        const parts = dateString.split('/');
        if (parts.length === 3) {
            // SELALU ANGGAP: bagian 0 = HARI, bagian 1 = BULAN, bagian 2 = TAHUN
            const day = parseInt(parts[0]);
            const month = parseInt(parts[1]) - 1; // JavaScript: 0-11
            const year = parseInt(parts[2]);
            date = new Date(year, month, day);
            console.log('Widget - Parsed as DD/MM/YYYY:', {
                input: dateString,
                day: day,
                month: month + 1,
                year: year,
                result: date
            });
        }
    } else if (/^\d{4}-\d{2}-\d{2}/.test(dateString)) {
        // Format dari database: YYYY-MM-DD
        const parts = dateString.split('-');
        const year = parseInt(parts[0]);
        const month = parseInt(parts[1]) - 1;
        const day = parseInt(parts[2]);
        date = new Date(year, month, day);
        console.log('Widget - Parsed as YYYY-MM-DD');
    } else {
        // Coba parsing default
        date = new Date(dateString);
    }
    
    if (!date || isNaN(date.getTime())) {
        console.log('Widget - Invalid date:', dateString);
        return 'Tanggal invalid';
    }
    
    console.log('Widget - Final parsed date:', date);
    
    return this.calculateTimeAgo(date);
}
    
    calculateTimeAgo(date) {
        const now = new Date();
        const diffMs = now - date;
        const diffMins = Math.floor(diffMs / 60000);
        const diffHours = Math.floor(diffMs / 3600000);
        const diffDays = Math.floor(diffMs / 86400000);
        
        if (diffMins < 1) return 'Baru saja';
        if (diffMins < 60) return `${diffMins} menit lalu`;
        if (diffHours < 24) return `${diffHours} jam lalu`;
        if (diffDays < 7) return `${diffDays} hari lalu`;
        
        // Format tanggal Indonesia
        return this.formatDate(date);
    }
    
    formatDate(date) {
        const months = [
            'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
        ];
        
        const day = date.getDate();
        const month = months[date.getMonth()];
        const year = date.getFullYear();
        
        return `${day} ${month} ${year}`;
    }
    
    updateBadgeCount(count) {
        if (this.countElement) {
            this.countElement.textContent = count;
        }
        
        const badge = document.getElementById('announcement-badge');
        if (badge) {
            if (count > 0) {
                badge.classList.remove('hidden');
            } else {
                badge.classList.add('hidden');
            }
        }
    }
    
    showLoading() { 
        this.hideAllStates(); 
        this.loadingElement?.classList.remove('hidden'); 
    }
    
    showError() { 
        this.hideAllStates(); 
        this.errorElement?.classList.remove('hidden'); 
    }
    
    hideAllStates() {
        [this.loadingElement, this.emptyElement, this.errorElement].forEach(el => {
            if (el) el.classList.add('hidden');
        });
    }
}

// GLOBAL HANDLE CLICK FUNCTION
function handleAnnouncementClick(announcementId, isAlreadyRead, element) {
    if (!isAlreadyRead && window.announcementsWidget) {
        // Tandai sebagai sudah dibaca untuk user ini
        window.announcementsWidget.markAsRead(announcementId, element);
    }
    
    // Navigasi ke detail (opsional)
    // window.location.href = `/announcements/user/${announcementId}`;
}

// Initialize
document.addEventListener('DOMContentLoaded', () => {
    window.announcementsWidget = new AnnouncementsWidget();
});

// CLEANUP FUNCTION untuk menghapus data user lama (opsional)
function cleanupOldUserData() {
    const prefix = 'announcements_read_status_';
    const oneWeekAgo = Date.now() - (7 * 24 * 60 * 60 * 1000);
    
    for (let i = 0; i < localStorage.length; i++) {
        const key = localStorage.key(i);
        if (key.startsWith(prefix)) {
            try {
                const data = JSON.parse(localStorage.getItem(key));
                if (data._timestamp && data._timestamp < oneWeekAgo) {
                    localStorage.removeItem(key);
                }
            } catch (error) {
                // Skip error
            }
        }
    }
}

// Jalankan cleanup saat halaman dimuat
setTimeout(cleanupOldUserData, 1000);
</script>

<style>
/* Announcement item styling */
.announcement-item {
    transition: all 0.2s ease;
    border-left: 4px solid transparent;
    cursor: pointer;
}

.announcement-item:hover {
    border-left-color: #3b82f6;
    transform: translateX(4px);
    box-shadow: 0 2px 8px rgba(59, 130, 246, 0.1);
}

.announcement-item:hover .fa-chevron-right {
    transform: translateX(3px);
    color: #3b82f6;
}

.fa-chevron-right {
    transition: transform 0.2s ease, color 0.2s ease;
}

/* Badge styles */
.bg-blue-100 { background-color: #dbeafe; }
.text-blue-800 { color: #1e40af; }

.bg-red-100 { background-color: #fee2e2; }
.text-red-800 { color: #991b1b; }

/* New badge */
.bg-red-100.text-red-800.text-xs {
    font-size: 0.65rem;
    padding: 2px 6px;
}

/* Loading spinner */
.animate-spin {
    animation: spin 1s linear infinite;
}

@keyframes spin {
    from { transform: rotate(0deg); }
    to { transform: rotate(360deg); }
}

/* Smooth transitions */
.transition-all {
    transition-property: all;
    transition-timing-function: cubic-bezier(0.4, 0, 0.2, 1);
    transition-duration: 150ms;
}
</style>