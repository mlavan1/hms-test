@php
$configData = Helper::appClasses();
@endphp

@extends('layouts/layoutMaster')

@section('title', 'Doctors - HMS')

@section('vendor-style')
@vite([
'resources/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.scss',
'resources/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.scss',
'resources/assets/vendor/libs/datatables-buttons-bs5/buttons.bootstrap5.scss',
'resources/assets/vendor/libs/@form-validation/form-validation.scss',
])
@endsection

@section('vendor-script')
@vite([
'resources/assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js',
'resources/assets/vendor/libs/@form-validation/popular.js',
'resources/assets/vendor/libs/@form-validation/bootstrap5.js',
'resources/assets/vendor/libs/@form-validation/auto-focus.js',
])
@endsection

@section('content')

@if(session('success'))
<div class="alert alert-success alert-dismissible mb-4">
  <i class="icon-base ti tabler-check me-2"></i>{{ session('success') }}
  <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
@endif

@if(session('user_created'))
<div class="alert alert-info alert-dismissible mb-4">
  <i class="icon-base ti tabler-info-circle me-2"></i>{{ session('user_created') }}
  <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
@endif

{{-- Stats --}}
<div class="row g-6 mb-6">
  <div class="col-sm-6 col-xl-3">
    <div class="card">
      <div class="card-body">
        <div class="d-flex align-items-start justify-content-between">
          <div class="content-left">
            <span class="text-heading">Total Doctors</span>
            <div class="d-flex align-items-center my-1">
              <h4 class="mb-0 me-2">{{ \App\Models\Doctor::count() }}</h4>
            </div>
            <small class="mb-0">All registered doctors</small>
          </div>
          <div class="avatar">
            <span class="avatar-initial rounded bg-label-primary">
              <i class="icon-base ti tabler-stethoscope icon-26px"></i>
            </span>
          </div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="card">
      <div class="card-body">
        <div class="d-flex align-items-start justify-content-between">
          <div class="content-left">
            <span class="text-heading">Active Doctors</span>
            <div class="d-flex align-items-center my-1">
              <h4 class="mb-0 me-2">{{ \App\Models\Doctor::where('status','active')->count() }}</h4>
            </div>
            <small class="mb-0">Currently active</small>
          </div>
          <div class="avatar">
            <span class="avatar-initial rounded bg-label-success">
              <i class="icon-base ti tabler-user-check icon-26px"></i>
            </span>
          </div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="card">
      <div class="card-body">
        <div class="d-flex align-items-start justify-content-between">
          <div class="content-left">
            <span class="text-heading">Today's Appointments</span>
            <div class="d-flex align-items-center my-1">
              <h4 class="mb-0 me-2">{{ \App\Models\Appointment::whereDate('appointment_date', today())->count() }}</h4>
            </div>
            <small class="mb-0">{{ now()->format('d M Y') }}</small>
          </div>
          <div class="avatar">
            <span class="avatar-initial rounded bg-label-warning">
              <i class="icon-base ti tabler-calendar icon-26px"></i>
            </span>
          </div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="card">
      <div class="card-body">
        <div class="d-flex align-items-start justify-content-between">
          <div class="content-left">
            <span class="text-heading">Inactive Doctors</span>
            <div class="d-flex align-items-center my-1">
              <h4 class="mb-0 me-2">{{ \App\Models\Doctor::where('status','inactive')->count() }}</h4>
            </div>
            <small class="mb-0">Currently inactive</small>
          </div>
          <div class="avatar">
            <span class="avatar-initial rounded bg-label-danger">
              <i class="icon-base ti tabler-user-off icon-26px"></i>
            </span>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

