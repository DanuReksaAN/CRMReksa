// ===== CONFIGURATION =====
const API_BASE = document.querySelector('meta[name="app-url"]')?.getAttribute('content') || '';
let allUsers = [];
let allEditUsers = [];

// Tambahkan di bagian paling atas setelah configuration
console.log('=== PENGUMUMAN SYSTEM INITIALIZATION ===');
console.log('API Base:', API_BASE);
console.log('CSRF Token:', getCsrfToken() ? 'Available' : 'Missing');

// Debug function untuk memeriksa data
function debugData() {
    console.log('=== DEBUG INFO ===');
    console.log('All Users:', allUsers);
    console.log('Total Users:', allUsers.length);
    console.log('User IDs:', allUsers.map(u => u.id));
    console.log('User Names:', allUsers.map(u => u.username));
}

// ===== QUILL EDITOR INITIALIZATION =====
const quillOptions = {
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
};

let isiEditor;
let editIsiEditor;

// ===== UTILITY FUNCTIONS =====

function getCsrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
}

function showLoading(title = 'Loading...', message = '') {
    Swal.fire({
        title: title,
        text: message,
        allowOutsideClick: false,
        didOpen: () => {
            Swal.showLoading();
        }
    });
}

function showSuccess(title = 'Berhasil!', message = '', timer = 2000) {
    Swal.fire({
        icon: 'success',
        title: title,
        text: message,
        confirmButtonColor: '#6366f1',
        timer: timer
    });
}

function showError(title = 'Error', message = '') {
    Swal.fire({
        icon: 'error',
        title: title,
        text: message,
        confirmButtonColor: '#6366f1'
    });
}

function showWarning(title = 'Peringatan', message = '') {
    Swal.fire({
        icon: 'warning',
        title: title,
        text: message,
        confirmButtonColor: '#6366f1'
    });
}

function isValidDate(dateString) {
    const regex = /^(\d{2})\/(\d{2})\/(\d{4})$/;
    if (!regex.test(dateString)) return false;
    
    const parts = dateString.split('/');
    const day = parseInt(parts[0], 10);
    const month = parseInt(parts[1], 10);
    const year = parseInt(parts[2], 10);
    
    if (year < 1000 || year > 3000 || month === 0 || month > 12) return false;
    
    const monthLength = [31, 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31];
    
    if (year % 400 === 0 || (year % 100 !== 0 && year % 4 === 0)) {
        monthLength[1] = 29;
    }
    
    return day > 0 && day <= monthLength[month - 1];
}

function formatDateForAPI(dateString) {
    const parts = dateString.split('/');
    return `${parts[2]}-${parts[1]}-${parts[0]}`;
}

function formatDateForDisplay(dateString) {
    const publishDate = new Date(dateString);
    return `${String(publishDate.getDate()).padStart(2, '0')}/${String(publishDate.getMonth() + 1).padStart(2, '0')}/${publishDate.getFullYear()}`;
}

// ===== FETCH FUNCTIONS =====

// ===== FETCH FUNCTIONS =====

async function fetchUsers() {
    try {
        const response = await fetch(`${API_BASE}/api/users`, {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        });
        const result = await response.json();
        
        console.log('Users API Response:', result); // Debug
        
        if (result.success) {
            // Pastikan ini benar-benar semua user, bukan hanya user yang login
            if (result.data && Array.isArray(result.data)) {
                return result.data;
            } else {
                throw new Error('Format data user tidak valid');
            }
        } else {
            throw new Error(result.message || 'Gagal mengambil data user');
        }
    } catch (error) {
        console.error('Fetch Users Error:', error);
        
        // Fallback: coba endpoint alternatif
        try {
            const fallbackResponse = await fetch(`${API_BASE}/api/all-users`, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            const fallbackResult = await fallbackResponse.json();
            
            if (fallbackResult.success) {
                return fallbackResult.data;
            }
        } catch (fallbackError) {
            console.error('Fallback fetch error:', fallbackError);
        }
        
        throw error;
    }
}

async function fetchAnnouncements() {
    try {
        const response = await fetch(`${API_BASE}/api/announcements-list`, {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        });
        const result = await response.json();
        
        if (result.success) {
            return result.data;
        } else {
            throw new Error(result.message || 'Gagal mengambil data');
        }
    } catch (error) {
        console.error('Fetch Announcements Error:', error);
        throw error;
    }
}

async function getAnnouncementDetail(id) {
    try {
        const response = await fetch(`${API_BASE}/api/announcements/${id}`, {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        });
        const result = await response.json();
        
        if (result.success) {
            return result.data;
        } else {
            throw new Error(result.message || 'Gagal mengambil data');
        }
    } catch (error) {
        console.error('Get Detail Error:', error);
        throw error;
    }
}

// ===== MUTATION FUNCTIONS =====

async function addAnnouncement(announcementData) {
    try {
        const response = await fetch(`${API_BASE}/api/announcements`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': getCsrfToken(),
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify(announcementData)
        });
        
        const result = await response.json();
        return result;
    } catch (error) {
        console.error('Add Announcement Error:', error);
        return { success: false, message: 'Terjadi kesalahan jaringan' };
    }
}

