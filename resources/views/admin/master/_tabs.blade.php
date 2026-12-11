<ul class="nav nav-tabs mb-3">
    <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('admin.room-types.*') ? 'active' : '' }}"
            href="{{ route('admin.room-types.index') }}">Tipe Kamar</a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('admin.rooms.*') ? 'active' : '' }}"
            href="{{ route('admin.rooms.index') }}">Kamar</a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('admin.amenities.*') ? 'active' : '' }}"
            href="{{ route('admin.amenities.index') }}">Fasilitas</a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('admin.addons.*') ? 'active' : '' }}"
            href="{{ route('admin.addons.index') }}">Layanan Tambahan</a>
    </li>
</ul>
