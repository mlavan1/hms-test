@php
use Illuminate\Support\Str;
$configData = Helper::appClasses();
@endphp

@extends('layouts/layoutMaster')

@section('title', 'Dashboard - HMS')

@section('vendor-script')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
@endsection

@section('page-style')
<style>
.hms-header {
  background: var(--bs-card-bg);
  border: 1px solid var(--bs-border-color);
  border-radius: 12px;
  padding: 1.5rem 2rem;
  margin-bottom: 1.5rem;
}
.hms-stat-card {
  background: var(--bs-card-bg);
  border: 1px solid var(--bs-border-color);
  border-radius: 12px;
  padding: 1.25rem 1.5rem;
  border-left: 4px solid;
  height: 100%;
  cursor: pointer;
  transition: all 0.2s ease;
}
.hms-stat-card:hover {
  transform: translateY(-2px);
  box-shadow: 0 4px 16px rgba(0,0,0,0.08);
}
.hms-card {
  background: var(--bs-card-bg);
  border: 1px solid var(--bs-border-color);
  border-radius: 12px;
  overflow: hidden;
  height: 100%;
}
.hms-card-header {
  padding: 1rem 1.25rem;
  border-bottom: 1px solid var(--bs-border-color);
  display: flex;
  justify-content: space-between;
  align-items: center;
}
.hms-card-header h6 { margin: 0; font-size: 0.875rem; font-weight: 600; }
.hms-action-tile {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  text-decoration: none;
  background: var(--bs-card-bg);
  border: 1px solid var(--bs-border-color);
  border-radius: 12px;
  padding: 1.25rem 0.75rem;
  transition: all 0.2s ease;
  height: 100%;
  text-align: center;
}
.hms-action-tile:hover {
  transform: translateY(-3px);
  box-shadow: 0 6px 18px rgba(0,0,0,0.08);
  text-decoration: none;
}
.action-icon {
  width: 48px; height: 48px; border-radius: 50%;
  display: flex; align-items: center; justify-content: center;
  margin-bottom: 0.6rem; font-size: 1.25rem;
}
.action-label { margin: 0; font-size: 0.78rem; font-weight: 500; color: var(--bs-body-color); }
.hms-section-header {
  font-size: 0.7rem; font-weight: 700; text-transform: uppercase;
  letter-spacing: 1px; color: var(--bs-secondary-color); margin-bottom: 0.75rem;
}
.stat-detail-row {
  display: flex; justify-content: space-between; align-items: center;
  padding: 0.6rem 0; border-bottom: 1px dashed var(--bs-border-color);
}
.stat-detail-row:last-child { border-bottom: none; }
</style>
@endsection

@section('content')

@php $currentRoleStr = $currentRole ?? auth()->user()->roles->first()?->name; @endphp

@if(isset($currentSubscription) && $currentSubscription)
  @if($currentSubscription->isExpired() || $currentSubscription->status === 'cancelled')
  <div class="alert alert-danger mb-6">
    <i class="icon-base ti tabler-circle-x me-2"></i>
    Your subscription has expired. Contact your administrator to renew.
  </div>
  @elseif($subscriptionDaysLeft > 0 && $subscriptionDaysLeft < 7)
  <div class="alert alert-warning mb-6">
    <i class="icon-base ti tabler-alert-triangle me-2"></i>
    Your subscription expires in {{ $subscriptionDaysLeft }} day{{ $subscriptionDaysLeft == 1 ? '' : 's' }}. Contact admin to renew.
  </div>
  @endif
@endif

{{-- Header --}}
<div class="hms-header d-flex justify-content-between align-items-center mb-6">
  <div>
    <h5 class="mb-1 fw-bold d-flex align-items-center gap-2">
      <i class="icon-base ti tabler-building-hospital text-primary"></i>
      Hospital Management System
    </h5>
    <small class="text-muted">
      Welcome back, <strong>{{ auth()->user()->name }}</strong> —
      {{ now()->format('l, d M Y') }}
    </small>
  </div>
  <div class="d-flex gap-4">
    <div class="text-center">
      <p class="mb-0 fw-bold text-primary fs-5" id="liveClock">--:--</p>
      <small class="text-muted">Current Time</small>
    </div>
    <div class="text-center">
      <p class="mb-0 fw-bold text-success fs-5">{{ $detailStats['patients']['active'] }}</p>
      <small class="text-muted">Active Today</small>
    </div>
  </div>
</div>

{{-- System Alerts (super_admin + admin) --}}
@if(in_array($currentRoleStr, ['super_admin','admin']) && isset($systemAlerts) && count($systemAlerts) > 0)
<div class="mb-6">
  <p class="hms-section-header">System Alerts</p>
  <div class="row g-3">
    @foreach($systemAlerts as $alert)
    <div class="col-md-6">
      <div class="alert alert-{{ $alert['type'] }} d-flex align-items-center gap-2 mb-0">
        <i class="icon-base ti {{ $alert['icon'] }}"></i>
        <span>{{ $alert['msg'] }}</span>
      </div>
    </div>
    @endforeach
  </div>
</div>
@endif

{{-- Main Stats --}}
<p class="hms-section-header">Overall Statistics</p>
<div class="row g-4 mb-6">
  @foreach($mainStats as $stat)
  <div class="col-6 col-xl-3">
    <div class="hms-stat-card"
      style="border-left-color: var(--bs-{{ $stat['color'] }});"
      data-bs-toggle="modal"
      data-bs-target="#modal_{{ Str::slug($stat['label'], '_') }}">
      <div class="d-flex justify-content-between align-items-start">
        <div>
          <p class="text-muted mb-1" style="font-size:0.7rem;font-weight:700;text-transform:uppercase;letter-spacing:0.5px;">
            {{ $stat['label'] }}
          </p>
          <h3 class="mb-1 fw-bold">{{ $stat['count'] }}</h3>
          <small class="text-{{ $stat['color'] }} d-flex align-items-center gap-1">
            <i class="icon-base ti {{ $stat['trendIcon'] }}" style="font-size:0.75rem;"></i>
            {{ $stat['trend'] }}
          </small>
        </div>
        <div class="avatar-initial rounded bg-label-{{ $stat['color'] }}"
          style="width:42px;height:42px;display:flex;align-items:center;justify-content:center;border-radius:8px;">
          <i class="icon-base ti {{ $stat['icon'] }} text-{{ $stat['color'] }}" style="font-size:1.25rem;"></i>
        </div>
      </div>
      <div class="mt-2">
        <small class="text-muted" style="font-size:0.7rem;">
          <i class="icon-base ti tabler-click me-1"></i>Click for details
        </small>
      </div>
    </div>
  </div>
  @endforeach