async function updateAnnouncement(id, announcementData) {
    try {
        const response = await fetch(`${API_BASE}/api/announcements/${id}`, {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': getCsrfToken(),
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify(announcementData)
        });
        
        const result = await response.json();
        return result;
    } catch (error) {
        console.error('Update Announcement Error:', error);
        return { success: false, message: 'Terjadi kesalahan jaringan' };
    }
}

async function deleteAnnouncement(id) {
    try {
        const response = await fetch(`${API_BASE}/api/announcements/${id}`, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': getCsrfToken(),
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        });
        
        const result = await response.json();
        return result;
    } catch (error) {
        console.error('Delete Announcement Error:', error);
        return { success: false, message: 'Terjadi kesalahan jaringan' };
    }
}

// ===== USER CHECKBOX FUNCTIONS =====

// ===== USER CHECKBOX FUNCTIONS =====

function renderUserCheckboxes(users, containerId, searchTerm = '') {
    const container = document.getElementById(containerId);
    const countElement = containerId === 'userCheckboxGrid' ? 
        document.getElementById('usersCount') : 
        document.getElementById('editUsersCount');

    container.innerHTML = '';

    // Filter users berdasarkan pencarian
    const filteredUsers = users.filter(user => {
        const usernameMatch = user.username && user.username.toLowerCase().includes(searchTerm.toLowerCase());
        const nameMatch = user.name && user.name.toLowerCase().includes(searchTerm.toLowerCase());
        const emailMatch = user.email && user.email.toLowerCase().includes(searchTerm.toLowerCase());
        
        return usernameMatch || nameMatch || emailMatch;
    });

    if (filteredUsers.length === 0) {
        container.innerHTML = '<div class="empty-section">Tidak ada user yang ditemukan</div>';
        if (countElement) {
            countElement.textContent = '0 user ditemukan';
        }
        return;
    }

    // Urutkan user secara alfabetis
    filteredUsers.sort((a, b) => {
        const nameA = (a.name || a.username || '').toLowerCase();
        const nameB = (b.name || b.username || '').toLowerCase();
        return nameA.localeCompare(nameB);
    });

    filteredUsers.forEach(user => {
        const checkboxItem = document.createElement('div');
        checkboxItem.className = 'checkbox-item';
        
        // Tampilkan username dan name jika ada
        const displayName = user.name ? 
            `${user.username} (${user.name})` : 
            user.username;
            
        checkboxItem.innerHTML = `
            <input type="checkbox" id="user_${user.id}" name="user" value="${user.id}" data-username="${user.username}">
            <label for="user_${user.id}">${displayName}</label>
        `;
        container.appendChild(checkboxItem);
    });

    if (countElement) {
        countElement.textContent = `${filteredUsers.length} user ditemukan`;
    }
}

