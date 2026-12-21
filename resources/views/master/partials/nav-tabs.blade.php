<div class="card mb-3">
    <div class="card-body py-2 px-3">
        <div class="d-flex flex-wrap gap-1">
            <a href="{{ route('master.index') }}" class="btn btn-sm {{ request()->routeIs('master.index') ? 'btn-primary' : 'btn-outline-secondary' }}">Ringkasan</a>
            <a href="{{ route('master.patients.index') }}" class="btn btn-sm {{ request()->routeIs('master.patients.*') ? 'btn-primary' : 'btn-outline-secondary' }}">Pasien</a>
            <a href="{{ route('master.doctors.index') }}" class="btn btn-sm {{ request()->routeIs('master.doctors.*') ? 'btn-primary' : 'btn-outline-secondary' }}">Dokter</a>
            <a href="{{ route('master.practitioners.index') }}" class="btn btn-sm {{ request()->routeIs('master.practitioners.*') ? 'btn-primary' : 'btn-outline-secondary' }}">Nakes</a>
            <a href="{{ route('master.polyclinics.index') }}" class="btn btn-sm {{ request()->routeIs('master.polyclinics.*') ? 'btn-primary' : 'btn-outline-secondary' }}">Poliklinik</a>
            <a href="{{ route('master.rooms.index') }}" class="btn btn-sm {{ request()->routeIs('master.rooms.*') ? 'btn-primary' : 'btn-outline-secondary' }}">Ruangan</a>
            <a href="{{ route('master.facilities.index') }}" class="btn btn-sm {{ request()->routeIs('master.facilities.*') ? 'btn-primary' : 'btn-outline-secondary' }}">Fasyankes</a>
            <a href="{{ route('master.medications.index') }}" class="btn btn-sm {{ request()->routeIs('master.medications.*') ? 'btn-primary' : 'btn-outline-secondary' }}">Obat</a>
            <a href="{{ route('master.actions.index') }}" class="btn btn-sm {{ request()->routeIs('master.actions.*') ? 'btn-primary' : 'btn-outline-secondary' }}">Tindakan</a>
            <a href="{{ route('master.icd.index') }}" class="btn btn-sm {{ request()->routeIs('master.icd.*') ? 'btn-primary' : 'btn-outline-secondary' }}">ICD-10 / ICD-9-CM</a>
            <a href="{{ route('master.lab-tests.index') }}" class="btn btn-sm {{ request()->routeIs('master.lab-tests.*') ? 'btn-primary' : 'btn-outline-secondary' }}">Laboratorium</a>
            <a href="{{ route('master.radiology-tests.index') }}" class="btn btn-sm {{ request()->routeIs('master.radiology-tests.*') ? 'btn-primary' : 'btn-outline-secondary' }}">Radiologi</a>
        </div>
    </div>
</div>
