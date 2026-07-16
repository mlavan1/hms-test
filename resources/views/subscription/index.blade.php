@php
$configData = Helper::appClasses();
@endphp

@extends('layouts/layoutMaster')

@section('title', 'Subscription Management - HMS')

@section('content')

@if(session('success'))
<div class="alert alert-success alert-dismissible mb-6">
  <i class="icon-base ti tabler-circle-check me-2"></i>{{ session('success') }}
  <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
@endif

@php
$planBadge = [
  'free_trial' => 'bg-label-info',
  'basic'      => 'bg-label-secondary',
  'pro'        => 'bg-label-primary',
  'custom'     => 'bg-label-warning',
];
$statusBadge = [
  'active'    => 'bg-label-success',
  'expired'   => 'bg-label-danger',
  'suspended' => 'bg-label-warning',
  'cancelled' => 'bg-label-secondary',
];
$allModules = [
  'lab'           => ['Laboratory',    'tabler-flask',             500],
  'pharmacy'      => ['Pharmacy',      'tabler-pill',              800],
  'billing'       => ['Billing',       'tabler-file-invoice',      600],
  'ward'          => ['Ward',          'tabler-building-hospital', 700],
  'food_intake'   => ['Food Intake',   'tabler-meat',              300],
  'fluid_intake'  => ['Fluid Intake',  'tabler-droplet',           300],
  'staff_rounds'  => ['Staff Rounds',  'tabler-clock-check',       400],
  'consent_forms' => ['Consent Forms', 'tabler-writing',           350],
  'referrals'     => ['Referrals',     'tabler-transfer',          350],
  'reports'       => ['Reports',       'tabler-chart-bar',         500],
  'patient_portal'=> ['Patient Portal','tabler-user-circle',       400],
];
@endphp

{{-- Page Header --}}
<div class="d-flex align-items-center justify-content-between mb-6">
  <div class="d-flex align-items-center gap-3">
    <div class="avatar">
      <span class="avatar-initial rounded bg-label-primary">
        <i class="icon-base ti tabler-crown icon-26px"></i>
      </span>
    </div>
    <div>
      <h4 class="mb-0">Subscription Management</h4>
      <small class="text-muted">Manage hospital subscriptions, plans & module pricing</small>
    </div>
  </div>
  <button class="btn btn-primary" data-bs-toggle="offcanvas" data-bs-target="#offcanvasAddSub">
    <i class="icon-base ti tabler-plus me-1"></i> Add Subscription
  </button>
</div>

{{-- Stats --}}
<div class="row g-4 mb-6">
  @php $subs = $subscriptions ?? collect([]); @endphp
  @foreach([
    ['Total',     $subs->count(),                                'tabler-crown',        'primary'],
    ['Active',    $subs->where('status','active')->count(),      'tabler-circle-check', 'success'],
    ['Expired',   $subs->where('status','expired')->count(),     'tabler-calendar-off', 'danger'],
    ['Suspended', $subs->where('status','suspended')->count(),   'tabler-lock',         'warning'],
  ] as [$label,$count,$icon,$color])
  <div class="col-sm-6 col-xl-3">
    <div class="card">
      <div class="card-body">
        <div class="d-flex align-items-start justify-content-between">
          <div>
            <span class="text-heading">{{ $label }}</span>
            <h4 class="mb-0 mt-1">{{ $count }}</h4>
          </div>
          <div class="avatar">
            <span class="avatar-initial rounded bg-label-{{ $color }}">
              <i class="icon-base ti {{ $icon }} icon-26px"></i>
            </span>
          </div>
        </div>
      </div>
    </div>
  </div>
  @endforeach
</div>