function getUserNamesFromIds(userIds) {
    console.log('=== DEBUG MAPPING ===');
    console.log('Raw recipients untuk mapping:', userIds);
    console.log('Type recipients:', typeof userIds);
    console.log('Available users:', allUsers);
    
    // Handle semua kemungkinan nilai null/undefined
    if (!userIds || userIds === '' || userIds === null || userIds === undefined) {
        return 'Tidak ada penerima';
    }
    
    const userIdString = String(userIds).trim();
    
    // Check untuk string literal "undefined"
    if (userIdString === '' || userIdString === 'null' || userIdString === 'undefined' || userIdString === 'undefined,undefined') {
        return 'Tidak ada penerima';
    }
    
    // Jika recipients adalah "all", tampilkan "Semua User"
    if (userIdString.toLowerCase() === 'all') {
        return 'Semua User';
    }
    
    const userIdArray = userIdString.split(',')
        .map(id => id.trim())
        .filter(id => id !== '' && id !== 'null' && id !== 'undefined');
    
    console.log('Parsed User ID Array:', userIdArray);
    
    if (userIdArray.length === 0) {
        return 'Tidak ada penerima';
    }
    
    const userNames = userIdArray.map(userId => {
        // Cari user dari allUsers
        const user = allUsers.find(u => String(u.id) === String(userId));
        console.log(`Mapping user ID ${userId}:`, user);
        
        if (user) {
            return user.name || user.username || `User#${userId}`;
        }
        
        return `User#${userId}`;
    }).filter(name => name !== null && name !== undefined);
    
    console.log('Final User Names:', userNames);
    
    return userNames.length > 0 ? userNames.join(', ') : 'Tidak ada penerima';
}

function filterUsers() {
    const searchTerm = document.getElementById('userSearch').value;
    renderUserCheckboxes(allUsers, 'userCheckboxGrid', searchTerm);
}

function filterEditUsers() {
    const searchTerm = document.getElementById('editUserSearch').value;
    renderUserCheckboxes(allEditUsers, 'editUserCheckboxGrid', searchTerm);
}

function toggleAllUsers() {
    const selectAll = document.getElementById('selectAllUsers').checked;
    const checkboxes = document.querySelectorAll('#userCheckboxGrid input[type="checkbox"]');
    checkboxes.forEach(checkbox => {
        checkbox.checked = selectAll;
    });
}

function toggleAllEditUsers() {
    const selectAll = document.getElementById('editSelectAllUsers').checked;
    const checkboxes = document.querySelectorAll('#editUserCheckboxGrid input[type="checkbox"]');
    checkboxes.forEach(checkbox => {
        checkbox.checked = selectAll;
    });
}

// ===== TABLE RENDERING =====

async function renderTable(data = null) {
    const tableBody = document.getElementById('pengumumanTableBody');
    tableBody.innerHTML = '';

    try {
        let announcements = data;
        if (!data) {
            announcements = await fetchAnnouncements();
        }

        if (allUsers.length === 0) {
            allUsers = await fetchUsers();
        }

        if (announcements.length === 0) {
            const emptyRow = document.createElement('tr');
            emptyRow.innerHTML = `
                <td colspan="8" class="text-center py-4">
                    <div class="empty-section">
                        <i class="fas fa-inbox fa-2x mb-3"></i>
                        <p>Tidak ada data pengumuman</p>
                    </div>
                </td>
            `;
            tableBody.appendChild(emptyRow);
        } else {
            announcements.forEach((item, index) => {
                const row = document.createElement('tr');
                const formattedDate = formatDateForDisplay(item.publish_date);
                
                // Handle recipients dengan lebih robust
                let recipientNames = 'Semua User';
                if (item.recipients && item.recipients !== '' && item.recipients !== null && item.recipients !== undefined) {
                    const recipientStr = String(item.recipients).trim();
                    if (recipientStr !== '' && recipientStr !== 'null' && recipientStr !== 'undefined') {
                        recipientNames = getUserNamesFromIds(item.recipients);
                    }
                }
                
                row.innerHTML = `
                    <td>${index + 1}</td>
                    <td>${formattedDate}</td>
                    <td>
                        <div class="isi-pengumuman">${item.content}</div>
                    </td>
                    <td>${item.title}</td>
                    <td>
                        <div class="isi-pengumuman">${recipientNames}</div>
                    </td>
                    <td><span class="status-badge ${item.is_active ? 'status-active' : 'status-inactive'}">${item.is_active ? 'Aktif' : 'Nonaktif'}</span></td>
                    <td><span class="status-badge ${item.active ? 'status-active' : 'status-inactive'}">${item.active ? 'Aktif' : 'Nonaktif'}</span></td>
                    <td>
                        <div class="action-buttons">
                            <button class="action-btn btn-view" title="Lihat" onclick="viewPengumuman(${item.id})">
                                <i class="fas fa-eye"></i>
                            </button>
                            <button class="action-btn btn-edit" title="Edit" onclick="editPengumuman(${item.id})">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="action-btn btn-delete" title="Hapus" onclick="deletePengumuman(${item.id})">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </td>
                `;
                tableBody.appendChild(row);
            });
        }

        document.getElementById('paginationInfo').textContent = `Menampilkan 1 sampai ${announcements.length} dari ${announcements.length} hasil`;
    } catch (error) {
        console.error('Render Table Error:', error);
        showError('Error', 'Gagal memuat data pengumuman');
    }
}

