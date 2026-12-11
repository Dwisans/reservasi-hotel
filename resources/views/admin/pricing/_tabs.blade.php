<ul class="nav nav-tabs mb-3">
    <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('admin.pricing.index') ? 'active' : '' }}"
            href="{{ route('admin.pricing.index') }}">Tarif Dasar</a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('admin.pricing.seasons.*') ? 'active' : '' }}"
            href="{{ route('admin.pricing.seasons.index') }}">High Season</a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('admin.vouchers.*') ? 'active' : '' }}"
            href="{{ route('admin.vouchers.index') }}">Voucher &amp; Promo</a>
    </li>
</ul>