{{-- Doctors Table --}}
<div class="card">
  <div class="card-header border-bottom d-flex justify-content-between align-items-center">
    <h5 class="card-title mb-0">Doctors Directory</h5>
    @can('create doctors')
    <button class="btn btn-primary" data-bs-toggle="offcanvas" data-bs-target="#offcanvasDoctorAdd">
      <i class="icon-base ti tabler-plus me-1"></i> Add Doctor
    </button>
    @endcan
  </div>

  <div class="card-datatable table-responsive">
    <table class="table border-top" id="doctorsTable">
      <thead>
        <tr>
          <th></th>
          <th>Doctor ID</th>
          <th>Name</th>
          <th>Specialization</th>
          <th>Qualification</th>
          <th>Phone</th>
          <th>Fee (LKR)</th>
          <th>Documents</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
    </table>
  </div>

  {{-- Add Doctor Offcanvas --}}
  @can('create doctors')
  <div class="offcanvas offcanvas-end" tabindex="-1" id="offcanvasDoctorAdd" style="width:500px;">
    <div class="offcanvas-header border-bottom">
      <h5 class="offcanvas-title">Add New Doctor</h5>
      <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body p-6">
      <form action="{{ route('doctors.store') }}" method="POST" enctype="multipart/form-data">
        @csrf

        <div class="mb-4">
          <label class="form-label">Full Name *</label>
          <input type="text" class="form-control @error('name') is-invalid @enderror" name="name" placeholder="Dr. John Smith" value="{{ old('name') }}" required />
          @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="mb-4">
          <label class="form-label">Specialization *</label>
          <select class="form-select @error('specialization') is-invalid @enderror" name="specialization" required>
            <option value="">Select</option>
            @foreach (['Cardiology','Neurology','Orthopedics','Pediatrics','Ophthalmology','Dentistry','Dermatology','Gynecology','General Medicine','Surgery','ENT','Psychiatry','Radiology','Oncology','Urology'] as $spec)
              <option @selected(old('specialization')==$spec)>{{ $spec }}</option>
            @endforeach
          </select>
          @error('specialization') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="mb-4">
          <label class="form-label">Department</label>
          <input type="text" class="form-control @error('department') is-invalid @enderror" name="department" placeholder="e.g. Cardiology Dept" value="{{ old('department') }}" />
          @error('department') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="mb-4">
          <label class="form-label">Qualification</label>
          <input type="text" class="form-control @error('qualification') is-invalid @enderror" name="qualification" placeholder="MBBS, MD" value="{{ old('qualification') }}" />
          @error('qualification') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="mb-4">
          <label class="form-label">Registration Number</label>
          <input type="text" class="form-control @error('registration_number') is-invalid @enderror" name="registration_number" placeholder="REG-12345" value="{{ old('registration_number') }}" />
          @error('registration_number') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="mb-4">
          <label class="form-label">Phone</label>
          <input type="tel" class="form-control @error('phone') is-invalid @enderror" name="phone" placeholder="+94 77 123 4567" value="{{ old('phone') }}" maxlength="15" pattern="[0-9+\-\s\(\)]+" oninput="this.value=this.value.replace(/[^0-9+\-\s\(\)]/g,'')" />
          <small class="text-muted">Max 15 digits. Numbers, +, -, spaces only.</small>
          @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="mb-4">
          <label class="form-label">Email *</label>
          <input type="email" class="form-control @error('email') is-invalid @enderror" name="email" placeholder="doctor@hospital.com" value="{{ old('email') }}" required />
          @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="mb-4">
          <label class="form-label">Consultation Fee (LKR)</label>
          <input type="number" class="form-control @error('consultation_fee') is-invalid @enderror" name="consultation_fee" placeholder="1500" step="0.01" min="0" value="{{ old('consultation_fee') }}" />
          @error('consultation_fee') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="mb-4">
          <label class="form-label">Status</label>
          <select class="form-select @error('status') is-invalid @enderror" name="status">
            <option value="active" @selected(old('status', 'active')=='active')>Active</option>
            <option value="inactive" @selected(old('status')=='inactive')>Inactive</option>
          </select>
          @error('status') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        {{-- Documents Section --}}
        <div class="border rounded p-4 mb-4">
          <h6 class="mb-3">
            <i class="icon-base ti tabler-file-text me-2 text-primary"></i>Documents
          </h6>

          <div class="mb-3">
            <label class="form-label">
              <i class="icon-base ti tabler-license me-1 text-success"></i>
              Medical License
              <small class="text-muted">(PDF, JPG, PNG — Max 10MB)</small>
            </label>
            <input type="file" class="form-control" name="license_file"
              accept=".pdf,.jpg,.jpeg,.png" />
          </div>

          <div class="mb-3">
            <label class="form-label">
              <i class="icon-base ti tabler-certificate me-1 text-warning"></i>
              Certificate
              <small class="text-muted">(PDF, JPG, PNG — Max 10MB)</small>
            </label>
            <input type="file" class="form-control" name="certificate_file"
              accept=".pdf,.jpg,.jpeg,.png" />
          </div>

          <div class="mb-0">
            <label class="form-label">
              <i class="icon-base ti tabler-id me-1 text-info"></i>
              ID Document
              <small class="text-muted">(PDF, JPG, PNG — Max 10MB)</small>
            </label>
            <input type="file" class="form-control" name="id_file"
              accept=".pdf,.jpg,.jpeg,.png" />
          </div>
        </div>

        <div class="d-flex gap-2">
          <button type="submit" class="btn btn-primary">
            <i class="icon-base ti tabler-device-floppy me-1"></i> Save
          </button>
          <button type="button" class="btn btn-label-danger" data-bs-dismiss="offcanvas">Cancel</button>
        </div>
      </form>
    </div>
  </div>
  @endcan

  {{-- Edit Doctor Offcanvas --}}
  @can('edit doctors')
  <div class="offcanvas offcanvas-end" tabindex="-1" id="offcanvasDoctorEdit" style="width:500px;">
    <div class="offcanvas-header border-bottom">
      <h5 class="offcanvas-title">Edit Doctor</h5>
      <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body p-6">
      <form id="editDoctorForm" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        <input type="hidden" name="doctor_id" id="edit_doctor_id" value="{{ old('doctor_id') }}" />

        <div class="mb-4">
          <label class="form-label">Full Name *</label>
          <input type="text" class="form-control @error('name') is-invalid @enderror" name="name" id="edit_name" value="{{ old('name') }}" required />
          @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="mb-4">
          <label class="form-label">Specialization *</label>
          <select class="form-select @error('specialization') is-invalid @enderror" name="specialization" id="edit_specialization" required>
            <option value="">Select</option>
            @foreach (['Cardiology','Neurology','Orthopedics','Pediatrics','Ophthalmology','Dentistry','Dermatology','Gynecology','General Medicine','Surgery','ENT','Psychiatry','Radiology','Oncology','Urology'] as $spec)
              <option @selected(old('specialization')==$spec)>{{ $spec }}</option>
            @endforeach
          </select>
          @error('specialization') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="mb-4">
          <label class="form-label">Department</label>
          <input type="text" class="form-control @error('department') is-invalid @enderror" name="department" id="edit_department" value="{{ old('department') }}" />
          @error('department') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="mb-4">
          <label class="form-label">Qualification</label>
          <input type="text" class="form-control @error('qualification') is-invalid @enderror" name="qualification" id="edit_qualification" value="{{ old('qualification') }}" />
          @error('qualification') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="mb-4">
          <label class="form-label">Registration Number</label>
          <input type="text" class="form-control @error('registration_number') is-invalid @enderror" name="registration_number" id="edit_registration_number" value="{{ old('registration_number') }}" />
          @error('registration_number') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="mb-4">
          <label class="form-label">Phone</label>
          <input type="tel" class="form-control @error('phone') is-invalid @enderror" name="phone" id="edit_phone" value="{{ old('phone') }}" maxlength="15" pattern="[0-9+\-\s\(\)]+" oninput="this.value=this.value.replace(/[^0-9+\-\s\(\)]/g,'')" />
          <small class="text-muted">Max 15 digits. Numbers, +, -, spaces only.</small>
          @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="mb-4">
          <label class="form-label">Email *</label>
          <input type="email" class="form-control @error('email') is-invalid @enderror" name="email" id="edit_email" value="{{ old('email') }}" required />
          @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="mb-4">
          <label class="form-label">Consultation Fee (LKR)</label>
          <input type="number" class="form-control @error('consultation_fee') is-invalid @enderror" name="consultation_fee" id="edit_consultation_fee" step="0.01" min="0" value="{{ old('consultation_fee') }}" />
          @error('consultation_fee') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="mb-4">
          <label class="form-label">Status</label>
          <select class="form-select @error('status') is-invalid @enderror" name="status" id="edit_status">
            <option value="active" @selected(old('status')=='active')>Active</option>
            <option value="inactive" @selected(old('status')=='inactive')>Inactive</option>
          </select>
          @error('status') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        {{-- Documents Section --}}
        <div class="border rounded p-4 mb-4">
          <h6 class="mb-3">
            <i class="icon-base ti tabler-file-text me-2 text-primary"></i>Documents
          </h6>

          {{-- License --}}
          <div class="mb-3">
            <label class="form-label">
              <i class="icon-base ti tabler-license me-1 text-success"></i>
              Medical License
            </label>
            <div id="edit_license_current" class="mb-2 d-none">
              <div class="d-flex align-items-center gap-2 p-2 border rounded">
                <i class="icon-base ti tabler-file text-success"></i>
                <span class="small" id="edit_license_name"></span>
                <a id="edit_license_download" href="#" class="btn btn-sm btn-label-success ms-auto py-0 px-2">
                  <i class="icon-base ti tabler-download icon-sm"></i>
                </a>
              </div>
            </div>
            <input type="file" class="form-control" name="license_file"
              accept=".pdf,.jpg,.jpeg,.png" />
            <small class="text-muted">Upload new file to replace existing</small>
          </div>

          {{-- Certificate --}}
          <div class="mb-3">
            <label class="form-label">
              <i class="icon-base ti tabler-certificate me-1 text-warning"></i>
              Certificate
            </label>
            <div id="edit_certificate_current" class="mb-2 d-none">
              <div class="d-flex align-items-center gap-2 p-2 border rounded">
                <i class="icon-base ti tabler-file text-warning"></i>
                <span class="small" id="edit_certificate_name"></span>
                <a id="edit_certificate_download" href="#" class="btn btn-sm btn-label-warning ms-auto py-0 px-2">
                  <i class="icon-base ti tabler-download icon-sm"></i>
                </a>
              </div>
            </div>
            <input type="file" class="form-control" name="certificate_file"
              accept=".pdf,.jpg,.jpeg,.png" />
            <small class="text-muted">Upload new file to replace existing</small>
          </div>

          {{-- ID --}}
          <div class="mb-0">
            <label class="form-label">
              <i class="icon-base ti tabler-id me-1 text-info"></i>
              ID Document
            </label>
            <div id="edit_id_current" class="mb-2 d-none">
              <div class="d-flex align-items-center gap-2 p-2 border rounded">
                <i class="icon-base ti tabler-file text-info"></i>
                <span class="small" id="edit_id_name"></span>
                <a id="edit_id_download" href="#" class="btn btn-sm btn-label-info ms-auto py-0 px-2">
                  <i class="icon-base ti tabler-download icon-sm"></i>
                </a>
              </div>
            </div>
            <input type="file" class="form-control" name="id_file"
              accept=".pdf,.jpg,.jpeg,.png" />
            <small class="text-muted">Upload new file to replace existing</small>
          </div>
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
  @endcan

