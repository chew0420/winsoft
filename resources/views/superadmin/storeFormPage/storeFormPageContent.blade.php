<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $isEdit ? 'Edit Store' : 'Add Store' }} | {{ $websiteSettings->website_name }}</title>
</head>
<body>
<div class="d-flex">
    <main class="main-content pl-page sm-page">
        @if(session()->has('error'))
            <div class="alert alert-danger">{{ session()->get('error') }}</div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger">
                <strong>Please check the following information:</strong>
                @foreach($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <div class="pl-breadcrumb">
            <a href="{{ url('/superadminHomePage') }}">Dashboard</a>
            <i class="bi bi-chevron-right"></i>
            <a href="{{ url('/superadmin/storeList') }}">Store Management</a>
            <i class="bi bi-chevron-right"></i>
            <span>{{ $isEdit ? 'Edit Store' : 'Add Store' }}</span>
        </div>

        <section class="pl-banner">
            <div class="pl-banner-content">
                <span>STORE MANAGEMENT</span>
                <h1>{{ $isEdit ? 'Edit Store' : 'Add New Store' }}</h1>
                <p>{{ $isEdit ? 'Update store information and service availability.' : 'Create a new store location for your website.' }}</p>
            </div>
            <div class="pl-banner-icon"><i class="bi bi-shop"></i></div>
        </section>

        <form method="post" action="{{ $isEdit ? url('/superadmin/storeList/edit/'.$store->store_id) : url('/superadmin/storeList/add') }}" enctype="multipart/form-data">
            @csrf

            {{-- Store Information --}}
            <section class="ws-card">
                <div class="ws-card-header">
                    <div class="ws-section-icon"><i class="bi bi-shop"></i></div>
                    <div>
                        <h2>Store Information</h2>
                        <p>Manage the store name, type and display image.</p>
                    </div>
                </div>

                <div class="ws-card-body ws-form-grid">
                    <div class="ws-form-group">
                        <label for="storeName">Store Name <span>*</span></label>
                        <input type="text" name="store_name" id="storeName" class="form-control" value="{{ $oldScalar('store_name', $store->store_name) }}" maxlength="150" required>
                    </div>

                    <div class="ws-form-group">
                        <label for="storeType">Store Type <span>*</span></label>
                        <select name="store_type" id="storeType" class="form-select" required>
                            <option value="headquarters" @selected($oldScalar('store_type', $store->store_type) === 'headquarters')>Headquarters</option>
                            <option value="branch" @selected($oldScalar('store_type', $store->store_type) === 'branch')>Branch</option>
                        </select>
                    </div>

                    <div class="ws-form-group ws-full-width">
                        <label for="storeImageInput">Store Photo</label>
                        <label for="storeImageInput" class="sm-upload-area">
                            <img id="storeImagePreview" src="{{ $store->image_url }}" alt="Store photo preview" @if(!$store->image_url) hidden @endif>
                            <div id="storeImagePlaceholder" class="ws-upload-placeholder" @if($store->image_url) hidden @endif>
                                <i class="bi bi-cloud-arrow-up"></i>
                                <strong>Choose Store Photo</strong>
                                <span>PNG, JPG, JPEG or WEBP · Max 5 MB</span>
                            </div>
                        </label>
                        <input type="file" name="image" id="storeImageInput" class="form-control" accept="image/png,image/jpeg,image/webp">
                        <small>Recommended: a clear landscape photo of your store. Leave empty to keep the current image.</small>
                    </div>
                </div>
            </section>

            {{-- Location --}}
            <section class="ws-card">
                <div class="ws-card-header">
                    <div class="ws-section-icon"><i class="bi bi-geo-alt"></i></div>
                    <div>
                        <h2>Location & Contact</h2>
                        <p>Provide the store address and contact information.</p>
                    </div>
                </div>

                <div class="ws-card-body ws-form-grid">
                    <div class="ws-form-group ws-full-width">
                        <label for="storeAddress">Full Address <span>*</span></label>
                        <textarea name="address" id="storeAddress" class="form-control" rows="3" maxlength="1000" required>{{ $oldScalar('address', $store->address) }}</textarea>
                    </div>

                    <div class="ws-form-group">
                        <label for="storeCity">City <span>*</span></label>
                        <input type="text" name="city" id="storeCity" class="form-control" value="{{ $oldScalar('city', $store->city) }}" maxlength="100" required>
                    </div>

                    <div class="ws-form-group">
                        <label for="storeState">State <span>*</span></label>
                        <input type="text" name="state" id="storeState" class="form-control" value="{{ $oldScalar('state', $store->state) }}" maxlength="100" required>
                    </div>

                    <div class="ws-form-group">
                        <label for="storePostcode">Postcode <span>*</span></label>
                        <input type="text" name="postcode" id="storePostcode" class="form-control" value="{{ $oldScalar('postcode', $store->postcode) }}" maxlength="5" pattern="[0-9]{5}" inputmode="numeric" required>
                    </div>

                    <div class="ws-form-group">
                        <label for="storePhone">Phone Number</label>
                        <input type="tel" name="phone_number" id="storePhone" class="form-control" value="{{ $oldScalar('phone_number', $store->phone_number) }}" maxlength="30">
                    </div>

                    <div class="ws-form-group ws-full-width">
                        <label for="storeEmail">Email Address</label>
                        <input type="email" name="email" id="storeEmail" class="form-control" value="{{ $oldScalar('email', $store->email) }}" maxlength="255">
                    </div>

                    <div class="ws-form-group ws-full-width">
                        <label for="storeMap">Google Maps Link</label>
                        <input type="url" name="map_url" id="storeMap" class="form-control" value="{{ $oldScalar('map_url', $store->map_url) }}" maxlength="500" placeholder="https://maps.app.goo.gl/...">
                        <small>Leave empty to generate a Google Maps search link from the store address.</small>
                    </div>
                </div>
            </section>

            {{-- Business Hours --}}
            <section class="ws-card">
                <div class="ws-card-header">
                    <div class="ws-section-icon"><i class="bi bi-clock"></i></div>
                    <div>
                        <h2>Business Hours</h2>
                        <p>Set the store's regular operating schedule.</p>
                    </div>
                </div>

                <div class="ws-card-body ws-form-grid">
                    <div class="ws-form-group ws-full-width">
                        <label>Operating Days <span>*</span></label>
                        @php
                            $days = [1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat', 7 => 'Sun'];
                            $selectedDays = old('operating_days', $store->operating_days ?? []);
                        @endphp

                        <div class="sm-day-options">
                            @foreach($days as $dayNumber => $dayName)
                                <label class="sm-day-option">
                                    <input type="checkbox" name="operating_days[]" value="{{ $dayNumber }}" @checked(in_array($dayNumber, (array)$selectedDays))>
                                    <span>{{ $dayName }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div class="ws-form-group">
                        <label for="openingTime">Opening Time <span>*</span></label>
                        <input type="time" name="opening_time" id="openingTime" class="form-control" value="{{ $oldScalar('opening_time', substr($store->opening_time ?? '09:15', 0, 5)) }}" required>
                    </div>

                    <div class="ws-form-group">
                        <label for="closingTime">Closing Time <span>*</span></label>
                        <input type="time" name="closing_time" id="closingTime" class="form-control" value="{{ $oldScalar('closing_time', substr($store->closing_time ?? '18:00', 0, 5)) }}" required>
                    </div>

                    <div class="ws-tip ws-full-width">
                        <i class="bi bi-info-circle"></i>
                        <span>These hours apply to all selected operating days and use Malaysia local time.</span>
                    </div>
                </div>
            </section>

            {{-- Availability --}}
            <section class="ws-card">
                <div class="ws-card-header">
                    <div class="ws-section-icon"><i class="bi bi-sliders"></i></div>
                    <div>
                        <h2>Store Availability</h2>
                        <p>Control website visibility and service booking access.</p>
                    </div>
                </div>

                <div class="ws-card-body">
                    <div class="ws-visibility-row">
                        <div class="ws-visibility-icon"><i class="bi bi-tools"></i></div>
                        <div class="ws-visibility-content">
                            <label for="acceptBooking">Accept Service Booking</label>
                            <p>Allow customers to select this store when booking walk-in repair services.</p>
                        </div>
                        <div class="form-check form-switch ws-switch">
                            <input type="hidden" name="accept_service_booking" value="0">
                            <input type="checkbox" name="accept_service_booking" id="acceptBooking" value="1" class="form-check-input" @checked($oldScalar('accept_service_booking', $store->accept_service_booking))>
                        </div>
                    </div>

                    <div class="ws-form-grid mt-4">
                        <div class="ws-form-group">
                            <label for="storeStatus">Store Status</label>
                            <select name="status" id="storeStatus" class="form-select" required>
                                <option value="active" @selected($oldScalar('status', $store->status) === 'active')>Active</option>
                                <option value="inactive" @selected($oldScalar('status', $store->status) === 'inactive')>Inactive</option>
                            </select>
                            <small>Inactive stores are hidden from connected public pages and new bookings.</small>
                        </div>

                        <div class="ws-form-group">
                            <label for="displayOrder">Display Order</label>
                            <input type="number" name="display_order" id="displayOrder" class="form-control" value="{{ $oldScalar('display_order', $store->display_order) }}" min="0" max="999999" required>
                            <small>Stores with lower numbers appear first.</small>
                        </div>
                    </div>
                </div>

                <div class="ws-card-footer">
                    <a href="{{ url('/superadmin/storeList') }}" class="ws-reset-btn"><i class="bi bi-arrow-left"></i> Cancel</a>
                    <button type="submit" class="ws-save-btn"><i class="bi bi-check2"></i> {{ $isEdit ? 'Save Changes' : 'Create Store' }}</button>
                </div>
            </section>
        </form>
    </main>
</div>

<script>
    const storeImageInput = document.getElementById('storeImageInput');
    const storeImagePreview = document.getElementById('storeImagePreview');
    const storeImagePlaceholder = document.getElementById('storeImagePlaceholder');
    const originalImage = storeImagePreview.getAttribute('src');
    let storePreviewUrl = null;

    function resetStoreImage() {
        if(storePreviewUrl) {
            URL.revokeObjectURL(storePreviewUrl);
            storePreviewUrl = null;
        }

        storeImagePreview.src = originalImage || '';
        storeImagePreview.hidden = !originalImage;
        storeImagePlaceholder.hidden = !!originalImage;
    }

    storeImageInput.addEventListener('change', function() {
        resetStoreImage();

        const file = this.files[0];

        if(!file) return;

        if(!['image/png', 'image/jpeg', 'image/webp'].includes(file.type) || file.size > 5 * 1024 * 1024) {
            alert('Please select a valid image below 5 MB.');
            this.value = '';
            return;
        }

        storePreviewUrl = URL.createObjectURL(file);
        storeImagePreview.src = storePreviewUrl;
        storeImagePreview.hidden = false;
        storeImagePlaceholder.hidden = true;
    });
</script>
</body>
</html>