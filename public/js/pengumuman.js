// pengumuman.js - FINAL FIXED VERSION
// ===== GLOBAL VARIABLES =====
const API_BASE = window.location.origin;
let allUsers = [];
let allAnnouncements = [];
let currentPage = 1;
const itemsPerPage = 10;
let quillEditor = null;
let quillEditEditor = null;

// ===== UTILITY FUNCTIONS =====
function getCsrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
}

function showLoading(message = 'Memuat...') {
    Swal.fire({
        title: message,
        allowOutsideClick: false,
        didOpen: () => Swal.showLoading()
    });
}

function showSuccess(message) {
    Swal.fire({
        icon: 'success',
        title: 'Berhasil!',
        text: message,
        confirmButtonColor: '#6366f1',
        timer: 2000
    });
}

function showError(message) {
    Swal.fire({
        icon: 'error',
        title: 'Error',
        text: message,
        confirmButtonColor: '#6366f1'
    });
}

function showWarning(message) {
    Swal.fire({
        icon: 'warning',
        title: 'Peringatan',
        text: message,
        confirmButtonColor: '#6366f1'
    });
}

// ===== UTILITY FUNCTIONS =====

// Format untuk DISPLAY di tabel: DD/MM/YYYY
function formatDate(dateString) {
    console.log('formatDate Input:', dateString);
    
    if (!dateString) return '-';
    
    try {
        let date;
        
        // 1. Coba parsing ISO string atau timestamp
        date = new Date(dateString);
        
        // 2. Jika gagal, coba parsing manual
        if (isNaN(date.getTime())) {
            // Format YYYY-MM-DD (dari database)
            if (/^\d{4}-\d{2}-\d{2}/.test(dateString)) {
                const parts = dateString.split('-');
                const year = parseInt(parts[0]);
                const month = parseInt(parts[1]) - 1;
                const day = parseInt(parts[2]);
                date = new Date(year, month, day);
            }
            // Format DD/MM/YYYY (dari input user)
            else if (/^\d{1,2}\/\d{1,2}\/\d{4}/.test(dateString)) {
                const parts = dateString.split('/');
                const day = parseInt(parts[0]);
                const month = parseInt(parts[1]) - 1;
                const year = parseInt(parts[2]);
                date = new Date(year, month, day);
            }
            // Format MM/DD/YYYY
            else if (/^\d{1,2}[-\/]\d{1,2}[-\/]\d{4}/.test(dateString)) {
                const parts = dateString.split(/[-\/]/);
                const month = parseInt(parts[0]) - 1;
                const day = parseInt(parts[1]);
                const year = parseInt(parts[2]);
                date = new Date(year, month, day);
            }
        }
        
        if (isNaN(date.getTime())) {
            console.log('Invalid date:', dateString);
            return '-';
        }
        
        // Format output: DD/MM/YYYY
        const day = date.getDate().toString().padStart(2, '0');
        const month = (date.getMonth() + 1).toString().padStart(2, '0');
        const year = date.getFullYear();
        
        return `${day}/${month}/${year}`;
        
    } catch (e) {
        console.error('formatDate Error:', e);
        return '-';
    }
}

// Konversi ISO/YYYY-MM-DD ke DD/MM/YYYY (untuk display)
function isoToDisplay(isoDate) {
    if (!isoDate) return '';
    try {
        const date = new Date(isoDate);
        if (isNaN(date.getTime())) return isoDate;
        
        const day = date.getDate().toString().padStart(2, '0');
        const month = (date.getMonth() + 1).toString().padStart(2, '0');
        const year = date.getFullYear();
        
        return `${day}/${month}/${year}`;
    } catch (e) {
        return isoDate;
    }
}

// Konversi DD/MM/YYYY ke YYYY-MM-DD (untuk input date)
function displayToDateInput(displayDate) {
    if (!displayDate) return '';
    const parts = displayDate.split('/');
    if (parts.length !== 3) return '';
    return `${parts[2]}-${parts[1]}-${parts[0]}`;
}

// Konversi YYYY-MM-DD ke DD/MM/YYYY (untuk input text)
function dateInputToDisplay(dateInput) {
    if (!dateInput) return '';
    const parts = dateInput.split('-');
    if (parts.length !== 3) return dateInput;
    return `${parts[2]}/${parts[1]}/${parts[0]}`;
}