</div>

@if ($errors->any())
<script>
document.addEventListener('DOMContentLoaded', function () {
  @if(old('doctor_id'))
    document.getElementById('editDoctorForm').action = '/doctors/{{ old('doctor_id') }}';
    new bootstrap.Offcanvas(document.getElementById('offcanvasDoctorEdit')).show();
  @else
    new bootstrap.Offcanvas(document.getElementById('offcanvasDoctorAdd')).show();
  @endif
});
</script>
@endif

{{-- Scripts --}}

<script>
document.addEventListener('DOMContentLoaded', function () {
  $('#doctorsTable').DataTable({
    processing: true,
    serverSide: true,
    ajax: {
      url: '{{ route('doctors.data') }}',
      type: 'GET'
    },
    columns: [
      { data: null, defaultContent: '', orderable: false, searchable: false },
      { data: 'doctor_id', name: 'doctor_id' },
      { data: 'name', name: 'name' },
      { data: 'specialization', name: 'specialization' },
      { data: 'qualification', name: 'qualification', defaultContent: 'N/A' },
      { data: 'phone', name: 'phone', defaultContent: 'N/A' },
      { data: 'consultation_fee', name: 'consultation_fee', render: d => 'LKR ' + parseFloat(d).toLocaleString() },
      { data: 'doc_badges', name: 'doc_badges', orderable: false, searchable: false },
      { data: 'status_badge', name: 'status' },
      { data: 'actions', name: 'actions', orderable: false, searchable: false }
    ],
    pageLength: 25,
    order: [[2, 'asc']],
    language: {
      processing: '<div class="spinner-border text-primary" role="status"></div>'
    },
    createdRow: function(row, data) {
      $(row).css('cursor', 'pointer');
      $(row).on('click', function(e) {
        if ($(e.target).closest('.d-flex').length) return;
        window.location.href = '/doctors/' + data.id;
      });
    }
  });
});

