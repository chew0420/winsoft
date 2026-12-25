<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Winsoft Solutions</title>
</head>
<body>
<div class="service-page {{ $activeTheme === 'corporate' ? 'cp-service-page' : ($activeTheme === 'minimalist' ? 'ml-service-page' : '') }}">
    <div class="service-main-container">
        @if($activeTheme === 'corporate')
            <div class="cp-portal-breadcrumb">
                <a href="{{ url('/customerHomePage') }}">Home</a>
                <i class="fas fa-chevron-right"></i>
                <span>Technical Services</span>
            </div>
        @endif
        
        <div class="service-page-header">
            @if($activeTheme === 'minimalist')
                <span class="service-eyebrow">PERSONALISED CARE</span>
                <h1>Care for your technology.</h1>
                <p>Thoughtful service, professional expertise, and attention to every detail.</p>
            @else
                <span class="service-eyebrow">Technical Support</span>
                <h1>Book a Repair Service</h1>
                <p>Tell us about your device and preferred appointment time. Our team will review your request and contact you to confirm the booking.</p>
            @endif
        </div>

        <div class="service-layout">

            <div class="service-form-card">
                <div class="service-card-header">
                    @if($activeTheme === 'minimalist')
                        <span>YOUR APPOINTMENT</span>
                        <h2>Arrange a service.</h2>
                    @else
                        <div class="service-step-number">1</div>
                        <div>
                            <span>Service Request</span>
                            <h2>Tell Us About Your Device</h2>
                        </div>
                    @endif
                </div>

                @if($errors->any())
                    <div class="service-validation-errors">
                        <strong><i class="fas fa-circle-exclamation"></i> Please check your booking information.</strong>
                        @foreach($errors->all() as $error)
                            <p>{{ $error }}</p>
                        @endforeach
                    </div>
                @endif

                @php
                    $oldScalar = static function(
                        $key,
                        $default = ''
                    ) {

                        $value = old($key, $default);

                        return (
                            is_scalar($value) ||
                            $value === null
                        ) ? $value : $default;

                    };
                @endphp

                <form method="post" action="{{ url('/customer/service') }}" id="serviceBookingForm">
                    @csrf

                    <div class="service-section-title">
                        <h3>Customer Information</h3>
                        <p>Your contact information is taken from your customer profile.</p>
                    </div>

                    <div class="service-form-grid">
                        <div class="service-form-group">
                            <label>Name</label>
                            <input type="text" value="{{ $customer->name }}" disabled>
                        </div>

                        <div class="service-form-group">
                            <label>Email</label>
                            <input type="email" value="{{ $customer->email }}" disabled>
                        </div>

                        <div class="service-form-group service-full-width">
                            <label>Phone Number</label>
                            <input type="text" value="{{ $customer->phone_number }}" disabled>
                        </div>
                    </div>

                    <div class="service-divider"></div>

                    <div class="service-section-title">
                        <h3>Device & Service</h3>
                        <p>Tell us what device you need help with and what type of service is required.</p>
                    </div>

                    <div class="service-form-grid">
                        <div class="service-form-group">
                            <label>Service Type <span>*</span></label>
                            <select name="service_type" required>
                                <option value="" disabled selected>Select service type</option>
                                <option value="Diagnosis & Repair">Diagnosis & Repair</option>
                                <option value="Hardware Repair / Upgrade">Hardware Repair / Upgrade</option>
                                <option value="Software / System Support">Software / System Support</option>
                                <option value="Data Recovery">Data Recovery</option>
                                <option value="Network / Wi-Fi Support">Network / Wi-Fi Support</option>
                                <option value="Business IT Support">Business IT Support</option>
                                <option value="Other Technical Support">Other Technical Support</option>
                            </select>
                        </div>

                        <div class="service-form-group">
                            <label>Device Type <span>*</span></label>
                            <select name="device_type" required>
                                <option value="" disabled selected>Select device type</option>
                                <option value="Desktop Computer">Desktop Computer</option>
                                <option value="Laptop">Laptop</option>
                                <option value="Smartphone">Smartphone</option>
                                <option value="Tablet">Tablet</option>
                                <option value="Printer">Printer</option>
                                <option value="Monitor">Monitor</option>
                                <option value="Server">Server</option>
                                <option value="Network Device">Network Device</option>
                                <option value="Other Electronic Device">Other Electronic Device</option>
                            </select>
                        </div>

                        <div class="service-form-group">
                            <label>Device Brand <span>*</span></label>
                            <select name="device_brand" required>
                                <option value="" disabled selected>Select device brand</option>
                                <option value="Apple">Apple</option>
                                <option value="Acer">Acer</option>
                                <option value="ASUS">ASUS</option>
                                <option value="Dell">Dell</option>
                                <option value="HP">HP</option>
                                <option value="Lenovo">Lenovo</option>
                                <option value="MSI">MSI</option>
                                <option value="Samsung">Samsung</option>
                                <option value="Huawei">Huawei</option>
                                <option value="Others">Others</option>
                            </select>
                        </div>

                        <div class="service-form-group">
                            <label>Device Model</label>
                            <input
                                type="text"
                                name="device_model"
                                maxlength="100"
                                placeholder="Example: ASUS TUF A15"
                                value="{{ $oldScalar('device_model') }}"
                            >
                            <small>If you know the device model, enter it here.</small>
                        </div>

                        <div class="service-form-group service-full-width">
                            <label>Problem Description <span>*</span></label>
                            <textarea
                                name="problem_description"
                                rows="5"
                                maxlength="2000"
                                required
                                placeholder="Example: Laptop cannot turn on, screen is flickering, Wi-Fi keeps disconnecting..."
                            >{{ $oldScalar('problem_description') }}</textarea>
                            <small>Please describe the symptoms as clearly as possible.</small>
                        </div>
                    </div>

                    <div class="service-divider"></div>

                    <div class="service-section-title">
                        <h3>Service Location</h3>
                        <p>Choose whether you would like to visit us or request an on-site technician.</p>
                    </div>

                    <div class="service-option-grid">
                        <label class="service-option-card" for="service_walkin">
                            <input type="radio" name="service_option" id="service_walkin" value="walk-in" @checked(old('service_option') === 'walk-in' && $stores->isNotEmpty()) @disabled($stores->isEmpty())>
                            <div class="service-option-icon"><i class="fas fa-store"></i></div>
                            <div>
                                <strong>Walk-in Service</strong>
                                <span>Bring your device to our service location.</span>
                            </div>
                        </label>

                        <label class="service-option-card" for="service_door">
                            <input type="radio" name="service_option" id="service_door" value="door-to-door" @checked(old('service_option') === 'door-to-door' || $stores->isEmpty())>
                            <div class="service-option-icon"><i class="fas fa-house"></i></div>
                            <div>
                                <strong>On-Site Service</strong>
                                <span>Request a technician to visit your location.</span>
                            </div>
                        </label>
                    </div>

                    <div id="walkInLocationWrapper" class="service-location-wrapper">
                        <div class="service-form-group">
                            <label>Select Store Location *</label>

                            <div class="service-location-options">
                                @forelse($stores as $store)
                                    <label class="service-location-card">
                                        <input type="radio" name="store_id" value="{{ $store->store_id }}" data-days="{{ implode(',', $store->operating_days ?? []) }}" data-opening="{{ substr($store->opening_time, 0, 5) }}" data-closing="{{ substr($store->closing_time, 0, 5) }}" @checked((string) $oldScalar('store_id') === (string) $store->store_id)>

                                        <div class="service-location-icon"><i class="fas fa-store"></i></div>

                                        <div class="service-location-info">
                                            <strong>{{ $store->store_name }}</strong>
                                            <span>{{ $store->address }}</span>
                                            <small>{{ $store->operating_days_label }}</small>
                                            <small>{{ $store->business_hours }}</small>
                                        </div>
                                    </label>
                                @empty
                                    <div class="service-no-stores">
                                        <i class="fas fa-circle-info"></i>
                                        <p>No walk-in service locations are currently available. Please select Door-to-Door service instead.</p>
                                    </div>
                                @endforelse
                            </div>
                        </div>
                    </div>

                    <div id="serviceAddressWrapper" class="service-address-wrapper">
                        <div class="service-form-group">
                            <label>Service Address <span>*</span></label>
                            <textarea
                                name="address"
                                id="address"
                                rows="3"
                                maxlength="500"
                                placeholder="Enter the address for technician visit"
                            >{{ $oldScalar('address', $customer->address) }}</textarea>
                            <small>You can edit the address if this appointment is at a different location.</small>
                        </div>
                    </div>

                    <div class="service-divider"></div>

                    <div class="service-section-title">
                        <h3>Appointment</h3>
                        <p>Select your preferred date and time. The final appointment will be confirmed by our team.</p>
                    </div>

                    <div class="service-form-grid">
                        <div class="service-form-group">
                            <label for="preferred_date">Preferred Date <span>*</span></label>
                            <input
                                type="date"
                                name="preferred_date"
                                id="preferred_date"
                                min="{{ now('Asia/Kuala_Lumpur')->format('Y-m-d') }}"
                                max="{{ now('Asia/Kuala_Lumpur')->addDays(365)->format('Y-m-d') }}"
                                value="{{ $oldScalar('preferred_date') }}"
                                required
                            >
                        </div>

                        <div class="service-form-group">
                            <label for="preferred_time">Preferred Time <span>*</span></label>
                            <select name="preferred_time" id="preferred_time" required>
                                <option value="">Select preferred time</option>
                                @for($hour = 0; $hour < 24; $hour++)
                                    @foreach(['00', '30'] as $minute)
                                        @php
                                            $time = sprintf('%02d:%s', $hour, $minute);
                                        @endphp
                                        <option value="{{ $time }}" @selected(old('preferred_time') === $time)>{{ date('h:i A', strtotime($time)) }}</option>
                                    @endforeach
                                @endfor
                            </select>
                        </div>
                    </div>

                    <div class="service-booking-note">
                        <i class="fas fa-circle-info"></i>
                        <p>Your selected date and time are a preferred appointment only. Our technician will contact you to confirm availability.</p>
                    </div>

                    <button type="submit" name="book" class="service-submit-btn">
                        <span>Submit Service Request</span>
                        <span>→</span>
                    </button>
                </form>
            </div>

            <aside class="service-info-card">
                <span class="service-info-label">How It Works</span>
                <h2>Repair Booking Process</h2>

                <div class="service-process-list">
                    <div class="service-process-item">
                        <span>1</span>
                        <div>
                            <strong>Submit Request</strong>
                            <p>Tell us about your device and the problem.</p>
                        </div>
                    </div>

                    <div class="service-process-item">
                        <span>2</span>
                        <div>
                            <strong>Request Review</strong>
                            <p>Our technical team reviews your service request.</p>
                        </div>
                    </div>

                    <div class="service-process-item">
                        <span>3</span>
                        <div>
                            <strong>Appointment Confirmation</strong>
                            <p>We contact you to confirm the date, time and service arrangement.</p>
                        </div>
                    </div>

                    <div class="service-process-item">
                        <span>4</span>
                        <div>
                            <strong>Repair & Support</strong>
                            <p>Bring your device in or meet our technician at the agreed location.</p>
                        </div>
                    </div>
                </div>

                <div class="service-info-notice">
                    <strong>Important</strong>
                    <p>Submitting this form does not automatically confirm your appointment. Please wait for confirmation from our team.</p>
                </div>
            </aside>

        </div>
    </div>