{{-- Table --}}
<div class="card">
  <div class="card-header border-bottom">
    <h5 class="card-title mb-0">All Subscriptions</h5>
  </div>
  <div class="table-responsive">
    <table class="table table-hover">
      <thead class="table-light">
        <tr>
          <th>Hospital</th>
          <th>Plan</th>
          <th>Status</th>
          <th>Billing</th>
          <th>Monthly Amount</th>
          <th>Expires</th>
          <th>Days Left</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        @forelse($subscriptions as $sub)
        <tr>
          <td>
            <div class="d-flex align-items-center gap-2">
              <div class="avatar avatar-sm">
                <span class="avatar-initial rounded bg-label-primary">
                  {{ strtoupper(substr($sub->hospital_name, 0, 1)) }}
                </span>
              </div>
              <div>
                <strong class="d-block">{{ $sub->hospital_name }}</strong>
                @if($sub->hospital_email)
                <small class="text-muted">{{ $sub->hospital_email }}</small>
                @endif
              </div>
            </div>
          </td>
          <td>
            <span class="badge {{ $planBadge[$sub->plan] ?? 'bg-label-secondary' }} text-capitalize">
              {{ str_replace('_', ' ', $sub->plan) }}
            </span>
          </td>
          <td>
            <span class="badge {{ $statusBadge[$sub->status] ?? 'bg-label-secondary' }} text-capitalize">
              {{ $sub->status }}
            </span>
          </td>
          <td class="text-capitalize">{{ $sub->billing_cycle ?? 'monthly' }}</td>
          <td>
            <span class="fw-medium">{{ $sub->currency ?? 'LKR' }} {{ number_format($sub->total_amount ?? $sub->calculateTotal()) }}</span>
          </td>
          <td>{{ $sub->expires_at?->format('d M Y') ?? '—' }}</td>
          <td>
            @php $days = $sub->daysRemaining(); @endphp
            <span class="badge bg-label-{{ $days > 7 ? 'success' : ($days > 0 ? 'warning' : 'danger') }}">
              {{ $days > 0 ? $days . ' days' : 'Expired' }}
            </span>
          </td>
          <td>
            <div class="d-flex gap-1">
              <button
  onclick="editSub({{ $sub->id }})"
  class="btn btn-sm btn-icon btn-label-warning" title="Edit">
  <i class="icon-base ti tabler-edit"></i>
</button>
              <button
                onclick="extendSub({{ $sub->id }}, '{{ addslashes($sub->hospital_name) }}', '{{ $sub->expires_at?->addDays(30)->format('Y-m-d') }}')"
                class="btn btn-sm btn-icon btn-label-info" title="Extend">
                <i class="icon-base ti tabler-calendar-plus"></i>
              </button>
              <button
                onclick="confirmDelete('/subscription/{{ $sub->id }}', '{{ addslashes($sub->hospital_name) }} subscription', function(){ location.reload(); })"
                class="btn btn-sm btn-icon btn-label-danger" title="Delete">
                <i class="icon-base ti tabler-trash"></i>
              </button>
            </div>
          </td>
        </tr>
        @empty
        <tr>
          <td colspan="8" class="text-center text-muted py-6">No subscriptions found.</td>
        </tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>

