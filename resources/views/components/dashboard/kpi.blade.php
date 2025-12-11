<!-- KPI Cards - 5 Widgets -->
<div class="grid grid-cols-1 md:grid-cols-5 gap-3 mb-6">
    <!-- Total Customer -->
    <div class="bg-white rounded-lg shadow-sm p-3 border-l-4 border-blue-500">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-[10px] font-medium text-gray-600 uppercase">Total Customer</p>
                <p id="totalCustomer" class="text-xl font-bold text-gray-900 mt-1">2,510</p>
            </div>
            <div class="bg-blue-100 p-2 rounded-full">
                <i class="fas fa-users text-blue-600 text-sm"></i>
            </div>
        </div>
    </div>

    <!-- Leads Aktif -->
    <div class="bg-white rounded-lg shadow-sm p-3 border-l-4 border-orange-500">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-[10px] font-medium text-gray-600 uppercase">Leads Aktif</p>
                <p id="activeLeads" class="text-xl font-bold text-gray-900 mt-1">386</p>
            </div>
            <div class="bg-orange-100 p-2 rounded-full">
                <i class="fas fa-user-plus text-orange-600 text-sm"></i>
            </div>
        </div>
    </div>

    <!-- Proposal Terkirim -->
    <div class="bg-white rounded-lg shadow-sm p-3 border-l-4 border-purple-500">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-[10px] font-medium text-gray-600 uppercase">Proposal Terkirim</p>
                <p id="proposalSent" class="text-xl font-bold text-gray-900 mt-1">308</p>
            </div>
            <div class="bg-purple-100 p-2 rounded-full">
                <i class="fas fa-file-alt text-purple-600 text-sm"></i>
            </div>
        </div>
    </div>

    <!-- Total Pendapatan -->
    <div class="bg-white rounded-lg shadow-sm p-3 border-l-4 border-yellow-500">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-[10px] font-medium text-gray-600 uppercase">Total Pendapatan</p>
                <p id="totalRevenue" class="text-xl font-bold text-gray-900 mt-1">Rp 8.4M</p>
            </div>
            <div class="bg-yellow-100 p-2 rounded-full">
                <i class="fas fa-dollar-sign text-yellow-600 text-sm"></i>
            </div>
        </div>
    </div>

    <!-- PENGUMUMAN BARU (AKTIF & CONNECT KE API) -->
    <div id="announcementKpiCard" 
         class="bg-white rounded-lg shadow-sm p-3 border-l-4 border-red-500 cursor-pointer transition-all hover:shadow-md"
         onclick="openAnnouncements()">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-[10px] font-medium text-gray-600 uppercase">PENGUMUMAN BARU</p>
                <!-- ANGKA AKAN DIUPDATE DISINI -->
                <p id="announcementCount" class="text-xl font-bold text-gray-900 mt-1">0</p>
                <p id="announcementStatus" class="text-xs text-gray-500 mt-1">Memuat...</p>
            </div>
            <div class="relative">
                <div class="bg-red-100 p-2 rounded-full">
                    <i class="fas fa-bell text-red-600 text-sm"></i>
                </div>
                <!-- Badge merah kecil -->
                <div id="announcementBadge" class="absolute -top-1 -right-1 h-3 w-3 bg-red-500 rounded-full hidden animate-pulse"></div>
            </div>
        </div>
    </div>
</div>

<script>
// ===================================
// ANNOUNCEMENT KPI CARD LOADER
// ===================================

class AnnouncementKPICard {
    constructor() {
        this.count = 0;
        this.initialize();
    }
    
    initialize() {
        this.loadCount();
        // Auto refresh setiap 30 detik
        setInterval(() => this.loadCount(), 30000);
    }
    
    async loadCount() {
        try {
            console.log('🔄 Loading announcement count...');
            
            // ✅ FETCH DARI API ANNOUNCEMENTS
            const response = await fetch('/api/announcements/unread-count');
            
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            
            const data = await response.json();
            console.log('📊 Announcement count response:', data);
            
            if (data.success) {
                // ✅ AMBIL DATA YANG BENAR DARI RESPONSE
                const count = data.data.unread_count || data.data.total_announcements || 0;
                this.updateDisplay(count);
                
                // Trigger event untuk announcements widget
                document.dispatchEvent(new CustomEvent('announcementCountUpdated', {
                    detail: { count }
                }));
            } else {
                console.error('❌ API returned error:', data.message);
                this.showError();
            }
            
        } catch (error) {
            console.error('❌ Error loading announcement count:', error);
            this.showError();
        }
    }
    
