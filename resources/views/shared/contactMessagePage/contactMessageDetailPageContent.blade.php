<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Message Details | {{ $websiteSettings->website_name }}</title>
</head>
<body>
@php
    $baseUrl = '/'.$role.'/customerMessages';

    $version = hash('sha256', json_encode([
        $message->status,
        $message->staff_notes,
        $message->handled_by,
        $message->getRawOriginal('updated_at')
    ]));

    $emailSubject = 'Re: '.$message->subject.' - Message #'.$message->message_id;
    $emailBody = "Hi ".$message->name.",\n\nThank you for contacting ".$websiteSettings->website_name.".\n\n\nBest regards,\n".$user->name;

    $replyUrl = 'mailto:'.$message->email.'?subject='.rawurlencode($emailSubject).'&body='.rawurlencode($emailBody);
@endphp

<div class="d-flex">
    <main class="main-content cm-page">
        @if(session()->has('success'))
            <div class="alert alert-success alert-dismissible fade show">
                <i class="bi bi-check-circle"></i> {{ session()->get('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @if(session()->has('error'))
            <div class="alert alert-danger">{{ session()->get('error') }}</div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger">
                @foreach($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <div class="cm-breadcrumb">
            <a href="{{ url('/'.$role.'HomePage') }}">Dashboard</a>
            <i class="bi bi-chevron-right"></i>
            <a href="{{ url($baseUrl) }}">Customer Messages</a>
            <i class="bi bi-chevron-right"></i>
            <span>Message #{{ $message->message_id }}</span>
        </div>

        <section class="cm-banner">
            <div>
                <span class="cm-eyebrow">CUSTOMER SUPPORT</span>
                <h1>Message Details</h1>
                <p>Review and manage customer message #{{ $message->message_id }}.</p>
            </div>
            <i class="bi bi-envelope-open cm-banner-icon"></i>
        </section>

        <div class="cm-detail-toolbar">
            <a href="{{ url($baseUrl) }}" class="cm-outline-btn"><i class="bi bi-arrow-left"></i> Back to Inbox</a>

            @if($message->status === 'unread')
                <form method="post" action="{{ url($baseUrl.'/'.$message->message_id.'/read') }}">
                    @csrf
                    <button type="submit" class="cm-primary-btn"><i class="bi bi-envelope-open"></i> Mark as Read</button>
                </form>
            @endif
        </div>

        <div class="cm-detail-layout">
            <div class="cm-detail-main">
                <section class="cm-card">
                    <div class="cm-card-header">
                        <div>
                            <span class="cm-message-id">MESSAGE #{{ $message->message_id }}</span>
                            <h2>{{ $message->subject }}</h2>
                            <p>{{ $message->created_at ? $message->created_at->format('d M Y, h:i A') : 'Unknown date' }}</p>
                        </div>
                        <span class="cm-status cm-status-{{ $message->status }}"><span></span> {{ $message->status_label }}</span>
                    </div>

                    <div class="cm-card-body">
                        <div class="cm-detail-customer">
                            <div class="cm-avatar cm-avatar-large">{{ strtoupper(mb_substr($message->name, 0, 1)) }}</div>
                            <div>
                                <h3>{{ $message->name }}</h3>
                                <p>{{ $message->customer_id ? 'Registered Customer' : 'Website Visitor' }}</p>
                            </div>
                        </div>

                        <div class="cm-customer-info">
                            <div>
                                <span>Email Address</span>
                                <a href="mailto:{{ $message->email }}">{{ $message->email }}</a>
                            </div>
                            <div>
                                <span>Phone Number</span>
                                @if($message->phone)
                                    <a href="{{ $message->phone_link }}">{{ $message->phone }}</a>
                                @else
                                    <strong>Not provided</strong>
                                @endif
                            </div>
                        </div>

                        <div class="cm-section-title">Customer Message</div>
                        <div class="cm-message-content">{{ $message->message }}</div>

                        <div class="cm-contact-actions">
                            <a href="{{ $replyUrl }}" class="cm-primary-btn"><i class="bi bi-envelope"></i> Reply via Email</a>

                            @if($message->phone)
                                <a href="{{ $message->phone_link }}" class="cm-outline-btn"><i class="bi bi-telephone"></i> Call Customer</a>
                            @endif
                        </div>

                        <div class="cm-notice">
                            <i class="bi bi-info-circle"></i>
                            <p>Reply via Email opens your email application. Sending a reply does not automatically mark this enquiry as resolved.</p>
                        </div>
                    </div>
                </section>

                <section class="cm-card">
                    <div class="cm-card-header">
                        <div>
                            <h2>Message Management</h2>
                            <p>Update the message status and record your handling notes.</p>
                        </div>
                    </div>

                    <form method="post" action="{{ url($baseUrl.'/'.$message->message_id.'/update') }}">
                        @csrf
                        <input type="hidden" name="version" value="{{ $version }}">

                        <div class="cm-card-body">
                            <div class="cm-form-group">
                                <label for="staffNotes">Internal Staff Notes</label>
                                <textarea name="staff_notes" id="staffNotes" class="form-control" rows="6" maxlength="5000" placeholder="Record your actions, follow-up details or response to the customer...">{{ $oldScalar('staff_notes', $message->staff_notes) }}</textarea>
                                <small><i class="bi bi-lock"></i> These notes are only visible to Staff and Superadmin.</small>
                            </div>

                            <div class="cm-form-group">
                                <label for="messageStatus">Message Status</label>
                                <select name="status" id="messageStatus" class="form-select" required>
                                    <option value="read" @selected($oldScalar('status', $message->status) !== 'resolved')>Read / In Review</option>
                                    <option value="resolved" @selected($oldScalar('status', $message->status) === 'resolved')>Resolved</option>
                                </select>
                            </div>
                        </div>

                        <div class="cm-card-footer">
                            <a href="{{ url($baseUrl) }}" class="cm-outline-btn">Cancel</a>
                            <button type="submit" class="cm-primary-btn"><i class="bi bi-check2"></i> Save Changes</button>
                        </div>
                    </form>
                </section>
            </div>

            <aside class="cm-detail-sidebar">
                <section class="cm-card">
                    <div class="cm-card-header">
                        <div>
                            <h2>Message Activity</h2>
                            <p>Current handling information.</p>
                        </div>
                    </div>

                    <div class="cm-card-body">
                        <div class="cm-activity-item">
                            <div class="cm-activity-icon cm-icon-blue"><i class="bi bi-envelope"></i></div>
                            <div>
                                <strong>Message Received</strong>
                                <span>{{ $message->created_at ? $message->created_at->format('d M Y, h:i A') : 'Not recorded' }}</span>
                            </div>
                        </div>

                        <div class="cm-activity-item">
                            <div class="cm-activity-icon cm-icon-orange"><i class="bi bi-envelope-open"></i></div>
                            <div>
                                <strong>First Read</strong>
                                <span>{{ $message->read_at ? $message->read_at->format('d M Y, h:i A') : 'Not recorded' }}</span>
                            </div>
                        </div>

                        <div class="cm-activity-item">
                            <div class="cm-activity-icon cm-icon-green"><i class="bi bi-check-circle"></i></div>
                            <div>
                                <strong>Resolved</strong>
                                <span>{{ $message->resolved_at ? $message->resolved_at->format('d M Y, h:i A') : 'Not resolved' }}</span>
                            </div>
                        </div>

                        <div class="cm-activity-item">
                            <div class="cm-activity-icon cm-icon-dark"><i class="bi bi-person-badge"></i></div>
                            <div>
                                <strong>Last Handled By</strong>
                                <span>{{ $message->handler->name ?? 'Not assigned' }}</span>
                            </div>
                        </div>

                        <div class="cm-activity-item">
                            <div class="cm-activity-icon cm-icon-dark"><i class="bi bi-clock-history"></i></div>
                            <div>
                                <strong>Last Updated</strong>
                                <span>{{ $message->updated_at ? $message->updated_at->format('d M Y, h:i A') : 'Not recorded' }}</span>
                            </div>
                        </div>
                    </div>
                </section>
            </aside>
        </div>
    </main>
</div>
</body>
</html>