</div>

{{-- Secondary Stats --}}
@if(!empty($secondaryStats))
<div class="row g-4 mb-6">
  @foreach($secondaryStats as $stat)
  <div class="col-6 col-xl-3">
    <div class="hms-stat-card"
      style="border-left-color: var(--bs-{{ $stat['color'] }});"
      data-bs-toggle="modal"
      data-bs-target="#modal_{{ Str::slug($stat['label'], '_') }}">
      <div class="d-flex justify-content-between align-items-start">
        <div>
          <p class="text-muted mb-1" style="font-size:0.7rem;font-weight:700;text-transform:uppercase;letter-spacing:0.5px;">
            {{ $stat['label'] }}
          </p>
          <h3 class="mb-1 fw-bold">{{ $stat['count'] }}</h3>
          <small class="text-{{ $stat['color'] }} d-flex align-items-center gap-1">
            <i class="icon-base ti {{ $stat['trendIcon'] }}" style="font-size:0.75rem;"></i>
            {{ $stat['trend'] }}
          </small>
        </div>
        <div class="avatar-initial rounded bg-label-{{ $stat['color'] }}"
          style="width:42px;height:42px;display:flex;align-items:center;justify-content:center;border-radius:8px;">
          <i class="icon-base ti {{ $stat['icon'] }} text-{{ $stat['color'] }}" style="font-size:1.25rem;"></i>
        </div>
      </div>
      <div class="mt-2">
        <small class="text-muted" style="font-size:0.7rem;">
          <i class="icon-base ti tabler-click me-1"></i>Click for details
        </small>
      </div>
    </div>
  </div>
  @endforeach
</div>
@endif