// Parse tanggal DARI INPUT USER ke format database
function parseDateForBackend(dateString) {
    if (!dateString) return null;
    
    console.log('parseDateForBackend Input:', dateString);
    
    // Jika format YYYY-MM-DD (dari input type="date")
    if (/^\d{4}-\d{2}-\d{2}$/.test(dateString)) {
        return dateString; // Sudah format database
    }
    
    // Jika format DD/MM/YYYY (dari input text)
    if (/^\d{1,2}\/\d{1,2}\/\d{4}$/.test(dateString)) {
        const parts = dateString.split('/');
        const day = parts[0].padStart(2, '0');
        const month = parts[1].padStart(2, '0');
        const year = parts[2];
        return `${year}-${month}-${day}`; // Konversi ke YYYY-MM-DD
    }
    
    console.log('parseDateForBackend: Invalid format');
    return null;
}

// ===== EDIT FORM HANDLING =====
async function editAnnouncement(id) {
    try {
        showLoading('Memuat data...');
        
        const item = await getAnnouncementDetail(id);
        
        // Set form values
        document.getElementById('editAnnouncementId').value = item.id;
        document.getElementById('editPrihal').value = item.title || '';
        
        // KONVERSI tanggal ke DD/MM/YYYY untuk ditampilkan di input
        const rawDate = item.publish_date || item.created_at;
        let displayDate = '';
        
        if (rawDate) {
            // Coba parsing
            const date = new Date(rawDate);
            if (!isNaN(date.getTime())) {
                const day = date.getDate().toString().padStart(2, '0');
                const month = (date.getMonth() + 1).toString().padStart(2, '0');
                const year = date.getFullYear();
                displayDate = `${day}/${month}/${year}`;
            }
        }
        
        // Gunakan input type="text" dengan format DD/MM/YYYY
        document.getElementById('editTanggal').value = displayDate;
        document.getElementById('editTanggal').type = 'text';
        document.getElementById('editTanggal').placeholder = 'DD/MM/YYYY';
        
        document.getElementById('editStatus').value = item.is_active ? '1' : '0';
        
        if (quillEditEditor) {
            quillEditEditor.root.innerHTML = item.content || '';
        }
        
        if (allUsers.length === 0) {
            allUsers = await fetchUsers();
        }
        
        let selectedIds = [];
        if (item.recipient_ids && Array.isArray(item.recipient_ids)) {
            selectedIds = item.recipient_ids;
        } else if (item.recipients && typeof item.recipients === 'string') {
            const userNames = item.recipients.split(',').map(name => name.trim());
            selectedIds = allUsers
                .filter(user => userNames.includes(user.username))
                .map(user => user.id);
        }
        
        renderUserCheckboxes(allUsers, 'editUserCheckboxGrid', selectedIds);
        
        Swal.close();
        
        const editModal = new bootstrap.Modal(document.getElementById('editModal'));
        editModal.show();
        
    } catch (error) {
        console.error('Edit Error:', error);
        Swal.close();
        showError('Gagal memuat data untuk edit');
    }
}

// ===== ADD FORM INITIALIZATION =====
document.addEventListener('DOMContentLoaded', function() {
    // ... kode Quill initialization ...
    
    // GANTI input tanggal menjadi type="text" dengan format DD/MM/YYYY
    const tanggalInput = document.getElementById('tanggal');
    const editTanggalInput = document.getElementById('editTanggal');
    
    if (tanggalInput) {
        tanggalInput.type = 'text';
        tanggalInput.placeholder = 'DD/MM/YYYY';
        
        // Set tanggal hari ini dalam format DD/MM/YYYY
        const today = new Date();
        const day = today.getDate().toString().padStart(2, '0');
        const month = (today.getMonth() + 1).toString().padStart(2, '0');
        const year = today.getFullYear();
        tanggalInput.value = `${day}/${month}/${year}`;
    }
    
    if (editTanggalInput) {
        editTanggalInput.type = 'text';
        editTanggalInput.placeholder = 'DD/MM/YYYY';
    }
    
    // ... event listeners ...
    
    document.getElementById('addModal').addEventListener('show.bs.modal', async function() {
        if (allUsers.length === 0) {
            allUsers = await fetchUsers();
        }
        
        renderUserCheckboxes(allUsers, 'userCheckboxGrid', []);
        
        document.getElementById('prihal').value = '';
        if (quillEditor) quillEditor.root.innerHTML = '';
        
        // Set tanggal hari ini dalam format DD/MM/YYYY
        const today = new Date();
        const day = today.getDate().toString().padStart(2, '0');
        const month = (today.getMonth() + 1).toString().padStart(2, '0');
        const year = today.getFullYear();
        document.getElementById('tanggal').value = `${day}/${month}/${year}`;
        
        document.getElementById('status').value = '1';
    });
});
// FUNGSI BARU: Konversi ISO ke format untuk input date (YYYY-MM-DD)
function isoToDateInput(isoDate) {
    if (!isoDate) return '';
    try {
        const date = new Date(isoDate);
        if (isNaN(date.getTime())) return '';
        
        const day = date.getDate().toString().padStart(2, '0');
        const month = (date.getMonth() + 1).toString().padStart(2, '0');
        const year = date.getFullYear();
        
        return `${year}-${month}-${day}`;
    } catch (e) {
        return '';
    }
}

