@extends('layouts.app')

@section('title', 'Notifications')
@section('header', 'Notifications')
@section('breadcrumb')
    <span>Notifications</span>
@endsection

@section('content')
<div class="card notification-page-card">
    <div class="card-header">
        <div>
            <div class="card-title">Your notifications</div>
            <div class="card-subtitle">
                {{ $unreadCount }} unread {{ \Illuminate\Support\Str::plural('notification', $unreadCount) }}
            </div>
        </div>
        @if($unreadCount > 0)
            <form method="POST" action="{{ route('notifications.read-all') }}">
                @csrf
                <button type="submit" class="btn btn-secondary btn-sm">Mark all as read</button>
            </form>
        @endif
    </div>
    <div class="notification-page-list">
        @forelse($notifications as $notification)
            <form method="POST" action="{{ route('notifications.open', $notification->id) }}" class="notification-page-entry {{ $notification->read_at ? 'is-read' : 'is-unread' }}">
                @csrf
                <span class="notification-entry-indicator" aria-hidden="true"></span>
                <div class="notification-page-copy">
                    <p>{{ $notification->data['message'] ?? 'You have a new notification.' }}</p>
                    <span>{{ $notification->created_at?->diffForHumans() }}</span>
                </div>
                <button type="submit" class="btn btn-secondary btn-sm">View</button>
            </form>
        @empty
            <p class="notification-page-empty">You don’t have any notifications yet.</p>
        @endforelse
    </div>
    @if($notifications->hasPages())
        <div class="notification-pagination">{{ $notifications->links() }}</div>
    @endif
</div>
@endsection
