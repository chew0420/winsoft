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
    @if($errors->any())
        <div class="alert alert-danger">
            <strong>Please check the following information:</strong>
            @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <div class="sd-breadcrumb">
        <a href="{{ url('/superadminHomePage') }}">Dashboard</a>
        <i class="bi bi-chevron-right"></i>
        <a href="{{ url('/superadmin/staffList') }}">Staff Management</a>
        <i class="bi bi-chevron-right"></i>
        <strong>{{ $isEdit ? 'Edit Employee' : 'Add Employee' }}</strong>
    </div>

    <section class="sd-banner">
        <div class="sd-banner-content">
            <span class="sd-eyebrow">STAFF MANAGEMENT</span>
            <h1>{{ $isEdit ? 'Edit Employee' : 'Add New Employee' }}</h1>
            <p>{{ $isEdit ? 'Update employee information and account credentials.' : 'Create a new staff or technician account for your business.' }}</p>
        </div>
        <i class="bi bi-person-badge sd-banner-icon"></i>
    </section>

    <form method="post" action="{{ $isEdit ? url('/superadmin/staffList/update/'.$employee->user_id) : url('/superadmin/staffList/store') }}" id="employeeForm">
        @csrf

        <div class="em-form-layout">
            <div class="em-form-main">

                {{-- Personal Information --}}
                <section class="ws-card">
                    <div class="ws-card-header">
                        <div class="ws-section-icon"><i class="bi bi-person"></i></div>
                        <div>
                            <h2>Personal Information</h2>
                            <p>Enter the employee's basic information.</p>
                        </div>
                    </div>

                    <div class="ws-card-body ws-form-grid">
                        <div class="ws-form-group ws-full-width">
                            <label for="employeeName">Full Name <span>*</span></label>
                            <input type="text" name="name" id="employeeName" class="form-control" value="{{ is_string(old('name')) ? old('name') : $employee->name }}" maxlength="100" placeholder="Enter employee full name" required>
                        </div>

                        <div class="ws-form-group">
                            <label for="employeeEmail">Email Address <span>*</span></label>
                            <input type="email" name="email" id="employeeEmail" class="form-control" value="{{ is_string(old('email')) ? old('email') : $employee->email }}" maxlength="100" placeholder="employee@example.com" required>
                            <small>This email will be used to log in.</small>
                        </div>

                        <div class="ws-form-group">
                            <label for="employeePhone">Phone Number</label>
                            <input type="tel" name="phone_number" id="employeePhone" class="form-control" value="{{ is_string(old('phone_number')) ? old('phone_number') : $employee->phone_number }}" maxlength="20" placeholder="012-3456789">
                        </div>
                    </div>
                </section>

                {{-- Employee Role --}}
                <section class="ws-card">
                    <div class="ws-card-header">
                        <div class="ws-section-icon"><i class="bi bi-person-badge"></i></div>
                        <div>
                            <h2>Employee Role</h2>
                            <p>Define which employee panel this account can access.</p>
                        </div>
                    </div>

                    <div class="ws-card-body">
                        @php
                            $employeeRoles = [
                                ['staff', 'Staff', 'bi-person-badge', 'Manage orders, products, categories and customer enquiries.'],
                                ['technician', 'Technician', 'bi-tools', 'Manage assigned repair jobs and technical service records.']
                            ];
                        @endphp

                        <div class="em-role-options">
                            @foreach($employeeRoles as $roleOption)
                                <label class="em-role-option">
                                    <input type="radio" name="role" value="{{ $roleOption[0] }}" @checked(($isEdit ? $employee->role : old('role', $employee->role)) === $roleOption[0]) @disabled($isEdit) required>

                                    <div class="em-role-option-content">
                                        <div class="em-role-option-icon"><i class="bi {{ $roleOption[2] }}"></i></div>
                                        <div class="em-role-option-info">
                                            <strong>{{ $roleOption[1] }}</strong>
                                            <span>{{ $roleOption[3] }}</span>
                                        </div>
                                        <div class="em-role-radio"></div>
                                    </div>
                                </label>
                            @endforeach
                        </div>

                        @if($isEdit)
                            <div class="ws-tip">
                                <i class="bi bi-info-circle"></i>
                                <span>Employee roles cannot be changed here to protect existing work assignments and business records.</span>
                            </div>
                        @endif
                    </div>
                </section>

                {{-- Account Security --}}
                <section class="ws-card">
                    <div class="ws-card-header">
                        <div class="ws-section-icon"><i class="bi bi-shield-lock"></i></div>
                        <div>
                            <h2>Account Security</h2>
                            <p>{{ $isEdit ? 'Leave both password fields empty to keep the current password.' : 'Set a secure password for the new employee.' }}</p>
                        </div>
                    </div>

                    <div class="ws-card-body ws-form-grid">
                        <div class="ws-form-group">
                            <label for="employeePassword">{{ $isEdit ? 'New Password' : 'Password' }} @if(!$isEdit)<span>*</span>@endif</label>

                            <div class="em-password-wrapper">
                                <input type="password" name="password" id="employeePassword" class="form-control" minlength="15" maxlength="72" autocomplete="new-password" placeholder="{{ $isEdit ? 'Leave blank to keep password' : 'Minimum 15 characters' }}" @if(!$isEdit) required @endif>
                                <button type="button" class="em-password-toggle" data-target="employeePassword" aria-label="Show password"><i class="bi bi-eye"></i></button>
                            </div>

                            <small>
                                Use at least 15 characters.
                                Passwords must not exceed 72 UTF-8 bytes.
                            </small>
                        </div>

                        <div class="ws-form-group">
                            <label for="employeeConfirmPassword">Confirm Password @if(!$isEdit)<span>*</span>@endif</label>

                            <div class="em-password-wrapper">
                                <input type="password" name="password_confirmation" id="employeeConfirmPassword" class="form-control" maxlength="72" autocomplete="new-password" placeholder="Re-enter password" @if(!$isEdit) required @endif>
                                <button type="button" class="em-password-toggle" data-target="employeeConfirmPassword" aria-label="Show password"><i class="bi bi-eye"></i></button>
                            </div>

                            <small id="passwordMatchMessage"></small>
                        </div>
                    </div>

                    <div class="ws-card-footer">
                        <a href="{{ url('/superadmin/staffList') }}" class="em-outline-btn"><i class="bi bi-arrow-left"></i> Cancel</a>
                        <button type="submit" class="em-primary-btn"><i class="bi bi-check2"></i> {{ $isEdit ? 'Save Changes' : 'Create Employee' }}</button>
                    </div>
                </section>
            </div>

            {{-- Account Preview --}}
            <aside class="em-form-sidebar">
                <section class="ws-card">
                    <div class="ws-card-header">
                        <div>
                            <h2>Account Preview</h2>
                            <p>Employee account information.</p>
                        </div>
                    </div>

                    <div class="ws-card-body">
                        <div class="em-preview-profile">
                            <div class="em-preview-avatar" id="employeePreviewAvatar">
                                {{ $employee->name ? mb_strtoupper(mb_substr($employee->name, 0, 1)) : '?' }}
                            </div>

                            <h3 id="employeePreviewName">{{ $employee->name ?: 'New Employee' }}</h3>
                            <p id="employeePreviewEmail">{{ $employee->email ?: 'employee@example.com' }}</p>
                            <span class="em-role em-role-{{ $employee->role }}" id="employeePreviewRole">{{ ucfirst($employee->role) }}</span>
                        </div>

                        <div class="em-preview-details">
                            <div>
                                <span>Account Status</span>
                                <strong>{{ ucfirst($employee->status ?? 'active') }}</strong>
                            </div>

                            @if($isEdit)
                                <div>
                                    <span>Employee ID</span>
                                    <strong>#{{ $employee->user_id }}</strong>
                                </div>
                                <div>
                                    <span>Created Date</span>
                                    <strong>{{ $employee->created_at?->format('d M Y') ?? '-' }}</strong>
                                </div>
                            @endif
                        </div>
                    </div>
                </section>

                <section class="ws-card">
                    <div class="ws-card-header">
                        <div>
                            <h2>Role Permissions</h2>
                            <p>Available employee functions.</p>
                        </div>
                    </div>

                    <div class="ws-card-body">
                        <div id="staffPermissionList" class="em-permission-list">
                            <div><i class="bi bi-check-circle"></i> Manage Orders</div>
                            <div><i class="bi bi-check-circle"></i> Manage Products</div>
                            <div><i class="bi bi-check-circle"></i> Manage Categories</div>
                            <div><i class="bi bi-check-circle"></i> Customer Messages</div>
                        </div>

                        <div id="technicianPermissionList" class="em-permission-list">
                            <div><i class="bi bi-check-circle"></i> View Assigned Jobs</div>
                            <div><i class="bi bi-check-circle"></i> Update Service Status</div>
                            <div><i class="bi bi-check-circle"></i> View Job History</div>
                        </div>
                    </div>
                </section>
            </aside>
        </div>
    </form>