// FUNGSI BARU: Konversi dari format input date (YYYY-MM-DD) ke DD/MM/YYYY
function dateInputToDisplay(dateInput) {
    if (!dateInput) return '';
    const parts = dateInput.split('-');
    if (parts.length !== 3) return dateInput;
    return `${parts[2]}/${parts[1]}/${parts[0]}`;
}

// FUNGSI BARU: Konversi dari DD/MM/YYYY ke YYYY-MM-DD
function displayToDateInput(displayDate) {
    if (!displayDate) return '';
    const parts = displayDate.split('/');
    if (parts.length !== 3) return '';
    return `${parts[2]}-${parts[1]}-${parts[0]}`;
}

// FUNGSI BARU: Parse tanggal untuk backend
function parseDateForBackend(dateString) {
    if (!dateString) return null;
    
    // Coba format YYYY-MM-DD (dari input date)
    if (dateString.includes('-') && dateString.split('-').length === 3) {
        const parts = dateString.split('-');
        if (parts.length === 3) {
            return dateString;
        }
    }
    
    // Coba format DD/MM/YYYY
    if (dateString.includes('/') && dateString.split('/').length === 3) {
        const parts = dateString.split('/');
        if (parts.length === 3) {
            return `${parts[2]}-${parts[1]}-${parts[0]}`;
        }
    }
    
    return null;
}

// ===== API FUNCTIONS (TIDAK BERUBAH) =====
async function fetchUsers() {
    try {
        const endpoints = [
            '/api/users/for-announcement',
            '/api/announcements/users',
            '/api/users',
            '/api/users/list',
            '/users/get-all'
        ];
        
        let users = [];
        
        for (const endpoint of endpoints) {
            try {
                const response = await fetch(API_BASE + endpoint, {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': getCsrfToken()
                    }
                });
                
                if (response.ok) {
                    const result = await response.json();
                    
                    if (result.data && Array.isArray(result.data)) {
                        users = result.data.map(user => ({
                            id: user.user_id || user.id,
                            username: user.username || user.name || `User ${user.user_id || user.id}`
                        }));
                        
                        if (users.length > 0) {
                            return users;
                        }
                    } else if (Array.isArray(result)) {
                        users = result.map(user => ({
                            id: user.user_id || user.id,
                            username: user.username || user.name || `User ${user.user_id || user.id}`
                        }));
                        
                        if (users.length > 0) {
                            return users;
                        }
                    }
                }
            } catch (error) {
                continue;
            }
        }
        
        return [
            { id: 1, username: 'Admin' },
            { id: 2, username: 'Manager' },
            { id: 3, username: 'Staff 1' },
            { id: 4, username: 'Staff 2' },
            { id: 5, username: 'Staff 3' }
        ];
        
    } catch (error) {
        console.error('Fetch Users Error:', error);
        return [];
    }
}

async function fetchAnnouncements() {
    try {
        const response = await fetch(API_BASE + '/api/announcements/list', {
            method: 'GET',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': getCsrfToken()
            }
        });
        
        if (!response.ok) {
            throw new Error(`HTTP ${response.status}`);
        }
        
        const result = await response.json();
        
        if (result.success && Array.isArray(result.data)) {
            return result.data.map(item => ({
                ...item,
                title: item.title || 'Tidak ada judul',
                content: item.content || '',
                recipients: item.recipients || item.recipient_names || 'Tidak ada penerima',
                publish_date: item.publish_date || item.created_at,
                is_active: Boolean(item.is_active),
                id: item.id
            }));
        } else {
            throw new Error('Format data tidak valid');
        }
        
    } catch (error) {
        console.error('Fetch Announcements Error:', error);
        showError('Gagal mengambil data pengumuman');
        return [];
    }
}

