// ===================================
// NOTIFIKASI SYSTEM - DASHBOARD CRM
// ===================================

class NotifikasiSystem {
    constructor(options = {}) {
        this.config = {
            apiBase: '/api/notifications',
            csrfToken: document.querySelector('meta[name="csrf-token"]')?.content || '',
            userId: document.querySelector('meta[name="user-id"]')?.content,
            autoRefresh: true,
            refreshInterval: 30000,
            ...options
        };
        
        this.data = {
            user_notifications: [],
            announcements: []
        };
        
        this.init();
    }
    
    init() {
        console.log('🔔 Notifikasi System diinisialisasi');
        this.loadNotifikasi();
        
        if (this.config.autoRefresh) {
            setInterval(() => this.loadNotifikasi(), this.config.refreshInterval);
        }
        
        this.setupEventListeners();
    }
    
    // ==================== LOAD DATA ====================
    async loadNotifikasi() {
        try {
            const [jumlah, list] = await Promise.all([
                this.getJumlahBelumDibaca(),
                this.getListNotifikasi()
            ]);
            
            this.updateKPI(jumlah);
            this.updateWidget(list);
            
        } catch (error) {
            console.error('❌ Gagal memuat notifikasi:', error);
            this.tampilkanToast('Gagal memuat notifikasi', 'error');
        }
    }
    
    async getJumlahBelumDibaca() {
        const response = await fetch(`${this.config.apiBase}/unread-count`);
        const data = await response.json();
        return data.count || 0;
    }
    
    async getListNotifikasi() {
        const response = await fetch(`${this.config.apiBase}/user`);
        const data = await response.json();
        
        if (data.success) {
            this.data = data.data;
        }
        
        return this.data;
    }
    
    // ==================== UPDATE UI ====================
    updateKPI(jumlah) {
        // KPI Card
        const kpiElement = document.getElementById('notification-count');
        if (kpiElement) {
            kpiElement.textContent = jumlah;
            
            if (jumlah > 0) {
                kpiElement.classList.add('text-red-600', 'font-bold', 'animate-pulse');
                setTimeout(() => kpiElement.classList.remove('animate-pulse'), 5000);
            } else {
                kpiElement.classList.remove('text-red-600', 'font-bold', 'animate-pulse');
                kpiElement.classList.add('text-blue-600');
            }
        }
        
        // Navbar Badge
        this.updateNavbarBadge(jumlah);
    }
    
    updateNavbarBadge(jumlah) {
        const badge = document.getElementById('navbar-notification-badge');
        if (badge) {
            badge.textContent = jumlah;
            
            if (jumlah > 0) {
                badge.classList.remove('hidden');
                badge.classList.add('animate-bounce');
                setTimeout(() => badge.classList.remove('animate-bounce'), 3000);
            } else {
                badge.classList.add('hidden');
            }
        }
    }
    
    updateWidget(listData) {
        const { user_notifications = [], announcements = [] } = listData;
        this.data = { user_notifications, announcements };
        
        // Update badge
        const totalBaru = user_notifications.filter(n => !n.is_read).length;
        this.updateWidgetBadge(totalBaru);
        
        // Render widget
        this.renderAnnouncementWidget();
    }
    
    updateWidgetBadge(totalBaru) {
        const badge = document.getElementById('announcement-badge');
        if (!badge) return;
        
        const countSpan = badge.querySelector('.new-count');
        if (countSpan) {
            countSpan.textContent = totalBaru;
        }
        
        if (totalBaru > 0) {
            badge.className = 'announcement-badge px-3 py-1 bg-red-100 text-red-800 text-xs rounded-full font-medium animate-pulse';
        } else {
            badge.className = 'announcement-badge px-3 py-1 bg-blue-100 text-blue-800 text-xs rounded-full font-medium';
        }
    }
    
