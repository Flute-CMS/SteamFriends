<div class="steam-friends" hx-boost="true" hx-target="#main" hx-swap="outerHTML transition:true">
    @if (isset($friends) && count($friends) > 0)
        @php
            $onlineFriends = array_filter($friends, fn($f) => $f['user']->isOnline());
            $offlineFriends = array_filter($friends, fn($f) => !$f['user']->isOnline());
            $onlineCount = count($onlineFriends);
            $offlineCount = count($offlineFriends);
            $totalCount = count($friends);
        @endphp

        <div class="steam-friends__toolbar">
            <div class="tabs-container segment">
                <div class="tabs-nav-wrapper">
                    <ul class="tabs-nav" role="tablist" data-sf-tabs>
                        <li class="tab-item active" data-sf-filter="all">
                            <a role="tab">
                                {{ __('steamfriends.all') }}
                                <span class="tab-badge">{{ $totalCount }}</span>
                            </a>
                        </li>
                        <li class="tab-item" data-sf-filter="online">
                            <a role="tab">
                                {{ __('steamfriends.online') }}
                                <span class="tab-badge">{{ $onlineCount }}</span>
                            </a>
                        </li>
                        <li class="tab-item" data-sf-filter="offline">
                            <a role="tab">
                                {{ __('steamfriends.offline') }}
                                <span class="tab-badge">{{ $offlineCount }}</span>
                            </a>
                        </li>
                    </ul>
                </div>
            </div>

            <div class="steam-friends__search">
                <x-fields.input name="sf-search" placeholder="{{ __('steamfriends.search') }}" :withoutBottom="true" data-sf-search>
                    <x-slot name="prefix">
                        <x-icon path="ph.regular.magnifying-glass" />
                    </x-slot>
                </x-fields.input>
            </div>
        </div>

        @if ($onlineCount > 0)
            <div class="steam-friends__group" data-sf-group="online">
                <div class="steam-friends__group-header">
                    <span class="steam-friends__group-dot steam-friends__group-dot--online"></span>
                    <span class="steam-friends__group-label">{{ __('steamfriends.online') }}</span>
                    <span class="steam-friends__group-count">{{ $onlineCount }}</span>
                    <span class="steam-friends__group-line"></span>
                </div>
                <div class="steam-friends__grid">
                    @foreach ($onlineFriends as $friend)
                        @include('steam-friends::partials.friend-card', ['friend' => $friend, 'isOnline' => true])
                    @endforeach
                </div>
            </div>
        @endif

        @if ($offlineCount > 0)
            <div class="steam-friends__group" data-sf-group="offline">
                <div class="steam-friends__group-header">
                    <span class="steam-friends__group-dot"></span>
                    <span class="steam-friends__group-label steam-friends__group-label--muted">{{ __('steamfriends.offline') }}</span>
                    <span class="steam-friends__group-count">{{ $offlineCount }}</span>
                    <span class="steam-friends__group-line"></span>
                </div>
                <div class="steam-friends__grid">
                    @foreach ($offlineFriends as $friend)
                        @include('steam-friends::partials.friend-card', ['friend' => $friend, 'isOnline' => false])
                    @endforeach
                </div>
            </div>
        @endif

        <div class="steam-friends__empty-search" data-sf-no-results style="display:none">
            <x-icon path="ph.regular.users" />
            <p>{{ __('steamfriends.no_results') }}</p>
        </div>
    @else
        <div class="steam-friends__empty">
            <x-icon path="ph.regular.users" />
            <p>{{ __('steamfriends.no_friends') }}</p>
        </div>
    @endif
</div>

<script>
    (function () {
        function initSteamFriends() {
            const container = document.querySelector('.steam-friends');
            if (!container || container.dataset.sfInit) return;
            container.dataset.sfInit = '1';

            const tabsNav = container.querySelector('[data-sf-tabs]');
            const search = container.querySelector('[data-sf-search]');
            const noResults = container.querySelector('[data-sf-no-results]');
            let activeFilter = 'all';
            let debounceTimer = 0;

            const cards = [];
            container.querySelectorAll('[data-sf-card]').forEach(el => {
                cards.push({
                    el,
                    name: (el.dataset.sfName || '').toLowerCase(),
                    online: el.dataset.sfOnline === '1',
                });
            });

            const groups = [];
            container.querySelectorAll('[data-sf-group]').forEach(el => {
                const type = el.dataset.sfGroup;
                groups.push({
                    el,
                    type,
                    cards: cards.filter(c => (type === 'online') === c.online),
                });
            });

            function applyFilters() {
                const query = (search?.value || '').toLowerCase().trim();
                let totalVisible = 0;

                for (let i = 0; i < cards.length; i++) {
                    const c = cards[i];
                    const matchFilter = activeFilter === 'all'
                        || (activeFilter === 'online' && c.online)
                        || (activeFilter === 'offline' && !c.online);
                    const show = matchFilter && (!query || c.name.includes(query));
                    c.el.style.display = show ? '' : 'none';
                    c.visible = show;
                    if (show) totalVisible++;
                }

                for (let i = 0; i < groups.length; i++) {
                    const g = groups[i];
                    if (activeFilter !== 'all' && activeFilter !== g.type) {
                        g.el.style.display = 'none';
                        continue;
                    }
                    let groupVisible = 0;
                    for (let j = 0; j < g.cards.length; j++) {
                        if (g.cards[j].visible) groupVisible++;
                    }
                    g.el.style.display = groupVisible > 0 ? '' : 'none';
                }

                if (noResults) {
                    noResults.style.display = totalVisible === 0 ? '' : 'none';
                }
            }

            if (tabsNav) {
                tabsNav.addEventListener('click', (e) => {
                    const tab = e.target.closest('[data-sf-filter]');
                    if (!tab) return;
                    tabsNav.querySelector('.active')?.classList.remove('active');
                    tab.classList.add('active');
                    activeFilter = tab.dataset.sfFilter;
                    applyFilters();
                });
            }

            if (search) {
                search.addEventListener('input', () => {
                    clearTimeout(debounceTimer);
                    debounceTimer = setTimeout(applyFilters, 120);
                });
            }
        }

        initSteamFriends();
        document.addEventListener('htmx:afterSettle', initSteamFriends);
    })();
</script>