async function getAnnouncementDetail(id) {
    try {
        const response = await fetch(API_BASE + `/api/announcements/${id}`, {
            method: 'GET',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': getCsrfToken()
            }
        });
        
        if (!response.ok) {
            throw new Error(`HTTP ${response.status}`);
        }
        
        const result = await response.json();
        
        if (result.success && result.data) {
            return result.data;
        } else {
            throw new Error('Data tidak ditemukan');
        }
        
    } catch (error) {
        console.error('Detail Error:', error);
        throw error;
    }
}

async function addAnnouncement(announcementData) {
    try {
        const response = await fetch(API_BASE + '/api/announcements', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': getCsrfToken(),
                'Accept': 'application/json'
            },
            body: JSON.stringify(announcementData)
        });
        
        return await response.json();
        
    } catch (error) {
        console.error('Add Error:', error);
        return {
            success: false,
            message: 'Network error'
        };
    }
}

async function updateAnnouncement(id, announcementData) {
    try {
        const response = await fetch(API_BASE + `/api/announcements/${id}`, {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': getCsrfToken(),
                'Accept': 'application/json'
            },
            body: JSON.stringify(announcementData)
        });
        
        return await response.json();
        
    } catch (error) {
        console.error('Update Error:', error);
        return {
            success: false,
            message: 'Network error'
        };
    }
}

async function deleteAnnouncement(id) {
    try {
        const response = await fetch(API_BASE + `/api/announcements/${id}`, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': getCsrfToken(),
                'Accept': 'application/json'
            }
        });
        
        return await response.json();
        
    } catch (error) {
        console.error('Delete Error:', error);
        return {
            success: false,
            message: 'Network error'
        };
    }
}

// ===== USER CHECKBOX FUNCTIONS (TIDAK BERUBAH) =====
function renderUserCheckboxes(users, containerId, selectedIds = []) {
    const container = document.getElementById(containerId);
    const isEdit = containerId === 'editUserCheckboxGrid';
    const countElement = isEdit ? 
        document.getElementById('editUsersCount') : 
        document.getElementById('usersCount');

    if (!container) return;

    container.innerHTML = '';

    if (!users || users.length === 0) {
        container.innerHTML = `
            <div class="empty-section">
                <i class="fas fa-user-slash"></i>
                <p>Tidak ada user tersedia</p>
            </div>`;
        
        if (countElement) {
            countElement.textContent = '0 user ditemukan';
        }
        return;
    }

    users.sort((a, b) => (a.username || '').localeCompare(b.username || ''));

    let selectedCount = 0;

    users.forEach(user => {
        const userId = user.id || user.user_id;
        const username = user.username || user.name || `User ${userId}`;
        
        const isSelected = selectedIds.includes(parseInt(userId)) || 
                          selectedIds.includes(String(userId));
        if (isSelected) selectedCount++;

        const checkboxItem = document.createElement('div');
        checkboxItem.className = 'checkbox-item';
        checkboxItem.innerHTML = `
            <input type="checkbox" 
                   id="${containerId}_${userId}" 
                   value="${userId}"
                   ${isSelected ? 'checked' : ''}>
            <label for="${containerId}_${userId}">
                ${username}
            </label>
        `;
        container.appendChild(checkboxItem);
    });

    const selectAllCheckbox = document.getElementById(isEdit ? 'editSelectAllUsers' : 'selectAllUsers');
    if (selectAllCheckbox) {
        selectAllCheckbox.checked = selectedCount === users.length && users.length > 0;
        selectAllCheckbox.indeterminate = selectedCount > 0 && selectedCount < users.length;
        
        selectAllCheckbox.onchange = function() {
            const checkboxes = container.querySelectorAll('input[type="checkbox"]');
            checkboxes.forEach(cb => {
                cb.checked = this.checked;
            });
            updateUserCount(containerId, this.checked ? users.length : 0, users.length);
        };
    }

    updateUserCount(containerId, selectedCount, users.length);

    container.querySelectorAll('input[type="checkbox"]').forEach(checkbox => {
        checkbox.addEventListener('change', function() {
            const totalChecked = container.querySelectorAll('input[type="checkbox"]:checked').length;
            updateUserCount(containerId, totalChecked, users.length);
            
            if (selectAllCheckbox) {
                selectAllCheckbox.checked = totalChecked === users.length;
                selectAllCheckbox.indeterminate = totalChecked > 0 && totalChecked < users.length;
            }
        });
    });
}

function updateUserCount(containerId, selectedCount, totalCount) {
    const isEdit = containerId === 'editUserCheckboxGrid';
    const countElement = isEdit ? 
        document.getElementById('editUsersCount') : 
        document.getElementById('usersCount');
    
    if (countElement) {
        countElement.textContent = `${totalCount} user ditemukan (${selectedCount} terpilih)`;
    }
}

