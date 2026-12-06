<aside id="layout-menu" class="layout-menu-horizontal menu-horizontal menu flex-grow-0">

    <div class="container-xxl d-flex h-100">

        <ul class="menu-inner py-1">
            <!-- Page -->
            <li class="menu-item d-none d-lg-flex">
                <a href="/" class="menu-link">
                    <strong class="text-primary fs-5">168789chang.com</strong>
                </a>
            </li>


            <li class="menu-item">
                <a href="{{ route('booking.index') }}" class="menu-link">
                    <i class="menu-icon icon-base ti tabler-category  "></i>
                    <div data-i18n="Page 1">Bookings</div>
                </a>
            </li>
            @if (Auth::user()->role =='ADMIN')

            <li class="menu-item">
                <a href="javascript:void(0)" class="menu-link menu-toggle">
                    <i class="menu-icon icon-base ti tabler-adjustments-cog"></i>
                    <div data-i18n="Page 2">Route System</div>
                </a>
                <ul class="menu-sub">
                    <li class="menu-item">
                        <a href="{{ route('route.index') }}" class="menu-link">
                            <i class="menu-icon icon-base ti tabler-speedboat"></i>
                            <div data-i18n="Analytics">Route</div>
                        </a>
                    </li>


                    <li class="menu-item">
                        <a href="{{ route('routeSchedule.index') }}" class="menu-link">
                            <i class="menu-icon icon-base ti tabler-calendar-stats"></i>
                            <div data-i18n="Analytics">Route Schedule</div>
                        </a>
                    </li>
                    <li class="menu-item">
                        <a href="{{ route('station.index') }}" class="menu-link">
                            <i class="menu-icon icon-base ti tabler-current-location"></i>
                            <div data-i18n="Analytics">Station</div>
                        </a>
                    </li>
                    <li class="menu-item">
                        <a href="{{ route('tag.index') }}" class="menu-link">
                            <i class="menu-icon icon-base ti tabler-tag"></i>
                            <div data-i18n="Analytics">Tag</div>
                        </a>
                    </li>

                </ul>
            </li>
            <li class="menu-item">
                <a href="{{ route('agent.index') }}" class="menu-link">
                    <i class="menu-icon icon-base ti tabler-circles"></i>
                    <div data-i18n="Page 2">API</div>
                </a>
            </li>
            @endif

            <li class="menu-item">
                <a href="{{ route('report.index') }}" class="menu-link">
                    <i class="menu-icon icon-base ti tabler-report"></i>
                    <div data-i18n="Page 2">Reports</div>
                </a>
            </li>

            @if (Auth::user()->role =='ADMIN')
            <li class="menu-item">
                <a href="{{ route('paymentSettings.index') }}" class="menu-link">
                    <i class="menu-icon icon-base ti tabler-credit-card"></i>
                    <div data-i18n="Page 2">Payment Settings</div>
                </a>
            </li>
            <li class="menu-item">
                <a href="{{ route('user.index') }}" class="menu-link">
                    <i class="menu-icon icon-base ti tabler-user-hexagon"></i>
                    <div data-i18n="Page 2">User</div>
                </a>
            </li>
            @endif
            <li class="menu-item">
                <a href="{{ route('demo.route') }}" class="menu-link" target="_blank">
                    <i class="menu-icon icon-base ti tabler-world-www"></i>
                    <div data-i18n="Page 2">Demo</div>
                </a>
            </li>

            <li class="menu-item d-none d-lg-flex">
                <a href="javascript:void(0)" class="menu-link menu-toggle">
                    <i class="menu-icon icon-base ti tabler-user-circle"></i>
                    <div data-i18n="Page 2">Profile, {{ Auth::user()->name }}</div>
                </a>
                <ul class="menu-sub">
                    <li class="menu-item">
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <a class="dropdown-item" href="{{ route('logout') }}" onclick="event.preventDefault();
                                                this.closest('form').submit();">
                                <i class="icon-base ti tabler-power icon-md me-3"></i><span>Log Out</span>
                            </a>

                        </form>
                    </li>
                </ul>
            </li>
        </ul>
    </div>
</aside>