// ===== MODAL FUNCTIONS =====

async function viewPengumuman(id) {
    try {
        const item = await getAnnouncementDetail(id);
        
        if (allUsers.length === 0) {
            allUsers = await fetchUsers();
        }
        
        const formattedDate = formatDateForDisplay(item.publish_date);
        
        // Handle recipients dengan lebih baik
        let recipientNames = 'Semua User';
        if (item.recipients && item.recipients !== '' && item.recipients !== null && item.recipients !== undefined) {
            const recipientStr = String(item.recipients).trim();
            if (recipientStr !== '' && recipientStr !== 'null' && recipientStr !== 'undefined') {
                recipientNames = getUserNamesFromIds(item.recipients);
            }
        }
        
        document.getElementById('detailPrihal').textContent = item.title || '-';
        document.getElementById('detailIsi').innerHTML = item.content || '-';
        document.getElementById('detailKepada').textContent = recipientNames;
        document.getElementById('detailTanggal').textContent = formattedDate;
        document.getElementById('detailStatus').textContent = item.is_active ? 'Aktif' : 'Nonaktif';
        document.getElementById('detailAktif').textContent = item.active ? 'Aktif' : 'Nonaktif';

        const detailModal = new bootstrap.Modal(document.getElementById('detailModal'));
        detailModal.show();
    } catch (error) {
        console.error('View Error:', error);
        showError('Error', 'Terjadi kesalahan saat mengambil data');
    }
}
async function editPengumuman(id) {
    try {
        const item = await getAnnouncementDetail(id);
        const formattedDate = formatDateForDisplay(item.publish_date);

        document.getElementById('editId').value = item.id;
        document.getElementById('editPrihal').value = item.title;
        editIsiEditor.root.innerHTML = item.content || '';
        document.getElementById('editTanggal').value = formattedDate;
        document.getElementById('editStatus').value = item.is_active;
        document.getElementById('editAktif').value = item.active;

        // Handle recipients dengan lebih baik
        let recipientIds = [];
        if (item.recipients && item.recipients !== '' && item.recipients !== null && item.recipients !== undefined) {
            const recipientStr = String(item.recipients).trim();
            if (recipientStr !== '' && recipientStr !== 'null' && recipientStr !== 'undefined') {
                recipientIds = recipientStr.split(',').map(id => id.trim()).filter(id => id !== '');
            }
        }

        // Tunggu modal terbuka sepenuhnya sebelum mengatur checkbox
        const editModal = new bootstrap.Modal(document.getElementById('editModal'));
        editModal.show();
        
        // Set checkbox setelah modal ditampilkan
        setTimeout(() => {
            document.querySelectorAll('#editUserCheckboxGrid input[name="user"]').forEach(checkbox => {
                checkbox.checked = recipientIds.includes(checkbox.value);
            });
            
            // Update select all checkbox
            const allChecked = recipientIds.length === allEditUsers.length;
            document.getElementById('editSelectAllUsers').checked = allChecked;
        }, 500);
        
    } catch (error) {
        console.error('Edit Error:', error);
        showError('Error', 'Terjadi kesalahan saat mengambil data');
    }
}

async function deletePengumuman(id) {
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
        showLoading('Menghapus...', 'Sedang menghapus pengumuman');

        const deleteResult = await deleteAnnouncement(id);
        
        if (deleteResult.success) {
            await renderTable();
            showSuccess('Terhapus!', 'Pengumuman berhasil dihapus!');
        } else {
            showError('Gagal', 'Gagal menghapus pengumuman: ' + (deleteResult.message || 'Terjadi kesalahan'));
        }
    }
}

// ===== FORM SUBMISSION =====