function getSelectedUserIds(containerId) {
    const container = document.getElementById(containerId);
    if (!container) return [];
    
    const selectedIds = [];
    container.querySelectorAll('input[type="checkbox"]:checked').forEach(checkbox => {
        if (checkbox.value && checkbox.value !== 'on') {
            selectedIds.push(parseInt(checkbox.value));
        }
    });
    
    return selectedIds;
}

// ===== PAGINATION FUNCTIONS (TIDAK BERUBAH) =====
function updatePagination(totalItems, currentPage) {
    const totalPages = Math.ceil(totalItems / itemsPerPage);
    const container = document.getElementById('paginationControls');
    const infoElement = document.getElementById('paginationInfo');
    
    if (!container || !infoElement) return;
    
    const start = totalItems > 0 ? ((currentPage - 1) * itemsPerPage) + 1 : 0;
    const end = Math.min(currentPage * itemsPerPage, totalItems);
    infoElement.textContent = `Menampilkan ${start} sampai ${end} dari ${totalItems} hasil`;
    
    container.innerHTML = '';
    
    if (totalPages <= 1) return;
    
    const prevBtn = document.createElement('button');
    prevBtn.className = `pagination-btn ${currentPage === 1 ? 'disabled' : ''}`;
    prevBtn.innerHTML = '<i class="fas fa-chevron-left"></i>';
    prevBtn.disabled = currentPage === 1;
    if (currentPage > 1) {
        prevBtn.onclick = () => goToPage(currentPage - 1);
    }
    container.appendChild(prevBtn);
    
    const maxButtons = 5;
    let startPage = Math.max(1, currentPage - Math.floor(maxButtons / 2));
    let endPage = Math.min(totalPages, startPage + maxButtons - 1);
    
    if (endPage - startPage + 1 < maxButtons) {
        startPage = Math.max(1, endPage - maxButtons + 1);
    }
    
    for (let i = startPage; i <= endPage; i++) {
        const pageBtn = document.createElement('button');
        pageBtn.className = `pagination-btn ${currentPage === i ? 'active' : ''}`;
        pageBtn.textContent = i;
        if (i !== currentPage) {
            pageBtn.onclick = () => goToPage(i);
        }
        container.appendChild(pageBtn);
    }
    
    const nextBtn = document.createElement('button');
    nextBtn.className = `pagination-btn ${currentPage === totalPages ? 'disabled' : ''}`;
    nextBtn.innerHTML = '<i class="fas fa-chevron-right"></i>';
    nextBtn.disabled = currentPage === totalPages;
    if (currentPage < totalPages) {
        nextBtn.onclick = () => goToPage(currentPage + 1);
    }
    container.appendChild(nextBtn);
}

function goToPage(page) {
    currentPage = page;
    renderTable();
}

