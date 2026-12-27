<aside id="kt_aside" class="aside" data-kt-drawer="true" data-kt-drawer-name="aside" data-kt-drawer-activate="{default: true, lg: false}" data-kt-drawer-overlay="true" data-kt-drawer-width="auto" data-kt-drawer-direction="start" data-kt-drawer-toggle="#kt_aside_toggle">
    <div id="kt_aside_logo" class="aside-logo flex-column-auto pt-10 pt-lg-20">
        <a class="solekan-brand text-gray-800" href="{{ route('admin.dashboard') }}" title="{{ config('app.name') }}" aria-label="{{ config('app.name') }}">{{ mb_substr(config('app.name'), 0, 1) }}</a>
    </div>
    <nav id="kt_aside_menu" class="aside-menu flex-column-fluid py-5" aria-label="منوی مدیریت">
        <div id="kt_aside_menu_wrapper" class="w-100 hover-scroll-overlay-y d-flex">
            <div class="menu menu-column menu-title-gray-600 menu-state-primary menu-state-icon-primary menu-icon-gray-400 fw-bold fs-6" data-kt-menu="true">
                @foreach($sidebarItems as $item)
                    @php($active = $item->key === 'solekan-users' ? request()->routeIs('admin.users.index', 'admin.users.create', 'admin.users.edit') : $item->isActive())
                    @if($item->hasChildren())
                        <div @class(['menu-item py-3', 'here' => $active]) data-kt-menu-trigger="click" data-kt-menu-placement="left-start">
                            <button type="button" class="menu-link btn btn-icon btn-active-light-primary" title="{{ $item->title }}" aria-label="{{ $item->title }}">
                                <span class="menu-icon"><i class="{{ $item->icon }} fs-2" aria-hidden="true"></i></span>
                            </button>
                            <div class="menu-sub menu-sub-dropdown w-225px py-3">
                                <div class="menu-item px-3"><span class="menu-content fw-bolder">{{ $item->title }}</span></div>
                                @foreach($item->getChildren() as $child)
                                    <div class="menu-item px-3"><a @class(['menu-link px-3', 'active' => $child->isActive()]) href="{{ $child->resolveUrl() }}">{{ $child->title }}</a></div>
                                @endforeach
                            </div>
                        </div>
                    @else
                        <div class="menu-item py-3">
                            <a @class(['menu-link solekan-menu-link', 'active' => $active]) href="{{ $item->resolveUrl() }}" title="{{ $item->title }}" aria-label="{{ $item->title }}" @if($active) aria-current="page" @endif>
                                <span class="menu-icon"><i class="{{ $item->icon }} fs-2" aria-hidden="true"></i></span>
                                <span class="solekan-menu-label">{{ $item->title }}</span>
                            </a>
                        </div>
                    @endif
                @endforeach
            </div>
        </div>
    </nav>

</aside>
