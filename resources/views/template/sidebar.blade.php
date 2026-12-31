@php
use Illuminate\Support\Facades\Auth;

$user = Auth::user();

/*
|-------------------------------------------------
| FIX ROLE STABLE (TIDAK BERUBAH LAGI)
|-------------------------------------------------
*/
$role = $user?->role;

/*
|-------------------------------------------------
| DASHBOARD MAP
|-------------------------------------------------
*/
$dashboard_url = match($role) {
'planner' => route('planner.dashboard'),
'monitoring' => route('monitoring.dashboard'),
'manager' => route('manager.dashboard'),
'sales' => route('sales.dashboard'),
'spvplanner' => route('spvplanner.dashboard'),
'spvmonitoring' => route('spvmonitoring.dashboard'),
'cmd' => route('cmd.dashboard'),
'jess' => route('jess.dashboard'),
'developer' => route('developer.dashboard'),
'admin_pasuruan' => route('pasuruan.admin'),
'kota_import' => route('kota.dashboard'),
'principle' => route('principle.index'), // BARU
default => url('/dashboard'),
};

/*
|-------------------------------------------------
| ACTIVE MENU HELPER
|-------------------------------------------------
*/
$currentRoute = request()->route()?->getName() ?? '';
@endphp
<link rel="stylesheet" href="{{ asset('css/app-font.css') }}">
<div class="sidebar">

    <div class="logo">
        <img src="https://yt3.ggpht.com/a/AATXAJzSu0_dWz3o0wVQBeVNEvS90WOnkRTh678MpQ=s900-c-k-c0xffffffff-no-rj-mo"
            alt="Logo"
            class="logo-img">

        <span>LOGISTIK SYSTEM</span>
    </div>
    <ul class="menu">

        {{-- ================= DASHBOARD ================= --}}
        {{-- ================= DASHBOARD ================= --}}
        @if(!in_array($role, ['sales', 'manager', 'principle']))
        <li>
            <a href="{{ $dashboard_url }}" class="{{ request()->is('dashboard') ? 'active' : '' }}">
                📊 Dashboard
            </a>
        </li>
        @endif
        {{-- ================= DASHBOARD UNIT (dropdown) ================= --}}
        @if(in_array($role, ['sales', 'manager', 'spvplanner', 'spvmonitoring', 'planner', 'monitoring', 'admin_pasuruan', 'developer']))
        @php
        $unitAktif = request()->routeIs('planner.inputAwal', 'ringkasan.unitCustomer', 'pasuruan.ringkasan', 'planner.analisaLoading');
        $ruteRingkasan = $role === 'admin_pasuruan' ? 'pasuruan.ringkasan' : 'ringkasan.unitCustomer';
        @endphp
        <li>
            <a href="javascript:void(0)"
                onclick="toggleSubmenu('unitSubmenu', this)"
                class="submenu-toggle {{ $unitAktif ? 'active' : '' }}">
                <span>📊 Dashboard Unit</span>
                <i class="arrow {{ $unitAktif ? 'open' : '' }}">▾</i>
            </a>

            <ul class="submenu" id="unitSubmenu" style="display: {{ $unitAktif ? 'block' : 'none' }};">
                {{-- 1. Posisi unit --}}
                <li>
                    <a href="{{ route('planner.inputAwal') }}"
                        class="{{ request()->routeIs('planner.inputAwal') ? 'active' : '' }}">
                        📝 Posisi Unit
                    </a>
                </li>

                {{-- 2. Analisa gudang: sales tidak boleh lihat --}}
                @if($role !== 'sales')
                <li>
                    <a href="{{ route('planner.analisaLoading') }}"
                        class="{{ request()->routeIs('planner.analisaLoading') ? 'active' : '' }}">
                        📈 Analisa Gudang
                    </a>
                </li>
                @endif

                {{-- 3. Ringkasan unit --}}
                <li>
                    <a href="{{ route($ruteRingkasan) }}"
                        class="{{ request()->routeIs($ruteRingkasan) ? 'active' : '' }}">
                        🚛 Ringkasan Unit ke Customer
                    </a>
                </li>
            </ul>
        </li>
        @endif
        {{-- ================= PLANNER ================= --}}
        @if($role === 'planner' || $role === 'developer')




        <li><a href="{{ url('/datalogistik') }}">📋 Full Data Logistik Jakarta</a></li>
       <li><a href="{{ route('planner.datalogistik') }}">📦 Data Planner</a></li>