// ===== TABLE RENDERING (TIDAK BERUBAH) =====
function renderTable() {
    const tableBody = document.getElementById('pengumumanTableBody');
    if (!tableBody) return;

    tableBody.innerHTML = '';

    if (!allAnnouncements || allAnnouncements.length === 0) {
        tableBody.innerHTML = `
            <tr>
                <td colspan="7">
                    <div class="empty-state">
                        <i class="fas fa-inbox"></i>
                        <h5>Tidak ada data pengumuman</h5>
                        <p>Mulai dengan menambahkan pengumuman baru</p>
                    </div>
                </td>
            </tr>
        `;
        updatePagination(0, 1);
        return;
    }

    let filteredData = [...allAnnouncements];
    
    const searchInput = document.getElementById('searchInput');
    if (searchInput && searchInput.value.trim()) {
        const term = searchInput.value.toLowerCase();
        filteredData = filteredData.filter(item => {
            const title = (item.title || '').toLowerCase();
            const content = (item.content || '').toLowerCase();
            const recipients = (item.recipients || '').toLowerCase();
            
            return title.includes(term) || 
                   content.includes(term) || 
                   recipients.includes(term);
        });
    }
    
    const statusFilter = document.getElementById('statusFilter');
    if (statusFilter && statusFilter.value !== '') {
        const isActive = statusFilter.value === '1';
        filteredData = filteredData.filter(item => {
            return Boolean(item.is_active) === isActive;
        });
    }
    
    filteredData.sort((a, b) => {
        const dateA = new Date(a.publish_date || a.created_at);
        const dateB = new Date(b.publish_date || b.created_at);
        return dateB - dateA;
    });
    
    const totalItems = filteredData.length;
    const startIndex = (currentPage - 1) * itemsPerPage;
    const endIndex = Math.min(startIndex + itemsPerPage, totalItems);
    const paginatedData = filteredData.slice(startIndex, endIndex);
    
    paginatedData.forEach((item, index) => {
        const rowNumber = startIndex + index + 1;
        const row = document.createElement('tr');
        
        const formattedDate = formatDate(item.publish_date);
        
        let recipientNames = 'Tidak ada penerima';
        if (item.recipients) {
            if (typeof item.recipients === 'string' && item.recipients !== 'Tidak ada penerima') {
                recipientNames = item.recipients;
            } else if (Array.isArray(item.recipients)) {
                recipientNames = item.recipients.join(', ');
            }
        }
        
        const isActive = Boolean(item.is_active);
        const statusClass = isActive ? 'status-active' : 'status-inactive';
        const statusText = isActive ? 'Aktif' : 'Nonaktif';
        
        let contentPreview = item.content || '';
        contentPreview = contentPreview.replace(/<[^>]*>/g, '');
        if (contentPreview.length > 100) {
            contentPreview = contentPreview.substring(0, 100) + '...';
        }
        
        row.innerHTML = `
            <td class="text-center">${rowNumber}</td>
            <td class="text-center">${formattedDate}</td>
            <td>
                <div class="isi-pengumuman">
                    ${contentPreview}
                </div>
            </td>
            <td class="font-medium">${item.title || '-'}</td>
            <td>
                <div class="recipient-names">
                    ${recipientNames}
                </div>
            </td>
            <td class="text-center">
                <span class="status-badge ${statusClass}">${statusText}</span>
            </td>
            <td class="text-center">
                <div class="action-buttons">
                    <button class="action-btn btn-view" onclick="viewAnnouncement(${item.id})">
                        <i class="fas fa-eye"></i>
                    </button>
                    <button class="action-btn btn-edit" onclick="editAnnouncement(${item.id})">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button class="action-btn btn-delete" onclick="deleteAnnouncementConfirmation(${item.id})">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            </td>
        `;
        
        tableBody.appendChild(row);
    });
    
    updatePagination(totalItems, currentPage);
}

// ===== MODAL FUNCTIONS =====
async function viewAnnouncement(id) {
    try {
        showLoading('Memuat detail...');
        const item = await getAnnouncementDetail(id);
        
        document.getElementById('detailPrihal').textContent = item.title || '-';
        document.getElementById('detailIsi').innerHTML = item.content || '-';
        document.getElementById('detailKepada').textContent = item.recipients || item.recipient_names || 'Tidak ada penerima';
        document.getElementById('detailTanggal').textContent = formatDate(item.publish_date);
        document.getElementById('detailStatus').textContent = item.is_active ? 'Aktif' : 'Nonaktif';
        
        Swal.close();
        
        const detailModal = new bootstrap.Modal(document.getElementById('detailModal'));
        detailModal.show();
        
    } catch (error) {
        console.error('View Error:', error);
        Swal.close();
        showError('Gagal mengambil detail pengumuman');
    }
}

async function editAnnouncement(id) {
    try {
        showLoading('Memuat data...');
        
        const item = await getAnnouncementDetail(id);
        
        // Set form values
        document.getElementById('editAnnouncementId').value = item.id;
        document.getElementById('editPrihal').value = item.title || '';
        
        // PERBAIKAN BESAR: Gunakan input type="date" dengan format YYYY-MM-DD
        const dateForInput = isoToDateInput(item.publish_date);
        document.getElementById('editTanggal').value = dateForInput;
        
        document.getElementById('editStatus').value = item.is_active ? '1' : '0';
        
        if (quillEditEditor) {
            quillEditEditor.root.innerHTML = item.content || '';
        }
        
        if (allUsers.length === 0) {
            allUsers = await fetchUsers();
        }
        
        let selectedIds = [];
        if (item.recipient_ids && Array.isArray(item.recipient_ids)) {
            selectedIds = item.recipient_ids;
        } else if (item.recipients && typeof item.recipients === 'string') {
            const userNames = item.recipients.split(',').map(name => name.trim());
            selectedIds = allUsers
                .filter(user => userNames.includes(user.username))
                .map(user => user.id);
        }
        
        renderUserCheckboxes(allUsers, 'editUserCheckboxGrid', selectedIds);
        
        Swal.close();
        
        const editModal = new bootstrap.Modal(document.getElementById('editModal'));
        editModal.show();
        
    } catch (error) {
        console.error('Edit Error:', error);
        Swal.close();
        showError('Gagal memuat data untuk edit');
    }
}