{{-- Add Subscription Offcanvas --}}
<div class="offcanvas offcanvas-end" tabindex="-1" id="offcanvasAddSub" style="width:560px;">
  <div class="offcanvas-header border-bottom">
    <h5 class="offcanvas-title">Add New Subscription</h5>
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
  </div>
  <div class="offcanvas-body p-6">
    <form action="{{ route('subscription.store') }}" method="POST">
      @csrf

      <p class="text-muted small fw-semibold text-uppercase mb-3" style="letter-spacing:0.5px;">Hospital Information</p>
      <div class="row g-3 mb-4">
        <div class="col-12">
          <label class="form-label">Hospital Name *</label>
          <input type="text" class="form-control" name="hospital_name" required placeholder="e.g. City Care Hospital" />
        </div>
        <div class="col-6">
          <label class="form-label">Email</label>
          <input type="email" class="form-control" name="hospital_email" placeholder="hospital@email.com" />
        </div>
        <div class="col-6">
          <label class="form-label">Phone</label>
          <input type="tel" class="form-control" name="hospital_phone" placeholder="+94 11 234 5678"
            maxlength="15" oninput="this.value=this.value.replace(/[^0-9+\-\s\(\)]/g,'')" />
        </div>
      </div>

      <p class="text-muted small fw-semibold text-uppercase mb-3" style="letter-spacing:0.5px;">Plan & Billing</p>
      <div class="row g-3 mb-4">
        <div class="col-6">
          <label class="form-label">Plan *</label>
          <select class="form-select" name="plan" id="addPlan" onchange="onAddPlanChange()" required>
            <option value="free_trial">Free Trial (14 days)</option>
            <option value="basic">Basic</option>
            <option value="pro">Pro</option>
            <option value="custom">Custom</option>
          </select>
        </div>
        <div class="col-6">
          <label class="form-label">Status</label>
          <select class="form-select" name="status">
            <option value="active">Active</option>
            <option value="suspended">Suspended</option>
            <option value="cancelled">Cancelled</option>
          </select>
        </div>
        <div class="col-6">
          <label class="form-label">Billing Cycle</label>
          <select class="form-select" name="billing_cycle">
            <option value="monthly">Monthly</option>
            <option value="yearly">Yearly</option>
          </select>
        </div>
        <div class="col-6">
          <label class="form-label">Currency</label>
          <select class="form-select" name="currency">
            <option value="LKR">LKR</option>
            <option value="USD">USD</option>
            <option value="INR">INR</option>
          </select>
        </div>
        <div class="col-12">
          <label class="form-label">Expires On</label>
          <input type="date" class="form-control" name="expires_at" id="addExpiry"
            value="{{ now()->addDays(14)->format('Y-m-d') }}" />
        </div>
      </div>

      <p class="text-muted small fw-semibold text-uppercase mb-3" style="letter-spacing:0.5px;">Module Access & Pricing</p>
      <div class="table-responsive mb-2">
        <table class="table table-sm table-bordered mb-0">
          <thead class="table-light">
            <tr>
              <th style="width:40px;"></th>
              <th>Module</th>
              <th style="width:130px;">Price/Month</th>
            </tr>
          </thead>
          <tbody>
            @foreach($allModules as $key=>[$label,$icon,$defaultPrice])
            <tr>
              <td class="text-center align-middle">
                <input class="form-check-input add-module-check" type="checkbox"
                  name="allowed_modules[]" value="{{ $key }}"
                  id="add_{{ $key }}" checked
                  onchange="calcTotal('add')" />
              </td>
              <td class="align-middle">
                <i class="icon-base ti {{ $icon }} me-1 text-muted" style="font-size:0.875rem;"></i>
                <small>{{ $label }}</small>
              </td>
              <td>
                <div class="input-group input-group-sm">
                  <input type="number" class="form-control add-price-input"
                    name="pricing_{{ $key }}"
                    id="addprice_{{ $key }}"
                    value="{{ $defaultPrice }}"
                    min="0" step="50"
                    onchange="calcTotal('add')" />
                </div>
              </td>
            </tr>
            @endforeach
          </tbody>
        </table>
      </div>
      <div class="d-flex justify-content-between align-items-center p-3 border rounded mb-6"
        style="background:rgba(var(--bs-primary-rgb),0.05);">
        <span class="fw-semibold">Total Monthly Amount:</span>
        <span class="fw-bold text-primary fs-5" id="addTotal">LKR 0</span>
      </div>

      <div class="mb-6">
        <label class="form-label">Notes</label>
        <textarea class="form-control" name="notes" rows="2" placeholder="Optional notes..."></textarea>
      </div>

      <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary">
          <i class="icon-base ti tabler-device-floppy me-1"></i> Save Subscription
        </button>
        <button type="button" class="btn btn-label-danger" data-bs-dismiss="offcanvas">Cancel</button>
      </div>
    </form>
  </div>
</div>

