<div class="sidebar-wrapper active">
    <div class="sidebar-header position-relative">
        <div class="d-flex justify-content-between align-items-center gap-2">
            <div class="logo"><a class="solekan-brand" href="{{ route('admin.dashboard') }}">{{ config('app.name') }}</a></div>
            <div class="theme-toggle d-flex gap-2 align-items-center">
                <i class="bi bi-sun" aria-hidden="true"></i>
                <div class="form-check form-switch fs-6 mb-0">
                    <input class="form-check-input" type="checkbox" id="toggle-dark" aria-label="حالت تاریک">
                </div>
                <i class="bi bi-moon-stars" aria-hidden="true"></i>
            </div>
            <div class="sidebar-toggler x"><a href="#" class="sidebar-hide d-xl-none d-block" aria-label="بستن منو"><i class="bi bi-x bi-middle"></i></a></div>
        </div>
    </div>
    <nav class="sidebar-menu" aria-label="منوی مدیریت">
        <ul class="menu">
            <li class="sidebar-title">مدیریت سایت</li>
            @foreach($sidebarItems as $item)
                @php($active = $item->key === 'solekan-users' ? request()->routeIs('admin.users.index', 'admin.users.create', 'admin.users.edit') : $item->isActive())
                @if($item->hasChildren())
                    <li @class(['sidebar-item has-sub', 'active' => $active])>
                        <a href="{{ $item->resolveUrl() }}" class="sidebar-link"><i class="{{ $item->icon }}"></i><span>{{ $item->title }}</span></a>
                        <ul @class(['submenu', 'active submenu-open' => $active])>
                            @foreach($item->getChildren() as $child)
                                <li @class(['submenu-item', 'active' => $child->isActive()])><a class="submenu-link" href="{{ $child->resolveUrl() }}">{{ $child->title }}</a></li>
                            @endforeach
                        </ul>
                    </li>
                @else
                    <li @class(['sidebar-item', 'active' => $active])>
                        <a href="{{ $item->resolveUrl() }}" class="sidebar-link"><i class="{{ $item->icon }}"></i><span>{{ $item->title }}</span></a>
                    </li>
                @endif
            @endforeach
        </ul>
    </nav>
</div>