<li>
    <a href="{{ route('do.index') }}" class="{{ request()->routeIs('do.*') ? 'active' : '' }}">
        ✅ Approve Document
    </a>
</li>

        <li><a href="{{ route('planner.sla.ontime') }}">✅ Sudah Tiba Gudang</a></li>
        <li><a href="{{ route('planner.sla.delay') }}">❌ Belum Tiba Gudang</a></li>
        <li><a href="{{ route('armada') }}">🚚 Armada Ready</a></li>
        <!-- <li><a href="{{ route('armada.delay') }}">🚚 Armada delay</a></li> -->
        <li><a href="{{ route('planner.belum_armada') }}">⏳ Belum Armada</a></li>

        @endif

        {{-- ================= SPV PLANNER ================= --}}
        @if($role === 'spvplanner' || $role === 'developer')

        <li>
            <a href="{{ route('spvplanner.gabungan.dashboard') }}"
                class="{{ request()->routeIs('spvplanner.gabungan.*') || request()->routeIs('spvplanner.dashboard*') ? 'active' : '' }}">
                <span>📊 Dashboard Gabungan</span>
            </a>
        </li>

        <li>
            <a href="{{ route('spvplanner.tarif.index') }}"
                class="{{ request()->routeIs('spvplanner.tarif.*') ? 'active' : '' }}">
                <span>💰 Tarif Pengiriman</span>
            </a>
        </li>

        <li>
            <a href="{{ route('spvplanner.tujuan.index') }}"
                class="{{ request()->routeIs('spvplanner.tujuan.*') ? 'active' : '' }}">
                <span>📍 Tujuan Filter</span>
            </a>
        </li>

        <li>
            <a href="javascript:void(0)"
                onclick="toggleSubmenu('dataLogistikSubmenu', this)"
                class="submenu-toggle {{ request()->routeIs('spvplanner.data*') ? 'active' : '' }}">
                <span>📋 Data Logistik</span>
                <i class="arrow {{ request()->routeIs('spvplanner.data*') ? 'open' : '' }}">▾</i>
            </a>

            <ul class="submenu" id="dataLogistikSubmenu"
                style="display: {{ request()->routeIs('spvplanner.data*') ? 'block' : 'none' }};">
                <li><a href="{{ route('spvplanner.full.data.logistik') }}">📋 Full Data Logistik Jakarta</a></li>
                <li>
                    <a href="{{ route('spvplanner.data.pasuruan') }}"
                        class="{{ request()->routeIs('spvplanner.data.pasuruan') ? 'active' : '' }}">
                        🏭 Full Data Logistik Pasuruan
                    </a>
                </li>
            </ul>
        </li>

        <li>
            <a href="{{ route('spvplanner.datalogistik', request()->query()) }}">
                🗂️ Data Planner
            </a>
        </li>

        <li>
            <a href="{{ route('spvplanner.sla.ontime', request()->query()) }}">
                ✅ Sudah Tiba Di Gudang
            </a>
        </li>

        <li>
            <a href="{{ route('spvplanner.sla.delay', request()->query()) }}">
                ❌ Belum Tiba Di Gudang
            </a>
        </li>

        <li>
            <a href="{{ route('spvplanner.armada', request()->query()) }}">
                🚚 Sudah Dapat Armada
            </a>
        </li>

        <li>
            <a href="{{ route('spvplanner.belum.armada', request()->query()) }}">
                ⏳ Belum Dapat Armada
            </a>
        </li>
        <li>
            <a href="{{ route('spvplanner.kpi.planner') }}"
                class="{{ request()->routeIs('spvplanner.kpi.planner') ? 'active' : '' }}">
                🎯 KPI Planner
            </a>
        </li>
        <li>
            <a href="{{ route('spvplanner.kpi.monitoring') }}"
                class="{{ request()->routeIs('spvplanner.kpi.monitoring') ? 'active' : '' }}">
                🎯 KPI Monitoring
            </a>
        </li>


        <li>
            <a href="{{ route('users.index') }}" class="{{ request()->routeIs('users.*') ? 'active' : '' }}">
                👤 Kelola User
            </a>
        </li>



        @endif

        {{-- ================= MONITORING ================= --}}
        @if($role === 'monitoring' || $role === 'developer')





        <li><a href="{{ url('/datalogistik') }}">📋 Full Data Logistik Jakarta</a></li>
        <li><a href="{{ route('monitoring.datalogistik') }}">🚚 Data Monitoring</a></li>
        <li><a href="{{ route('monitoring.sla.ontime') }}">✅ Customer On Time</a></li>
        <li><a href="{{ route('monitoring.sla.delay') }}">❌ Customer Delay</a></li>
        <li><a href="{{ route('monitoring.intransit') }}"
                class="{{ request()->routeIs('monitoring.intransit') ? 'active' : '' }}">
                <i class="fa-solid fa-truck-fast"></i>
                <span>In Transit</span>
            </a></li>
        <li><a href="{{ route('monitoring.bongkar.ontime') }}">📦 Bongkar On Time</a></li>
        <li><a href="{{ route('monitoring.bongkar.delay') }}">📦 Bongkar Delay</a></li>
        <li><a href="{{ route('monitoring.summary.area') }}">🌍 Summary Area</a></li>

        @endif

        {{-- ================= SPV MONITORING ================= --}}
        @if($role === 'spvmonitoring' || $role === 'developer')




        <li>
            <a href="javascript:void(0)"
                onclick="toggleSubmenu('dashboardSubmenu', this)"
                class="submenu-toggle {{ request()->routeIs('spvmonitoring.dashboard*') ? 'active' : '' }}">
                <span>📊 Dashboard</span>
                <i class="arrow {{ request()->routeIs('spvmonitoring.dashboard*') ? 'open' : '' }}">▾</i>
            </a>

            <ul class="submenu" id="dashboardSubmenu"
                style="display: {{ request()->routeIs('spvmonitoring.dashboard*') ? 'block' : 'none' }};">


                <li>
                    <a href="{{ route('spvmonitoring.gabungan.dashboard') }}"
                        class="{{ request()->routeIs('spvmonitoring.gabungan.*') ? 'active' : '' }}">
                        📊 Dashboard Gabungan
                    </a>
                </li>

            </ul>
        </li>

        <li class="nav-item">
            <a href="{{ route('spvmonitoring.tujuan.index') }}"
                class="{{ request()->routeIs('spvmonitoring.tujuan.*') ? 'active' : '' }}">
                <span>📍 Tujuan Filter</span>
            </a>
        </li>
        <li>
            <a href="javascript:void(0)"
                onclick="toggleSubmenu('dataLogistikSubmenu', this)"
                class="submenu-toggle {{ request()->routeIs('spvmonitoring.data*') ? 'active' : '' }}">
                <span>📋 Data Logistik</span>
                <i class="arrow {{ request()->routeIs('spvmonitoring.data*') ? 'open' : '' }}">▾</i>
            </a>

            <ul class="submenu" id="dataLogistikSubmenu"
                style="display: {{ request()->routeIs('spvmonitoring.data*') ? 'block' : 'none' }};">

                <li>
                    <a href="{{ url('/datalogistik') . '?' . http_build_query(request()->query()) }}">
                        📦 Full Data Logistik Jakarta
                    </a>
                </li>

                <li>
                    <a href="{{ route('spvmonitoring.data.pasuruan') }}"
                        class="{{ request()->routeIs('spvmonitoring.data.pasuruan') ? 'active' : '' }}">
                        🏭 Full Data Logistik Pasuruan
                    </a>
                </li>

            </ul>
        </li>
        <li> <a href="{{ route('spvmonitoring.datalogistik', request()->query()) }}"> 📦 Data Monitoring </a> </li>
        <li> <a href="{{ route('spvmonitoring.sla.ontime', request()->query()) }}"> ✅ SLA Tiba Ontime </a> </li>
        <li> <a href="{{ route('spvmonitoring.sla.delay', request()->query()) }}"> ❌ SLA Tiba Delay </a> </li>
        <li> <a href="{{ route('spvmonitoring.bongkar.ontime', request()->query()) }}"> 📥 Bongkar Ontime </a> </li>
        <li> <a href="{{ route('spvmonitoring.bongkar.delay', request()->query()) }}"> 🚨 Bongkar Delay </a> </li>
        <li> <a href="{{ route('spvmonitoring.summary.area', request()->query()) }}"> 🌍 Summary Area </a> </li>
        <li>
            <a href="{{ route('spvmonitoring.kpi.planner') }}"
                class="{{ request()->routeIs('spvmonitoring.kpi.planner') ? 'active' : '' }}">
                🎯 KPI Planner
            </a>
        </li>
        <li>
            <a href="{{ route('spvmonitoring.kpi.monitoring') }}"
                class="{{ request()->routeIs('spvmonitoring.kpi.monitoring') ? 'active' : '' }}">
                🎯 KPI Monitoring
            </a>
        </li>
        <li>
            <a href="{{ route('users.index') }}" class="{{ request()->routeIs('users.*') ? 'active' : '' }}">
                👤 Kelola User
            </a>
        </li>

        @endif

        {{-- ================= MANAGER ================= --}}
        {{-- ================= MANAGER ================= --}}
        @if($role === 'manager' || $role === 'developer')



        {{-- DASHBOARD DROPDOWN --}}
        <li>

        <li>
            <a href="{{ route('gabungan.dashboard') }}">📊 Dashboard Gabungan</a>
        </li>


        {{-- DATA LOGISTIK DROPDOWN --}}
        <li>
            <a href="javascript:void(0)"
                onclick="toggleSubmenu('dataLogistikSubmenu', this)"
                class="submenu-toggle {{ request()->routeIs('manager.data.pasuruan') || request()->is('datalogistik') ? 'active' : '' }}">
                <span>📋 Data Logistik</span>
                <i class="arrow {{ request()->routeIs('manager.data.pasuruan') || request()->is('datalogistik') ? 'open' : '' }}">▾</i>
            </a>

            <ul class="submenu" id="dataLogistikSubmenu"
                style="display: {{ request()->routeIs('manager.data.pasuruan') || request()->is('datalogistik') ? 'block' : 'none' }};">
                <li>
                    <a href="{{ url('/datalogistik') }}" class="{{ request()->is('datalogistik') ? 'active' : '' }}">
                        🏢 Full Data Logistik jakarta
                    </a>
                </li>
                <li>
                    <a href="{{ route('manager.data.pasuruan') }}" class="{{ request()->routeIs('manager.data.pasuruan') ? 'active' : '' }}">
                        🏭 Full Data Logistik Pasuruan
                    </a>
                </li>
            </ul>
        </li>

        <li>
            <a href="{{ route('manager.gudang.ontime') }}">
                🏭 Sudah Tiba Di Gudang
            </a>
        </li>

        <li>
            <a href="{{ route('manager.gudang.delay') }}">
                🚨 Belum Tiba Di Gudang
            </a>
        </li>

        <li>
            <a href="{{ route('manager.customer.ontime') }}">
                🚚 Customer Ontime
            </a>
        </li>

        <li>
            <a href="{{ route('manager.customer.delay') }}">
                ⚠️ Customer Delay
            </a>
        </li>

        <li>
            <a href="{{ route('manager.bongkar.ontime') }}">
                📦 Bongkar Ontime
            </a>
        </li>

        <li>
            <a href="{{ route('manager.bongkar.delay') }}">
                ⏳ Bongkar Delay
            </a>
        </li>

        <li>
            <a href="{{ route('manager.summary.area') }}">
                🗺️ Summary Area
            </a>
        </li>

        <li>
            <a href="{{ route('manager.summary.total') }}">
                📑 Summary Total
            </a>
        </li>



        <li>
            <a href="{{ route('users.index') }}">
                👤 View Users
            </a>
        </li>

        @endif


        {{-- ================= MANAGER ================= --}}
        @if($role === 'cmd' || $role === 'developer')

        <a href="{{ url('/datalogistik') }}">📋 Full Data Logistik Jakarta</a>

        <a href="{{ route('cmd.gudang.ontime') }}">
            🏭 Gudang Ontime
        </a>

        <a href="{{ route('cmd.gudang.delay') }}">
            🚨 Gudang Delay
        </a>

        <a href="{{ route('cmd.customer.ontime') }}">
            🚚 Customer Ontime
        </a>

        <a href="{{ route('cmd.customer.delay') }}">
            ⚠️ Customer Delay
        </a>

        <a href="{{ route('cmd.bongkar.ontime') }}">
            📦 Bongkar Ontime
        </a>

        <a href="{{ route('cmd.bongkar.delay') }}">
            ⏳ Bongkar Delay
        </a>

        <a href="{{ route('cmd.summary.area') }}">
            🗺️ Summary Area
        </a>

        <a href="{{ route('cmd.summary.total') }}">
            📑 Summary Total
        </a>


        <a href="{{ url('/storage') }}">
            🗄 Storage Archive
        </a>
        <li>
            <a href="{{ route('users.index') }}">
                👤 View Users
            </a>
        </li>




        @endif

        @if($role === 'sales' || $role === 'developer')

        <li>
            <a href="{{ route('sales.gabungan.dashboard') }}"
                class="{{ request()->routeIs('sales.gabungan.*') ? 'active' : '' }}">
                📊 Dashboard Gabungan
            </a>
        </li>

        <li>
            <a href="javascript:void(0)"
                onclick="toggleSubmenu('dataLogistikSubmenu', this)"
                class="submenu-toggle {{ request()->routeIs('sales.logistik*') || request()->routeIs('sales.data*') ? 'active' : '' }}">
                <span>📋 Data Logistik</span>
                <i class="arrow {{ request()->routeIs('sales.logistik*') || request()->routeIs('sales.data*') ? 'open' : '' }}">▾</i>
            </a>

            <ul class="submenu" id="dataLogistikSubmenu"
                style="display: {{ request()->routeIs('sales.logistik*') || request()->routeIs('sales.data*') ? 'block' : 'none' }};">
                <li>
                    <a href="{{ route('sales.logistik') }}"
                        class="{{ request()->routeIs('sales.logistik*') ? 'active' : '' }}">
                        🏢 Data Logistik Jakarta
                    </a>
                </li>
                <li>
                    <a href="{{ route('sales.data.pasuruan') }}"
                        class="{{ request()->routeIs('sales.data.pasuruan*') ? 'active' : '' }}">
                        🏭 Data Logistik Pasuruan
                    </a>
                </li>
            </ul>
        </li>

        <li><a href="{{ route('sales.gudang.ontime') }}">🏭 Sudah Tiba Di Gudang</a></li>
        <li><a href="{{ route('sales.gudang.delay') }}">🚨 Belum Tiba Di Gudang</a></li>
        <li><a href="{{ route('sales.customer.ontime') }}">🚚 Customer Ontime</a></li>
        <li><a href="{{ route('sales.customer.delay') }}">⚠️ Customer Delay</a></li>
        <li><a href="{{ route('sales.bongkar.ontime') }}">📦 Bongkar Ontime</a></li>
        <li><a href="{{ route('sales.bongkar.delay') }}">⏳ Bongkar Delay</a></li>

        @endif
        {{-- ================= BOOKING CONTAINER ================= --}}