async function deleteAnnouncementConfirmation(id) {
    const result = await Swal.fire({
        title: 'Apakah Anda yakin?',
        text: "Data yang dihapus tidak dapat dikembalikan!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc2626',
        cancelButtonColor: '#6b7280',
        confirmButtonText: 'Ya, Hapus!',
        cancelButtonText: 'Batal'
    });

    if (result.isConfirmed) {
        showLoading('Menghapus...');
        
        const deleteResult = await deleteAnnouncement(id);
        
        if (deleteResult.success) {
            allAnnouncements = await fetchAnnouncements();
            currentPage = 1;
            renderTable();
            
            showSuccess('Pengumuman berhasil dihapus!');
        } else {
            showError('Gagal menghapus: ' + (deleteResult.message || 'Terjadi kesalahan'));
        }
    }
}

// ===== FORM SUBMISSION =====
async function handleSaveAnnouncement() {
    const prihal = document.getElementById('prihal').value.trim();
    const isi = quillEditor ? quillEditor.root.innerHTML : '';
    const tanggal = document.getElementById('tanggal').value.trim();
    const status = document.getElementById('status').value;
    
    if (!prihal) {
        showWarning('Prihal harus diisi!');
        document.getElementById('prihal').focus();
        return;
    }
    
    if (!isi || isi === '<p><br></p>' || isi.trim() === '') {
        showWarning('Isi pengumuman harus diisi!');
        return;
    }
    
    if (!tanggal) {
        showWarning('Tanggal publikasi harus diisi!');
        document.getElementById('tanggal').focus();
        return;
    }
    
    const selectedUserIds = getSelectedUserIds('userCheckboxGrid');
    if (selectedUserIds.length === 0) {
        showWarning('Pilih minimal 1 penerima!');
        return;
    }
    
    // Parse tanggal untuk backend
    const publishDate = parseDateForBackend(tanggal);
    if (!publishDate) {
        showWarning('Format tanggal tidak valid! Gunakan format DD/MM/YYYY atau pilih dari date picker');
        return;
    }
    
    const announcementData = {
        title: prihal,
        content: isi,
        recipients: selectedUserIds,
        publish_date: publishDate,
        is_active: parseInt(status)
    };
    
    showLoading('Menyimpan...');
    
    const result = await addAnnouncement(announcementData);
    
    if (result.success) {
        document.getElementById('prihal').value = '';
        if (quillEditor) quillEditor.root.innerHTML = '';
        document.getElementById('tanggal').value = '';
        document.getElementById('status').value = '1';
        
        document.getElementById('selectAllUsers').checked = false;
        renderUserCheckboxes(allUsers, 'userCheckboxGrid', []);
        
        const addModal = bootstrap.Modal.getInstance(document.getElementById('addModal'));
        if (addModal) addModal.hide();
        
        allAnnouncements = await fetchAnnouncements();
        currentPage = 1;
        renderTable();
        
        showSuccess('Pengumuman berhasil disimpan!');
    } else {
        let errorMessage = 'Gagal menyimpan pengumuman';
        if (result.errors) {
            errorMessage += ': ' + Object.values(result.errors).flat().join(', ');
        } else if (result.message) {
            errorMessage += ': ' + result.message;
        }
        showError(errorMessage);
    }
}

async function handleUpdateAnnouncement() {
    const id = document.getElementById('editAnnouncementId').value;
    const prihal = document.getElementById('editPrihal').value.trim();
    const isi = quillEditEditor ? quillEditEditor.root.innerHTML : '';
    const tanggal = document.getElementById('editTanggal').value.trim();
    const status = document.getElementById('editStatus').value;
    
    if (!prihal) {
        showWarning('Prihal harus diisi!');
        document.getElementById('editPrihal').focus();
        return;
    }
    
    if (!isi || isi === '<p><br></p>') {
        showWarning('Isi pengumuman harus diisi!');
        return;
    }
    
    if (!tanggal) {
        showWarning('Tanggal publikasi harus diisi!');
        document.getElementById('editTanggal').focus();
        return;
    }
    
    const selectedUserIds = getSelectedUserIds('editUserCheckboxGrid');
    if (selectedUserIds.length === 0) {
        showWarning('Pilih minimal 1 penerima!');
        return;
    }
    
    // Parse tanggal untuk backend (format YYYY-MM-DD dari input date)
    const publishDate = parseDateForBackend(tanggal);
    if (!publishDate) {
        showWarning('Format tanggal tidak valid!');
        return;
    }
    
    const announcementData = {
        title: prihal,
        content: isi,
        recipients: selectedUserIds,
        publish_date: publishDate,
        is_active: parseInt(status)
    };
    
    showLoading('Mengupdate...');
    
    const result = await updateAnnouncement(id, announcementData);
    
    if (result.success) {
        const editModal = bootstrap.Modal.getInstance(document.getElementById('editModal'));
        if (editModal) editModal.hide();
        
        allAnnouncements = await fetchAnnouncements();
        renderTable();
        
        showSuccess('Pengumuman berhasil diperbarui!');
    } else {
        let errorMessage = 'Gagal mengupdate pengumuman';
        if (result.errors) {
            errorMessage += ': ' + Object.values(result.errors).flat().join(', ');
        } else if (result.message) {
            errorMessage += ': ' + result.message;
        }
        showError(errorMessage);
    }
}