{{-- Edit Subscription Offcanvas --}}
<div class="offcanvas offcanvas-end" tabindex="-1" id="offcanvasEditSub" style="width:560px;">
  <div class="offcanvas-header border-bottom">
    <h5 class="offcanvas-title">Edit Subscription</h5>
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
  </div>
  <div class="offcanvas-body p-6">
    <form id="editSubForm" method="POST">
      @csrf
      @method('PUT')

      <p class="text-muted small fw-semibold text-uppercase mb-3" style="letter-spacing:0.5px;">Hospital Information</p>
      <div class="row g-3 mb-4">
        <div class="col-12">
          <label class="form-label">Hospital Name *</label>
          <input type="text" class="form-control" name="hospital_name" id="edit_name" required />
        </div>
        <div class="col-6">
          <label class="form-label">Email</label>
          <input type="email" class="form-control" name="hospital_email" id="edit_email" />
        </div>
        <div class="col-6">
          <label class="form-label">Phone</label>
          <input type="tel" class="form-control" name="hospital_phone" id="edit_phone"
            maxlength="15" oninput="this.value=this.value.replace(/[^0-9+\-\s\(\)]/g,'')" />
        </div>
      </div>

      <p class="text-muted small fw-semibold text-uppercase mb-3" style="letter-spacing:0.5px;">Plan & Billing</p>
      <div class="row g-3 mb-4">
        <div class="col-6">
          <label class="form-label">Plan *</label>
          <select class="form-select" name="plan" id="edit_plan" required>
            <option value="free_trial">Free Trial</option>
            <option value="basic">Basic</option>
            <option value="pro">Pro</option>
            <option value="custom">Custom</option>
          </select>
        </div>
        <div class="col-6">
          <label class="form-label">Status</label>
          <select class="form-select" name="status" id="edit_status">
            <option value="active">Active</option>
            <option value="expired">Expired</option>
            <option value="suspended">Suspended</option>
            <option value="cancelled">Cancelled</option>
          </select>
        </div>
        <div class="col-6">
          <label class="form-label">Billing Cycle</label>
          <select class="form-select" name="billing_cycle" id="edit_billing">
            <option value="monthly">Monthly</option>
            <option value="yearly">Yearly</option>
          </select>
        </div>
        <div class="col-6">
          <label class="form-label">Currency</label>
          <select class="form-select" name="currency" id="edit_currency">
            <option value="LKR">LKR</option>
            <option value="USD">USD</option>
            <option value="INR">INR</option>
          </select>
        </div>
        <div class="col-12">
          <label class="form-label">Expires On</label>
          <input type="date" class="form-control" name="expires_at" id="edit_expiry" />
        </div>
      </div>

      <p class="text-muted small fw-semibold text-uppercase mb-3" style="letter-spacing:0.5px;">Module Access & Pricing</p>
      <div class="table-responsive mb-2">
        <table class="table table-sm table-bordered mb-0">
          <thead class="table-light">
            <tr>
              <th style="width:40px;"></th>
              <th>Module</th>
              <th style="width:130px;">Price/Month</th>
            </tr>
          </thead>
          <tbody>
            @foreach($allModules as $key=>[$label,$icon,$defaultPrice])
            <tr>
              <td class="text-center align-middle">
                <input class="form-check-input edit-module-check" type="checkbox"
                  name="allowed_modules[]" value="{{ $key }}"
                  id="edit_{{ $key }}" checked
                  onchange="calcTotal('edit')" />
              </td>
              <td class="align-middle">
                <i class="icon-base ti {{ $icon }} me-1 text-muted" style="font-size:0.875rem;"></i>
                <small>{{ $label }}</small>
              </td>
              <td>
                <div class="input-group input-group-sm">
                  <input type="number" class="form-control edit-price-input"
                    name="pricing_{{ $key }}"
                    id="editprice_{{ $key }}"
                    value="{{ $defaultPrice }}"
                    min="0" step="50"
                    onchange="calcTotal('edit')" />
                </div>
              </td>
            </tr>
            @endforeach
          </tbody>
        </table>
      </div>
      <div class="d-flex justify-content-between align-items-center p-3 border rounded mb-6"
        style="background:rgba(var(--bs-primary-rgb),0.05);">
        <span class="fw-semibold">Total Monthly Amount:</span>
        <span class="fw-bold text-primary fs-5" id="editTotal">LKR 0</span>
      </div>

      <div class="mb-6">
        <label class="form-label">Notes</label>
        <textarea class="form-control" name="notes" id="edit_notes" rows="2"></textarea>
      </div>

      <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary">
          <i class="icon-base ti tabler-device-floppy me-1"></i> Update
        </button>
        <button type="button" class="btn btn-label-danger" data-bs-dismiss="offcanvas">Cancel</button>
      </div>
    </form>
  </div>
</div>

{{-- Extend Modal --}}
<div class="modal fade" id="extendModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form id="extendForm" method="POST">
        @csrf
        @method('PUT')
        <div class="modal-header border-bottom">
          <h5 class="modal-title">
            <i class="icon-base ti tabler-calendar-plus me-2 text-info"></i>Extend Subscription
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body p-4">
          <p class="text-muted small mb-3" id="extendName"></p>
          <label class="form-label">New Expiry Date *</label>
          <input type="date" name="expires_at" id="extendExpiry" class="form-control" required />
          <small class="text-muted">Current subscription will be extended to this date.</small>
        </div>
        <div class="modal-footer border-top">
          <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-info">
            <i class="icon-base ti tabler-calendar-plus me-1"></i> Extend
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

@endsection

