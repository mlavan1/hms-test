@php
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
@endphp

{{-- Brand --}}
@if (isset($navbarFull))
<div class="navbar-brand app-brand demo d-none d-xl-flex py-0 me-4 ms-0">
  <a href="{{ url('/') }}" class="app-brand-link">
    <span class="app-brand-logo demo">@include('_partials.macros')</span>
    <span class="app-brand-text demo menu-text fw-bold">{{ config('variables.templateName') }}</span>
  </a>
  @if (isset($menuHorizontal))
  <a href="javascript:void(0);" class="layout-menu-toggle menu-link text-large ms-auto d-xl-none">
    <i class="icon-base ti tabler-x icon-sm d-flex align-items-center justify-content-center"></i>
  </a>
  @endif
</div>
@endif

{{-- Menu Toggle --}}
@if (!isset($navbarHideToggle))
<div class="layout-menu-toggle navbar-nav align-items-xl-center me-4 me-xl-0{{ isset($menuHorizontal) ? ' d-xl-none ' : '' }} {{ isset($contentNavbar) ? ' d-xl-none ' : '' }}">
  <a class="nav-item nav-link px-0 me-xl-6" href="javascript:void(0)">
    <i class="icon-base ti tabler-menu-2 icon-md"></i>
  </a>
</div>
@endif

<div class="navbar-nav-right d-flex align-items-center" id="navbar-collapse">

  {{-- Theme Switcher --}}
  @if ($configData['hasCustomizer'] == true)
  <div class="navbar-nav align-items-center">
    <li class="nav-item dropdown me-2 me-xl-0">
      <a class="nav-link dropdown-toggle hide-arrow" id="nav-theme" href="javascript:void(0);"
        data-bs-toggle="dropdown">
        <i class="icon-base ti tabler-sun icon-md theme-icon-active"></i>
        <span class="d-none ms-2" id="nav-theme-text">Toggle theme</span>
      </a>
      <ul class="dropdown-menu dropdown-menu-start" aria-labelledby="nav-theme-text">
        <li>
          <button type="button" class="dropdown-item align-items-center active" data-bs-theme-value="light">
            <span><i class="icon-base ti tabler-sun icon-22px me-3" data-icon="sun"></i>Light</span>
          </button>
        </li>
        <li>
          <button type="button" class="dropdown-item align-items-center" data-bs-theme-value="dark">
            <span><i class="icon-base ti tabler-moon-stars icon-22px me-3" data-icon="moon-stars"></i>Dark</span>
          </button>
        </li>
        <li>
          <button type="button" class="dropdown-item align-items-center" data-bs-theme-value="system">
            <span><i class="icon-base ti tabler-device-desktop-analytics icon-22px me-3" data-icon="device-desktop-analytics"></i>System</span>
          </button>
        </li>
      </ul>
    </li>
  </div>
  @endif

  <ul class="navbar-nav flex-row align-items-center ms-auto">

    {{-- Round Alert (nurse/staff only) --}}
    @if(Auth::check() && Auth::user()->hasRole(['nurse', 'staff']))
    <li class="nav-item me-2 me-xl-0" style="position:relative;">
      <a class="nav-link" href="{{ route('staff-rounds.my-rounds') }}" title="My Rounds">
        <i class="icon-base ti tabler-clock-check icon-md"></i>
        <span id="roundAlertBadge" class="d-none" style="position:absolute;top:2px;right:2px;background:var(--bs-danger);color:#fff;border-radius:50%;width:16px;height:16px;font-size:0.6rem;display:flex;align-items:center;justify-content:center;font-weight:700;"></span>
      </a>
    </li>
    @endif

    {{-- User Dropdown --}}
    <li class="nav-item navbar-dropdown dropdown-user dropdown">
      <a class="nav-link dropdown-toggle hide-arrow p-0" href="javascript:void(0);" data-bs-toggle="dropdown">
        <div class="avatar avatar-online">
          <span class="avatar-initial rounded-circle bg-label-primary">
            {{ Auth::check() ? strtoupper(substr(Auth::user()->name, 0, 1)) : 'U' }}
          </span>
        </div>
      </a>
      <ul class="dropdown-menu dropdown-menu-end">

        {{-- User Info --}}
        <li>
          <a class="dropdown-item mt-0"
            href="{{ Route::has('profile.show') ? route('profile.show') : 'javascript:void(0);' }}">
            <div class="d-flex align-items-center">
              <div class="flex-shrink-0 me-2">
                <div class="avatar avatar-online">
                  <span class="avatar-initial rounded-circle bg-label-primary">
                    {{ Auth::check() ? strtoupper(substr(Auth::user()->name, 0, 1)) : 'U' }}
                  </span>
                </div>
              </div>
              <div class="flex-grow-1">
                <h6 class="mb-0">
                  {{ Auth::check() ? Auth::user()->name : 'Guest' }}
                </h6>
                <small class="text-body-secondary text-capitalize">
                  {{ Auth::check() ? str_replace('_', ' ', Auth::user()->roles->first()?->name ?? 'User') : '' }}
                </small>
              </div>
            </div>
          </a>
        </li>

        <li><div class="dropdown-divider my-1 mx-n2"></div></li>

        {{-- My Profile --}}
        <li>
          <a class="dropdown-item"
            href="{{ Route::has('profile.show') ? route('profile.show') : 'javascript:void(0);' }}">
            <i class="icon-base ti tabler-user me-3 icon-md"></i>
            <span class="align-middle">My Profile</span>
          </a>
        </li>

        {{-- Settings --}}
        @if(Auth::check() && Auth::user()->hasRole(['super_admin', 'admin']))
        <li>
          <a class="dropdown-item" href="{{ route('settings.index') }}">
            <i class="icon-base ti tabler-settings me-3 icon-md"></i>
            <span class="align-middle">Settings</span>
          </a>
        </li>
        @endif

        <li><div class="dropdown-divider my-1 mx-n2"></div></li>

        {{-- Logout --}}
        @if(Auth::check())
        <li>
          <a class="dropdown-item" href="{{ route('logout') }}"
            onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
            <i class="icon-base bx bx-power-off icon-md me-3"></i>
            <span>Logout</span>
          </a>
        </li>
        <form method="POST" id="logout-form" action="{{ route('logout') }}">
          @csrf
        </form>
        @else
        <li>
          <div class="d-grid px-2 pt-2 pb-1">
            <a class="btn btn-sm btn-danger d-flex"
              href="{{ Route::has('login') ? route('login') : url('auth/login-basic') }}">
              <small class="align-middle">Login</small>
              <i class="icon-base ti tabler-login ms-2 icon-14px"></i>
            </a>
          </div>
        </li>
        @endif

      </ul>
    </li>

  </ul>
</div>

{{-- Round Alert JS (nurse/staff only) --}}
@if(Auth::check() && Auth::user()->hasRole(['nurse', 'staff']))
<script>
function checkRoundAlerts() {
  fetch('{{ route('staff-rounds.alert-count') }}')
    .then(res => res.json())
    .then(data => {
      const badge = document.getElementById('roundAlertBadge');
      if (data.count > 0) {
        badge.textContent = data.count;
        badge.style.display = 'flex';
        badge.classList.remove('d-none');
      } else {
        badge.style.display = 'none';
      }
    })
    .catch(() => {});
}

document.addEventListener('DOMContentLoaded', function() {
  checkRoundAlerts();
  setInterval(checkRoundAlerts, 2 * 60 * 1000);
});
</script>
@endif