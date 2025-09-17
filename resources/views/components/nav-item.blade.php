@props(['title', 'icon', 'routes'])
<li class="nav-item">
    <a href="{{ route($routes[0]) }}"
    class="nav-link {{ in_array(request()->route()->getName(),$routes)? 'active': ''}}">
    <i class="nav-icon {{ $icon }}">
        <p><?= $title ?></p>
    </i>
</a>
</li>