{{-- Modals --}}
<div class="modal fade" id="modal_total_patients" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header border-bottom">
        <h5 class="modal-title d-flex align-items-center gap-2">
          <span class="avatar-initial rounded bg-label-primary" style="width:32px;height:32px;display:flex;align-items:center;justify-content:center;">
            <i class="icon-base ti tabler-users text-primary" style="font-size:1rem;"></i>
          </span>Patient Statistics
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-4">
        @php
        // data computed once in DashboardService::detailStats() (cached)
        $totalP     = $detailStats['patients']['total'];
        $activeP    = $detailStats['patients']['active'];
        $discharged = $detailStats['patients']['discharged'];
        $deceased   = $detailStats['patients']['deceased'];
        $ipP        = $detailStats['patients']['ip'];
        $opP        = $detailStats['patients']['op'];
        $todayP     = $detailStats['patients']['today'];
        $monthP     = $detailStats['patients']['month'];
        @endphp
        <div class="row g-3 mb-4">
          <div class="col-6"><div class="p-3 border rounded text-center"><h4 class="mb-0 text-primary">{{ $totalP }}</h4><small class="text-muted">Total</small></div></div>
          <div class="col-6"><div class="p-3 border rounded text-center"><h4 class="mb-0 text-success">{{ $activeP }}</h4><small class="text-muted">Active</small></div></div>
          <div class="col-6"><div class="p-3 border rounded text-center"><h4 class="mb-0 text-info">{{ $ipP }}</h4><small class="text-muted">In Patients</small></div></div>
          <div class="col-6"><div class="p-3 border rounded text-center"><h4 class="mb-0 text-warning">{{ $opP }}</h4><small class="text-muted">Out Patients</small></div></div>
        </div>
        @foreach([['Discharged',$discharged,'secondary'],['Deceased',$deceased,'danger'],['Registered Today',$todayP,'success'],['This Month',$monthP,'primary']] as [$l,$v,$c])
        <div class="stat-detail-row"><span class="text-muted small">{{ $l }}</span><span class="badge bg-label-{{ $c }}">{{ $v }}</span></div>
        @endforeach
      </div>
      <div class="modal-footer border-top">
        <a href="/patients" class="btn btn-primary btn-sm"><i class="icon-base ti tabler-users me-1"></i>View All Patients</a>
        <button type="button" class="btn btn-label-secondary btn-sm" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="modal_active_patients" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header border-bottom">
        <h5 class="modal-title d-flex align-items-center gap-2">
          <span class="avatar-initial rounded bg-label-success" style="width:32px;height:32px;display:flex;align-items:center;justify-content:center;">
            <i class="icon-base ti tabler-user-check text-success" style="font-size:1rem;"></i>
          </span>Active Patients
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-4">
        @php
        $aIP = $detailStats['patients']['activeIp'];
        $aOP = $detailStats['patients']['activeOp'];
        $rec = $detailStats['patients']['recent'];
        @endphp
        <div class="row g-3 mb-4">
          <div class="col-6"><div class="p-3 border rounded text-center"><h4 class="mb-0 text-success">{{ $aIP }}</h4><small class="text-muted">Active IP</small></div></div>
          <div class="col-6"><div class="p-3 border rounded text-center"><h4 class="mb-0 text-info">{{ $aOP }}</h4><small class="text-muted">Active OP</small></div></div>
        </div>
        <p class="text-muted small fw-semibold text-uppercase mb-2" style="letter-spacing:0.5px;">Recent Active Patients</p>
        @foreach($rec as $p)
        <div class="stat-detail-row">
          <div class="d-flex align-items-center gap-2">
            <div class="avatar-initial rounded-circle bg-label-success" style="width:28px;height:28px;font-size:0.7rem;display:flex;align-items:center;justify-content:center;">{{ strtoupper(substr($p->name,0,1)) }}</div>
            <span class="small fw-medium">{{ $p->name }}</span>
          </div>
          <span class="text-muted small">{{ $p->mrn }}</span>
        </div>
        @endforeach
      </div>
      <div class="modal-footer border-top">
        <a href="/patients" class="btn btn-success btn-sm">View Active Patients</a>
        <button type="button" class="btn btn-label-secondary btn-sm" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="modal_today_s_appointments" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header border-bottom">
        <h5 class="modal-title d-flex align-items-center gap-2">
          <span class="avatar-initial rounded bg-label-warning" style="width:32px;height:32px;display:flex;align-items:center;justify-content:center;">
            <i class="icon-base ti tabler-calendar text-warning" style="font-size:1rem;"></i>
          </span>Today's Appointments
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-4">
        @php
        $sched  = $detailStats['appointments']['scheduledToday'];
        $comp   = $detailStats['appointments']['completedToday'];
        $canc   = $detailStats['appointments']['cancelledToday'];
        $opA    = $detailStats['appointments']['opToday'];
        $emer   = $detailStats['appointments']['emergencyToday'];
        $totalA = $detailStats['appointments']['total'];
        @endphp
        <div class="row g-3 mb-4">
          <div class="col-4"><div class="p-3 border rounded text-center"><h4 class="mb-0 text-warning">{{ $sched }}</h4><small class="text-muted">Scheduled</small></div></div>
          <div class="col-4"><div class="p-3 border rounded text-center"><h4 class="mb-0 text-success">{{ $comp }}</h4><small class="text-muted">Completed</small></div></div>
          <div class="col-4"><div class="p-3 border rounded text-center"><h4 class="mb-0 text-danger">{{ $canc }}</h4><small class="text-muted">Cancelled</small></div></div>
        </div>
        @foreach([['OP',$opA,'primary'],['Emergency',$emer,'danger'],['All Time',$totalA,'secondary']] as [$l,$v,$c])
        <div class="stat-detail-row"><span class="text-muted small">{{ $l }}</span><span class="badge bg-label-{{ $c }}">{{ $v }}</span></div>
        @endforeach
      </div>
      <div class="modal-footer border-top">
        <a href="/appointments" class="btn btn-warning btn-sm">View All Appointments</a>
        <button type="button" class="btn btn-label-secondary btn-sm" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="modal_available_beds" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header border-bottom">
        <h5 class="modal-title d-flex align-items-center gap-2">
          <span class="avatar-initial rounded bg-label-info" style="width:32px;height:32px;display:flex;align-items:center;justify-content:center;">
            <i class="icon-base ti tabler-bed text-info" style="font-size:1rem;"></i>
          </span>Ward & Bed Statistics
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-4">
        @php
        $tW  = $detailStats['wards']['total'];
        $tB  = $detailStats['wards']['totalBeds'];
        $aB  = $detailStats['wards']['availableBeds'];
        $oB  = $tB - $aB;
        $wds = $detailStats['wards']['list'];
        @endphp
        <div class="row g-3 mb-4">
          <div class="col-4"><div class="p-3 border rounded text-center"><h4 class="mb-0 text-primary">{{ $tW }}</h4><small class="text-muted">Wards</small></div></div>
          <div class="col-4"><div class="p-3 border rounded text-center"><h4 class="mb-0 text-danger">{{ $oB }}</h4><small class="text-muted">Occupied</small></div></div>
          <div class="col-4"><div class="p-3 border rounded text-center"><h4 class="mb-0 text-success">{{ $aB }}</h4><small class="text-muted">Available</small></div></div>
        </div>
        @foreach($wds as $w)
        <div class="stat-detail-row">
          <span class="small fw-medium">{{ $w->name }}</span>
          <div class="d-flex gap-2">
            <span class="badge bg-label-danger">{{ ($w->total_beds??0)-($w->available_beds??0) }} occupied</span>
            <span class="badge bg-label-success">{{ $w->available_beds??0 }} free</span>
          </div>
        </div>
        @endforeach
      </div>
      <div class="modal-footer border-top">
        <a href="/ward" class="btn btn-info btn-sm">View Wards</a>
        <button type="button" class="btn btn-label-secondary btn-sm" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="modal_total_doctors" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header border-bottom">
        <h5 class="modal-title d-flex align-items-center gap-2">
          <span class="avatar-initial rounded bg-label-primary" style="width:32px;height:32px;display:flex;align-items:center;justify-content:center;">
            <i class="icon-base ti tabler-stethoscope text-primary" style="font-size:1rem;"></i>
          </span>Doctor Statistics
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-4">
        @php
        $actD = $detailStats['doctors']['active'];
        $ina  = $detailStats['doctors']['inactive'];
        $recD = $detailStats['doctors']['recent'];
        @endphp
        <div class="row g-3 mb-4">
          <div class="col-6"><div class="p-3 border rounded text-center"><h4 class="mb-0 text-success">{{ $actD }}</h4><small class="text-muted">Active</small></div></div>
          <div class="col-6"><div class="p-3 border rounded text-center"><h4 class="mb-0 text-secondary">{{ $ina }}</h4><small class="text-muted">Inactive</small></div></div>
        </div>
        @foreach($recD as $d)
        <div class="stat-detail-row">
          <div class="d-flex align-items-center gap-2">
            <div class="avatar-initial rounded-circle bg-label-primary" style="width:28px;height:28px;font-size:0.7rem;display:flex;align-items:center;justify-content:center;">{{ strtoupper(substr($d->name,0,1)) }}</div>
            <div><span class="small fw-medium d-block">Dr. {{ $d->name }}</span><span class="text-muted" style="font-size:0.75rem;">{{ $d->specialization }}</span></div>
          </div>
          <span class="badge bg-label-{{ $d->status==='active'?'success':'secondary' }}">{{ $d->status }}</span>
        </div>
        @endforeach
      </div>
      <div class="modal-footer border-top">
        <a href="/doctors" class="btn btn-primary btn-sm">View All Doctors</a>
        <button type="button" class="btn btn-label-secondary btn-sm" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="modal_total_revenue" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header border-bottom">
        <h5 class="modal-title d-flex align-items-center gap-2">
          <span class="avatar-initial rounded bg-label-success" style="width:32px;height:32px;display:flex;align-items:center;justify-content:center;">
            <i class="icon-base ti tabler-currency-dollar text-success" style="font-size:1rem;"></i>
          </span>Revenue Statistics
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-4">
        @php
        $cur   = $hospitalSettings->currency ?? 'LKR';
        $tRev  = $detailStats['revenue']['total'];
        $todR  = $detailStats['revenue']['today'];
        $monR  = $detailStats['revenue']['month'];
        $outst = $detailStats['revenue']['outstanding'];
        $tInv  = $detailStats['revenue']['invoices'];
        $pInv  = $detailStats['revenue']['paidCount'];
        $uInv  = $detailStats['revenue']['unpaidCount'];
        @endphp
        <div class="row g-3 mb-4">
          <div class="col-6"><div class="p-3 border rounded text-center"><h5 class="mb-0 text-success">{{ $cur }} {{ number_format($todR) }}</h5><small class="text-muted">Today</small></div></div>
          <div class="col-6"><div class="p-3 border rounded text-center"><h5 class="mb-0 text-primary">{{ $cur }} {{ number_format($monR) }}</h5><small class="text-muted">This Month</small></div></div>
        </div>
        @foreach([['Total Revenue',$cur.' '.number_format($tRev),'success'],['Outstanding',$cur.' '.number_format($outst),'danger'],['Total Invoices',$tInv,'secondary'],['Paid',$pInv,'success'],['Unpaid',$uInv,'warning']] as [$l,$v,$c])
        <div class="stat-detail-row"><span class="text-muted small">{{ $l }}</span><span class="fw-medium text-{{ $c }} small">{{ $v }}</span></div>
        @endforeach
      </div>
      <div class="modal-footer border-top">
        <a href="/billing/invoices" class="btn btn-success btn-sm">View Invoices</a>
        <button type="button" class="btn btn-label-secondary btn-sm" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="modal_pending_bills" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header border-bottom">
        <h5 class="modal-title d-flex align-items-center gap-2">
          <span class="avatar-initial rounded bg-label-warning" style="width:32px;height:32px;display:flex;align-items:center;justify-content:center;">
            <i class="icon-base ti tabler-file-invoice text-warning" style="font-size:1rem;"></i>
          </span>Pending Bills
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-4">
        @php
        $cur2  = $hospitalSettings->currency ?? 'LKR';
        $pBill = $detailStats['revenue']['pendingList'];
        $tPend = $detailStats['revenue']['unpaidTotal'];
        $tOut  = $detailStats['revenue']['outstanding'];
        @endphp
        <div class="row g-3 mb-4">
          <div class="col-6"><div class="p-3 border rounded text-center"><h5 class="mb-0 text-warning">{{ $cur2 }} {{ number_format($tPend) }}</h5><small class="text-muted">Total Billed</small></div></div>
          <div class="col-6"><div class="p-3 border rounded text-center"><h5 class="mb-0 text-danger">{{ $cur2 }} {{ number_format($tOut) }}</h5><small class="text-muted">Outstanding</small></div></div>
        </div>
        @foreach($pBill as $inv)
        <div class="stat-detail-row">
          <div><span class="small fw-medium d-block">{{ $inv->patient->name ?? 'N/A' }}</span><span class="text-muted" style="font-size:0.75rem;">{{ $inv->invoice_no }}</span></div>
          <span class="text-danger small fw-medium">{{ $cur2 }} {{ number_format($inv->balance) }}</span>
        </div>
        @endforeach
      </div>
      <div class="modal-footer border-top">
        <a href="/billing/invoices" class="btn btn-warning btn-sm">View Invoices</a>
        <button type="button" class="btn btn-label-secondary btn-sm" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="modal_low_stock_drugs" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header border-bottom">
        <h5 class="modal-title d-flex align-items-center gap-2">
          <span class="avatar-initial rounded bg-label-danger" style="width:32px;height:32px;display:flex;align-items:center;justify-content:center;">
            <i class="icon-base ti tabler-pill text-danger" style="font-size:1rem;"></i>
          </span>Low Stock Drugs
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-4">
        @php
        $lsL  = $detailStats['drugs']['lowStock'];
        $neL  = $detailStats['drugs']['nearExpiry'];
        $tDrg = $detailStats['drugs']['total'];
        @endphp
        <div class="row g-3 mb-4">
          <div class="col-4"><div class="p-3 border rounded text-center"><h4 class="mb-0 text-primary">{{ $tDrg }}</h4><small class="text-muted">Total Drugs</small></div></div>
          <div class="col-4"><div class="p-3 border rounded text-center"><h4 class="mb-0 text-danger">{{ $lsL->count() }}</h4><small class="text-muted">Low Stock</small></div></div>
          <div class="col-4"><div class="p-3 border rounded text-center"><h4 class="mb-0 text-warning">{{ $neL->count() }}</h4><small class="text-muted">Near Expiry</small></div></div>
        </div>
        @foreach($lsL as $dr)
        <div class="stat-detail-row">
          <div><span class="small fw-medium d-block">{{ $dr->drug_name }}</span><span class="text-muted" style="font-size:0.75rem;">{{ $dr->drug_code }}</span></div>
          <span class="badge bg-label-{{ $dr->current_stock==0?'danger':'warning' }}">{{ $dr->current_stock }} units</span>
        </div>
        @endforeach
      </div>
      <div class="modal-footer border-top">
        <a href="/pharmacy/drugs" class="btn btn-danger btn-sm">View Pharmacy</a>
        <button type="button" class="btn btn-label-secondary btn-sm" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

