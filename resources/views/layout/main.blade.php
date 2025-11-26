<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    
    <!-- ✅ TAMBAHKAN: Title dinamis -->
    <title>{{ isset($profile) && $profile ? $profile->app_name : 'Dashboard CRM' }}</title>
    
    <!-- ✅ TAMBAHKAN: Favicon dinamis dengan ID -->
    @if(isset($profile) && $profile && $profile->favicon_path)
        <link id="dynamic-favicon" rel="icon" type="image/x-icon" href="{{ asset('storage/' . $profile->favicon_path) }}">
    @else
        <link id="dynamic-favicon" rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    @endif
    
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    {{-- Vite --}}
    @vite(['resources/css/app.css', 'resources/js/app.jsx'])

    {{-- Di layout utama --}}
    @stack('scripts')

    <style>
        .gradient-bg {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .card-hover {
            transition: all 0.3s ease;
        }
        .card-hover:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }
        .pulse-animation {
            animation: pulse 2s infinite;
        }
        .fade-in {
            animation: fadeIn 0.8s ease-in;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .glass-effect {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        .container-expanded {
            max-width: 1400px;
        }
    </style>
</head>
<body class="bg-gray-50">
    
    <x-dashboard.nav />

    <div>
        @yield('content')
    </div>

    <x-dashboard.toast />

    <script src="{{ asset('js/geo-chart.js') }}"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js" defer></script>
    
    @if(session('error'))
    <script>
        Swal.fire({
            icon: 'error',
            title: 'Akses Ditolak',
            text: "{{ session('error') }}",
            confirmButtonColor: '#ef4444',
            confirmButtonText: 'OK',
            timer: 3000,
            timerProgressBar: true
        });
    </script>
    @endif
    
    <!-- ✅ TAMBAHKAN: Global function untuk update logo/favicon -->
    <script>
        // Fungsi global untuk update logo dan favicon dari halaman mana saja
        window.updateNavbarAssets = function(logoPath, faviconPath) {
            // Update Logo di Navbar
            if (logoPath) {
                const navbarLogo = document.getElementById('navbar-logo');
                if (navbarLogo) {
                    navbarLogo.src = `/storage/${logoPath}`;
                }
            }
            
            // Update Favicon di Browser Tab
            if (faviconPath) {
                let favicon = document.getElementById('dynamic-favicon');
                if (favicon) {
                    favicon.href = `/storage/${faviconPath}`;
                } else {
                    // Buat elemen favicon baru jika belum ada
                    favicon = document.createElement('link');
                    favicon.id = 'dynamic-favicon';
                    favicon.rel = 'icon';
                    favicon.type = 'image/x-icon';
                    favicon.href = `/storage/${faviconPath}`;
                    document.head.appendChild(favicon);
                }
            }
        };
    </script>
</body>
</html>
