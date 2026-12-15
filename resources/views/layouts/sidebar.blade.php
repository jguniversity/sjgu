<!-- Menu -->
<aside id="layout-menu" class="layout-menu menu-vertical menu bg-menu-theme no-print">
    <div class="app-brand demo ">
        <a href="{{ route('index') }}" class="app-brand-link">
            <span class="app-brand-logo demo">
                <img src="{{asset('assets/img/logo-sjgu.png')}}" height="44">
            </span>
        </a>

        <a href="javascript:void(0);" class="layout-menu-toggle menu-link text-large ms-auto">
            <i class="bx bx-chevron-left bx-sm align-middle"></i>
        </a>
    </div>
    <div class="menu-inner-shadow"></div>
    <ul class="menu-inner py-1">
        <!-- Dashboards -->
        <li class="menu-header small text-uppercase">
            <span class="menu-header-text">Menu</span>
        </li>
        <li class="menu-item {{ Route::currentRouteName()=='home' ? 'active' : '' }}">
            <a href="{{ route('home') }}" class="menu-link">
                <i class="menu-icon tf-icons bx bx-home-circle"></i>
                <div data-i18n="Dashboards">Dashboard</div>
            </a>
        </li>
        @if(Auth::user()->hasRole('GS'))
        <li class="menu-item {{ Route::currentRouteName()=='wifi' ? 'active' : '' }}">
            <a href="{{ route('wifi') }}" class="menu-link">
                <i class="menu-icon tf-icons bx bx-wifi"></i>
                <div>Portal WiFi</div>
            </a>
        </li>
        @endif
        @if(Auth::user()->hasRole('ST') || Auth::user()->hasRole('SD'))
        <li
            class="menu-item {{ Route::currentRouteName()=='url.index' ? 'active' : (request()->route()->getPrefix() == '/URL' ? 'active' : '') }}">
            <a href="{{ route('url.index') }}" class="menu-link" title="URL Shortener">
                <i class="menu-icon tf-icons bx bx-link"></i>
                <div>Penyingkat URL</div>
            </a>
        </li>
        <li
            class="menu-item {{ Route::currentRouteName()=='MICROSITE.index' ? 'active' : (request()->route()->getPrefix() == '/MICROSITE' ? 'active' : '') }}">
            <a href="{{ route('MICROSITE.index') }}" class="menu-link" title="Microsite like linktree">
                <i class="menu-icon tf-icons bx bx-sitemap"></i>
                <div>Situs Mikro</div>
            </a>
        </li>
        <li class="menu-item {{ Route::currentRouteName()=='qr.index' ? 'active' : '' }}">
            <a href="{{ route('qr.index') }}" class="menu-link">
                <i class="menu-icon tf-icons bx bx-qr"></i>
                <div>Pembuat QR-Code</div>
            </a>
        </li>
        @if(Auth::user()->hasRole('ST'))
        <li class="menu-item {{ Route::currentRouteName()=='REPOSITORY.index' ? 'active' : '' }}">
            <a href="{{ route('REPOSITORY.index') }}" class="menu-link">
                <i class="menu-icon tf-icons bx bx-folder-open"></i>
                <div>Repositori Digital</div>
            </a>
        </li>
        @endif
        @endif
        @if(Auth::user()->hasRole('ST'))
        <li
            class="menu-item {{ request()->route()->getPrefix() == '/MT' ? 'open' : '' }} {{ request()->route()->getPrefix() == '/ATT' ? 'open' : '' }} {{ request()->route()->getPrefix() == '/attendance' ? 'open' : '' }} {{ request()->route()->getPrefix() == '/WH' ? 'open' : '' }} {{ request()->route()->getPrefix() == '/WHR' ? 'open' : '' }}">
            <a href="#" class="menu-link menu-toggle">
                <i class="menu-icon tf-icons bx bx-calendar-event"></i>
                <div>Absensi</div>
            </a>
            <ul class="menu-sub">
                <li
                    class="menu-item {{ Route::currentRouteName()=='att.index' ? 'active' : (request()->route()->getPrefix() == '/ATT' ? 'active' : '') }}">
                    <a href="{{ route('att.index') }}" class="menu-link">
                        <div>Acara</div>
                    </a>
                </li>
                <li
                    class="menu-item {{ Route::currentRouteName()=='mt.index' ? 'active' : (request()->route()->getPrefix() == '/MT' ? 'active' : '') }}">
                    <a href="{{ route('mt.index') }}" class="menu-link">
                        <div>Rapat</div>
                    </a>
                </li>
                <li
                    class="menu-item {{ Route::currentRouteName()=='WH.index' ? 'active' : (request()->route()->getPrefix() == '/WH' ? 'active' : '') }}">
                    <a href="{{ route('WH.index') }}" class="menu-link">
                        <div>Jam Kerja</div>
                    </a>
                </li>
                @if(Auth::user()->hasRole('HR')|| Auth::user()->hasRole('IT'))
                <li
                    class="menu-item {{ Route::currentRouteName()=='WHR.index' ? 'active' : (request()->route()->getPrefix() == '/WHR' ? 'active' : '') }}">
                    <a href="{{ route('WHR.index') }}" class="menu-link">
                        <div>Rekap Jam Kerja</div>
                    </a>
                </li>
                @endif
                @if(Auth::user()->hasRole('AD') || Auth::user()->hasRole('HR'))
                <li
                    class="menu-item {{ Route::currentRouteName()=='attendance.index' ? 'active' : (request()->route()->getPrefix() == '/attendance' ? 'active' : '') }}">
                    <a href="{{ route('attendance.index') }}" class="menu-link">
                        <div>Rekap Acara/Rapat</div>
                    </a>
                </li>
                @endif
            </ul>
        </li>
        <li class="menu-item {{ request()->route()->getPrefix() == '/MoM' ? 'open' : '' }}">
            <a href="#" class="menu-link menu-toggle">
                <i class="menu-icon tf-icons bx bx-notepad"></i>
                <div>Notulensi</div>
            </a>
            <ul class="menu-sub">
                <li class="menu-item {{ Route::currentRouteName()=='mom.note-taker' ? 'active' : '' }}">
                    <a href="{{ route('mom.note-taker') }}" class="menu-link">
                        <div>Notulen</div>
                    </a>
                </li>
                <li class="menu-item {{ Route::currentRouteName()=='mom.PIC' ? 'active' : '' }}">
                    <a href="{{ route('mom.PIC') }}" class="menu-link">
                        <div>PIC Rapat</div>
                    </a>
                </li>
                <li class="menu-item {{ Route::currentRouteName()=='mom.meeting' ? 'active' : '' }}">
                    <a href="{{ route('mom.meeting') }}" class="menu-link">
                        <div>Risalah Rapat</div>
                    </a>
                </li>
            </ul>
        </li>
        <li class="menu-item {{ request()->route()->getPrefix() == '/DOC' ? 'open' : '' }}">
            <a href="#" class="menu-link menu-toggle">
                <i class="menu-icon tf-icons bx bx-archive"></i>
                <div>Dokumen</div>
            </a>
            <ul class="menu-sub">
                <li class="menu-item {{ Route::currentRouteName()=='DOC.index' ? 'active' : '' }}">
                    <a href="{{ route('DOC.index') }}" class="menu-link">
                        <div>Unggah Bukti</div>
                    </a>
                </li>
                @if(Auth::user()->hasRole('DS'))
                <!-- <li
                    class="menu-item {{ Route::currentRouteName()=='DOC.index' ? 'active' : '' }}">
                    <a href="{{ route('DOC.index') }}" class="menu-link">
                        <div>Evidence</div>
                    </a>
                </li> -->
                <li class="menu-item {{ Route::currentRouteName()=='DOC.category' ? 'active' : '' }}">
                    <a href="{{ route('DOC.category') }}" class="menu-link">
                        <div>Kategori</div>
                    </a>
                </li>
                <li class="menu-item {{ Route::currentRouteName()=='DOC.dept' ? 'active' : '' }}">
                    <a href="{{ route('DOC.dept') }}" class="menu-link">
                        <div>Departemen</div>
                    </a>
                </li>
                @endif
                @if(Auth::user()->hasRole('AD'))
                <li class="menu-item {{ Route::currentRouteName()=='DOC.activity' ? 'active' : '' }}">
                    <a href="{{ route('DOC.activity') }}" class="menu-link">
                        <div>Aktivitas</div>
                    </a>
                </li>
                @endif
            </ul>
        </li>
        @endif

        @if(Auth::user()->hasRole('AD') || Auth::user()->hasRole('HR') || Auth::user()->hasRole('AC') || Auth::user()->hasRole('IT'))
        <li class="menu-header small text-uppercase">
            <span class="menu-header-text">Pengaturan</span>
        </li>
        @endif
        @if(Auth::user()->hasRole('AD') || Auth::user()->hasRole('HR') || Auth::user()->hasRole('IT'))
        <li class="menu-item 
        {{ request()->segment(1) == 'setting' ? 'open' : '' }}
        ">
            <a href="#" class="menu-link menu-toggle">
                <i class="menu-icon tf-icons bx bx-user"></i>
                <div data-i18n="Account">Akun</div>
            </a>
            <ul class="menu-sub">
                @if(Auth::user()->hasRole('AD'))
                <li class="menu-item {{ request()->segment(2) == 'access-logs' ? 'active' : '' }}">
                    <a href="{{ route('setting_access_logs') }}" class="menu-link">
                        <div>Riwayat Akses</div>
                    </a>
                </li>
                <li class="menu-item {{ request()->segment(2) == 'account' ? 'active' : '' }}">
                    <a href="{{ route('setting_account') }}" class="menu-link">
                        <div>Akun S.jgu</div>
                    </a>
                </li>
                @endif
                @if(Auth::user()->hasRole('HR') || Auth::user()->hasRole('IT'))
                <li class="menu-item {{ request()->segment(2) == 'account_att' ? 'active' : '' }}">
                    <a href="{{ route('setting_account_att') }}" class="menu-link">
                        <div>Mesin Absen</div>
                    </a>
                </li>
                @endif
                @if(Auth::user()->hasRole('IT'))
                <li class="menu-item  {{ request()->segment(2) == 'account_wifi' ? 'active' : '' }}">
                    <a href="{{ route('setting_account_wifi') }}" class="menu-link">
                        <div>Portal Wifi</div>
                    </a>
                </li>
                @endif
            </ul>
        </li>
        @endif
        @if(Auth::user()->hasRole('HR'))
        <li class="menu-item {{ Route::currentRouteName() == 'setting_public_holiday' ? 'active' : '' }}">
            <a href="{{ route('setting_public_holiday') }}" class="menu-link" title="Cuti/Libur">
                <i class="menu-icon tf-icons bx bx-calendar-edit"></i>
                <div>Kalender Cuti/Libur</div>
            </a>
        </li>
        @endif
        @if(Auth::user()->hasRole('AC'))
        <li class="menu-item {{ in_array(Route::currentRouteName(), ['setting_academic_calendar', 'setting_academic_calendar_edit']) ? 'active' : '' }}">
            <a href="{{ route('setting_academic_calendar') }}" class="menu-link" title="Kalender Akademik">
                <i class="menu-icon tf-icons bx bx-calendar-event"></i>
                <div>Kalender Akademik</div>
            </a>
        </li>
        @endif

    </ul>



</aside>
<!-- / Menu -->