    // ==================== RENDER ANNOUNCEMENT WIDGET ====================
    renderAnnouncementWidget() {
        const container = document.getElementById('announcements-list');
        if (!container) return;
        
        const { user_notifications = [], announcements = [] } = this.data;
        
        // Filter notifikasi baru
        const notifikasiBaru = user_notifications.filter(item => !item.is_read);
        
        // Gabungkan: 2 notifikasi baru + 1 announcement terbaru
        const itemsToShow = [
            ...notifikasiBaru.slice(0, 2),
            ...announcements.slice(0, 1)
        ];
        
        // Hide loading
        const loadingEl = document.getElementById('announcements-loading');
        if (loadingEl) loadingEl.classList.add('hidden');
        
        // Empty state
        const emptyEl = document.getElementById('announcements-empty');
        if (emptyEl) {
            emptyEl.classList.toggle('hidden', itemsToShow.length > 0);
        }
        
        // Render items
        if (itemsToShow.length > 0) {
            let html = '';
            
            itemsToShow.forEach(item => {
                const isAnnouncement = item.type === 'announcement';
                const isPersonal = !isAnnouncement;
                const isUnread = isPersonal && !item.is_read;
                
                const colors = this.getNotificationColors(isAnnouncement, isUnread);
                
                html += `
                <div class="flex items-center p-3 ${colors.bg} rounded-lg border-l-4 ${colors.border} notification-item cursor-pointer hover:shadow-sm transition-all"
                     onclick="notifikasiSystem.handleNotificationClick(${item.id}, ${isAnnouncement})">
                    <div class="flex-1">
                        <div class="flex items-center gap-2 mb-1">
                            <span class="px-2 py-0.5 text-xs font-medium rounded ${colors.badge}">
                                ${isAnnouncement ? 'SISTEM' : 'PERSONAL'}
                            </span>
                            ${isUnread ? '<span class="w-2 h-2 bg-red-500 rounded-full"></span>' : ''}
                        </div>
                        <p class="text-sm font-medium text-gray-900">${item.title}</p>
                        <p class="text-xs text-gray-600 mt-1 line-clamp-2">${item.message}</p>
                        <p class="text-xs text-gray-400 mt-1">
                            <i class="far fa-clock mr-1"></i>
                            ${this.formatWaktu(item.created_at)}
                        </p>
                    </div>
                    <button class="${colors.icon} hover:opacity-80 ml-2 p-1 rounded"
                            onclick="event.stopPropagation(); ${isPersonal ? `notifikasiSystem.tandaiDibaca(${item.id})` : 'return false'};">
                        <i class="fas ${isAnnouncement ? 'fa-eye' : (isUnread ? 'fa-check' : 'fa-check-circle')}"></i>
                    </button>
                </div>
                `;
            });
            
            container.innerHTML = html;
        }
    }
    
    getNotificationColors(isAnnouncement, isUnread) {
        if (isAnnouncement) {
            return {
                bg: 'bg-blue-50',
                border: 'border-blue-500',
                badge: 'bg-blue-100 text-blue-800',
                icon: 'text-blue-600'
            };
        }
        
        if (isUnread) {
            return {
                bg: 'bg-green-50',
                border: 'border-green-500',
                badge: 'bg-green-100 text-green-800',
                icon: 'text-green-600'
            };
        }
        
        return {
            bg: 'bg-gray-50',
            border: 'border-gray-300',
            badge: 'bg-gray-100 text-gray-800',
            icon: 'text-gray-600'
        };
    }
    
    handleNotificationClick(id, isAnnouncement) {
        if (isAnnouncement) {
            window.open(`/announcement/${id}`, '_blank');
        } else {
            this.tandaiDibaca(id);
        }
    }
    
