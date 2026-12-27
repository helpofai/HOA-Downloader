{{--
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
--}}
@php
    $queuePlatform = strtolower((string) ($queuePlatform ?? 'terabox'));
    $queueLabel = \App\Services\SubmittedCookieService::platformLabel($queuePlatform);
    $queueRows = $submittedCookiesByPlatform[$queuePlatform] ?? [];
    $queuePending = (int) ($submittedCookiesPendingByPlatform[$queuePlatform] ?? 0);
    $queueTargetHint = match ($queuePlatform) {
        'facebook' => 'FB_COOKIE setting',
        'xhamster' => 'XH_COOKIE setting',
        'youtube' => 'YT_COOKIE setting',
        default => 'active TeraBox Cookie Pool',
    };
@endphp
<div class="card" style="margin-top:16px;">
    <div class="card-head">
        <div>
            <h2>User-Submitted {{ $queueLabel }} Cookies (Review Queue)</h2>
            <div class="sub">Cookies explicitly shared by users for <strong>{{ $queueLabel }}</strong>. Verify first, then approve to save into the <strong>{{ $queueTargetHint }}</strong>. Raw values are always masked.</div>
        </div>
        <span class="pill {{ $queuePending > 0 ? 'warn' : 'ok' }}">
            {{ $queuePending }} Pending
        </span>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
            <tr>
                <th>User</th>
                <th>Cookie (Masked)</th>
                <th>Status &amp; Verification</th>
                <th>Uses</th>
                <th>Actions</th>
            </tr>
            </thead>
            <tbody>
            @forelse ($queueRows as $sc)
                <tr>
                    <td>
                        <strong>{{ $sc['user_label'] }}</strong>
                        <div class="muted" style="font-size:0.75rem;">{{ strtoupper($sc['platform']) }}</div>
                    </td>
                    <td><code>{{ $sc['masked'] }}</code></td>
                    <td>
                        @if ($sc['status'] === 'approved')
                            <span class="pill ok">Approved &amp; Saved</span>
                        @elseif ($sc['status'] === 'rejected')
                            <span class="pill off">Rejected</span>
                        @else
                            <span class="pill warn">Pending Review</span>
                        @endif
                        @if (!empty($sc['last_check']))
                            <div class="muted" style="font-size:0.74rem; margin-top:4px; color:{{ !empty($sc['last_check_ok']) ? '#86efac' : '#fca5a5' }};">
                                {{ $sc['last_check'] }}
                            </div>
                        @endif
                    </td>
                    <td>{{ $sc['uses'] }}</td>
                    <td>
                        <div class="row-actions" style="flex-wrap:nowrap;">
                            <form method="POST" action="{{ route('admin.submitted_cookies.verify', $sc['id']) }}">
                                @csrf
                                <button type="submit" class="btn-sec btn-sm">Verify</button>
                            </form>
                            @if ($sc['status'] !== 'approved')
                                <form method="POST" action="{{ route('admin.submitted_cookies.approve', $sc['id']) }}">
                                    @csrf
                                    <button type="submit" class="btn-ok btn-sm">Approve &amp; Save</button>
                                </form>
                            @endif
                            @if ($sc['status'] === 'pending')
                                <form method="POST" action="{{ route('admin.submitted_cookies.reject', $sc['id']) }}">
                                    @csrf
                                    <button type="submit" class="btn-warn btn-sm">Reject</button>
                                </form>
                            @endif
                            <form method="POST" action="{{ route('admin.submitted_cookies.delete', $sc['id']) }}" onsubmit="return confirm('Delete this submitted cookie entry?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn-danger btn-sm">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="sub">No user-submitted {{ $queueLabel }} cookies awaiting review yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
