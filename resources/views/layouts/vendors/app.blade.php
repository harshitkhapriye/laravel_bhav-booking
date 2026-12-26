<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Orders - Just Udhari')</title>

    <!-- Bootstrap 4.6 CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <!-- Font Awesome 6 + v4 compatibility shims -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/v4-shims.min.css">
    <!-- Select2, Toastr, SweetAlert2, Daterangepicker -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/css/select2.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/2.1.4/toastr.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-daterangepicker/3.1.0/daterangepicker.min.css">

    <style>
        body {
            background-color: #f8fafc;
            color: #1e293b;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            margin: 0;
        }
        .ju-v-header {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            height: 54px;
            background: #ffffff;
            border-bottom: 1px solid #e2e8f0;
            z-index: 1020;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 18px;
        }
        .ju-v-brand {
            display: flex;
            align-items: center;
            gap: 10px;
            text-decoration: none !important;
            color: #0f172a !important;
            font-weight: 800;
            font-size: 0.95rem;
        }
        .ju-v-logo {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            background: linear-gradient(135deg, #f97316, #ea580c);
            color: #fff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 900;
            font-size: 0.85rem;
        }
        .ju-v-sidebar {
            position: fixed;
            top: 54px;
            left: 0;
            bottom: 0;
            width: 205px;
            background: #ffffff;
            border-right: 1px solid #e2e8f0;
            padding: 14px 10px;
            z-index: 1010;
            overflow-y: auto;
        }
        .ju-v-nav a {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 9px 12px;
            border-radius: 8px;
            color: #475569;
            font-weight: 600;
            font-size: 0.88rem;
            text-decoration: none;
            margin-bottom: 4px;
        }
        .ju-v-nav a:hover {
            background: #f1f5f9;
            color: #0f172a;
        }
        .ju-v-nav a.active {
            background: #fff7ed;
            color: #c2410c;
            border: 1px solid #fed7aa;
        }
        .ju-v-main {
            margin-top: 54px;
            margin-left: 205px;
            padding: 16px;
            min-height: calc(100vh - 54px);
        }
        html.ju-embed .ju-v-header,
        html.ju-embed .ju-v-sidebar,
        html.ju-embed .ju-bc-bar {
            display: none !important;
        }
        html.ju-embed .ju-v-main {
            margin: 0 !important;
            padding: 0 !important;
        }
        @media (max-width: 991.98px) {
            .ju-v-sidebar {
                transform: translateX(-100%);
                transition: transform 0.2s ease;
            }
            .ju-v-sidebar.open {
                transform: translateX(0);
                box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
            }
            .ju-v-main {
                margin-left: 0;
            }
        }
    </style>

    @yield('stylesheet')
    @yield('css')
</head>
<body>
    <header class="ju-v-header">
        <div class="d-flex align-items-center">
            <button type="button" class="btn btn-sm btn-light d-lg-none mr-2" id="juSidebarToggle" aria-label="Toggle menu">
                <i class="fa fa-bars"></i>
            </button>
            <a href="{{ route('vendor.orders.list') }}" class="ju-v-brand">
                <span class="ju-v-logo">JU</span>
                <span>{{ config('shop.name', 'Just Udhari') }}</span>
            </a>
        </div>
        <div class="d-flex align-items-center" style="gap: 10px;">
            <a href="{{ route('bhav-booking.index') }}" class="btn btn-sm btn-outline-secondary">
                <i class="fa fa-balance-scale mr-1"></i> Bhav Booking
            </a>
            <a href="{{ route('vendor.orders.list') }}" class="btn btn-sm btn-warning text-white font-weight-bold">
                <i class="fa fa-clipboard-list mr-1"></i> Orders
            </a>
            <a href="{{ route('parties.index') }}" class="btn btn-sm btn-outline-secondary">
                <i class="fa fa-users mr-1"></i> Parties
            </a>
        </div>
    </header>

    <aside class="ju-v-sidebar" id="juVendorSidebar">
        <nav class="ju-v-nav">
            <a href="{{ route('bhav-booking.index') }}" class="{{ request()->routeIs('bhav-booking.*') ? 'active' : '' }}">
                <i class="fa fa-balance-scale"></i>
                <span>Bhav Booking</span>
            </a>
            <a href="{{ route('vendor.orders.list') }}" class="{{ request()->routeIs('vendor.orders.*') ? 'active' : '' }}">
                <i class="fa fa-shopping-bag"></i>
                <span>Orders</span>
            </a>
            <a href="{{ route('parties.index') }}" class="{{ request()->routeIs('parties.*') ? 'active' : '' }}">
                <i class="fa fa-users"></i>
                <span>Parties</span>
            </a>
            <a href="{{ route('vendor.stock_summary.index') }}" class="{{ request()->routeIs('vendor.stock_summary.*') ? 'active' : '' }}">
                <i class="fa fa-layer-group"></i>
                <span>All Stock Summary</span>
            </a>
        </nav>
    </aside>

    <main class="ju-v-main">
        @yield('content')
    </main>

    <!-- Core CDN Libraries -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/js/select2.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/2.1.4/toastr.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/moment.js/2.29.4/moment.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-daterangepicker/3.1.0/daterangepicker.min.js"></script>

    <script>
        (function ($) {
            if (!$) return;
            var token = $('meta[name="csrf-token"]').attr('content');
            if (token) {
                $.ajaxSetup({
                    headers: { 'X-CSRF-TOKEN': token }
                });
            }
            $('#juSidebarToggle').on('click', function () {
                $('#juVendorSidebar').toggleClass('open');
            });
        })(window.jQuery);
    </script>

    @yield('javascript')
</body>
</html>