@if(in_array($role, ['sales', 'manager', 'developer']))
<li>
    <a href="{{ route('sales.booking.index') }}"
        class="{{ request()->routeIs('sales.booking.*') ? 'active' : '' }}">
        📦 Booking Container
    </a>
</li>
@endif
        {{-- ================= PRINCIPLE ================= --}}
        @if(in_array($role, ['principle', 'developer']))
        <a href="{{ route('principle.dashboard') }}" class="{{ request()->routeIs('principle.dashboard') ? 'active' : '' }}">
            📊 Dashboard Principle
        </a>
        <a href="{{ route('principle.index') }}" class="{{ request()->routeIs('principle.index') ? 'active' : '' }}">
            🚚 Logistik Principle
        </a>

        <a href="{{ route('principle.input') }}" class="{{ request()->routeIs('principle.input') ? 'active' : '' }}">
            📝 Input Principle
        </a>
        @endif
        {{-- ================= PASURUAN ================= --}}
        @if($role === 'admin_pasuruan' || $role === 'developer')

        <li class="{{ request()->routeIs('pasuruan.dashboard') ? 'active' : '' }}">
            <a href="{{ route('pasuruan.dashboard') }}">
                <i class="fas fa-chart-line"></i>
                <span>Dashboard</span>
            </a>
        </li>

        <li>
            <a href="{{ route('pasuruan.admin') }}">
                📝 Data Admin
            </a>
        </li>

        <li>
            <a href="{{ route('pasuruan.dataLogistik') }}">
                🚚 Data Logistik
            </a>
        </li>

        <li class="{{ request()->routeIs('pasuruan.gudang.ontime') ? 'active' : '' }}">
            <a href="{{ route('pasuruan.gudang.ontime') }}">
                🏭 Sudah Tiba Di Gudang
            </a>
        </li>

        <li class="{{ request()->routeIs('pasuruan.gudang.delay') ? 'active' : '' }}">
            <a href="{{ route('pasuruan.gudang.delay') }}">
                🚨 Belum Tiba Di Gudang
            </a>
        </li>

        <li class="{{ request()->routeIs('pasuruan.tujuan.ontime') ? 'active' : '' }}">
            <a href="{{ route('pasuruan.tujuan.ontime') }}">
                🚚 Customer Ontime
            </a>
        </li>

        <li class="{{ request()->routeIs('pasuruan.tujuan.delay') ? 'active' : '' }}">
            <a href="{{ route('pasuruan.tujuan.delay') }}">
                ⚠️ Customer Delay
            </a>
        </li>

        <li class="{{ request()->routeIs('pasuruan.bongkar.ontime') ? 'active' : '' }}">
            <a href="{{ route('pasuruan.bongkar.ontime') }}">
                📦 Bongkar Ontime
            </a>
        </li>

        <li class="{{ request()->routeIs('pasuruan.bongkar.delay') ? 'active' : '' }}">
            <a href="{{ route('pasuruan.bongkar.delay') }}">
                ⏳ Bongkar Delay
            </a>
        </li>

        @endif

        {{-- ================= KOTA ================= --}}

        {{-- ================= KOTA ================= --}}
        @if($role === 'kota_import' || $role === 'developer')

        <li>
            <a href="{{ route('kota.dashboard') }}"
                class="{{ request()->routeIs('kota.dashboard') ? 'active' : '' }}">
                📊 Dashboard Kota
            </a>
        </li>

        <li>
            <a href="{{ route('kota.kpi.index') }}"
                class="{{ request()->routeIs('kota.kpi.*') ? 'active' : '' }}">
                📈 KPI Analysis
            </a>
        </li>

        <li>
            <a href="{{ route('kota.import.index') }}"
                class="{{ request()->routeIs('kota.import.*') ? 'active' : '' }}">
                📥 Import Data Kota
            </a>
        </li>

        @endif

        {{-- ================= STORAGE ARCHIVE (satu untuk semua role) ================= --}}
        @if(in_array($role, ['manager', 'cmd', 'planner', 'spvplanner', 'developer']))
        <li>
            <a href="{{ url('/storage') }}"
                class="{{ request()->is('storage*') ? 'active' : '' }}">
                🗄 Storage Archive
            </a>
        </li>
        @endif
        @if(in_array($role, ['manager','spvplanner','spvmonitoring','developer']))
