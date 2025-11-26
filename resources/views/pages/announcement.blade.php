@extends('layout.public')
@section('title','Announcement Management')

@section('content')

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Announcement Management</title>
    
    <!-- CSS Libraries -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://cdn.quilljs.com/1.3.6/quill.snow.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    
    <!-- Internal CSS -->
     <style>
        /* CSS styles tetap sama seperti sebelumnya */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f9fafb;
            color: #333;
            padding: 1rem 1.5rem;
            margin-top: 40px;
        }
        
        .management-card {
            background-color: #ffffff;
            border-radius: 0.5rem;
            box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1);
            border: 1px solid #e5e7eb;
            overflow: hidden;
            margin-top: 1rem;
        }
        
        .card-header {
            padding: 0.5rem 1.5rem;
            border-bottom: 1px solid #e5e7eb;
            background-color: #fff;
        }
        
        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
        }
        
        .page-title {
            font-size: 1.125rem;
            font-weight: 600;
            color: #111827;
            margin: 0;
        }
        
        .page-subtitle {
            font-size: 0.875rem;
            color: #6b7280;
            margin: 0.25rem 0 0 0;
        }
        
        .btn-add {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.625rem 1rem;
            background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%);
            color: white;
            border: none;
            border-radius: 0.5rem;
            font-weight: 500;
            font-size: 0.875rem;
            cursor: pointer;
            box-shadow: 0 2px 4px rgba(99, 102, 241, 0.2);
            transition: all 0.2s;
        }
        
        .btn-add:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
        }
        
        .search-filter-section {
            padding: 0.5rem 1.5rem;
            background-color: #f9fafb;
            border-bottom: 1px solid #e5e7eb;
        }
        
        .search-filter-wrapper {
            display: flex;
            flex-wrap: wrap;
            gap: 1rem;
            align-items: center;
        }
        
        .search-wrapper {
            flex: 1;
            min-width: 300px;
            position: relative;
        }
        
        .search-wrapper i {
            position: absolute;
            left: 0.75rem;
            top: 50%;
            transform: translateY(-50%);
            color: #9ca3af;
        }
        
        .search-input {
            width: 100%;
            border: 1px solid #d1d5db;
            border-radius: 0.5rem;
            padding-left: 2.5rem;
            padding-right: 0.75rem;
            padding-top: 0.625rem;
            padding-bottom: 0.625rem;
            font-size: 0.875rem;
            transition: all 0.2s;
        }
        
        .search-input:focus {
            outline: none;
            border-color: #6366f1;
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
        }
        
        .form-select {
            border: 1px solid #d1d5db;
            border-radius: 0.5rem;
            padding: 0.625rem 1rem;
            font-size: 0.875rem;
            transition: all 0.2s;
            background-color: #fff;
            cursor: pointer;
        }
        
        .form-select:focus {
            outline: none;
            border-color: #6366f1;
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
        }
        
        .table-container {
            background-color: #fff;
            overflow-x: auto;
        }
        
        .table {
            width: 100%;
            margin-bottom: 0;
            border-collapse: collapse;
        }
        
        .table thead th {
            background-color: #f9fafb;
            font-weight: 600;
            font-size: 0.75rem;
            text-transform: uppercase;
            color: #6b7280;
            padding: 1rem 1.5rem;
            border-bottom: 1px solid #e5e7eb;
            white-space: nowrap;
            text-align: left;
        }
        
        .table tbody td {
            padding: 1rem 1.5rem;
            vertical-align: middle;
            border-bottom: 1px solid #f3f4f6;
            font-size: 0.875rem;
            color: #374151;
        }
        
        .table tbody tr {
            transition: background-color 0.15s ease;
        }
        
        .table tbody tr:hover {
            background-color: #f9fafb;
        }
        
        .status-badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 500;
        }
        
        .status-active {
            background-color: #dcfce7;
            color: #16a34a;
        }
        
        .status-inactive {
            background-color: #fee2e2;
            color: #dc2626;
        }
        
        .action-buttons {
            display: flex;
            gap: 8px;
        }
        
        .action-btn {
            width: 36px;
            height: 36px;
            border: none;
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.2s ease;
            font-size: 14px;
        }
        
        .btn-view {
            background-color: #dcfce7;
            color: #16a34a;
        }
        
        .btn-view:hover {
            background-color: #bbf7d0;
        }
        
        .btn-edit {
            background-color: #dbeafe;
            color: #2563eb;
        }
        
        .btn-edit:hover {
            background-color: #bfdbfe;
        }
        
        .btn-delete {
            background-color: #fee2e2;
            color: #dc2626;
        }
        
        .btn-delete:hover {
            background-color: #fecaca;
        }
        
        .pagination-wrapper {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem 1.5rem;
            border-top: 1px solid #e5e7eb;
            background-color: #f9fafb;
        }
        
        .pagination-info {
            color: #6b7280;
            font-size: 0.875rem;
        }
        
        .pagination {
            display: flex;
            gap: 0.25rem;
            margin: 0;
            list-style: none;
        }
        
        .page-item {
            list-style: none;
        }
        
        .page-link {
            padding: 0.5rem 0.875rem;
            border: 1px solid #d1d5db;
            border-radius: 0.375rem;
            color: #6b7280;
            text-decoration: none;
            font-size: 0.875rem;
            transition: all 0.15s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            min-width: 36px;
        }
        
        .page-link:hover {
            background-color: #f3f4f6;
            border-color: #6366f1;
            color: #6366f1;
        }
        
        .page-item.active .page-link {
            background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%);
            border-color: #6366f1;
            color: white;
        }
        
        .page-item.disabled .page-link {
            opacity: 0.5;
            cursor: not-allowed;
            pointer-events: none;
        }
        
        /* Modal Styles - Diperbesar */
        .modal-xl-custom {
            max-width: 1200px;
        }
        
        .modal-header {
            background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%);
            color: white;
            border-bottom: none;
            padding: 20px 30px;
            position: relative;
        }
        
        .modal-title {
            font-weight: 600;
            font-size: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .modal-title i {
            font-size: 22px;
        }
        
        .btn-close {
            filter: invert(1);
            font-size: 16px;
        }
        
        .modal-body {
            padding: 0;
            max-height: 70vh;
            overflow-y: auto;
        }
        
        .form-container {
            padding: 30px;
        }
        
        .form-section {
            margin-bottom: 25px;
            background-color: #fff;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            border: 1px solid #e8e8e8;
        }
        
        .form-section-title {
            font-size: 17px;
            font-weight: 600;
            margin-bottom: 20px;
            color: #6366f1;
            display: flex;
            align-items: center;
            gap: 10px;
            padding-bottom: 12px;
            border-bottom: 2px solid #e8e8e8;
        }
        
        .form-section-title i {
            font-size: 18px;
        }
        
        .form-label {
            font-weight: 500;
            margin-bottom: 10px;
            color: #555;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .required::after {
            content: " *";
            color: #dc2626;
        }
        
        .form-control, .form-select {
            padding: 12px 16px;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.2s;
        }
        
        .form-control:focus, .form-select:focus {
            outline: none;
            border-color: #6366f1;
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
        }
        
        .form-control::placeholder {
            color: #9ca3af;
            font-style: italic;
        }
        
        .modal-footer {
            padding: 20px 30px;
            border-top: 1px solid #e8e8e8;
            background-color: #fafafa;
        }
        
        .btn-secondary {
            background-color: #f5f5f5;
            color: #666;
            border: 1px solid #e0e0e0;
            padding: 12px 24px;
            border-radius: 8px;
            font-weight: 500;
            font-size: 14px;
        }
        
        .btn-secondary:hover {
            background-color: #e8e8e8;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%);
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 8px;
            font-weight: 500;
            font-size: 14px;
        }
        
        .btn-primary:hover {
            background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);
        }

        .isi-pengumuman {
            max-width: 400px;
            color: #4b5563;
            line-height: 1.5;
        }

        /* Gaya form yang disesuaikan */
        .form-placeholder {
            color: #9ca3af;
            font-style: italic;
        }
        
        .form-field {
            margin-bottom: 20px;
        }
        
        .form-row {
            display: flex;
            flex-wrap: wrap;
            margin: 0 -15px;
        }
        
        .form-col {
            flex: 1;
            min-width: 350px;
            padding: 0 15px;
        }
        
        /* Gaya untuk rich text editor - Diperbesar */
        .ql-container {
            border-bottom-left-radius: 8px;
            border-bottom-right-radius: 8px;
            font-size: 14px;
            height: 250px;
        }
        
        .ql-toolbar {
            border-top-left-radius: 8px;
            border-top-right-radius: 8px;
        }
        
        .editor-container {
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            width: 100%;
        }
        
        .editor-container:focus-within {
            border-color: #6366f1;
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
        }
        
        .empty-section {
            background-color: #f9fafb;
            border: 1px dashed #d1d5db;
            border-radius: 8px;
            padding: 20px;
            text-align: center;
            color: #6b7280;
            font-style: italic;
        }

        /* Gaya untuk checkbox multiple yang lebih profesional */
        .checkbox-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 12px;
            margin-top: 10px;
            max-height: 300px;
            overflow-y: auto;
            padding: 10px;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            background-color: #fafafa;
        }
        
        .checkbox-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px;
            border: 1px solid #e5e7eb;
            border-radius: 6px;
            transition: all 0.2s;
            background-color: white;
        }
        
        .checkbox-item:hover {
            border-color: #6366f1;
            background-color: #f0f4ff;
        }
        
        .checkbox-item input[type="checkbox"] {
            width: 18px;
            height: 18px;
            cursor: pointer;
        }
        
        .checkbox-item label {
            margin: 0;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
            color: #374151;
        }

        /* Gaya untuk garis pemisah */
        .divider {
            height: 1px;
            background-color: #e5e7eb;
            margin: 20px 0;
            width: 100%;
        }

        /* Gaya untuk form yang lebih lebar */
        .wide-field {
            width: 100%;
        }

        /* Modal Detail - Diperbaiki */
        .detail-content {
            padding: 30px;
        }
        
        .detail-section {
            margin-bottom: 25px;
            background-color: #fff;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            border: 1px solid #e8e8e8;
        }
        
        .detail-section-title {
            font-size: 17px;
            font-weight: 600;
            margin-bottom: 20px;
            color: #6366f1;
            display: flex;
            align-items: center;
            gap: 10px;
            padding-bottom: 12px;
            border-bottom: 2px solid #e8e8e8;
        }
        
        .detail-section-title i {
            font-size: 18px;
        }
        
        .detail-item {
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .detail-label {
            font-weight: 600;
            color: #6366f1;
            margin-bottom: 5px;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .detail-value {
            color: #374151;
            font-size: 14px;
            line-height: 1.5;
            padding-left: 26px;
        }
        
        .detail-value.rich-text {
            border: 1px solid #e8e8e8;
            border-radius: 8px;
            padding: 15px;
            background-color: #fafafa;
            min-height: 100px;
        }

        /* Gaya untuk search user */
        .user-search-container {
            margin-bottom: 15px;
        }

        .user-search-input {
            width: 100%;
            padding: 10px 15px;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
        }

        .user-search-input:focus {
            outline: none;
            border-color: #6366f1;
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
        }

        .select-all-container {
            margin-bottom: 10px;
            padding: 10px;
            background-color: #f8f9fa;
            border-radius: 6px;
            border: 1px solid #e9ecef;
        }

        .users-count {
            font-size: 12px;
            color: #6b7280;
            margin-top: 5px;
            font-style: italic;
        }

        @media (max-width: 1200px) {
            .modal-xl-custom {
                max-width: 95%;
                margin: 1rem auto;
            }
        }

        @media (max-width: 768px) {
            .header-content {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .search-filter-wrapper {
                flex-direction: column;
                align-items: stretch;
            }
            
            .search-wrapper {
                min-width: 100%;
            }
            
            .form-col {
                min-width: 100%;
            }
            
            .modal-body {
                max-height: 70vh;
            }
            
            .checkbox-grid {
                grid-template-columns: 1fr;
            }
            
            .form-container {
                padding: 20px;
            }
            
            .detail-content {
                padding: 20px;
            }
        }
    </style>
    
    <!-- CSRF Token -->
    <meta name="csrf-token" content="{{ csrf_token() }}">
</head>
<body>
    
    <!-- Management Card -->
    <div class="management-card">
        
        <!-- Card Header -->
        <div class="card-header">
            
            <div class="header-content">
                

                <div>
                    <h3 class="page-title">Announcement Management</h3>
                    <p class="page-subtitle">Kelola data pengumuman dan informasinya</p>
                </div>
                
                <!-- Action Button -->
                <div>
                    <button class="btn-add" data-bs-toggle="modal" data-bs-target="#addModal">
                        <i class="fas fa-plus"></i>
                        <span>Tambah Pengumuman</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Search and Filter Section -->
        <div class="search-filter-section">
            <div class="search-filter-wrapper">
                <!-- Search Input -->
                <div class="search-wrapper">
                    <i class="fas fa-search"></i>
                    <input type="text" 
                        class="search-input"
                        placeholder="Cari isi pengumuman, prihal, atau penerima..."
                        id="searchInput">
                </div>

                <!-- Filter Status -->
                <select class="form-select" id="statusFilter">
                    <option value="">Semua Status</option>
                    <option value="1">Aktif</option>
                    <option value="0">Nonaktif</option>
                </select>
            </div>
        </div>

        <!-- Table -->
        <div class="table-container">
            <table class="table">
                <thead>
                    <tr>
                        <th>NO</th>
                        <th>TANGGAL</th>
                        <th>ISI PENGUMUMAN</th>
                        <th>PRIHAL</th>
                        <th>KEPADA</th>
                        <th>STATUS</th>
                        <th>AKTIF</th>
                        <th>ACTION</th>
                    </tr>
                </thead>
                <tbody id="pengumumanTableBody">
                    <!-- Data akan diisi oleh JavaScript -->
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div class="pagination-wrapper">
            <div class="pagination-info" id="paginationInfo">
                Menampilkan 0 sampai 0 dari 0 hasil
            </div>
            <ul class="pagination">
                <li class="page-item disabled">
                    <a class="page-link" href="#">
                        <i class="fas fa-chevron-left"></i>
                    </a>
                </li>
                <li class="page-item active">
                    <a class="page-link" href="#">1</a>
                </li>
                <li class="page-item">
                    <a class="page-link" href="#">
                        <i class="fas fa-chevron-right"></i>
                    </a>
                </li>
            </ul>
        </div>
    </div>

    <!-- Add Modal -->
    <div class="modal fade" id="addModal" tabindex="-1">
        <div class="modal-dialog modal-xl-custom">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-bullhorn"></i>
                        Tambah Pengumuman Baru
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="form-container">
                        <form id="addForm">
                            <div class="form-row">
                                <!-- Kolom Kiri - Informasi Dasar -->
                                <div class="form-col">
                                    <div class="form-section">
                                        <h6 class="form-section-title">
                                            <i class="fas fa-info-circle"></i>
                                            Informasi Dasar
                                        </h6>
                                        <div class="form-field">
                                            <label class="form-label required">
                                                <i class="fas fa-heading"></i>
                                                Prihal
                                            </label>
                                            <input type="text" class="form-control wide-field" id="prihal" placeholder="Masukkan prihal pengumuman" required>
                                        </div>
                                        <div class="form-field">
                                            <label class="form-label required">
                                                <i class="fas fa-align-left"></i>
                                                Isi Pengumuman
                                            </label>
                                            <div class="editor-container">
                                                <div id="isiEditor"></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Kolom Kanan - Penerima, Tanggal & Status -->
                                <div class="form-col">
                                    <div class="form-section">
                                        <h6 class="form-section-title">
                                            <i class="fas fa-users"></i>
                                            Penerima
                                        </h6>
                                        <div class="form-field">
                                            <label class="form-label required">
                                                <i class="fas fa-user-check"></i>
                                                Kepada
                                            </label>
                                            
                                            <!-- Search User -->
                                            <div class="user-search-container">
                                                <input type="text" 
                                                    class="user-search-input" 
                                                    id="userSearch"
                                                    placeholder="Cari user..."
                                                    onkeyup="filterUsers()">
                                            </div>

                                            <!-- Select All -->
                                            <div class="select-all-container">
                                                <div class="checkbox-item">
                                                    <input type="checkbox" id="selectAllUsers" onchange="toggleAllUsers()">
                                                    <label for="selectAllUsers"><strong>Pilih Semua User</strong></label>
                                                </div>
                                                <div class="users-count" id="usersCount">Memuat data user...</div>
                                            </div>

                                            <!-- User Checkbox Grid -->
                                            <div class="checkbox-grid" id="userCheckboxGrid">
                                                <div class="empty-section">
                                                    <i class="fas fa-spinner fa-spin"></i>
                                                    <p>Memuat data user...</p>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="divider"></div>

                                        <div class="form-field">
                                            <label class="form-label required">
                                                <i class="fas fa-calendar-day"></i>
                                                Tanggal
                                            </label>
                                            <input type="text" class="form-control" id="tanggal" placeholder="DD/MM/YYYY" required>
                                            <small class="text-muted">Format: DD/MM/YYYY</small>
                                        </div>

                                        <div class="divider"></div>

                                        <div class="form-row">
                                            <div class="form-col">
                                                <div class="form-field">
                                                    <label class="form-label">
                                                        <i class="fas fa-circle"></i>
                                                        Status
                                                    </label>
                                                    <select class="form-select" id="status">
                                                        <option value="1">Aktif</option>
                                                        <option value="0">Nonaktif</option>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="form-col">
                                                <div class="form-field">
                                                    <label class="form-label">
                                                        <i class="fas fa-power-off"></i>
                                                        Aktif
                                                    </label>
                                                    <select class="form-select" id="aktif">
                                                        <option value="1">Aktif</option>
                                                        <option value="0">Nonaktif</option>
                                                    </select>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-primary" id="saveBtn">Simpan</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Modal -->
    <div class="modal fade" id="editModal" tabindex="-1">
        <div class="modal-dialog modal-xl-custom">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-edit"></i>
                        Edit Pengumuman
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="form-container">
                        <form id="editForm">
                            <input type="hidden" id="editId">
                            <div class="form-row">
                                <!-- Kolom Kiri - Informasi Dasar -->
                                <div class="form-col">
                                    <div class="form-section">
                                        <h6 class="form-section-title">
                                            <i class="fas fa-info-circle"></i>
                                            Informasi Dasar
                                        </h6>
                                        <div class="form-field">
                                            <label class="form-label required">
                                                <i class="fas fa-heading"></i>
                                                Prihal
                                            </label>
                                            <input type="text" class="form-control wide-field" id="editPrihal" required>
                                        </div>
                                        <div class="form-field">
                                            <label class="form-label required">
                                                <i class="fas fa-align-left"></i>
                                                Isi Pengumuman
                                            </label>
                                            <div class="editor-container">
                                                <div id="editIsiEditor"></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Kolom Kanan - Penerima, Tanggal & Status -->
                                <div class="form-col">
                                    <div class="form-section">
                                        <h6 class="form-section-title">
                                            <i class="fas fa-users"></i>
                                            Penerima
                                        </h6>
                                        <div class="form-field">
                                            <label class="form-label required">
                                                <i class="fas fa-user-check"></i>
                                                Kepada
                                            </label>
                                            
                                            <!-- Search User -->
                                            <div class="user-search-container">
                                                <input type="text" 
                                                    class="user-search-input" 
                                                    id="editUserSearch"
                                                    placeholder="Cari user..."
                                                    onkeyup="filterEditUsers()">
                                            </div>

                                            <!-- Select All -->
                                            <div class="select-all-container">
                                                <div class="checkbox-item">
                                                    <input type="checkbox" id="editSelectAllUsers" onchange="toggleAllEditUsers()">
                                                    <label for="editSelectAllUsers"><strong>Pilih Semua User</strong></label>
                                                </div>
                                                <div class="users-count" id="editUsersCount">Memuat data user...</div>
                                            </div>

                                            <!-- User Checkbox Grid -->
                                            <div class="checkbox-grid" id="editUserCheckboxGrid">
                                                <div class="empty-section">
                                                    <i class="fas fa-spinner fa-spin"></i>
                                                    <p>Memuat data user...</p>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="divider"></div>

                                        <div class="form-field">
                                            <label class="form-label required">
                                                <i class="fas fa-calendar-day"></i>
                                                Tanggal
                                            </label>
                                            <input type="text" class="form-control" id="editTanggal" placeholder="DD/MM/YYYY" required>
                                            <small class="text-muted">Format: DD/MM/YYYY</small>
                                        </div>

                                        <div class="divider"></div>

                                        <div class="form-row">
                                            <div class="form-col">
                                                <div class="form-field">
                                                    <label class="form-label">
                                                        <i class="fas fa-circle"></i>
                                                        Status
                                                    </label>
                                                    <select class="form-select" id="editStatus">
                                                        <option value="1">Aktif</option>
                                                        <option value="0">Nonaktif</option>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="form-col">
                                                <div class="form-field">
                                                    <label class="form-label">
                                                        <i class="fas fa-power-off"></i>
                                                        Aktif
                                                    </label>
                                                    <select class="form-select" id="editAktif">
                                                        <option value="1">Aktif</option>
                                                        <option value="0">Nonaktif</option>
                                                    </select>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-primary" id="updateBtn">Simpan Perubahan</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Detail Modal -->
    <div class="modal fade" id="detailModal" tabindex="-1">
        <div class="modal-dialog modal-xl-custom">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-eye"></i>
                        Detail Pengumuman
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="detail-content">
                        <div class="form-row">
                            <!-- Kolom Kiri - Informasi Dasar -->
                            <div class="form-col">
                                <div class="detail-section">
                                    <h6 class="detail-section-title">
                                        <i class="fas fa-info-circle"></i>
                                        Informasi Dasar
                                    </h6>
                                    <div class="detail-item">
                                        <div class="detail-label">
                                            <i class="fas fa-heading"></i>
                                            Prihal
                                        </div>
                                        <div class="detail-value" id="detailPrihal">-</div>
                                    </div>
                                    <div class="detail-item">
                                        <div class="detail-label">
                                            <i class="fas fa-align-left"></i>
                                            Isi Pengumuman
                                        </div>
                                        <div class="detail-value rich-text" id="detailIsi">-</div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Kolom Kanan - Penerima, Tanggal & Status -->
                            <div class="form-col">
                                <div class="detail-section">
                                    <h6 class="detail-section-title">
                                        <i class="fas fa-users"></i>
                                        Penerima
                                    </h6>
                                    <div class="detail-item">
                                        <div class="detail-label">
                                            <i class="fas fa-user-check"></i>
                                            Kepada
                                        </div>
                                        <div class="detail-value" id="detailKepada">-</div>
                                    </div>

                                    <div class="divider"></div>

                                    <div class="detail-item">
                                        <div class="detail-label">
                                            <i class="fas fa-calendar-day"></i>
                                            Tanggal
                                        </div>
                                        <div class="detail-value" id="detailTanggal">-</div>
                                    </div>

                                    <div class="divider"></div>

                                    <div class="form-row">
                                        <div class="form-col">
                                            <div class="detail-item">
                                                <div class="detail-label">
                                                    <i class="fas fa-circle"></i>
                                                    Status
                                                </div>
                                                <div class="detail-value" id="detailStatus">-</div>
                                            </div>
                                        </div>
                                        <div class="form-col">
                                            <div class="detail-item">
                                                <div class="detail-label">
                                                    <i class="fas fa-power-off"></i>
                                                    Aktif
                                                </div>
                                                <div class="detail-value" id="detailAktif">-</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <!-- JavaScript Libraries -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.quilljs.com/1.3.6/quill.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    
    
    
</body>
</html>
@push('scripts')
<script src="{{ asset('js/pengumuman.js') }}"></script>
@endpush


@endsection






