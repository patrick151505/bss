<div class="app-menu">

    <!-- Sidenav Brand Logo -->
    <a href="" class="logo-box">
        <!-- Light Brand Logo -->
        <div class="logo-light">
            <img src="/images/logo-light.png" class="logo-lg" style="height:45px" alt="Light logo">
            <img src="/images/logo-sm.png" class="logo-sm" alt="Small logo">
        </div>

        <!-- Dark Brand Logo -->
        <div class="logo-dark">
            <img src="/images/logo-dark.png" class="logo-lg" style="height:45px" alt="Dark logo">
            <img src="/images/logo-sm.png" class="logo-sm" alt="Small logo">
        </div>
    </a>

    <!-- Sidenav Menu Toggle Button -->
    <button id="button-hover-toggle" class="absolute top-5 end-2 rounded-full p-1.5">
        <span class="sr-only">Menu Toggle Button</span>
        <i class="mgc_round_line text-xl"></i>
    </button>

    <!--- Menu -->
    <div class="srcollbar" data-simplebar>
        <ul class="menu" data-fc-type="accordion">
            @canany(['citizens.demographics', 'dashboard.activity'])
            <li class="menu-title">Dashboard</li>
            @endcanany

            @can('citizens.demographics')
            <li class="menu-item {{ request()->routeIs('citizens.demographics') ? 'active' : '' }}">
                <a href="{{ route('citizens.demographics') }}" class="menu-link">
                    <span class="menu-icon"><i class="mgc_chart_pie_line"></i></span>
                    <span class="menu-text">Demographics</span>
                </a>
            </li>
            @endcan

            @can('dashboard.activity')
            <li class="menu-item {{ request()->routeIs('dashboard.activity') ? 'active' : '' }}">
                <a href="{{ route('dashboard.activity') }}" class="menu-link">
                    <span class="menu-icon"><i class="mgc_chart_bar_line"></i></span>
                    <span class="menu-text">Activity</span>
                </a>
            </li>
            @endcan

            @php
                $canCitizens   = auth()->user()?->can('citizens.view');
                $canHouseholds = auth()->user()?->can('households.view');
                $canTags       = auth()->user()?->can('tags.view');
                $canIds        = auth()->user()?->can('citizen_ids.view');
                $canBirthdays  = auth()->user()?->can('birthdays.view');
                $canPets       = auth()->user()?->can('pets.view');
                $canBlotter    = auth()->user()?->can('blotter.view');
                $canRegs       = auth()->user()?->can('citizens.approve');
                $pendingRegs   = $canRegs && \Illuminate\Support\Facades\Schema::hasTable('eb_citizen_registrations')
                    ? \App\Models\CitizenRegistration::pendingCount() : 0;
                $canUpdates    = auth()->user()?->can('citizens.edit');
                $pendingUpdates = $canUpdates && \Illuminate\Support\Facades\Schema::hasTable('eb_citizen_update_requests')
                    ? \App\Models\CitizenUpdateRequest::pendingCount() : 0;
                $citizenGroupVisible = $canCitizens || $canHouseholds || $canTags || $canIds || $canBirthdays || $canPets;
                // Registrations + Detail Updates: their own "Resident Requests" group (pending work from residents).
                $requestsVisible = $canRegs || $canUpdates;
                $requestsActive  = request()->routeIs('citizens.registrations.*') || request()->routeIs('citizens.updates.*');
                $pendingRequests = $pendingRegs + $pendingUpdates;
                $citizenGroupActive = (request()->routeIs('citizens.*') && ! $requestsActive) || request()->routeIs('tags.*') || request()->routeIs('birthdays.index') || request()->routeIs('households.*') || request()->routeIs('pets.*');
                // The Barangay section covers the Citizen group + Blotter — show its
                // title only if the user can access at least one of those.
                $barangaySectionVisible = $citizenGroupVisible || $requestsVisible || $canBlotter;
            @endphp

            @if($barangaySectionVisible)
            <li class="menu-title">Barangay</li>
            @endif
            @if($citizenGroupVisible)
            <li class="menu-item {{ $citizenGroupActive ? 'active open' : '' }}">
                <a href="javascript:void(0)" data-fc-type="collapse" class="menu-link">
                    <span class="menu-icon"><i class="mgc_group_line"></i></span>
                    <span class="menu-text">Citizen</span>
                    <span class="menu-arrow"></span>
                </a>
                <ul class="sub-menu {{ $citizenGroupActive ? '' : 'hidden' }}">
                    @if($canCitizens)
                    <li class="menu-item {{ request()->routeIs('citizens.index') || (request()->routeIs('citizens.*') && !request()->routeIs('citizens.ids.*') && !request()->routeIs('citizens.demographics') && !request()->routeIs('citizens.inactive') && !request()->routeIs('citizens.registrations.*') && !request()->routeIs('citizens.updates.*')) ? 'active' : '' }}">
                        <a href="{{ route('citizens.index') }}" class="menu-link">
                            <span class="menu-text">Citizens</span>
                        </a>
                    </li>
                    {{-- Archive: only for those who can archive or restore citizens --}}
                    @canany(['citizens.archive', 'citizens.restore'])
                    <li class="menu-item {{ request()->routeIs('citizens.inactive') ? 'active' : '' }}">
                        <a href="{{ route('citizens.inactive') }}" class="menu-link">
                            <span class="menu-text">Archive</span>
                        </a>
                    </li>
                    @endcanany
                    @endif
                    @if($canIds)
                    <li class="menu-item {{ request()->routeIs('citizens.ids.*') ? 'active' : '' }}">
                        <a href="{{ route('citizens.ids.index') }}" class="menu-link">
                            <span class="menu-text">Barangay IDs</span>
                        </a>
                    </li>
                    @endif
                    @if($canBirthdays)
                    <li class="menu-item {{ request()->routeIs('birthdays.index') ? 'active' : '' }}">
                        <a href="{{ route('birthdays.index') }}" class="menu-link">
                            <span class="menu-text">Birthdays</span>
                        </a>
                    </li>
                    @endif
                    @if($canTags)
                    <li class="menu-item {{ request()->routeIs('tags.*') ? 'active' : '' }}">
                        <a href="{{ route('tags.index') }}" class="menu-link">
                            <span class="menu-text">Tags</span>
                        </a>
                    </li>
                    @endif
                    @if($canHouseholds)
                    <li class="menu-item {{ request()->routeIs('households.*') ? 'active' : '' }}">
                        <a href="{{ route('households.index') }}" class="menu-link">
                            <span class="menu-text">Household</span>
                        </a>
                    </li>
                    @endif
                    @if($canPets)
                    <li class="menu-item {{ request()->routeIs('pets.*') ? 'active' : '' }}">
                        <a href="{{ route('pets.index') }}" class="menu-link">
                            <span class="menu-text">Pets</span>
                        </a>
                    </li>
                    @endif
                </ul>
            </li>
            @endif

            @if($requestsVisible)
            <li class="menu-item {{ $requestsActive ? 'active open' : '' }}">
                <a href="javascript:void(0)" data-fc-type="collapse" class="menu-link">
                    <span class="menu-icon"><i class="mgc_inbox_line"></i></span>
                    <span class="menu-text">Resident Requests</span>
                    @if($pendingRequests)
                    <span class="badge bg-warning text-white rounded-full px-1.5 text-[10px] ms-auto">{{ $pendingRequests }}</span>
                    @endif
                    <span class="menu-arrow"></span>
                </a>
                <ul class="sub-menu {{ $requestsActive ? '' : 'hidden' }}">
                    @if($canRegs)
                    <li class="menu-item {{ request()->routeIs('citizens.registrations.*') ? 'active' : '' }}">
                        <a href="{{ route('citizens.registrations.index') }}" class="menu-link">
                            <span class="menu-text">Registrations</span>
                            @if($pendingRegs)
                            <span class="badge bg-warning text-white rounded-full px-1.5 text-[10px] ms-auto">{{ $pendingRegs }}</span>
                            @endif
                        </a>
                    </li>
                    @endif
                    @if($canUpdates)
                    <li class="menu-item {{ request()->routeIs('citizens.updates.*') ? 'active' : '' }}">
                        <a href="{{ route('citizens.updates.index') }}" class="menu-link">
                            <span class="menu-text">Detail Updates</span>
                            @if($pendingUpdates)
                            <span class="badge bg-warning text-white rounded-full px-1.5 text-[10px] ms-auto">{{ $pendingUpdates }}</span>
                            @endif
                        </a>
                    </li>
                    @endif
                </ul>
            </li>
            @endif

            @can('blotter.view')
            <li class="menu-item {{ request()->routeIs('blotters.*') ? 'active open' : '' }}">
                <a href="javascript:void(0)" data-fc-type="collapse" class="menu-link">
                    <span class="menu-icon"><i class="mgc_document_2_line"></i></span>
                    <span class="menu-text">Blotter</span>
                    <span class="menu-arrow"></span>
                </a>
                <ul class="sub-menu {{ request()->routeIs('blotters.*') ? '' : 'hidden' }}">
                    <li class="menu-item {{ request()->routeIs('blotters.*') && ! request()->routeIs('blotters.reports*') ? 'active' : '' }}">
                        <a href="{{ route('blotters.index') }}" class="menu-link"><span class="menu-text">Cases</span></a>
                    </li>
                    @can('blotter.reports')
                    <li class="menu-item {{ request()->routeIs('blotters.reports*') ? 'active' : '' }}">
                        <a href="{{ route('blotters.reports') }}" class="menu-link"><span class="menu-text">Reports</span></a>
                    </li>
                    @endcan
                </ul>
            </li>
            @endcan

            @can('legislation.view')
            <li class="menu-item {{ request()->routeIs('legislation.*') ? 'active' : '' }}">
                <a href="{{ route('legislation.index') }}" class="menu-link">
                    <span class="menu-icon"><i class="mgc_book_6_line"></i></span>
                    <span class="menu-text">Ordinances</span>
                </a>
            </li>
            @endcan

            {{-- Services: what residents come to the barangay for --}}
            @if(auth()->user()?->canAny(['documents.view', 'health.view', 'ayuda.view', 'education.view']))
            <li class="menu-title">Services</li>
            @endif

            @can('documents.view')
            <li class="menu-item {{ request()->routeIs('documents.requests.*') || request()->routeIs('documents.types.*') || request()->routeIs('documents.dashboard') ? 'active open' : '' }}">
                <a href="javascript:void(0)" data-fc-type="collapse" class="menu-link">
                    <span class="menu-icon"><i class="mgc_document_2_line"></i></span>
                    <span class="menu-text">Documents</span>
                    <span class="menu-arrow"></span>
                </a>
                <ul class="sub-menu {{ request()->routeIs('documents.requests.*') || request()->routeIs('documents.types.*') || request()->routeIs('documents.dashboard') ? '' : 'hidden' }}">
                    <li class="menu-item {{ request()->routeIs('documents.dashboard') ? 'active' : '' }}">
                        <a href="{{ route('documents.dashboard') }}" class="menu-link">
                            <span class="menu-text">Dashboard</span>
                        </a>
                    </li>
                    <li class="menu-item {{ request()->routeIs('documents.requests.*') ? 'active' : '' }}">
                        <a href="{{ route('documents.requests.index') }}" class="menu-link">
                            <span class="menu-text">Requests</span>
                        </a>
                    </li>
                    <li class="menu-item {{ request()->routeIs('documents.types.*') ? 'active' : '' }}">
                        <a href="{{ route('documents.types.index') }}" class="menu-link">
                            <span class="menu-text">Document Types</span>
                        </a>
                    </li>
                </ul>
            </li>
            @endcan

            @can('health.view')
            <li class="menu-item {{ request()->routeIs('health.*') ? 'active open' : '' }}">
                <a href="javascript:void(0)" data-fc-type="collapse" class="menu-link">
                    <span class="menu-icon"><i class="mgc_heartbeat_line"></i></span>
                    <span class="menu-text">Health</span>
                    <span class="menu-arrow"></span>
                </a>
                <ul class="sub-menu {{ request()->routeIs('health.*') ? '' : 'hidden' }}">
                    <li class="menu-item {{ request()->routeIs('health.*') && ! request()->routeIs('health.reports*') ? 'active' : '' }}">
                        <a href="{{ route('health.index') }}" class="menu-link"><span class="menu-text">Check-ups</span></a>
                    </li>
                    @can('health.reports')
                    <li class="menu-item {{ request()->routeIs('health.reports*') ? 'active' : '' }}">
                        <a href="{{ route('health.reports') }}" class="menu-link"><span class="menu-text">Reports</span></a>
                    </li>
                    @endcan
                </ul>
            </li>
            @endcan

            @can('ayuda.view')
            <li class="menu-item {{ request()->routeIs('ayuda.*') ? 'active open' : '' }}">
                <a href="javascript:void(0)" data-fc-type="collapse" class="menu-link">
                    <span class="menu-icon"><i class="mgc_gift_line"></i></span>
                    <span class="menu-text">Ayuda</span>
                    <span class="menu-arrow"></span>
                </a>
                <ul class="sub-menu {{ request()->routeIs('ayuda.*') ? '' : 'hidden' }}">
                    <li class="menu-item {{ request()->routeIs('ayuda.dashboard') ? 'active' : '' }}">
                        <a href="{{ route('ayuda.dashboard') }}" class="menu-link"><span class="menu-text">Dashboard</span></a>
                    </li>
                    <li class="menu-item {{ request()->routeIs('ayuda.*') && ! request()->routeIs('ayuda.dashboard') ? 'active' : '' }}">
                        <a href="{{ route('ayuda.index') }}" class="menu-link"><span class="menu-text">Distributions</span></a>
                    </li>
                </ul>
            </li>
            @endcan

            @can('education.view')
            <li class="menu-item {{ request()->routeIs('education.*') ? 'active open' : '' }}">
                <a href="javascript:void(0)" data-fc-type="collapse" class="menu-link">
                    <span class="menu-icon"><i class="mgc_school_line"></i></span>
                    <span class="menu-text">Education Assistance</span>
                    <span class="menu-arrow"></span>
                </a>
                <ul class="sub-menu {{ request()->routeIs('education.*') ? '' : 'hidden' }}">
                    <li class="menu-item {{ request()->routeIs('education.dashboard') ? 'active' : '' }}">
                        <a href="{{ route('education.dashboard') }}" class="menu-link"><span class="menu-text">Dashboard</span></a>
                    </li>
                    <li class="menu-item {{ request()->routeIs('education.programs.*') ? 'active' : '' }}">
                        <a href="{{ route('education.programs.index') }}" class="menu-link"><span class="menu-text">Programs</span></a>
                    </li>
                    <li class="menu-item {{ request()->routeIs('education.applications.*') ? 'active' : '' }}">
                        <a href="{{ route('education.applications.index') }}" class="menu-link"><span class="menu-text">Beneficiaries</span></a>
                    </li>
                </ul>
            </li>
            @endcan

            {{-- Operations: running the barangay --}}
            @if(auth()->user()?->canAny(['events.view', 'attendance.view', 'inventory_schedule.view', 'inventory_releases.view', 'inventory_rentals.view', 'inventory_items.view', 'inventory_categories.view', 'bdrrm.view']))
            <li class="menu-title">Operations</li>
            @endif

            @can('events.view')
            <li class="menu-item {{ request()->routeIs('events.*') ? 'active' : '' }}">
                <a href="{{ route('events.index') }}" class="menu-link">
                    <span class="menu-icon"><i class="mgc_calendar_line"></i></span>
                    <span class="menu-text">Events</span>
                </a>
            </li>
            @endcan

            @can('attendance.view')
            <li class="menu-item {{ request()->routeIs('attendance.*') ? 'active' : '' }}">
                <a href="{{ route('attendance.index') }}" class="menu-link">
                    <span class="menu-icon"><i class="mgc_time_line"></i></span>
                    <span class="menu-text">Attendance</span>
                </a>
            </li>
            @endcan

            @canany(['inventory_schedule.view', 'inventory_releases.view', 'inventory_rentals.view', 'inventory_items.view', 'inventory_categories.view'])
            <li class="menu-item {{ request()->routeIs('inventory.*') ? 'active open' : '' }}">
                <a href="javascript:void(0)" data-fc-type="collapse" class="menu-link">
                    <span class="menu-icon"><i class="mgc_box_3_line"></i></span>
                    <span class="menu-text">Inventory</span>
                    <span class="menu-arrow"></span>
                </a>
                <ul class="sub-menu {{ request()->routeIs('inventory.*') ? '' : 'hidden' }}">
                    @can('inventory_schedule.view')
                    <li class="menu-item {{ request()->routeIs('inventory.schedule.*') ? 'active' : '' }}">
                        <a href="{{ route('inventory.schedule.index') }}" class="menu-link">
                            <span class="menu-text">Schedule</span>
                        </a>
                    </li>
                    @endcan
                    @can('inventory_releases.view')
                    <li class="menu-item {{ request()->routeIs('inventory.releases.*') ? 'active' : '' }}">
                        <a href="{{ route('inventory.releases.index') }}" class="menu-link">
                            <span class="menu-text">Releases</span>
                        </a>
                    </li>
                    @endcan
                    @can('inventory_rentals.view')
                    <li class="menu-item {{ request()->routeIs('inventory.rentals.*') ? 'active' : '' }}">
                        <a href="{{ route('inventory.rentals.index') }}" class="menu-link">
                            <span class="menu-text">Rentals</span>
                        </a>
                    </li>
                    @endcan
                    @can('inventory_items.view')
                    <li class="menu-item {{ request()->routeIs('inventory.items.*') ? 'active' : '' }}">
                        <a href="{{ route('inventory.items.index') }}" class="menu-link">
                            <span class="menu-text">Items</span>
                        </a>
                    </li>
                    @endcan
                    @can('inventory_categories.view')
                    <li class="menu-item {{ request()->routeIs('inventory.categories.*') ? 'active' : '' }}">
                        <a href="{{ route('inventory.categories.index') }}" class="menu-link">
                            <span class="menu-text">Categories</span>
                        </a>
                    </li>
                    @endcan
                </ul>
            </li>
            @endcanany

            @can('bdrrm.view')
            <li class="menu-item {{ request()->routeIs('bdrrm.*') ? 'active open' : '' }}">
                <a href="javascript:void(0)" data-fc-type="collapse" class="menu-link">
                    <span class="menu-icon"><i class="mgc_umbrella_line"></i></span>
                    <span class="menu-text">BDRRM</span>
                    <span class="menu-arrow"></span>
                </a>
                <ul class="sub-menu {{ request()->routeIs('bdrrm.*') ? '' : 'hidden' }}">
                    <li class="menu-item {{ request()->routeIs('bdrrm.*') && ! request()->routeIs('bdrrm.centers.*') ? 'active' : '' }}">
                        <a href="{{ route('bdrrm.index') }}" class="menu-link"><span class="menu-text">Incidents</span></a>
                    </li>
                    <li class="menu-item {{ request()->routeIs('bdrrm.centers.*') ? 'active' : '' }}">
                        <a href="{{ route('bdrrm.centers.index') }}" class="menu-link"><span class="menu-text">Evacuation centers</span></a>
                    </li>
                </ul>
            </li>
            @endcan

            @feature('budget')
            @can('budget.view')
            <li class="menu-title">Finance</li>

            <li class="menu-item {{ request()->routeIs('budget.*') ? 'active' : '' }}">
                <a href="javascript:void(0)" data-fc-type="collapse" class="menu-link">
                    <span class="menu-icon"><i class="mgc_wallet_3_line"></i></span>
                    <span class="menu-text">Budget</span>
                    <span class="menu-arrow"></span>
                </a>
                <ul class="sub-menu {{ request()->routeIs('budget.*') ? '' : 'hidden' }}">
                    <li class="menu-item {{ request()->routeIs('budget.index') ? 'active' : '' }}">
                        <a href="{{ route('budget.index') }}" class="menu-link">
                            <span class="menu-text">Dashboard</span>
                        </a>
                    </li>
                    <li class="menu-item {{ request()->routeIs('budget.income-estimates.*') ? 'active' : '' }}">
                        <a href="{{ route('budget.income-estimates.index') }}" class="menu-link">
                            <span class="menu-text">Income Estimates</span>
                        </a>
                    </li>
                    <li class="menu-item {{ request()->routeIs('budget.programs.*') ? 'active' : '' }}">
                        <a href="{{ route('budget.programs.index') }}" class="menu-link">
                            <span class="menu-text">Programs (PPA)</span>
                        </a>
                    </li>
                    <li class="menu-item {{ request()->routeIs('budget.entry.*') ? 'active' : '' }}">
                        <a href="{{ route('budget.entry.index') }}" class="menu-link">
                            <span class="menu-text">Budget Entry</span>
                        </a>
                    </li>
                    <li class="menu-item {{ request()->routeIs('budget.line-items.*') ? 'active' : '' }}">
                        <a href="{{ route('budget.line-items.index') }}" class="menu-link">
                            <span class="menu-text">Line Items</span>
                        </a>
                    </li>
                    <li class="menu-item {{ request()->routeIs('budget.allocations.*') ? 'active' : '' }}">
                        <a href="{{ route('budget.allocations.index') }}" class="menu-link">
                            <span class="menu-text">Budget Matrix</span>
                        </a>
                    </li>
                    <li class="menu-item {{ request()->routeIs('budget.transactions.*') ? 'active' : '' }}">
                        <a href="{{ route('budget.transactions.index') }}" class="menu-link">
                            <span class="menu-text">Vouchers</span>
                        </a>
                    </li>
                    <li class="menu-item {{ request()->routeIs('budget.officers.*') ? 'active' : '' }}">
                        <a href="{{ route('budget.officers.index') }}" class="menu-link">
                            <span class="menu-text">Accountable Officers</span>
                        </a>
                    </li>
                    <li class="menu-item {{ request()->routeIs('budget.cash-advances.*') || request()->routeIs('budget.liquidations.*') ? 'active' : '' }}">
                        <a href="{{ route('budget.cash-advances.index') }}" class="menu-link">
                            <span class="menu-text">Cash Advances</span>
                            @php
                                $overdueCaCount = \App\Models\CashAdvance::where('status','open')
                                    ->where('deadline_date','<',now()->toDateString())->count();
                            @endphp
                            @if($overdueCaCount > 0)
                                <span class="menu-badge bg-danger text-white text-[10px] px-1.5 py-0.5 rounded-full ms-auto">{{ $overdueCaCount }}</span>
                            @endif
                        </a>
                    </li>
                    <li class="menu-item {{ request()->routeIs('budget.logs.*') ? 'active' : '' }}">
                        <a href="{{ route('budget.logs.index') }}" class="menu-link">
                            <span class="menu-text">Audit Log</span>
                        </a>
                    </li>
                    <li class="menu-item {{ request()->routeIs('budget.suppliers.*') ? 'active' : '' }}">
                        <a href="{{ route('budget.suppliers.index') }}" class="menu-link">
                            <span class="menu-text">Suppliers / Payees</span>
                        </a>
                    </li>
                    <li class="menu-item {{ request()->routeIs('budget.settings.*') ? 'active' : '' }}">
                        <a href="{{ route('budget.settings.index') }}" class="menu-link">
                            <span class="menu-text">Budget Settings</span>
                        </a>
                    </li>
                </ul>
            </li>
            @endcan
            @endfeature

            @php
                $canSystem = auth()->user()?->canAny(['settings.view', 'users.view', 'roles.view', 'addresses.view', 'login_logs.view', 'citizen_ids.template', 'documents.view']);
                $canActivityLogs = auth()->user()?->can('activity_logs.view');

                // The Settings link must land on a page the user may actually
                // open. settings.index itself needs settings.view, so someone
                // holding only users.view / roles.view / addresses.view is sent
                // to the first section they do have, instead of hitting a 403.
                $settingsLanding = match (true) {
                    auth()->user()?->can('settings.view')  => 'settings.index',
                    auth()->user()?->can('users.view')     => 'users.index',
                    auth()->user()?->can('roles.view')     => 'roles.index',
                    auth()->user()?->can('addresses.view') => 'addresses.index',
                    auth()->user()?->can('citizen_ids.template') => 'citizens.ids.template.designer',
                    auth()->user()?->can('documents.view')  => 'documents.templates.index',
                    auth()->user()?->can('login_logs.view') => 'settings.login-history',
                    default                                => null,
                };
            @endphp
            @if($canSystem || $canActivityLogs)
            <li class="menu-title">System</li>
            @endif

            @if($canSystem && $settingsLanding)
            <li class="menu-item {{ request()->routeIs('settings.index') || request()->routeIs('settings.update') || request()->routeIs('officials.*') || request()->routeIs('addresses.*') || request()->routeIs('users.*') || request()->routeIs('roles.*') || request()->routeIs('documents.templates.*') || request()->routeIs('settings.login-history') || request()->routeIs('settings.*') || request()->routeIs('citizens.ids.template.*') ? 'active' : '' }}">
                <a href="{{ route($settingsLanding) }}" class="menu-link">
                    <span class="menu-icon"><i class="mgc_settings_4_line"></i></span>
                    <span class="menu-text">Settings</span>
                </a>
            </li>
            @endif

            @if($canActivityLogs)
            <li class="menu-item {{ request()->routeIs('activity-logs*') ? 'active' : '' }}">
                <a href="{{ route('activity-logs.index') }}" class="menu-link">
                    <span class="menu-icon"><i class="mgc_history_line"></i></span>
                    <span class="menu-text">Activity Logs</span>
                </a>
            </li>
            @endif

        </ul>
    </div>
</div>
<!-- Sidenav Menu End  -->
