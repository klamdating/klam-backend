@extends('admin.layouts.default_layout')
@section('content')

<style>
    .chat-container {
        max-width: 800px;
        background: #ffffff;
        border-radius: 10px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        padding: 30px 20px;
    }

    .chat-header {
        border-bottom: 1px solid #e0e0e0;
        padding-bottom: 15px;
        margin-bottom: 25px;
    }

    .chat-message {
        display: flex;
        margin-bottom: 20px;
        align-items: flex-end;
    }

    .chat-message.right {
        flex-direction: row-reverse;
    }

    .chat-bubble {
        max-width: 70%;
        padding: 12px 18px;
        border-radius: 16px;
        position: relative;
        font-size: 15px;
        word-break: break-word;
        line-height: 1.4;
        box-shadow: 0 2px 6px rgba(0,0,0,0.05);
    }

    .chat-message.right .chat-bubble {
        background-color: #d1e7dd; /* user comment */
        color: #0f5132;
    }

    .chat-message:not(.right) .chat-bubble {
        background-color: #f1f0f0; /* admin comment */
        color: #333;
    }

    .chat-meta {
        font-size: 12px;
        color: #999;
        margin: 0 10px;
        white-space: nowrap;
    }

    .chat-author {
        font-weight: 600;
        margin-bottom: 6px;
        font-size: 14px;
    }

    .btn-back {
        margin-top: 25px;
    }

    .badge-status {
        font-size: 13px;
        padding: 4px 8px;
        border-radius: 4px;
        color: #fff;
    }

    .badge-status.pending {
        background-color: #f0ad4e;
    }

    .badge-status.replied {
        background-color: #5cb85c;
    }
</style>

<div class="header">
    <h1 class="page-header"></h1>
    <ol class="breadcrumb">
        <li><a href="{{ route('admin.dashboard') }}"><i class="fa fa-dashboard"></i> Dashboard</a></li>
        <li class="active">Support History</li>
    </ol>
</div>

<div id="page-inner">
    <div class="row">
        <div class="col-xs-12">
            <div class="panel panel-default">
                <div class="panel-body">

                    <div class="chat-container">
                        <div class="chat-header">
                            <h3>Ticket #{{ $ticket->id }} - {{ $ticket->subject }}</h3>
                            <p>
                                <strong>Status:</strong> 
                                <span class="badge-status {{ $ticket->status == 2 ? 'replied' : 'pending' }}">
                                    {{ $ticket->status == 2 ? 'Replied' : 'Pending' }}
                                </span>
                            </p>
                        </div>

                        <h5>Conversation History</h5>

                        @if ($ticket->comments->isEmpty())
                            <p>No comments yet.</p>
                        @else
                            <div>
                                @foreach ($ticket->comments as $comment)
                                    @php
                                        $isAdmin = $comment->user && $comment->user->role_id == '2';
                                        $authorName = $comment->user->full_name ?? 'User #' . $comment->user_id;
                                    @endphp

                                    <div class="chat-message {{ !$isAdmin ? 'right' : '' }}">
                                        <div class="chat-bubble">
                                            <div class="chat-author">{{ $authorName }} </div>
                                            <div>{{ strip_tags($comment->description) }}</div>
                                        </div>
                                        <div class="chat-meta">
                                            {{ $comment->created_at->format('d M Y, h:i A') }}
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        <div class="btn-back">
                            <a href="{{ route('admin.Supportlist') }}" class="btn btn-outline-secondary">
                                ← Back to Tickets
                            </a>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>
</div>

@endsection