{{-- Quick Actions --}}
@php
$allActions = [
  'super_admin' => [
    ['label'=>'Add Patient', 'url'=>'/patients',         'icon'=>'tabler-user-plus',     'color'=>'primary'],
    ['label'=>'Appointments','url'=>'/appointments',     'icon'=>'tabler-calendar-plus', 'color'=>'success'],
    ['label'=>'Doctors',     'url'=>'/doctors',          'icon'=>'tabler-stethoscope',   'color'=>'info'],
    ['label'=>'Lab Reports', 'url'=>'/lab/orders',       'icon'=>'tabler-flask',         'color'=>'warning'],
    ['label'=>'Billing',     'url'=>'/billing/invoices', 'icon'=>'tabler-file-invoice',  'color'=>'danger'],
    ['label'=>'My Profile',  'url'=>'/user/profile',     'icon'=>'tabler-user-circle',   'color'=>'secondary'],
  ],
  'admin' => [
    ['label'=>'Add Patient', 'url'=>'/patients',         'icon'=>'tabler-user-plus',     'color'=>'primary'],
    ['label'=>'Appointments','url'=>'/appointments',     'icon'=>'tabler-calendar-plus', 'color'=>'success'],
    ['label'=>'Doctors',     'url'=>'/doctors',          'icon'=>'tabler-stethoscope',   'color'=>'info'],
    ['label'=>'Lab Reports', 'url'=>'/lab/orders',       'icon'=>'tabler-flask',         'color'=>'warning'],
    ['label'=>'Billing',     'url'=>'/billing/invoices', 'icon'=>'tabler-file-invoice',  'color'=>'danger'],
    ['label'=>'My Profile',  'url'=>'/user/profile',     'icon'=>'tabler-user-circle',   'color'=>'secondary'],
  ],
  'doctor' => [
    ['label'=>'Appointments','url'=>'/appointments',     'icon'=>'tabler-calendar-plus', 'color'=>'success'],
    ['label'=>'Patients',    'url'=>'/patients',         'icon'=>'tabler-users',         'color'=>'primary'],
    ['label'=>'Lab Reports', 'url'=>'/lab/orders',       'icon'=>'tabler-flask',         'color'=>'warning'],
    ['label'=>'Referrals',   'url'=>'/referrals',        'icon'=>'tabler-transfer',      'color'=>'info'],
    ['label'=>'My Profile',  'url'=>'/user/profile',     'icon'=>'tabler-user-circle',   'color'=>'secondary'],
  ],
  'receptionist' => [
    ['label'=>'Add Patient', 'url'=>'/patients',         'icon'=>'tabler-user-plus',     'color'=>'primary'],
    ['label'=>'Appointments','url'=>'/appointments',     'icon'=>'tabler-calendar-plus', 'color'=>'success'],
    ['label'=>'Billing',     'url'=>'/billing/invoices', 'icon'=>'tabler-file-invoice',  'color'=>'danger'],
    ['label'=>'My Profile',  'url'=>'/user/profile',     'icon'=>'tabler-user-circle',   'color'=>'secondary'],
  ],
  'nurse' => [
    ['label'=>'Patients',    'url'=>'/patients',               'icon'=>'tabler-users',             'color'=>'primary'],
    ['label'=>'Ward',        'url'=>'/ward',                   'icon'=>'tabler-building-hospital', 'color'=>'info'],
    ['label'=>'Food Intake', 'url'=>'/food-intake',            'icon'=>'tabler-meat',              'color'=>'warning'],
    ['label'=>'Fluid Intake','url'=>'/fluid-intake',           'icon'=>'tabler-droplet',           'color'=>'success'],
    ['label'=>'My Rounds',   'url'=>'/staff-rounds/my-rounds', 'icon'=>'tabler-clock-check',       'color'=>'danger'],
    ['label'=>'My Profile',  'url'=>'/user/profile',           'icon'=>'tabler-user-circle',       'color'=>'secondary'],
  ],
  'staff' => [
    ['label'=>'Patients',    'url'=>'/patients',               'icon'=>'tabler-users',             'color'=>'primary'],
    ['label'=>'Food Intake', 'url'=>'/food-intake',            'icon'=>'tabler-meat',              'color'=>'warning'],
    ['label'=>'Fluid Intake','url'=>'/fluid-intake',           'icon'=>'tabler-droplet',           'color'=>'success'],
    ['label'=>'My Rounds',   'url'=>'/staff-rounds/my-rounds', 'icon'=>'tabler-clock-check',       'color'=>'danger'],
    ['label'=>'My Profile',  'url'=>'/user/profile',           'icon'=>'tabler-user-circle',       'color'=>'secondary'],
  ],
  'pharmacist' => [
    ['label'=>'Drug Master', 'url'=>'/pharmacy/drugs',         'icon'=>'tabler-pill',              'color'=>'primary'],
    ['label'=>'Dispensing',  'url'=>'/pharmacy/dispensing',    'icon'=>'tabler-clipboard-list',    'color'=>'success'],
    ['label'=>'My Profile',  'url'=>'/user/profile',           'icon'=>'tabler-user-circle',       'color'=>'secondary'],
  ],
  'lab_assistant' => [
    ['label'=>'Lab Orders',  'url'=>'/lab/orders',             'icon'=>'tabler-flask',             'color'=>'warning'],
    ['label'=>'Lab Tests',   'url'=>'/lab/tests',              'icon'=>'tabler-test-pipe',         'color'=>'info'],
    ['label'=>'My Profile',  'url'=>'/user/profile',           'icon'=>'tabler-user-circle',       'color'=>'secondary'],
  ],
  'patient' => [
    ['label'=>'Appointments','url'=>'/appointments',           'icon'=>'tabler-calendar',          'color'=>'primary'],
    ['label'=>'Lab Results', 'url'=>'/lab/orders',             'icon'=>'tabler-flask',             'color'=>'info'],
    ['label'=>'My Profile',  'url'=>'/user/profile',           'icon'=>'tabler-user-circle',       'color'=>'secondary'],
  ],
];
$quickActions = $allActions[$currentRoleStr] ?? $allActions['admin'];
@endphp