document.addEventListener('DOMContentLoaded', function() {
    // Initialize Quill editors
    isiEditor = new Quill('#isiEditor', quillOptions);
    editIsiEditor = new Quill('#editIsiEditor', quillOptions);

    // Save button click handler
    const saveBtnElement = document.getElementById('saveBtn');
    if (saveBtnElement) {
        saveBtnElement.addEventListener('click', handleSaveAnnouncement);
    }

    // Update button click handler
    const updateBtnElement = document.getElementById('updateBtn');
    if (updateBtnElement) {
        updateBtnElement.addEventListener('click', handleUpdateAnnouncement);
    }

    // Search input
    const searchInputElement = document.getElementById('searchInput');
    if (searchInputElement) {
        searchInputElement.addEventListener('input', handleSearch);
    }

    // Status filter
    const statusFilterElement = document.getElementById('statusFilter');
    if (statusFilterElement) {
        statusFilterElement.addEventListener('change', handleStatusFilter);
    }

    // Initialize data
    initializeData();
});

async function handleSaveAnnouncement() {
    const prihal = document.getElementById('prihal')?.value || '';
    const isi = isiEditor.root.innerHTML || '';
    const tanggal = document.getElementById('tanggal')?.value || '';
    const status = parseInt(document.getElementById('status')?.value || '1');
    const aktif = parseInt(document.getElementById('aktif')?.value || '1');
    
    // PENTING: Get semua checked users
    const userCheckboxes = document.querySelectorAll('#userCheckboxGrid input[name="user"]:checked');
    const selectedUserIds = Array.from(userCheckboxes).map(cb => cb.value);

    console.log('🔍 Selected User IDs:', selectedUserIds);
    console.log('📊 Total selected:', selectedUserIds.length);

    // Validasi
    if (!prihal.trim()) {
        showWarning('Peringatan', 'Prihal pengumuman harus diisi!');
        return;
    }

    if (isi === '<p><br></p>' || isi.trim() === '') {
        showWarning('Peringatan', 'Isi pengumuman harus diisi!');
        return;
    }

    if (!tanggal) {
        showWarning('Peringatan', 'Tanggal publish harus diisi!');
        return;
    }

    if (!isValidDate(tanggal)) {
        showWarning('Format Salah', 'Format tanggal tidak valid. Gunakan format DD/MM/YYYY');
        return;
    }

    if (selectedUserIds.length === 0) {
        showWarning('Peringatan', 'Pilih setidaknya satu penerima pengumuman!');
        return;
    }

    // ✅ PENTING: Format recipients dengan benar
    const recipientsString = selectedUserIds.join(','); // "1,2,3" bukan "undefined"
    
    console.log('✅ Recipients String:', recipientsString);
    console.log('✅ Recipients Type:', typeof recipientsString);

    const announcementData = {
        title: prihal,
        content: isi,
        recipients: recipientsString, // String format "1,2,3"
        publish_date: formatDateForAPI(tanggal),
        is_active: status,
        active: aktif
    };

    console.log('📤 Data dikirim ke server:', JSON.stringify(announcementData, null, 2));

    showLoading('Menyimpan...', 'Sedang menyimpan pengumuman baru');

    const result = await addAnnouncement(announcementData);

    if (result.success) {
        const addModal = bootstrap.Modal.getInstance(document.getElementById('addModal'));
        if (addModal) addModal.hide();
        
        await renderTable();
        
        // Reset form
        document.getElementById('addForm')?.reset();
        isiEditor.root.innerHTML = '';
        
        document.querySelectorAll('#userCheckboxGrid input[name="user"]').forEach(checkbox => {
            checkbox.checked = false;
        });
        document.getElementById('selectAllUsers').checked = false;
        
        showSuccess('Berhasil!', 'Pengumuman berhasil ditambahkan!');
    } else {
        showError('Gagal', 'Gagal menambahkan pengumuman: ' + (result.message || 'Terjadi kesalahan'));
    }
}

