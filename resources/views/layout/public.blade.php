<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    
    <!-- ✅ TAMBAHKAN: Favicon dinamis -->
    @if(isset($profile) && $profile && $profile->favicon_path)
        <link id="dynamic-favicon" rel="icon" type="image/x-icon" href="{{ asset('storage/' . $profile->favicon_path) }}">
    @else
        <link rel="icon" type="image/svg+xml" href="/vite.svg" />
    @endif
    
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    
    <!-- ✅ TAMBAHKAN: Title dinamis -->
    <title>{{ isset($profile) && $profile ? $profile->company_name . ' - Public' : 'Inotal Partners - Public' }}</title>
    
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.min.js"></script>
    <style>
        .bg-gradient-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        
        .shadow-card {
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }
        
        .shadow-card-hover {
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
        }
        
        .max-h-90vh {
            max-height: 90vh;
        }
        
        .transition-all {
            transition: all 0.3s ease;
        }
        
        .bg-gradient-region {
            background: linear-gradient(45deg, #f093fb 0%, #f5576c 100%);
        }
    </style>
</head>
<body class="bg-gray-50">
    
    <x-dashboard.nav />

    <main>
        @yield('content')
    </main>
</body>
</html>