    // ==================== ACTIONS ====================
    async tandaiDibaca(notificationId) {
        try {
            const response = await fetch(`${this.config.apiBase}/mark-read`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': this.config.csrfToken
                },
                body: JSON.stringify({ notification_id: notificationId })
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.loadNotifikasi();
                this.tampilkanToast('Notifikasi ditandai sebagai dibaca', 'success');
            }
        } catch (error) {
            console.error('❌ Gagal menandai notifikasi:', error);
            this.tampilkanToast('Gagal menandai notifikasi', 'error');
        }
    }
    
    async tandaiSemuaDibaca() {
        try {
            const response = await fetch(`${this.config.apiBase}/mark-read`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': this.config.csrfToken
                },
                body: JSON.stringify({ mark_all: true })
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.loadNotifikasi();
                this.tampilkanToast(`${data.count} notifikasi ditandai dibaca`, 'success');
            }
        } catch (error) {
            console.error('❌ Gagal menandai semua notifikasi:', error);
        }
    }
    
    // ==================== MODAL FUNCTIONS ====================
    bukaPanelNotifikasi() {
        const modal = document.getElementById('notificationModal');
        if (modal) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.style.overflow = 'hidden';
            this.loadFullNotifications();
        } else {
            alert('Panel notifikasi lengkap akan muncul di sini');
        }
    }
    
    async loadFullNotifications() {
        const container = document.getElementById('notificationModalContent');
        if (!container) return;
        
        container.innerHTML = `
            <div class="text-center py-4">
                <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-500 mx-auto"></div>
                <p class="text-gray-500 mt-2 text-sm">Memuat notifikasi...</p>
            </div>
        `;
        
        try {
            const { user_notifications = [], announcements = [] } = this.data;
            const semuaItem = [...user_notifications, ...announcements]
                .sort((a, b) => new Date(b.created_at) - new Date(a.created_at));
            
            let html = '';
            
            if (semuaItem.length === 0) {
                html = `
                <div class="text-center py-8">
                    <i class="fas fa-bell-slash text-gray-300 text-3xl mb-3"></i>
                    <p class="text-gray-500">Tidak ada notifikasi</p>
                </div>
                `;
            } else {
                semuaItem.forEach(item => {
                    const isAnnouncement = item.type === 'announcement';
                    const isPersonal = !isAnnouncement;
                    const isUnread = isPersonal && !item.is_read;
                    
                    html += `
                    <div class="p-4 mb-2 ${isUnread ? 'bg-blue-50' : 'bg-white'} border-l-4 ${isAnnouncement ? 'border-purple-500' : 'border-blue-500'} rounded-r">
                        <div class="flex justify-between items-start">
                            <div class="flex-1">
                                <div class="flex items-center gap-2 mb-1">
                                    <span class="px-2 py-0.5 text-xs font-medium rounded ${isAnnouncement ? 'bg-purple-100 text-purple-800' : 'bg-blue-100 text-blue-800'}">
                                        ${isAnnouncement ? 'SISTEM' : 'PERSONAL'}
                                    </span>
                                    ${isUnread ? '<span class="w-2 h-2 bg-red-500 rounded-full"></span>' : ''}
                                </div>
                                <p class="font-medium text-gray-900">${item.title}</p>
                                <p class="text-sm text-gray-600 mt-1">${item.message}</p>
                                <p class="text-xs text-gray-400 mt-2">
                                    <i class="far fa-clock mr-1"></i>
                                    ${this.formatWaktu(item.created_at)}
                                </p>
                            </div>
                            ${isUnread ? 
                              `<button onclick="notifikasiSystem.tandaiDibaca(${item.id})" 
                                      class="ml-3 px-3 py-1 bg-blue-100 text-blue-700 rounded text-xs hover:bg-blue-200">
                                Tandai Dibaca
                              </button>` : 
                              ''
                            }
                        </div>
                    </div>
                    `;
                });
            }
            
            container.innerHTML = html;
        } catch (error) {
            container.innerHTML = `
            <div class="text-center py-8 text-red-500">
                <i class="fas fa-exclamation-triangle text-2xl mb-2"></i>
                <p>Gagal memuat notifikasi</p>
            </div>
            `;
        }
    }
    
    // ==================== UTILITIES ====================
    formatWaktu(dateString) {
        const date = new Date(dateString);
        const sekarang = new Date();
        const selisihMs = sekarang - date;
        const selisihMenit = Math.floor(selisihMs / 60000);
        
        if (selisihMenit < 1) return 'baru saja';
        if (selisihMenit < 60) return `${selisihMenit}m lalu`;
        
        const selisihJam = Math.floor(selisihMs / 3600000);
        if (selisihJam < 24) return `${selisihJam}j lalu`;
        
        const selisihHari = Math.floor(selisihMs / 86400000);
        if (selisihHari < 7) return `${selisihHari}h lalu`;
        
        return date.toLocaleDateString('id-ID', {
            day: 'numeric',
            month: 'short'
        });
    }
    
    tampilkanToast(pesan, tipe = 'info') {
        const toast = document.createElement('div');
        toast.className = `fixed top-4 right-4 z-50 px-4 py-3 rounded-lg shadow-lg text-white transform transition-all duration-300 translate-x-full opacity-0 ${this.getToastClass(tipe)}`;
        toast.innerHTML = `
            <div class="flex items-center gap-2">
                <i class="fas ${this.getToastIcon(tipe)}"></i>
                <span>${pesan}</span>
            </div>
        `;
        
        document.body.appendChild(toast);
        
        setTimeout(() => {
            toast.classList.remove('translate-x-full', 'opacity-0');
            toast.classList.add('translate-x-0', 'opacity-100');
        }, 10);
        
        setTimeout(() => {
            toast.classList.remove('translate-x-0', 'opacity-100');
            toast.classList.add('translate-x-full', 'opacity-0');
            setTimeout(() => toast.remove(), 300);
        }, 3000);
    }
    
    getToastClass(tipe) {
        const classes = {
            success: 'bg-green-500',
            error: 'bg-red-500',
            warning: 'bg-yellow-500',
            info: 'bg-blue-500'
        };
        return classes[tipe] || 'bg-blue-500';
    }
    
    getToastIcon(tipe) {
        const icons = {
            success: 'fa-check-circle',
            error: 'fa-times-circle',
            warning: 'fa-exclamation-triangle',
            info: 'fa-info-circle'
        };
        return icons[tipe] || 'fa-info-circle';
    }
    
    setupEventListeners() {
        // Keyboard shortcut: Alt+N
        document.addEventListener('keydown', (e) => {
            if (e.altKey && e.key === 'n') {
                e.preventDefault();
                this.bukaPanelNotifikasi();
            }
        });
        
        // Close modal on backdrop click
        const modal = document.getElementById('notificationModal');
        if (modal) {
            modal.addEventListener('click', (e) => {
                if (e.target === modal) {
                    this.tutupModal();
                }
            });
        }
    }
    
    tutupModal() {
        const modal = document.getElementById('notificationModal');
        if (modal) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.style.overflow = 'auto';
        }
    }
}

// ==================== GLOBAL INSTANCE ====================
let notifikasiSystem = null;

function initNotifikasiSystem(options = {}) {
    if (!notifikasiSystem) {
        notifikasiSystem = new NotifikasiSystem(options);
    }
    return notifikasiSystem;
}

// Auto-init
document.addEventListener('DOMContentLoaded', function() {
    if (document.getElementById('notification-count')) {
        notifikasiSystem = initNotifikasiSystem();
        
        // Add global functions
        window.openNotificationModal = () => notifikasiSystem.bukaPanelNotifikasi();
        window.closeNotificationModal = () => notifikasiSystem.tutupModal();
    }
});

// Global access
window.NotifikasiSystem = NotifikasiSystem;
window.initNotifikasiSystem = initNotifikasiSystem;
window.notifikasiSystem = notifikasiSystem;