async function handleUpdateAnnouncement() {
    const id = parseInt(document.getElementById('editId')?.value || '0');
    const prihal = document.getElementById('editPrihal')?.value || '';
    const isi = editIsiEditor.root.innerHTML || '';
    const tanggal = document.getElementById('editTanggal')?.value || '';
    const status = parseInt(document.getElementById('editStatus')?.value || '1');
    const aktif = parseInt(document.getElementById('editAktif')?.value || '1');
    
    const userCheckboxes = document.querySelectorAll('#editUserCheckboxGrid input[name="user"]:checked');
    const selectedUserIds = Array.from(userCheckboxes).map(cb => cb.value);

    console.log('🔍 Edit - Selected User IDs:', selectedUserIds);

    if (!prihal || !isi || !tanggal) {
        showWarning('Peringatan', 'Harap isi semua field yang wajib diisi!');
        return;
    }

    if (!isValidDate(tanggal)) {
        showWarning('Format Salah', 'Format tanggal tidak valid. Gunakan format DD/MM/YYYY');
        return;
    }

    if (selectedUserIds.length === 0) {
        showWarning('Peringatan', 'Pilih setidaknya satu penerima pengumuman!');
        return;
    }

    // ✅ PENTING: Format recipients dengan benar
    const recipientsString = selectedUserIds.join(',');

    const announcementData = {
        title: prihal,
        content: isi,
        recipients: recipientsString, // String format "1,2,3"
        publish_date: formatDateForAPI(tanggal),
        is_active: status,
        active: aktif
    };

    console.log('📤 Update data dikirim:', JSON.stringify(announcementData, null, 2));

    showLoading('Memperbarui...', 'Sedang menyimpan perubahan');

    const result = await updateAnnouncement(id, announcementData);

    if (result.success) {
        const editModal = bootstrap.Modal.getInstance(document.getElementById('editModal'));
        if (editModal) editModal.hide();
        
        await renderTable();
        showSuccess('Berhasil!', 'Pengumuman berhasil diupdate!');
    } else {
        showError('Gagal', 'Gagal mengupdate pengumuman: ' + (result.message || 'Terjadi kesalahan'));
    }
}

async function handleUpdateAnnouncement() {
    const id = parseInt(document.getElementById('editId')?.value || '0');
    const prihal = document.getElementById('editPrihal')?.value || '';
    const isi = editIsiEditor.root.innerHTML || '';
    const tanggal = document.getElementById('editTanggal')?.value || '';
    const status = parseInt(document.getElementById('editStatus')?.value || '1');
    const aktif = parseInt(document.getElementById('editAktif')?.value || '1');
    
    const userCheckboxes = document.querySelectorAll('#editUserCheckboxGrid input[name="user"]:checked');
    const selectedUserIds = Array.from(userCheckboxes).map(cb => cb.value);

    if (!prihal || !isi || !tanggal) {
        showWarning('Peringatan', 'Harap isi semua field yang wajib diisi!');
        return;
    }

    if (!isValidDate(tanggal)) {
        showWarning('Format Salah', 'Format tanggal tidak valid. Gunakan format DD/MM/YYYY');
        return;
    }

    // Handle ketika tidak ada user yang dipilih - kirim sebagai string kosong
    const recipientsValue = selectedUserIds.length > 0 ? selectedUserIds.join(',') : '';

    const announcementData = {
        title: prihal,
        content: isi,
        recipients: recipientsValue, // Pastikan selalu string, bahkan jika kosong
        publish_date: formatDateForAPI(tanggal),
        is_active: status,
        active: aktif
    };

    // Debug log
    console.log('Data update yang dikirim:', announcementData);

    showLoading('Memperbarui...', 'Sedang menyimpan perubahan');

    const result = await updateAnnouncement(id, announcementData);

    if (result.success) {
        const editModal = bootstrap.Modal.getInstance(document.getElementById('editModal'));
        if (editModal) editModal.hide();
        
        await renderTable();
        showSuccess('Berhasil!', 'Pengumuman berhasil diupdate!');
    } else {
        showError('Gagal', 'Gagal mengupdate pengumuman: ' + (result.message || 'Terjadi kesalahan'));
    }
}

