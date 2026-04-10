<div class="steam-friends__card {{ $isOnline ? '' : 'steam-friends__card--offline' }}"
    data-sf-card
    data-sf-name="{{ $friend['user']->name }}"
    data-sf-online="{{ $isOnline ? '1' : '0' }}">

    <div class="steam-friends__card-inner">
        <div class="steam-friends__card-top">
            <div class="steam-friends__avatar {{ $isOnline ? 'steam-friends__avatar--online' : '' }}" data-user-card>
                <a href="{{ url('profile/' . $friend['user']->getUrl()) }}">
                    <img src="{{ asset($friend['user']->avatar) }}" alt="{{ $friend['user']->name }}" loading="lazy">
                </a>
            </div>

            <div class="steam-friends__info">
                <a href="{{ url('profile/' . $friend['user']->getUrl()) }}" class="steam-friends__name" data-user-card>{{ $friend['user']->name }}</a>
                <span class="steam-friends__status-text {{ $isOnline ? 'steam-friends__status-text--online' : '' }}">
                    @if ($isOnline)
                        {{ __('steamfriends.online') }}
                    @elseif ($friend['user']->last_logged)
                        {{ $friend['user']->getLastLoggedPhrase() }}
                    @else
                        {{ __('steamfriends.offline') }}
                    @endif
                </span>
            </div>

            <div class="steam-friends__actions">
                <a href="{{ url('profile/' . $friend['user']->getUrl()) }}" class="steam-friends__action-btn" data-tooltip="{{ __('steamfriends.view_profile') }}">
                    <x-icon path="ph.bold.user-bold" />
                </a>
            </div>
        </div>

        @if (!empty($friend['friend_since']) && $friend['friend_since'] > 0)
            <div class="steam-friends__card-bottom">
                <span class="steam-friends__meta">
                    <x-icon path="ph.regular.user-check" />
                    {{ __('steamfriends.friend_since') }} {{ carbon('@' . $friend['friend_since'])->isoFormat('MMM YYYY') }}
                </span>
            </div>
        @endif
    </div>
</div>
