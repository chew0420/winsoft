<div class="d-flex">
        <main class="main-content pl-page sr-page">

            @foreach(['success', 'error'] as $messageType)
                @if(session()->has($messageType))
                    <div class="alert alert-{{ $messageType == 'success' ? 'success' : 'danger' }} alert-dismissible fade show">
                        {{ session()->get($messageType) }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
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

            <nav class="pl-breadcrumb" aria-label="Breadcrumb">
                <a href="{{ url('/superadminHomePage') }}">Dashboard</a><i class="bi bi-chevron-right"></i><span>Service Requests</span>
            </nav>
            <section class="pl-banner">
                <div class="pl-banner-content">
                    <h1>Service Request Management</h1>
                    <p>Manage repair bookings, technician assignments and service progress.</p>
                </div>
                <div class="pl-banner-icon"><i class="bi bi-tools"></i></div>
            </section>

            @php
                $statusLabels = [
                    'all' => 'All Requests',
                    'pending' => 'Pending',
                    'confirmed' => 'Confirmed',
                    'in-progress' => 'In Progress',
                    'completed' => 'Completed',
                    'cancelled' => 'Cancelled'
                ];

                $statusColors = [
                    'all' => 'dark',
                    'pending' => 'warning',
                    'confirmed' => 'info',
                    'in-progress' => 'primary',
                    'completed' => 'success',
                    'cancelled' => 'danger'
                ];
            @endphp

            @php
                $statusIcons = ['all' => 'bi-clipboard-data', 'pending' => 'bi-clock', 'confirmed' => 'bi-person-check', 'in-progress' => 'bi-tools', 'completed' => 'bi-check-circle', 'cancelled' => 'bi-x-circle'];
            @endphp

            <div class="sr-stats">
                @foreach($statusLabels as $key => $label)
                    <a href="{{ url('/superadmin/serviceRequestList?status='.$key) }}" class="sr-stat {{ $current_status == $key ? 'sr-stat-active' : '' }}" @if($current_status == $key) aria-current="page" @endif>
                        <div class="sr-stat-icon sr-tone-{{ $statusColors[$key] }}"><i class="bi {{ $statusIcons[$key] }}"></i></div>
                        <div><span>{{ $label }}</span><strong>{{ $counts[$key] }}</strong></div>
                    </a>
                @endforeach
            </div>

            <section class="pl-workspace sr-workspace">
                <div class="pl-workspace-header">
                    <div><h2>{{ $statusLabels[$current_status] }}</h2><p>{{ $requests->count() }} service requests</p></div>
                    <div class="pl-search"><i class="bi bi-search"></i><input type="search" id="requestSearch" placeholder="Search service requests..." aria-label="Search service requests"></div>
                </div>
                <div class="table-responsive">
                    <table class="table sr-table align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Customer</th>
                                <th>Device & Service</th>
                                <th>Appointment</th>
                                <th>Location</th>
                                <th>Technician</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>

                        <tbody>
                            @forelse($requests as $service)
                                <tr class="service-request-row">
                                    <td class="fw-bold">#{{ $service->request_id }}</td>

                                    <td>
                                        <strong>{{ $service->user->name ?? 'Unknown' }}</strong><br>
                                        <small class="text-muted">{{ $service->user->phone_number ?? '-' }}</small>
                                    </td>

                                    <td>
                                        <strong>{{ $service->device_type ?? 'Unknown Device' }}</strong><br>
                                        <small>{{ $service->device_brand }} {{ $service->device_model }}</small><br>
                                        <small class="text-muted">{{ $service->service_type }}</small>
                                    </td>

                                    <td>
                                        {{ $service->preferred_date ? date('d M Y', strtotime($service->preferred_date)) : '-' }}<br>
                                        <small class="text-muted">{{ $service->preferred_time ? date('h:i A', strtotime($service->preferred_time)) : '-' }}</small>
                                    </td>

                                    <td>
                                        @if($service->service_option == 'walk-in')
                                            <span class="sr-pill sr-tone-secondary">Walk-in</span><br>
                                            <small>{{ $service->service_location ?? 'Not specified' }}</small>
                                        @else
                                            <span class="sr-pill sr-tone-info">On-Site</span><br>
                                            <small>{{ \Illuminate\Support\Str::limit($service->address ?? '', 35) }}</small>
                                        @endif
                                    </td>

                                    <td>
                                        {{ $service->technician->name ?? 'Not Assigned' }}
                                    </td>

                                    <td>
                                        <span class="sr-pill sr-tone-{{ $statusColors[$service->status] ?? 'secondary' }}">
                                            {{ $statusLabels[$service->status] ?? $service->status }}
                                        </span>
                                    </td>

                                    <td>
                                        <div class="sr-actions">
                                            <button type="button" class="sr-btn sr-btn-outline" data-bs-toggle="modal" data-bs-target="#requestView{{ $service->request_id }}">
                                                <i class="bi bi-eye"></i> View
                                            </button>

                                            @if(in_array($service->status, ['pending', 'confirmed', 'in-progress']))
                                                <button type="button" class="sr-btn sr-btn-primary" data-bs-toggle="modal" data-bs-target="#assignModal{{ $service->request_id }}">
                                                    <i class="bi bi-person-plus"></i> {{ $service->technician_id ? 'Reassign' : 'Assign' }}
                                                </button>
                                            @endif

                                            @if(in_array($service->status, ['pending', 'confirmed']))
                                                <form method="POST"
                                                    action="{{ route('superadmin.cancelServiceRequest', $service->request_id) }}"
                                                    onsubmit="return confirm('Are you sure you want to cancel this service request?');">

                                                    @csrf

                                                    <button type="submit"
                                                            class="sr-btn sr-btn-outline text-danger border-danger">
                                                        <i class="bi bi-x-circle"></i> Cancel
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center py-5 text-muted">
                                        <i class="bi bi-inbox fs-1"></i>
                                        <p class="mt-2 mb-0">No service requests found.</p>
                                    </td>
                                </tr>
                            @endforelse

                            <tr id="noMatchingRequests" style="display: none;">
                                <td colspan="8" class="text-center py-4 text-muted">No matching service requests.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- Modals --}}
            @foreach($requests as $service)

                {{-- View Details --}}
                <div class="modal fade sr-modal" id="requestView{{ $service->request_id }}" tabindex="-1">
                    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                        <div class="modal-content">
                            <div class="modal-header">
                                <div class="sr-modal-title"><div class="sr-modal-icon"><i class="bi bi-clipboard-check"></i></div><div><h5 class="modal-title">Service Request #{{ $service->request_id }}</h5><p>Customer, appointment and repair information</p></div></div>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>

                            <div class="modal-body">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <strong>Customer</strong>
                                        <p>{{ $service->user->name ?? 'Unknown' }}</p>
                                        <strong>Email</strong>
                                        <p>{{ $service->user->email ?? '-' }}</p>
                                        <strong>Phone</strong>
                                        <p>{{ $service->user->phone_number ?? '-' }}</p>
                                        <strong>Device</strong>
                                        <p>{{ $service->device_type }} {{ $service->device_brand }} {{ $service->device_model }}</p>
                                        <strong>Service Type</strong>
                                        <p>{{ $service->service_type }}</p>
                                    </div>

                                    <div class="col-md-6">
                                        <strong>Appointment</strong>
                                        <p>{{ $service->preferred_date ?? '-' }} · {{ $service->preferred_time ?? '-' }}</p>
                                        <strong>Technician</strong>
                                        <p>{{ $service->technician->name ?? 'Not Assigned' }}</p>
                                        <strong>Status</strong>
                                        <p>{{ $statusLabels[$service->status] ?? $service->status }}</p>
                                        <strong>Quotation</strong>
                                        <p>{{ !is_null($service->quotation) ? 'RM '.number_format($service->quotation, 2) : 'Pending' }}</p>
                                        <strong>Final Price</strong>
                                        <p>{{ !is_null($service->final_price) ? 'RM '.number_format($service->final_price, 2) : 'Pending' }}</p>
                                    </div>
                                </div>

                                <hr>

                                <strong>Service Location</strong>
                                <p>{{ $service->service_option == 'walk-in' ? ($service->service_location ?? 'Not specified') : ($service->address ?? 'Not provided') }}</p>

                                <strong>Problem Description</strong>
                                <p>{{ $service->problem_description ?? 'Not provided' }}</p>

                                <strong>Repair History</strong>
                                <div class="bg-light rounded p-3 mt-2" style="white-space: pre-wrap;">{{ $service->technician_notes ?? 'No updates yet.' }}</div>
                            </div>

                            <div class="modal-footer">
                                <button type="button" class="sr-btn sr-btn-outline" data-bs-dismiss="modal">Close</button>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Assign Technician --}}
                @if(in_array($service->status, ['pending', 'confirmed', 'in-progress']))
                    <div class="modal fade sr-modal" id="assignModal{{ $service->request_id }}" tabindex="-1">
                        <div class="modal-dialog modal-dialog-centered">
                            <div class="modal-content">
                                <form method="post" action="{{ url('/superadmin/serviceRequestList/assign/'.$service->request_id) }}">
                                    @csrf
                                    <input type="hidden"
                                        name="expected_status"
                                        value="{{ $service->status }}">

                                    <div class="modal-header">
                                        <div class="sr-modal-title"><div class="sr-modal-icon"><i class="bi bi-person-check"></i></div><div><h5 class="modal-title">{{ $service->technician_id ? 'Reassign Technician' : 'Assign Technician' }}</h5><p>Service request #{{ $service->request_id }}</p></div></div>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>

                                    <div class="modal-body">
                                        <div class="sr-assignment-summary">
                                            <div><span>Customer</span><strong>{{ $service->user->name ?? 'Unknown' }}</strong></div>
                                            <div><span>Device</span><strong>{{ $service->device_type }} {{ $service->device_brand }} {{ $service->device_model }}</strong></div>
                                            <div><span>Service</span><strong>{{ $service->service_type ?? '-' }}</strong></div>
                                            <div><span>Current technician</span><strong>{{ $service->technician->name ?? 'Not Assigned' }}</strong></div>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label" for="technician{{ $service->request_id }}">Select Technician</label>
                                            <select id="technician{{ $service->request_id }}" name="technician_id" class="form-select" required>
                                                <option value="">Select Technician</option>
                                                @foreach($technicians as $technician)
                                                    <option value="{{ $technician->user_id }}" {{ $service->technician_id == $technician->user_id ? 'selected' : '' }}>{{ $technician->name }}</option>
                                                @endforeach
                                            </select>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label" for="quotation{{ $service->request_id }}">Quotation (RM) <span class="sr-optional">(optional)</span></label>
                                            <input id="quotation{{ $service->request_id }}"
                                                type="number"
                                                name="quotation"
                                                class="form-control"
                                                min="0"
                                                max="99999999.99"
                                                step="0.01"
                                                value="{{ $service->quotation }}"
                                                placeholder="Optional estimated cost"
                                                @disabled($service->status === 'in-progress')>
                                        </div>

                                        @if($technicians->isEmpty())
                                            <div class="sr-notice sr-notice-warning"><i class="bi bi-exclamation-circle"></i><span>No active technicians are available for assignment.</span></div>
                                        @else
                                            <div class="sr-notice"><i class="bi bi-info-circle"></i><span>{{ $service->technician_id ? 'The selected technician will replace the current assignment.' : 'Assigning a technician will confirm this service request.' }}</span></div>
                                        @endif
                                    </div>

                                    <div class="modal-footer">
                                        <button type="button" class="sr-btn sr-btn-outline" data-bs-dismiss="modal">Cancel</button>
                                        <button type="submit" class="sr-btn sr-btn-primary" @if($technicians->isEmpty()) disabled @endif><i class="bi bi-check2"></i> {{ $service->technician_id ? 'Confirm Reassignment' : 'Confirm Assignment' }}</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                @endif

            @endforeach
        </main>
    </div>

    <script>
        document.getElementById('requestSearch').addEventListener('input', function() {
            const keyword = this.value.toLowerCase().trim();
            const rows = document.querySelectorAll('.service-request-row');
            let visibleCount = 0;

            rows.forEach(row => {
                const visible = row.textContent.toLowerCase().includes(keyword);
                row.style.display = visible ? '' : 'none';

                if(visible) visibleCount++;
            });

            document.getElementById('noMatchingRequests').style.display = rows.length > 0 && visibleCount === 0 ? '' : 'none';
        });
    </script>