// ===== INITIALIZATION =====
document.addEventListener('DOMContentLoaded', function() {
    console.log('🚀 Pengumuman App Started');
    
    if (typeof Quill !== 'undefined') {
        quillEditor = new Quill('#isiEditor', {
            theme: 'snow',
            modules: {
                toolbar: [
                    [{ 'header': [1, 2, 3, false] }],
                    ['bold', 'italic', 'underline'],
                    [{ 'list': 'ordered'}, { 'list': 'bullet' }],
                    ['link'],
                    ['clean']
                ]
            },
            placeholder: 'Masukkan isi pengumuman...'
        });
        
        quillEditEditor = new Quill('#editIsiEditor', {
            theme: 'snow',
            modules: {
                toolbar: [
                    [{ 'header': [1, 2, 3, false] }],
                    ['bold', 'italic', 'underline'],
                    [{ 'list': 'ordered'}, { 'list': 'bullet' }],
                    ['link'],
                    ['clean']
                ]
            }
        });
    }
    
    // **HAPUS FLATPICKR** dan gunakan input date native
    // Ubah HTML input tanggal menjadi type="date"
    const tanggalInput = document.getElementById('tanggal');
    const editTanggalInput = document.getElementById('editTanggal');
    
    if (tanggalInput) {
        tanggalInput.type = 'date';
        tanggalInput.valueAsDate = new Date();
    }
    
    if (editTanggalInput) {
        editTanggalInput.type = 'date';
    }
    
    document.getElementById('saveBtn').addEventListener('click', handleSaveAnnouncement);
    document.getElementById('updateBtn').addEventListener('click', handleUpdateAnnouncement);
    
    const searchInput = document.getElementById('searchInput');
    const statusFilter = document.getElementById('statusFilter');
    
    if (searchInput) {
        let searchTimeout;
        searchInput.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                currentPage = 1;
                renderTable();
            }, 500);
        });
    }
    
    if (statusFilter) {
        statusFilter.addEventListener('change', function() {
            currentPage = 1;
            renderTable();
        });
    }
    
    document.getElementById('addModal').addEventListener('show.bs.modal', async function() {
        if (allUsers.length === 0) {
            allUsers = await fetchUsers();
        }
        
        renderUserCheckboxes(allUsers, 'userCheckboxGrid', []);
        
        document.getElementById('prihal').value = '';
        if (quillEditor) quillEditor.root.innerHTML = '';
        
        // Set tanggal hari ini untuk modal tambah
        const today = new Date();
        const todayStr = today.toISOString().split('T')[0];
        document.getElementById('tanggal').value = todayStr;
        
        document.getElementById('status').value = '1';
    });
    
    // Reset tanggal edit modal saat modal ditutup
    document.getElementById('editModal').addEventListener('hidden.bs.modal', function() {
        document.getElementById('editTanggal').value = '';
    });
    
    async function initialize() {
        showLoading('Memuat data...');
        
        try {
            allAnnouncements = await fetchAnnouncements();
            renderTable();
            
            Swal.close();
            
        } catch (error) {
            console.error('Initialize Error:', error);
            Swal.close();
            showError('Gagal memuat data awal');
        }
    }
    
    initialize();
});

// Export functions to global scope
window.viewAnnouncement = viewAnnouncement;
window.editAnnouncement = editAnnouncement;
window.deleteAnnouncementConfirmation = deleteAnnouncementConfirmation;

console.log('✅ pengumuman.js FINAL FIXED VERSION loaded');