<li><a href="{{ route('monitoring.input') }}">🕒 Monitoring Input</a></li>
@endif
        {{-- ================= ACCOUNT ================= --}}



        <li>
            <form method="POST" action="{{ url('/logout') }}">
                @csrf
                <button type="submit" class="logout-btn">
                    🚪 Logout
                </button>
            </form>
        </li>

    </ul>
</div>

<style>
    /* =========================
   RESET
========================= */
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
        font-family: 'Segoe UI', sans-serif;
    }

    /* =========================
   SIDEBAR WRAPPER
========================= */
    .sidebar {
        width: 260px;
        height: 100vh;
        position: fixed;
        top: 0;
        left: 0;

        /* 🔥 CERAH BARU */
        background: #0040c9;

        padding: 20px 14px;
        overflow-y: auto;
        z-index: 999;

        box-shadow: 4px 0 20px rgba(37, 99, 235, 0.25);
        transition: all 0.3s ease;
    }

    /* =========================
   LOGO
========================= */
    .logo {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 10px;

        color: #ffffff;
        font-size: 18px;
        font-weight: 700;

        padding: 12px;
        margin-bottom: 25px;

        border-radius: 12px;
        background: rgba(255, 255, 255, 0.15);
        backdrop-filter: blur(8px);

        border: 1px solid rgba(255, 255, 255, 0.2);
    }

    .logo-img {
        width: 38px;
        height: 38px;
        border-radius: 50%;
        object-fit: cover;
        border: 2px solid #fff;
    }

    /* =========================
   MENU
========================= */
    .menu {
        list-style: none;
    }

    .menu li {
        margin-bottom: 6px;
    }

    .title {
        color: rgba(255, 255, 255, 0.75);
        font-size: 11px;
        margin: 16px 8px 6px;
        letter-spacing: 1px;
    }

    /* =========================
   MENU LINK
========================= */
    .menu a {
        display: flex;
        align-items: center;
        gap: 10px;

        padding: 11px 12px;
        border-radius: 10px;

        text-decoration: none;
        color: #ffffff;
        font-size: 14px;

        position: relative;
        overflow: hidden;

        transition: all 0.25s ease;
    }

    /* hover background glow */
    .menu a::before {
        content: '';
        position: absolute;
        left: 0;
        top: 0;
        width: 0%;
        height: 100%;

        background: rgba(255, 255, 255, 0.25);
        transition: 0.3s ease;
        z-index: 0;
    }

    .menu a:hover::before {
        width: 100%;
    }

    .menu a:hover {
        transform: translateX(6px);
        color: #0f172a;
        font-weight: 600;
    }

    /* active menu */
    .menu a.active {
        background: rgba(255, 255, 255, 0.3);
        color: #0f172a;
        font-weight: 700;
    }

    /* =========================
   LOGOUT BUTTON
========================= */
    .logout-btn {
        width: 100%;
        padding: 12px;
        border: none;
        border-radius: 10px;

        background: linear-gradient(90deg, #ef4444, #f97316);
        color: #fff;
        font-weight: 700;

        cursor: pointer;
        transition: 0.2s ease;
    }

    .logout-btn:hover {
        transform: scale(1.05);
        opacity: 0.9;
    }

    /* =========================
   SCROLLBAR
========================= */
    .sidebar::-webkit-scrollbar {
        width: 6px;
    }

    .sidebar::-webkit-scrollbar-thumb {
        background: rgba(255, 255, 255, 0.4);
        border-radius: 10px;
    }

    .sidebar::-webkit-scrollbar-track {
        background: transparent;
    }

    /* =========================
   SUBMENU DROPDOWN
========================= */
    .submenu-toggle {
        justify-content: space-between;
    }

    .submenu-toggle .arrow {
        font-style: normal;
        transition: transform 0.25s ease;
        font-size: 12px;
    }

    .submenu-toggle .arrow.open {
        transform: rotate(180deg);
    }

    .menu ul.submenu {
        list-style: none;
        padding-left: 0;
        margin-top: 2px;
        margin-bottom: 6px;
    }

    .menu ul.submenu li {
        margin-bottom: 4px;
    }

    .menu ul.submenu a {
        padding-left: 32px;
        font-size: 13px;
        opacity: 0.92;
    }
</style>

<script>
    (function() {
        function pasangToken(token) {
            var meta = document.querySelector('meta[name="csrf-token"]');
            if (meta) meta.setAttribute('content', token);
            document.querySelectorAll('input[name="_token"]').forEach(function(i) {
                i.value = token;
            });
        }

        function segarkan() {
            fetch('{{ route("csrf.refresh") }}', {
                    credentials: 'same-origin',
                    cache: 'no-store'
                })
                .then(function(r) {
                    return r.ok ? r.json() : null;
                })
                .then(function(d) {
                    if (d && d.token) pasangToken(d.token);
                })
                .catch(function() {});
        }

        setInterval(segarkan, 10 * 60 * 1000); // tiap 10 menit
        document.addEventListener('visibilitychange', function() {
            if (!document.hidden) segarkan(); // saat tab dibuka lagi
        });

        // semua AJAX jQuery selalu pakai token terbaru
        if (window.jQuery) {
            jQuery.ajaxPrefilter(function(opt, orig, xhr) {
                var m = document.querySelector('meta[name="csrf-token"]');
                if (m) xhr.setRequestHeader('X-CSRF-TOKEN', m.getAttribute('content'));
            });
        }
    })();

    function toggleSubmenu(id, el) {
        var sub = document.getElementById(id);
        if (!sub) return;
        var open = sub.style.display === 'block';
        sub.style.display = open ? 'none' : 'block';
        var arrow = el.querySelector('.arrow');
        if (arrow) arrow.classList.toggle('open', !open);
    }
</script>