</div>

@if($showPopup)
<div id="success-dialog" class="service-success-overlay">
    <div class="service-success-modal">
        <div class="service-success-icon"><i class="fas fa-check"></i></div>

        <span>Request Submitted</span>
        <h2>Service Request Received</h2>

        <p>Your request has been submitted successfully. Our technician will contact you to confirm the appointment details.</p>

        <div class="service-request-id">
            <span>Request ID</span>
            <strong>#{{ $requestId }}</strong>
        </div>

        <div class="service-success-actions">
            <a href="{{ url('/customerHomePage') }}" class="service-success-home-btn">
                Back to Home
            </a>

            <a href="{{ url('/customer/serviceRequests') }}" class="service-success-request-btn">
                View My Request →
            </a>
        </div>
    </div>
</div>
@endif

<script>
    const serviceOptions = document.querySelectorAll('input[name="service_option"]');
    const addressWrapper = document.getElementById('serviceAddressWrapper');
    const addressField = document.getElementById('address');
    const locationWrapper = document.getElementById('walkInLocationWrapper');
    const locationInputs = document.querySelectorAll('input[name="store_id"]');
    const preferredDate = document.getElementById('preferred_date');
    const preferredTime = document.getElementById('preferred_time');

    function updateServiceOption() {
        const selectedOption = document.querySelector('input[name="service_option"]:checked');
        const isWalkIn = selectedOption && selectedOption.value === 'walk-in';
        const isDoorToDoor = selectedOption && selectedOption.value === 'door-to-door';

        addressWrapper.style.display = isDoorToDoor ? 'block' : 'none';
        locationWrapper.style.display = isWalkIn ? 'block' : 'none';

        addressField.required = !!isDoorToDoor;
        addressField.disabled = !isDoorToDoor;

        locationInputs.forEach(input => {
            input.required = !!isWalkIn;
            input.disabled = !isWalkIn;
        });

        updateStoreHours();
    }

    function updateStoreHours() {
        const option = document.querySelector('input[name="service_option"]:checked');
        const selectedStore = document.querySelector('input[name="store_id"]:checked');
        const isWalkIn = option && option.value === 'walk-in';

        preferredDate.setCustomValidity('');
        preferredTime.setCustomValidity('');

        const parts = new Intl.DateTimeFormat('en-GB', {
            timeZone: 'Asia/Kuala_Lumpur',
            year: 'numeric',
            month: '2-digit',
            day: '2-digit',
            hour: '2-digit',
            minute: '2-digit',
            hourCycle: 'h23'
        }).formatToParts(new Date());

        const current = {};
        parts.forEach(part => current[part.type] = part.value);

        const today = `${current.year}-${current.month}-${current.day}`;
        const currentTime = `${current.hour}:${current.minute}`;

        preferredDate.min = today;

        let opening = '00:00';
        let closing = '24:00';
        let isClosed = false;

        if(isWalkIn && selectedStore) {
            opening = selectedStore.dataset.opening;
            closing = selectedStore.dataset.closing;

            const operatingDays = selectedStore.dataset.days.split(',').map(Number);

            if(preferredDate.value) {
                const day = new Date(preferredDate.value + 'T00:00:00Z').getUTCDay() || 7;

                if(!operatingDays.includes(day)) {
                    isClosed = true;
                    preferredDate.setCustomValidity('The selected store is closed on this day.');
                }
            }
        }

        Array.from(preferredTime.options).forEach(timeOption => {
            if(!timeOption.value) return;

            const time = timeOption.value;
            const withinHours = time >= opening && time < closing;
            const isPast = preferredDate.value === today && time <= currentTime;
            const available = withinHours && !isPast && !isClosed;

            timeOption.disabled = !available;
            timeOption.hidden = !available;
        });

        if(preferredTime.selectedOptions[0]?.disabled) {
            preferredTime.value = '';
        }
    }

    serviceOptions.forEach(option => option.addEventListener('change', updateServiceOption));
    locationInputs.forEach(input => input.addEventListener('change', updateStoreHours));
    preferredDate.addEventListener('change', updateStoreHours);
    preferredTime.addEventListener('focus', updateStoreHours);

    updateServiceOption();

    const bookingForm = document.getElementById(
        'serviceBookingForm'
    );

    if (bookingForm) {

        let isSubmitting = false;

        bookingForm.addEventListener('submit', function(event) {

            if (isSubmitting) {
                event.preventDefault();
                return;
            }

            isSubmitting = true;

            const submitButton = bookingForm.querySelector(
                'button[type="submit"]'
            );

            if (submitButton) {
                submitButton.disabled = true;
                submitButton.textContent = 'Submitting...';
            }

        });

        window.addEventListener('pageshow', function() {

            isSubmitting = false;

            const submitButton = bookingForm.querySelector(
                'button[type="submit"]'
            );

            if (submitButton && submitButton.disabled) {
                submitButton.disabled = false;
                submitButton.textContent = 'Submit Service Request';
            }

        });

    }
</script>
</body>
</html>