@section('page-script')
<script>
// Plan defaults
const PLAN_MODULES = {
  free_trial: ['lab','pharmacy','billing','ward','food_intake','fluid_intake','staff_rounds','consent_forms','referrals','reports','patient_portal'],
  basic:      ['billing','patient_portal'],
  pro:        ['lab','pharmacy','billing','ward','food_intake','fluid_intake','staff_rounds','consent_forms','referrals','reports','patient_portal'],
  custom:     null
};

// Calculate total
function calcTotal(prefix) {
  let total = 0;
  document.querySelectorAll(`.${prefix}-module-check`).forEach(cb => {
    if (cb.checked) {
      const price = parseFloat(document.getElementById(`${prefix}price_${cb.value}`)?.value || 0);
      total += price;
    }
  });

  let currency = 'LKR';
  if (prefix === 'add') {
    currency = document.querySelector('#offcanvasAddSub select[name="currency"]')?.value || 'LKR';
  } else {
    currency = document.getElementById('edit_currency')?.value || 'LKR';
  }

  document.getElementById(`${prefix}Total`).textContent = currency + ' ' + total.toLocaleString();
}

// Currency change listeners
document.addEventListener('DOMContentLoaded', function() {
  calcTotal('add');

  document.querySelector('#offcanvasAddSub select[name="currency"]')?.addEventListener('change', () => calcTotal('add'));
  document.getElementById('edit_currency')?.addEventListener('change', () => calcTotal('edit'));
});

// Add plan change
function onAddPlanChange() {
  const plan    = document.getElementById('addPlan').value;
  const expiry  = document.getElementById('addExpiry');
  const modules = PLAN_MODULES[plan];

  // Set expiry
  if (plan === 'free_trial') {
    expiry.value = new Date(Date.now() + 14 * 86400000).toISOString().split('T')[0];
  }

  // Set module checkboxes
  if (modules !== null) {
    document.querySelectorAll('.add-module-check').forEach(cb => {
      cb.checked = modules.includes(cb.value);
    });
  }
  calcTotal('add');
}

// Edit subscription
function editSub(id) {
  fetch(`/subscription/${id}/json`)
    .then(res => {
      if (!res.ok) throw new Error('Not found');
      return res.json();
    })
    .then(sub => {
      const f = document.getElementById('editSubForm');
      f.action = `/subscription/${id}`;

      document.getElementById('edit_name').value    = sub.hospital_name || '';
      document.getElementById('edit_email').value   = sub.hospital_email || '';
      document.getElementById('edit_phone').value   = sub.hospital_phone || '';
      document.getElementById('edit_plan').value    = sub.plan || 'free_trial';
      document.getElementById('edit_status').value  = sub.status || 'active';
      document.getElementById('edit_expiry').value  = sub.expires_at ? sub.expires_at.substring(0,10) : '';
      document.getElementById('edit_billing').value = sub.billing_cycle || 'monthly';
      document.getElementById('edit_currency').value= sub.currency || 'LKR';
      document.getElementById('edit_notes').value   = sub.notes || '';

      // Set module checkboxes
      const modules = @json(\App\Models\Subscription::PLAN_MODULES);
      const planModules = sub.plan !== 'custom' ? modules[sub.plan] : (sub.allowed_modules || []);

      document.querySelectorAll('.edit-module-check').forEach(cb => {
        cb.checked = planModules.includes(cb.value);
      });

      // Set pricing
      const pricing = sub.module_pricing || {};
      const defaults = @json(\App\Models\Subscription::DEFAULT_MODULE_PRICING);
      Object.keys(defaults).forEach(key => {
        const input = document.getElementById(`editprice_${key}`);
        if (input) input.value = pricing[key] ?? defaults[key];
      });

      calcTotal('edit');
      new bootstrap.Offcanvas(document.getElementById('offcanvasEditSub')).show();
    })
    .catch(err => console.error('Edit error:', err));
}

// Extend subscription
function extendSub(id, name, newExpiry) {
  document.getElementById('extendForm').action = `/subscription/${id}/extend`;
  document.getElementById('extendName').textContent = 'Hospital: ' + name;
  document.getElementById('extendExpiry').value = newExpiry || '';
  new bootstrap.Modal(document.getElementById('extendModal')).show();
}

// Init total on load
document.addEventListener('DOMContentLoaded', function() {
  calcTotal('add');
});
</script>
@endsection