<p class="hms-section-header">Quick Actions</p>
<div class="row g-3 mb-6">
  @foreach($quickActions as $action)
  <div class="col-4 col-sm-3 col-md-2">
    <a href="{{ $action['url'] }}" class="hms-action-tile">
      <div class="action-icon bg-label-{{ $action['color'] }}">
        <i class="icon-base ti {{ $action['icon'] }} text-{{ $action['color'] }}"></i>
      </div>
      <p class="action-label">{{ $action['label'] }}</p>
    </a>
  </div>
  @endforeach
</div>

{{-- Bottom Row --}}
<div class="row g-4 mb-6">

  {{-- Departments --}}
  @if(in_array($currentRoleStr, ['super_admin','admin','receptionist','doctor']))
  <div class="col-md-4">
    <div class="hms-card">
      <div class="hms-card-header">
        <h6><i class="icon-base ti tabler-building me-2 text-primary"></i>Departments</h6>
        <small class="text-muted">Patient distribution</small>
      </div>
      <div class="p-3">
        @forelse($departments as $dept)
        @php $total = $departments->sum('patients_count') ?: 1; @endphp
        <div class="mb-3">
          <div class="d-flex justify-content-between mb-1">
            <small class="fw-medium">{{ $dept->name }}</small>
            <small class="text-muted">{{ $dept->patients_count }}</small>
          </div>
          <div class="progress" style="height:6px;">
            <div class="progress-bar bg-primary" style="width:{{ ($dept->patients_count/$total)*100 }}%"></div>
          </div>
        </div>
        @empty
        <div class="text-center py-3"><small class="text-muted">No department data</small></div>
        @endforelse
      </div>
    </div>
  </div>
  @endif

  {{-- Today's Appointments --}}
  @if($currentRoleStr !== 'patient')
  <div class="{{ in_array($currentRoleStr,['super_admin','admin','receptionist','doctor'])?'col-md-4':'col-md-6' }}">
    <div class="hms-card">
      <div class="hms-card-header">
        <h6><i class="icon-base ti tabler-calendar me-2 text-warning"></i>Today's Appointments</h6>
        <span class="text-muted small">{{ now()->format('d M') }}</span>
      </div>
      @if(count($todayAppointments)===0)
      <div class="text-center py-4">
        <i class="icon-base ti tabler-calendar-off text-muted" style="font-size:2rem;"></i>
        <p class="text-muted mt-2 mb-3 small">No appointments today</p>
        <a href="/appointments" class="btn btn-sm btn-outline-primary">View All Appointments</a>
      </div>
      @else
      @foreach($todayAppointments as $appt)
      <div class="d-flex align-items-center gap-3 px-3 py-2 border-bottom">
        <div class="avatar-initial rounded-circle bg-label-{{ $appt['color'] }}"
          style="width:32px;height:32px;font-size:0.75rem;flex-shrink:0;display:flex;align-items:center;justify-content:center;">
          {{ strtoupper(substr($appt['name'],0,1)) }}
        </div>
        <div class="flex-grow-1" style="min-width:0;">
          <p class="mb-0 fw-medium text-truncate" style="font-size:0.82rem;">{{ $appt['name'] }}</p>
          <small class="text-muted">{{ $appt['doctor'] }}</small>
        </div>
        <small class="text-muted flex-shrink-0">{{ $appt['time'] }}</small>
      </div>
      @endforeach
      @endif
    </div>
  </div>
  @endif

  {{-- Recent Patients --}}
  @if($currentRoleStr !== 'patient')
  <div class="{{ in_array($currentRoleStr,['super_admin','admin','receptionist','doctor'])?'col-md-4':'col-md-6' }}">
    <div class="hms-card">
      <div class="hms-card-header">
        <h6><i class="icon-base ti tabler-users me-2 text-success"></i>Recent Patients</h6>
        <a href="/patients" class="text-primary small">View All</a>
      </div>
      @forelse($recentPatients as $patient)
      <a href="/patients/{{ $patient['id'] }}" class="d-flex align-items-center gap-3 px-3 py-2 border-bottom text-decoration-none">
        <div class="avatar-initial rounded-circle bg-label-primary"
          style="width:32px;height:32px;font-size:0.75rem;flex-shrink:0;display:flex;align-items:center;justify-content:center;">
          {{ strtoupper(substr($patient['name'],0,1)) }}
        </div>
        <div class="flex-grow-1" style="min-width:0;">
          <p class="mb-0 fw-medium text-truncate text-body" style="font-size:0.82rem;">{{ $patient['name'] }}</p>
          <small class="text-muted">{{ $patient['mrn'] }}</small>
        </div>
        <span class="badge bg-label-{{ $patient['status']==='active'?'success':'secondary' }}" style="font-size:0.65rem;">
          {{ $patient['status'] }}
        </span>
      </a>
      @empty
      <div class="text-center py-4"><small class="text-muted">No patients found</small></div>
      @endforelse
    </div>
  </div>
  @endif

  {{-- Patient Portal --}}
  @if($currentRoleStr === 'patient')
  <div class="col-md-6">
    <div class="hms-card">
      <div class="hms-card-header">
        <h6><i class="icon-base ti tabler-calendar me-2 text-primary"></i>My Appointments</h6>
        <a href="/appointments" class="text-primary small">View All</a>
      </div>
      @if(isset($appointments) && $appointments->count() > 0)
      @foreach($appointments as $appt)
      <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom">
        <div>
          <p class="mb-0 fw-medium small">Dr. {{ $appt->doctor->name ?? 'N/A' }}</p>
          <small class="text-muted">{{ \Carbon\Carbon::parse($appt->appointment_date)->format('d M Y') }} · {{ \Carbon\Carbon::parse($appt->appointment_time)->format('h:i A') }}</small>
        </div>
        <span class="badge bg-label-{{ $appt->status==='completed'?'success':($appt->status==='cancelled'?'danger':'warning') }} text-capitalize">{{ $appt->status }}</span>
      </div>
      @endforeach
      @else
      <div class="text-center py-4">
        <i class="icon-base ti tabler-calendar-off text-muted" style="font-size:2rem;"></i>
        <p class="text-muted mt-2 small">No appointments found.</p>
      </div>
      @endif
    </div>
  </div>
  <div class="col-md-6">
    <div class="hms-card">
      <div class="hms-card-header">
        <h6><i class="icon-base ti tabler-user me-2 text-success"></i>My Information</h6>
      </div>
      @if(isset($patientRecord) && $patientRecord)
      <div class="p-3">
        @foreach([['MRN',$patientRecord->mrn],['Blood Group',$patientRecord->blood_group??'N/A'],['Gender',ucfirst($patientRecord->gender??'N/A')],['Phone',$patientRecord->phone??'N/A'],['Type',$patientRecord->patient_type==='ip'?'In Patient':'Out Patient'],['Status',ucfirst($patientRecord->status)]] as [$l,$v])
        <div class="d-flex justify-content-between py-2 border-bottom">
          <span class="text-muted small">{{ $l }}</span>
          <span class="fw-medium small text-capitalize">{{ $v }}</span>
        </div>
        @endforeach
      </div>
      @else
      <div class="text-center py-4">
        <i class="icon-base ti tabler-user-off text-muted" style="font-size:2rem;"></i>
        <p class="text-muted mt-2 small">No patient record linked.</p>
      </div>
      @endif
    </div>
  </div>
  @endif

</div>

{{-- Super Admin + Admin Extra Sections --}}
@if(in_array($currentRoleStr, ['super_admin','admin']))

{{-- Charts + Pending Actions + Top Doctors + Recent Activity --}}
<div class="row g-4 mb-6">

  {{-- Patient Registration Chart --}}
  <div class="col-md-6">
    <div class="hms-card">
      <div class="hms-card-header">
        <h6><i class="icon-base ti tabler-users me-2 text-primary"></i>Patient Registrations</h6>
        <small class="text-muted">Last 6 months</small>
      </div>
      <div class="p-3"><canvas id="patientChart" height="200"></canvas></div>
    </div>
  </div>

  {{-- Revenue Chart --}}
  <div class="col-md-6">
    <div class="hms-card">
      <div class="hms-card-header">
        <h6><i class="icon-base ti tabler-currency-dollar me-2 text-success"></i>Revenue Trend</h6>
        <small class="text-muted">Last 6 months ({{ $hospitalSettings->currency ?? 'LKR' }})</small>
      </div>
      <div class="p-3"><canvas id="revenueChart" height="200"></canvas></div>
    </div>
  </div>

</div>

<div class="row g-4 mb-6">

  {{-- Pending Actions --}}
  <div class="col-md-4">
    <div class="hms-card">
      <div class="hms-card-header">
        <h6><i class="icon-base ti tabler-bell me-2 text-warning"></i>Pending Actions</h6>
      </div>
      <div class="p-0">
        @php
        $pActions = [
          ['Consent Forms',   $detailStats['pending']['consentForms'], '/consent-forms',    'warning'],
          ['Referrals',       $detailStats['pending']['referrals'],    '/referrals',        'info'],
          ['Lab Orders',      $detailStats['pending']['labOrders'],    '/lab/orders',       'primary'],
          ['Unpaid Invoices', $detailStats['pending']['invoices'],     '/billing/invoices', 'danger'],
          ['Overdue Rounds',  $detailStats['pending']['rounds'],       '/staff-rounds',     'danger'],
        ];
        @endphp
        @foreach($pActions as [$l,$c,$u,$col])
        <a href="{{ $u }}" class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom text-decoration-none">
          <span class="text-body small">{{ $l }}</span>
          @if($c > 0)
          <span class="badge bg-label-{{ $col }}">{{ $c }}</span>
          @else
          <span class="badge bg-label-success">✓</span>
          @endif
        </a>
        @endforeach
      </div>
    </div>
  </div>

  {{-- Top Doctors --}}
  <div class="col-md-4">
    <div class="hms-card">
      <div class="hms-card-header">
        <h6><i class="icon-base ti tabler-stethoscope me-2 text-primary"></i>Top Doctors</h6>
        <small class="text-muted">This month</small>
      </div>
      <div class="p-0">
        @php $topDocs = $detailStats['appointments']['topDoctors']; @endphp
        @forelse($topDocs as $i => $ap)
        <div class="d-flex align-items-center gap-3 px-3 py-2 border-bottom">
          <span class="badge bg-label-{{ ['primary','success','warning','info','secondary'][$i]??'secondary' }}">#{{ $i+1 }}</span>
          <div class="flex-grow-1" style="min-width:0;">
            <p class="mb-0 fw-medium text-truncate" style="font-size:0.82rem;">Dr. {{ $ap->doctor->name??'N/A' }}</p>
            <small class="text-muted">{{ $ap->doctor->specialization??'' }}</small>
          </div>
          <span class="badge bg-label-primary">{{ $ap->total }} appts</span>
        </div>
        @empty
        <div class="text-center py-4"><small class="text-muted">No appointments this month</small></div>
        @endforelse
      </div>
    </div>
  </div>

  {{-- Recent Activity --}}
  <div class="col-md-4">
    <div class="hms-card">
      <div class="hms-card-header">
        <h6><i class="icon-base ti tabler-history me-2 text-info"></i>Recent Activity</h6>
        <a href="/settings/activity-log" class="text-primary small">View All</a>
      </div>
      <div class="p-0">
        @if(isset($recentActivity) && $recentActivity->count() > 0)
        @foreach($recentActivity as $log)
        <div class="d-flex align-items-center gap-3 px-3 py-2 border-bottom">
          <div class="avatar-initial rounded-circle bg-label-info"
            style="width:30px;height:30px;font-size:0.7rem;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
            {{ strtoupper(substr($log->user->name??'S',0,1)) }}
          </div>
          <div class="flex-grow-1" style="min-width:0;">
            <p class="mb-0 fw-medium text-truncate" style="font-size:0.82rem;">{{ $log->description }}</p>
            <small class="text-muted">{{ $log->user->name??'System' }} · {{ $log->created_at->diffForHumans() }}</small>
          </div>
        </div>
        @endforeach
        @else
        <div class="text-center py-4"><small class="text-muted">No recent activity</small></div>
        @endif
      </div>
    </div>
  </div>

</div>

{{-- Super Admin Only: Module Status + Users by Role + System Health --}}
@if($currentRoleStr === 'super_admin')

{{-- Quick Stats --}}
<div class="row g-4 mb-6">
  @php
  $qStats = [
    ['Total Staff',        $detailStats['staffCount'],                    'tabler-users-group',      'primary'],
    ['Total Wards',        $detailStats['wards']['total'],                'tabler-building-hospital','info'],
    ['Pending Lab Orders', $detailStats['pending']['labOrders'],          'tabler-flask',            'warning'],
    ['Near Expiry Drugs',  $detailStats['drugs']['nearExpiry']->count(),  'tabler-calendar-x',       'danger'],
    ['Consent Pending',    $detailStats['pending']['consentForms'],       'tabler-writing',          'secondary'],
    ['Referrals Pending',  $detailStats['pending']['referrals'],          'tabler-transfer',         'success'],
  ];
  @endphp
  @foreach($qStats as [$ql,$qc,$qi,$qcol])
  <div class="col-6 col-md-4 col-xl-2">
    <div class="hms-card p-3 text-center">
      <div class="avatar-initial rounded bg-label-{{ $qcol }} mx-auto mb-2"
        style="width:40px;height:40px;display:flex;align-items:center;justify-content:center;">
        <i class="icon-base ti {{ $qi }} text-{{ $qcol }}"></i>
      </div>
      <h5 class="mb-0 fw-bold">{{ $qc }}</h5>
      <small class="text-muted">{{ $ql }}</small>
    </div>
  </div>
  @endforeach
</div>

<div class="row g-4 mb-6">

  {{-- Module Status --}}
  <div class="col-md-8">
    <div class="hms-card">
      <div class="hms-card-header">
        <h6><i class="icon-base ti tabler-apps me-2 text-primary"></i>Module Status</h6>
        <a href="/settings" class="text-primary small">Manage</a>
      </div>
      <div class="p-3">
        <div class="row g-2">
          @foreach($moduleStatus as $mod)
          @php $en = $features[$mod['key']] ?? true; @endphp
          <div class="col-md-6">
            <div class="d-flex align-items-center justify-content-between p-2 border rounded">
              <div class="d-flex align-items-center gap-2">
                <span class="avatar-initial rounded bg-label-{{ $mod['color'] }}" style="width:32px;height:32px;display:flex;align-items:center;justify-content:center;">
                  <i class="icon-base ti {{ $mod['icon'] }}" style="font-size:0.875rem;"></i>
                </span>
                <span style="font-size:0.82rem;font-weight:500;">{{ $mod['name'] }}</span>
              </div>
              <span class="badge bg-label-{{ $en?'success':'secondary' }}">{{ $en?'ON':'OFF' }}</span>
            </div>
          </div>
          @endforeach
        </div>
      </div>
    </div>
  </div>

  {{-- Users by Role --}}
  <div class="col-md-4">
    <div class="hms-card">
      <div class="hms-card-header">
        <h6><i class="icon-base ti tabler-users me-2 text-info"></i>Users by Role</h6>
        <a href="/users" class="text-primary small">Manage</a>
      </div>
      <div class="p-0">
        @foreach($usersByRole as $rd)
        <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom">
          <div class="d-flex align-items-center gap-2">
            <div class="avatar-initial rounded-circle bg-label-{{ $rd['color'] }}" style="width:24px;height:24px;font-size:0.65rem;display:flex;align-items:center;justify-content:center;">{{ strtoupper(substr($rd['role'],0,1)) }}</div>
            <span style="font-size:0.82rem;">{{ $rd['role'] }}</span>
          </div>
          <span class="badge bg-label-{{ $rd['color'] }}">{{ $rd['count'] }}</span>
        </div>
        @endforeach
        <div class="d-flex justify-content-between align-items-center px-3 py-2">
          <span class="fw-semibold" style="font-size:0.82rem;">Total</span>
          <span class="badge bg-label-primary">{{ collect($usersByRole)->sum('count') }}</span>
        </div>
      </div>
    </div>
  </div>

</div>

{{-- System Health + Settings Overview --}}
<div class="row g-4 mb-6">

  {{-- System Health --}}
  <div class="col-md-4">
    <div class="hms-card">
      <div class="hms-card-header">
        <h6><i class="icon-base ti tabler-server me-2 text-success"></i>System Health</h6>
      </div>
      <div class="p-0">
        @foreach([
          ['Database Size', $systemHealth['db_size'],         'tabler-database',      'warning'],
          ['Total Users',   $systemHealth['total_users'],     'tabler-users',         'primary'],
          ['PHP Version',   $systemHealth['php_version'],     'tabler-brand-php',     'secondary'],
          ['Laravel',       $systemHealth['laravel_version'], 'tabler-brand-laravel', 'danger'],
          ['Server Time',   $systemHealth['server_time'],     'tabler-clock',         'info'],
        ] as [$l,$v,$ic,$c])
        <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom">
          <div class="d-flex align-items-center gap-2">
            <i class="icon-base ti {{ $ic }} text-{{ $c }}" style="font-size:0.875rem;"></i>
            <span class="text-muted" style="font-size:0.82rem;">{{ $l }}</span>
          </div>
          <span class="fw-medium" style="font-size:0.82rem;">{{ $v }}</span>
        </div>
        @endforeach
      </div>
    </div>
  </div>

  {{-- Settings Overview --}}
  <div class="col-md-4">
    <div class="hms-card">
      <div class="hms-card-header">
        <h6><i class="icon-base ti tabler-settings me-2 text-secondary"></i>Settings Overview</h6>
        <a href="/settings" class="text-primary small">Edit</a>
      </div>
      <div class="p-0">
        @foreach([
          ['MRN Prefix',         $hospitalSettings->mrn_prefix??'HMS',        'tabler-id',              'primary'],
          ['Doctor Prefix',      $hospitalSettings->doctor_id_prefix??'DR',   'tabler-stethoscope',     'info'],
          ['Employee Prefix',    $hospitalSettings->employee_id_prefix??'EMP','tabler-id-badge',        'success'],
          ['Currency',           $hospitalSettings->currency??'LKR',           'tabler-currency-dollar', 'warning'],
          ['Auto Patient Login', $hospitalSettings->auto_patient_login?'Enabled':'Disabled', 'tabler-user-plus', $hospitalSettings->auto_patient_login?'success':'secondary'],
          ['Auto Doctor Login',  $hospitalSettings->auto_doctor_login?'Enabled':'Disabled',  'tabler-stethoscope', $hospitalSettings->auto_doctor_login?'success':'secondary'],
        ] as [$l,$v,$ic,$c])
        <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom">
          <div class="d-flex align-items-center gap-2">
            <i class="icon-base ti {{ $ic }} text-{{ $c }}" style="font-size:0.875rem;"></i>
            <span class="text-muted" style="font-size:0.82rem;">{{ $l }}</span>
          </div>
          <span class="fw-medium" style="font-size:0.82rem;">{{ $v }}</span>
        </div>
        @endforeach
      </div>
    </div>
  </div>

  {{-- Activity Log Preview --}}
  <div class="col-md-4">
    <div class="hms-card">
      <div class="hms-card-header">
        <h6><i class="icon-base ti tabler-history me-2 text-info"></i>System Activity</h6>
        <a href="/settings/activity-log" class="text-primary small">View All</a>
      </div>
      <div class="p-0">
        @if(isset($recentActivity) && $recentActivity->count() > 0)
        @foreach($recentActivity->take(4) as $log)
        <div class="d-flex align-items-center gap-2 px-3 py-2 border-bottom">
          <div class="avatar-initial rounded-circle bg-label-secondary" style="width:26px;height:26px;font-size:0.65rem;display:flex;align-items:center;justify-content:center;flex-shrink:0;">{{ strtoupper(substr($log->user->name??'S',0,1)) }}</div>
          <div class="flex-grow-1" style="min-width:0;">
            <p class="mb-0 text-truncate" style="font-size:0.78rem;">{{ $log->description }}</p>
            <small class="text-muted" style="font-size:0.7rem;">{{ $log->created_at->diffForHumans() }}</small>
          </div>
        </div>
        @endforeach
        @endif
      </div>
    </div>
  </div>

</div>

@endif
{{-- End Super Admin Only --}}

@endif
{{-- End Super Admin + Admin --}}

@endsection

@section('page-script')
<script>
function updateClock() {
  const now = new Date();
  const h = String(now.getHours()).padStart(2,'0');
  const m = String(now.getMinutes()).padStart(2,'0');
  const el = document.getElementById('liveClock');
  if (el) el.textContent = h+':'+m;
}
updateClock();
setInterval(updateClock, 1000);

@if(isset($monthlyPatients) && isset($monthlyRevenue))
const patientLabels  = @json(collect($monthlyPatients)->pluck('month'));
const patientCounts  = @json(collect($monthlyPatients)->pluck('count'));
const revenueLabels  = @json(collect($monthlyRevenue)->pluck('month'));
const revenueAmounts = @json(collect($monthlyRevenue)->pluck('amount'));

const patientCtx = document.getElementById('patientChart');
if (patientCtx) {
  new Chart(patientCtx, {
    type: 'bar',
    data: {
      labels: patientLabels,
      datasets: [{ label:'Patients', data:patientCounts, backgroundColor:'rgba(105,108,255,0.2)', borderColor:'rgba(105,108,255,1)', borderWidth:2, borderRadius:6 }]
    },
    options: { responsive:true, plugins:{ legend:{display:false} }, scales:{ y:{ beginAtZero:true, ticks:{stepSize:1} } } }
  });
}

const revenueCtx = document.getElementById('revenueChart');
if (revenueCtx) {
  new Chart(revenueCtx, {
    type: 'line',
    data: {
      labels: revenueLabels,
      datasets: [{ label:'Revenue', data:revenueAmounts, backgroundColor:'rgba(113,221,55,0.1)', borderColor:'rgba(113,221,55,1)', borderWidth:2, tension:0.4, fill:true, pointBackgroundColor:'rgba(113,221,55,1)' }]
    },
    options: { responsive:true, plugins:{ legend:{display:false} }, scales:{ y:{ beginAtZero:true } } }
  });
}
@endif
</script>
@endsection