</main>

<script>
    const employeeName = document.getElementById('employeeName');
    const employeeEmail = document.getElementById('employeeEmail');
    const employeePassword = document.getElementById('employeePassword');
    const employeeConfirmPassword = document.getElementById('employeeConfirmPassword');
    const employeeRoles = document.querySelectorAll('input[name="role"]');

    function updateEmployeePreview() {
        const name = employeeName.value.trim();
        const email = employeeEmail.value.trim();
        const selectedRole = document.querySelector('input[name="role"]:checked');
        const role = selectedRole ? selectedRole.value : 'staff';

        document.getElementById('employeePreviewName').textContent = name || 'New Employee';
        document.getElementById('employeePreviewAvatar').textContent = name ? Array.from(name)[0].toUpperCase() : '?';
        document.getElementById('employeePreviewEmail').textContent = email || 'employee@example.com';

        const roleBadge = document.getElementById('employeePreviewRole');
        roleBadge.textContent = role.charAt(0).toUpperCase() + role.slice(1);
        roleBadge.className = 'em-role em-role-' + role;

        document.getElementById('staffPermissionList').hidden = role !== 'staff';
        document.getElementById('technicianPermissionList').hidden = role !== 'technician';
    }

    function validateEmployeePassword() {
        const password = employeePassword.value;
        const confirmation = employeeConfirmPassword.value;
        const message = document.getElementById('passwordMatchMessage');

        employeeConfirmPassword.setCustomValidity('');

        if(!password && !confirmation) {
            message.textContent = '';
            return;
        }

        if(password !== confirmation) {
            message.textContent = 'Passwords do not match.';
            message.style.color = '#dc2626';
            employeeConfirmPassword.setCustomValidity('Passwords do not match.');
        } else {
            message.textContent = 'Passwords match.';
            message.style.color = '#15803d';
        }
    }

    document.querySelectorAll('.em-password-toggle').forEach(button => {
        button.addEventListener('click', function() {
            const input = document.getElementById(this.dataset.target);
            const isHidden = input.type === 'password';

            input.type = isHidden ? 'text' : 'password';
            this.querySelector('i').className = isHidden ? 'bi bi-eye-slash' : 'bi bi-eye';
            this.setAttribute('aria-label', isHidden ? 'Hide password' : 'Show password');
        });
    });

    employeeName.addEventListener('input', updateEmployeePreview);
    employeeEmail.addEventListener('input', updateEmployeePreview);
    employeeRoles.forEach(input => input.addEventListener('change', updateEmployeePreview));

    employeePassword.addEventListener('input', validateEmployeePassword);
    employeeConfirmPassword.addEventListener('input', validateEmployeePassword);

    updateEmployeePreview();
</script>
</body>
</html>