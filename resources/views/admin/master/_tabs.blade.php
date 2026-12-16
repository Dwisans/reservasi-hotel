<div class="overflow-auto mb-4">
    <ul class="nav nav-line nav-light nav-tabs flex-nowrap text-nowrap">
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('admin.room-types.*') ? 'active' : '' }}"
                href="{{ route('admin.room-types.index') }}">
                <span class="nav-link-text">Tipe Kamar</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('admin.rooms.*') ? 'active' : '' }}"
                href="{{ route('admin.rooms.index') }}">
                <span class="nav-link-text">Kamar</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('admin.amenities.*') ? 'active' : '' }}"
                href="{{ route('admin.amenities.index') }}">
                <span class="nav-link-text">Fasilitas</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('admin.addons.*') ? 'active' : '' }}"
                href="{{ route('admin.addons.index') }}">
                <span class="nav-link-text">Layanan Tambahan</span>
            </a>
        </li>
    </ul>
</div>
