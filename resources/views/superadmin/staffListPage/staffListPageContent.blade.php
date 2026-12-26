<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Winsoft Solutions</title>
    <link href="{{ $versionedAsset('css/superadmin.css') }}" rel="stylesheet"/>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
</head>
<body>
<main class="main-content sd-page em-page">
    @foreach(['success', 'error'] as $messageType)
        @if(session()->has($messageType))
            <div class="alert alert-{{ $messageType === 'success' ? 'success' : 'danger' }} alert-dismissible fade show">
                <i class="bi {{ $messageType === 'success' ? 'bi-check-circle' : 'bi-exclamation-circle' }}"></i>
                {{ session()->get($messageType) }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif
    @endforeach

    @if($errors->any())
        <div class="alert alert-danger">
            @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <div class="sd-breadcrumb">
        <a href="{{ url('/superadminHomePage') }}">Dashboard</a>
        <i class="bi bi-chevron-right"></i>
        <span>Business Management</span>
        <i class="bi bi-chevron-right"></i>
        <strong>Staff Management</strong>
    </div>

    <section class="sd-banner">
        <div class="sd-banner-content">
            <span class="sd-eyebrow">BUSINESS MANAGEMENT</span>
            <h1>Staff Management</h1>
            <p>Manage employee accounts, technical staff and account availability.</p>
        </div>
        <i class="bi bi-people sd-banner-icon"></i>
    </section>

    <div class="sd-kpi-grid">
        @foreach([
            ['Total Employees', 'total', 'bi-people', 'dark', 'All staff and technicians'],
            ['Active Employees', 'active', 'bi-person-check', 'green', 'Accounts currently enabled'],
            ['Inactive Employees', 'inactive', 'bi-person-x', 'red', 'Disabled employee accounts'],
            ['Technicians', 'technicians', 'bi-tools', 'purple', 'Technical service team']
        ] as $stat)
            <article class="sd-kpi-card">
                <div class="sd-kpi-header">
                    <span>{{ $stat[0] }}</span>
                    <div class="sd-kpi-icon sd-{{ $stat[3] }}"><i class="bi {{ $stat[2] }}"></i></div>
                </div>
                <h3>{{ number_format($stats[$stat[1]]) }}</h3>
                <div class="sd-kpi-footer">{{ $stat[4] }}</div>
            </article>
        @endforeach
    </div>

    <section class="sd-card">
        <div class="sd-card-header">
            <div>
                <h2>Employee Directory</h2>
                <p>Manage your staff and technician accounts.</p>
            </div>
            <a href="{{ url('/superadmin/staffList/addStaff') }}" class="em-primary-btn"><i class="bi bi-plus-lg"></i> Add Staff</a>
        </div>

        <form method="get" action="{{ url('/superadmin/staffList') }}" class="em-filter-bar">
            <div class="em-search">
                <i class="bi bi-search"></i>
                <input type="search" name="search" value="{{ $search }}" placeholder="Search name, email or phone..." aria-label="Search employees">
            </div>

            <select name="role" class="form-select" aria-label="Filter by role">
                <option value="all">All Roles</option>
                <option value="staff" @selected($currentRole === 'staff')>Staff</option>
                <option value="technician" @selected($currentRole === 'technician')>Technician</option>
            </select>

            <select name="status" class="form-select" aria-label="Filter by status">
                <option value="all">All Statuses</option>
                <option value="active" @selected($currentStatus === 'active')>Active</option>
                <option value="inactive" @selected($currentStatus === 'inactive')>Inactive</option>
            </select>

            <button type="submit" class="em-primary-btn">Search</button>
            <a href="{{ url('/superadmin/staffList') }}" class="em-outline-btn"><i class="bi bi-arrow-counterclockwise"></i> Reset</a>
        </form>

        <div class="em-result-bar">
            Showing {{ $users->firstItem() ?? 0 }} - {{ $users->lastItem() ?? 0 }} of {{ $users->total() }} employees
        </div>

        <div class="table-responsive">
            <table class="table sd-table em-table align-middle">
                <thead>
                    <tr>
                        <th>Employee</th>
                        <th>Contact Number</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Created Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $user)
                        <tr>
                            <td>
                                <div class="em-employee">
                                    <div class="em-avatar {{ $user->role === 'technician' ? 'em-avatar-purple' : 'em-avatar-blue' }}">
                                        {{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}
                                    </div>
                                    <div class="em-employee-info">
                                        <strong>{{ $user->name }}</strong>
                                        <span>{{ $user->email }}</span>
                                        <small>Employee #{{ $user->user_id }}</small>
                                    </div>
                                </div>
                            </td>

                            <td>{{ $user->phone_number ?: 'Not provided' }}</td>

                            <td>
                                <span class="em-role em-role-{{ $user->role }}">
                                    <i class="bi {{ $user->role === 'technician' ? 'bi-tools' : 'bi-person-badge' }}"></i>
                                    {{ ucfirst($user->role) }}
                                </span>
                            </td>

                            <td>
                                <span class="em-account-status em-status-{{ $user->status }}">
                                    <span></span>{{ ucfirst($user->status) }}
                                </span>
                            </td>

                            <td>{{ $user->created_at?->format('d M Y') ?? '-' }}</td>

                            <td>
                                <div class="em-actions">
                                    <a href="{{ url('/superadmin/staffList/edit/'.$user->user_id) }}" class="em-edit-btn">
                                        <i class="bi bi-pencil-square"></i> Edit
                                    </a>

                                    <button type="button"
                                        class="em-status-btn {{ $user->status === 'active' ? 'em-deactivate-btn' : 'em-activate-btn' }}"
                                        data-bs-toggle="modal"
                                        data-bs-target="#employeeStatusModal"
                                        data-action="{{ url('/superadmin/staffList/status/'.$user->user_id) }}"
                                        data-name="{{ $user->name }}"
                                        data-status="{{ $user->status === 'active' ? 'inactive' : 'active' }}">
                                        <i class="bi {{ $user->status === 'active' ? 'bi-person-x' : 'bi-person-check' }}"></i>
                                        {{ $user->status === 'active' ? 'Deactivate' : 'Activate' }}
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <div class="sd-empty">
                                    <i class="bi bi-people"></i>
                                    <h3>No employees found</h3>
                                    <p>Try changing the filters or add a new employee.</p>
                                    <a href="{{ url('/superadmin/staffList') }}" class="em-outline-btn mt-3">Clear Filters</a>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($users->hasPages())
            <div class="em-pagination">
                @if($users->onFirstPage())
                    <span class="em-outline-btn em-disabled">Previous</span>
                @else
                    <a href="{{ $users->previousPageUrl() }}" class="em-outline-btn"><i class="bi bi-chevron-left"></i> Previous</a>
                @endif

                <span>Page {{ $users->currentPage() }} of {{ $users->lastPage() }}</span>

                @if($users->hasMorePages())
                    <a href="{{ $users->nextPageUrl() }}" class="em-outline-btn">Next <i class="bi bi-chevron-right"></i></a>
                @else
                    <span class="em-outline-btn em-disabled">Next</span>
                @endif
            </div>
        @endif
    </section>

    <div class="em-account-notice">
        <div class="em-notice-icon"><i class="bi bi-shield-check"></i></div>
        <div>
            <strong>Employee Account Management</strong>
            <p>Deactivating an employee prevents account access while preserving previous service requests, customer messages and other business records.</p>
        </div>
    </div>
</main>

<div class="modal fade" id="employeeStatusModal" tabindex="-1" aria-labelledby="employeeStatusTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content em-status-modal">
            <form method="post" id="employeeStatusForm">
                @csrf
                <input type="hidden" name="status" id="employeeNewStatus">

                <div class="modal-header">
                    <h5 class="modal-title" id="employeeStatusTitle">Change Account Status</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body">
                    <div class="em-modal-icon" id="employeeModalIcon"><i class="bi bi-person-x"></i></div>
                    <h4 id="employeeModalHeading"></h4>
                    <p id="employeeModalDescription"></p>
                    <div class="em-modal-employee" id="employeeModalName"></div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="em-outline-btn" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="em-primary-btn" id="employeeConfirmButton">Confirm</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    const employeeStatusModal = document.getElementById('employeeStatusModal');

    employeeStatusModal.addEventListener('show.bs.modal', function(event) {
        const button = event.relatedTarget;
        const employeeName = button.dataset.name;
        const newStatus = button.dataset.status;
        const isDeactivate = newStatus === 'inactive';

        document.getElementById('employeeStatusForm').action = button.dataset.action;
        document.getElementById('employeeNewStatus').value = newStatus;
        document.getElementById('employeeModalName').textContent = employeeName;

        document.getElementById('employeeStatusTitle').textContent = isDeactivate ? 'Deactivate Employee' : 'Activate Employee';
        document.getElementById('employeeModalHeading').textContent = isDeactivate ? 'Deactivate this account?' : 'Restore employee access?';

        document.getElementById('employeeModalDescription').textContent = isDeactivate
            ? 'This employee will no longer be allowed to access the staff or technician panel. Existing business records will be preserved.'
            : 'This employee will be able to access the assigned employee panel again.';

        const modalIcon = document.getElementById('employeeModalIcon');
        modalIcon.className = 'em-modal-icon ' + (isDeactivate ? 'em-modal-danger' : 'em-modal-success');
        modalIcon.querySelector('i').className = isDeactivate ? 'bi bi-person-x' : 'bi bi-person-check';

        const confirmButton = document.getElementById('employeeConfirmButton');
        confirmButton.textContent = isDeactivate ? 'Deactivate Account' : 'Activate Account';
        confirmButton.className = 'em-primary-btn ' + (isDeactivate ? 'em-danger-btn' : 'em-success-btn');
    });
</script>
</body>
</html>