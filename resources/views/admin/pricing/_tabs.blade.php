<div class="overflow-auto mb-4">
    <ul class="nav nav-line nav-light nav-tabs flex-nowrap text-nowrap">
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('admin.pricing.index') ? 'active' : '' }}"
                href="{{ route('admin.pricing.index') }}">
                <span class="nav-link-text">Tarif Dasar</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('admin.pricing.seasons.*') ? 'active' : '' }}"
                href="{{ route('admin.pricing.seasons.index') }}">
                <span class="nav-link-text">High Season</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('admin.vouchers.*') ? 'active' : '' }}"
                href="{{ route('admin.vouchers.index') }}">
                <span class="nav-link-text">Voucher &amp; Promo</span>
            </a>
        </li>
    </ul>
</div>