    updateDisplay(count) {
        const countElement = document.getElementById('announcementCount');
        const statusElement = document.getElementById('announcementStatus');
        const badgeElement = document.getElementById('announcementBadge');
        const cardElement = document.getElementById('announcementKpiCard');
        
        this.count = count;
        
        // Update angka
        if (countElement) {
            countElement.textContent = count;
        }
        
        // Update status text
        if (statusElement) {
            if (count === 0) {
                statusElement.textContent = 'Tidak ada pengumuman';
                statusElement.className = 'text-xs text-gray-500 mt-1';
            } else {
                statusElement.textContent = `${count} pengumuman belum dibaca`;
                statusElement.className = 'text-xs text-red-600 font-medium mt-1';
            }
        }
        
        // Update badge (dot merah)
        if (badgeElement) {
            if (count > 0) {
                badgeElement.classList.remove('hidden');
                badgeElement.classList.add('animate-pulse');
            } else {
                badgeElement.classList.add('hidden');
                badgeElement.classList.remove('animate-pulse');
            }
        }
        
        // Update card style
        if (cardElement) {
            if (count > 0) {
                cardElement.classList.add('ring-2', 'ring-red-300');
                // Hentikan pulse setelah 3 detik
                setTimeout(() => {
                    cardElement.classList.remove('animate-pulse');
                }, 3000);
            } else {
                cardElement.classList.remove('ring-2', 'ring-red-300', 'animate-pulse');
            }
        }
        
        console.log(`✅ Announcement count updated: ${count}`);
    }
    
    showError() {
        const countElement = document.getElementById('announcementCount');
        const statusElement = document.getElementById('announcementStatus');
        
        if (countElement) countElement.textContent = '?';
        if (statusElement) {
            statusElement.textContent = 'Gagal memuat';
            statusElement.className = 'text-xs text-red-500 mt-1';
        }
    }
}

// ===================================
// DASHBOARD DATA LOADER (UNTUK KPI LAINNYA)
// ===================================

async function loadDashboardData() {
    try {
        // Load KPI data lainnya jika ada
        const kpiResponse = await fetch('/api/dashboard/kpi');
        if (kpiResponse.ok) {
            const kpiData = await kpiResponse.json();
            
            // Update KPI data lainnya
            if (kpiData) {
                document.getElementById('totalCustomer').textContent = kpiData.totalCustomer?.toLocaleString() || '2,510';
                document.getElementById('activeLeads').textContent = kpiData.activeLeads?.toLocaleString() || '386';
                document.getElementById('proposalSent').textContent = kpiData.proposalSent?.toLocaleString() || '308';
                document.getElementById('totalRevenue').textContent = 'Rp ' + formatRevenue(kpiData.totalRevenue || 8400000);
            }
        }
    } catch (error) {
        console.error('❌ Error loading dashboard data:', error);
    }
}

// Helper function untuk format revenue
function formatRevenue(amount) {
    if (amount >= 1000000000) {
        return (amount / 1000000000).toFixed(1) + 'B';
    } else if (amount >= 1000000) {
        return (amount / 1000000).toFixed(1) + 'M';
    } else if (amount >= 1000) {
        return (amount / 1000).toFixed(1) + 'K';
    }
    return amount.toLocaleString();
}

// Fungsi ketika klik announcement card
function openAnnouncements() {
    // Bisa redirect atau buka modal
    // window.location.href = '/announcement'; // Redirect ke halaman announcement
    
    // Atau scroll ke announcements widget
    const announcementsWidget = document.querySelector('.announcements-widget');
    if (announcementsWidget) {
        announcementsWidget.scrollIntoView({ behavior: 'smooth' });
    } else {
        // Fallback: alert atau buka modal
        alert('Buka halaman pengumuman');
    }
}

// ===================================
// INITIALIZE SEMUA
// ===================================

document.addEventListener('DOMContentLoaded', function() {
    // Initialize announcement KPI card
    window.announcementKPICard = new AnnouncementKPICard();
    
    // Load dashboard data lainnya
    loadDashboardData();
    
    // Auto-refresh dashboard data setiap 60 detik
    setInterval(loadDashboardData, 60000);
});
</script>

<style>
/* Custom styles untuk KPI card announcement */
#announcementKpiCard:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(239, 68, 68, 0.15);
}

#announcementKpiCard.animate-pulse {
    animation: pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;
}

@keyframes pulse {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.8; }
}

#announcementBadge.animate-pulse {
    animation: dotPulse 1.5s ease-in-out infinite;
}

@keyframes dotPulse {
    0%, 100% { transform: scale(1); }
    50% { transform: scale(1.3); }
}

/* Style untuk angka notifikasi */
.text-red-600 {
    color: #dc2626;
}

/* Ring effect */
.ring-2 {
    box-shadow: 0 0 0 2px rgba(239, 68, 68, 0.3);
}

.ring-red-300 {
    --tw-ring-color: rgba(252, 165, 165, 0.5);
}
</style>