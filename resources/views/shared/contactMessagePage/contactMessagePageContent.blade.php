<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Messages | {{ $websiteSettings->website_name }}</title>
</head>
<body>
@php
    $baseUrl = '/'.$role.'/customerMessages';
    $statusLabels = [
        'all' => 'All Messages',
        'unread' => 'Unread',
        'read' => 'Read',
        'resolved' => 'Resolved'
    ];
@endphp
<div class="d-flex">
    <main class="main-content cm-page">
        <div class="cm-breadcrumb">
            <a href="{{ url('/'.$role.'HomePage') }}">Dashboard</a>
            <i class="bi bi-chevron-right"></i>
            <span>Customer Messages</span>
        </div>

        <section class="cm-banner">
            <div>
                <span class="cm-eyebrow">CUSTOMER SUPPORT</span>
                <h1>Customer Messages</h1>
                <p>Manage customer enquiries, feedback and support requests from one inbox.</p>
            </div>
            <i class="bi bi-envelope-paper cm-banner-icon"></i>
        </section>

        <div class="cm-stats-grid">
            @foreach([
                ['all', 'Total Messages', 'bi-inbox', 'dark'],
                ['unread', 'Unread Messages', 'bi-envelope', 'blue'],
                ['read', 'Read Messages', 'bi-envelope-open', 'orange'],
                ['resolved', 'Resolved Messages', 'bi-check-circle', 'green']
            ] as $stat)
                <a href="{{ url($baseUrl).'?'.http_build_query(['status' => $stat[0]]) }}" class="cm-stat-card">
                    <div class="cm-stat-icon cm-icon-{{ $stat[3] }}"><i class="bi {{ $stat[2] }}"></i></div>
                    <div>
                        <span>{{ $stat[1] }}</span>
                        <h3>{{ $stats[$stat[0]] }}</h3>
                    </div>
                </a>
            @endforeach
        </div>

        <section class="cm-card">
            <div class="cm-card-header">
                <div>
                    <h2>Message Inbox</h2>
                    <p>View and manage enquiries submitted by customers.</p>
                </div>
                <span class="cm-inbox-label"><i class="bi bi-inbox"></i> Shared Inbox</span>
            </div>

            <form method="get" action="{{ url($baseUrl) }}" class="cm-filter-bar">
                <input type="hidden" name="status" value="{{ $currentStatus }}">

                <div class="cm-search">
                    <i class="bi bi-search"></i>
                    <input type="search" name="search" value="{{ $search }}" placeholder="Search name, email or message...">
                </div>

                <select name="subject" class="form-select">
                    <option value="all">All Subjects</option>
                    @foreach($subjects as $subject)
                        <option value="{{ $subject }}" @selected($currentSubject === $subject)>{{ $subject }}</option>
                    @endforeach
                </select>

                <button type="submit" class="cm-primary-btn">Search</button>
                <a href="{{ url($baseUrl) }}" class="cm-outline-btn"><i class="bi bi-arrow-counterclockwise"></i> Reset</a>
            </form>

            <div class="cm-tabs">
                @foreach($statusLabels as $status => $label)
                    <a href="{{ url($baseUrl).'?'.http_build_query(['status' => $status, 'search' => $search, 'subject' => $currentSubject]) }}" class="cm-tab {{ $currentStatus === $status ? 'active' : '' }}">
                        {{ $label }} <span>{{ $stats[$status] }}</span>
                    </a>
                @endforeach
            </div>

            <div class="cm-result-bar">
                Showing {{ $messages->firstItem() ?? 0 }} - {{ $messages->lastItem() ?? 0 }} of {{ $messages->total() }} messages
            </div>

            <div class="table-responsive">
                <table class="table cm-message-table align-middle">
                    <thead>
                        <tr>
                            <th>Customer</th>
                            <th>Subject & Message</th>
                            <th>Received</th>
                            <th>Status</th>
                            <th>Handled By</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($messages as $message)
                            <tr class="{{ $message->status === 'unread' ? 'cm-unread-row' : '' }}">
                                <td>
                                    <div class="cm-customer">
                                        <div class="cm-avatar">{{ strtoupper(mb_substr($message->name, 0, 1)) }}</div>
                                        <div>
                                            <strong>{{ $message->name }}</strong>
                                            <small>{{ $message->email }}</small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="cm-message-summary">
                                        <span class="cm-message-id">#{{ $message->message_id }}</span>
                                        <strong>{{ $message->subject }}</strong>
                                        <p>{{ \Illuminate\Support\Str::limit($message->message, 85) }}</p>
                                    </div>
                                </td>
                                <td class="cm-date">
                                    {{ $message->created_at ? $message->created_at->format('d M Y') : '-' }}
                                    <small>{{ $message->created_at ? $message->created_at->format('h:i A') : '' }}</small>
                                </td>
                                <td>
                                    <span class="cm-status cm-status-{{ $message->status }}">
                                        <span></span> {{ $message->status_label }}
                                    </span>
                                </td>
                                <td>
                                    <span class="cm-handler">{{ $message->handler->name ?? 'Not assigned' }}</span>
                                </td>
                                <td>
                                    <a href="{{ url($baseUrl.'/'.$message->message_id) }}" class="cm-outline-btn">
                                        <i class="bi bi-eye"></i> View
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6">
                                    <div class="cm-empty">
                                        <i class="bi bi-inbox"></i>
                                        <h3>No messages found</h3>
                                        <p>Customer enquiries will appear here when available.</p>
                                        <a href="{{ url($baseUrl) }}" class="cm-outline-btn">Clear Filters</a>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($messages->hasPages())
                <div class="cm-pagination">
                    @if(!$messages->onFirstPage())
                        <a href="{{ $messages->previousPageUrl() }}" class="cm-outline-btn"><i class="bi bi-chevron-left"></i> Previous</a>
                    @else
                        <span class="cm-outline-btn cm-disabled">Previous</span>
                    @endif

                    <span>Page {{ $messages->currentPage() }} of {{ $messages->lastPage() }}</span>

                    @if($messages->hasMorePages())
                        <a href="{{ $messages->nextPageUrl() }}" class="cm-outline-btn">Next <i class="bi bi-chevron-right"></i></a>
                    @else
                        <span class="cm-outline-btn cm-disabled">Next</span>
                    @endif
                </div>
            @endif
        </section>
    </main>
</div>
</body>
</html>