function editDoctor(id) {
  fetch(`/doctors/${id}/json`)
    .then(res => res.json())
    .then(d => {
      const f = document.getElementById('editDoctorForm');
      f.action = `/doctors/${id}`;
      f.querySelector('[name="doctor_id"]').value           = id;
      f.querySelector('[name="name"]').value                = d.name || '';
      f.querySelector('[name="specialization"]').value      = d.specialization || '';
      f.querySelector('[name="department"]').value          = d.department || '';
      f.querySelector('[name="qualification"]').value       = d.qualification || '';
      f.querySelector('[name="registration_number"]').value = d.registration_number || '';
      f.querySelector('[name="phone"]').value               = d.phone || '';
      f.querySelector('[name="email"]').value               = d.email || '';
      f.querySelector('[name="consultation_fee"]').value    = d.consultation_fee || '';
      f.querySelector('[name="status"]').value              = d.status || '';

      // License
      if (d.license_file_name) {
        document.getElementById('edit_license_current').classList.remove('d-none');
        document.getElementById('edit_license_name').textContent = d.license_file_name;
        document.getElementById('edit_license_download').href = `/doctors/${id}/download/license`;
      } else {
        document.getElementById('edit_license_current').classList.add('d-none');
      }

      // Certificate
      if (d.certificate_file_name) {
        document.getElementById('edit_certificate_current').classList.remove('d-none');
        document.getElementById('edit_certificate_name').textContent = d.certificate_file_name;
        document.getElementById('edit_certificate_download').href = `/doctors/${id}/download/certificate`;
      } else {
        document.getElementById('edit_certificate_current').classList.add('d-none');
      }

      // ID
      if (d.id_file_name) {
        document.getElementById('edit_id_current').classList.remove('d-none');
        document.getElementById('edit_id_name').textContent = d.id_file_name;
        document.getElementById('edit_id_download').href = `/doctors/${id}/download/id`;
      } else {
        document.getElementById('edit_id_current').classList.add('d-none');
      }

      new bootstrap.Offcanvas(document.getElementById('offcanvasDoctorEdit')).show();
    });
}

function deleteDoctor(id) {
  confirmDelete(`/doctors/${id}`, 'Doctor', function() {
    $('#doctorsTable').DataTable().ajax.reload(null, false);
  });
}
</script>


@endsection