async function handleUpdateAnnouncement() {
    const id = parseInt(document.getElementById('editId')?.value || '0');
    const prihal = document.getElementById('editPrihal')?.value || '';
    const isi = editIsiEditor.root.innerHTML || '';
    const tanggal = document.getElementById('editTanggal')?.value || '';
    const status = parseInt(document.getElementById('editStatus')?.value || '1');
    const aktif = parseInt(document.getElementById('editAktif')?.value || '1');
    
    const userCheckboxes = document.querySelectorAll('#editUserCheckboxGrid input[name="user"]:checked');
    const selectedUserIds = Array.from(userCheckboxes).map(cb => cb.value);

    console.log('=== DEBUG UPDATE ===');
    console.log('Selected User IDs:', selectedUserIds);
    console.log('ID Announcement:', id);

    if (!prihal || !isi || !tanggal) {
        showWarning('Peringatan', 'Harap isi semua field yang wajib diisi!');
        return;
    }

    if (!isValidDate(tanggal)) {
        showWarning('Format Salah', 'Format tanggal tidak valid. Gunakan format DD/MM/YYYY');
        return;
    }

    if (selectedUserIds.length === 0) {
        showWarning('Peringatan', 'Pilih setidaknya satu penerima pengumuman!');
        return;
    }

    // PENTING: Convert ke string dengan format yang benar
    const recipientsString = selectedUserIds.join(',');

    const announcementData = {
        title: prihal,
        content: isi,
        recipients: recipientsString, // Pastikan ini string, bukan undefined
        publish_date: formatDateForAPI(tanggal),
        is_active: status,
        active: aktif
    };

    console.log('Data update lengkap yang dikirim:', announcementData);

    showLoading('Memperbarui...', 'Sedang menyimpan perubahan');

    const result = await updateAnnouncement(id, announcementData);

    if (result.success) {
        const editModal = bootstrap.Modal.getInstance(document.getElementById('editModal'));
        if (editModal) editModal.hide();
        
        await renderTable();
        showSuccess('Berhasil!', 'Pengumuman berhasil diupdate!');
    } else {
        showError('Gagal', 'Gagal mengupdate pengumuman: ' + (result.message || 'Terjadi kesalahan'));
    }
}

async function handleSearch(e) {
    const searchTerm = e.target.value.toLowerCase();
    
    try {
        const announcements = await fetchAnnouncements();
        const filteredData = announcements.filter(item => 
            item.content.toLowerCase().includes(searchTerm) ||
            item.title.toLowerCase().includes(searchTerm) ||
            (item.recipients && getUserNamesFromIds(item.recipients).toLowerCase().includes(searchTerm))
        );
        
        await renderTable(filteredData);
    } catch (error) {
        console.error('Search Error:', error);
    }
}

async function handleStatusFilter(e) {
    const statusValue = e.target.value;
    
    try {
        const announcements = await fetchAnnouncements();
        if (statusValue === '') {
            await renderTable(announcements);
        } else {
            const filteredData = announcements.filter(item => 
                item.is_active.toString() === statusValue
            );
            await renderTable(filteredData);
        }
    } catch (error) {
        console.error('Filter Error:', error);
    }
}

// ===== INITIALIZATION =====

// ===== INITIALIZATION =====

async function initializeData() {
    try {
        showLoading('Memuat data...', 'Sedang mengambil data user dan pengumuman');
        
        // Load users terlebih dahulu
        console.log('Loading users...');
        allUsers = await fetchUsers();
        allEditUsers = [...allUsers];
        
        console.log('Users loaded:', allUsers.length, 'users');
        
        // Render checkboxes
        renderUserCheckboxes(allUsers, 'userCheckboxGrid');
        renderUserCheckboxes(allEditUsers, 'editUserCheckboxGrid');
        
        // Load announcements
        console.log('Loading announcements...');
        await renderTable();
        
        // Initialize date pickers
        initializeDatePickers();
        
        Swal.close();
        
    } catch (error) {
        console.error('Initialization Error:', error);
        Swal.close();
        showError('Error', 'Gagal memuat data awal: ' + error.message);
    }
}
function initializeDatePickers() {
    flatpickr("#tanggal", {
        dateFormat: "d/m/Y",
        defaultDate: new Date(),
        allowInput: true,
        locale: {
            firstDayOfWeek: 1,
            weekdays: {
                shorthand: ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'],
                longhand: ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu']
            },
            months: {
                shorthand: ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'],
                longhand: ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember']
            }
        }
    });

    flatpickr("#editTanggal", {
        dateFormat: "d/m/Y",
        allowInput: true,
        locale: {
            firstDayOfWeek: 1,
            weekdays: {
                shorthand: ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'],
                longhand: ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu']
            },
            months: {
                shorthand: ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'],
                longhand: ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember']
            }
        }
    });
}