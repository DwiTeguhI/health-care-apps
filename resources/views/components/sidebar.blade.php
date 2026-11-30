<aside class="sidebar-transition lg:relative h-full bg-white absolute shadow-xl flex flex-col z-50" 
    :class="onsidebar ? 'w-64 translate-x-0' : 'w-64 -translate-x-full md:translate-x-0'"
>
    <div class="w-full h-[64px] p-3 flex flex-row items-center justify-between border-b border-slate-200">
        <div class="flex flex-row items-center gap-3 min-w-0" >
            <div class="size-8 rounded flex items-center justify-center relative shrink-0 text-white bg-blue-600">
                <x-icon name="stethoscope" class="size-4" />
            </div>
            <span class="font-bold text-base tracking-tight text-slate-900 font-display truncate" title="{{ getClinicName() }}">{{ getClinicName() }}</span>
        </div>
        <div class="md:hidden" >
            <button type="button" class="size-8 border border-slate-200 text-slate-200 flex items-center justify-center rounded" x-on:click="onsidebar = !onsidebar" >
                <x-icon name="close" class="size-4" />
            </button>
        </div>
    </div>
    <div class="w-full flex-1 overflow-y-auto p-3 text-slate-500 flex-col gap-3" >
        <a href="{{ route('dashboard') }}" @class([
            'text-sm flex flex-row gap-2 items-center p-2 rounded transition hover:bg-blue-50 hover:text-blue-500',
            'bg-blue-50 text-blue-500' => request()->routeIs('dashboard')
        ]) >
            <x-icon name="dashboard" class="size-5" />
            <span>Beranda</span>
        </a>
        <a href="{{ route('appointments') }}" @class([
            'text-sm flex flex-row gap-2 items-center p-2 rounded transition hover:bg-blue-50 hover:text-blue-500',
            'bg-blue-50 text-blue-500' => request()->routeIs('appointments')
        ]) >
            <x-icon name="stethoscope" class="size-5" />
            <span>Pendaftaran Pasien</span>
        </a>
        <a href="{{ route('emr') }}" @class([
            'text-sm flex flex-row gap-2 items-center p-2 rounded transition hover:bg-blue-50 hover:text-blue-500',
            'bg-blue-50 text-blue-500' => request()->routeIs('emr')
        ]) >
            <x-icon name="user-circle-round" class="size-5" />
            <span>Rekam Medis</span>
        </a>
        @can('manage-departments')
        <a href="{{ route('departments') }}" @class([
            'text-sm flex flex-row gap-2 items-center p-2 rounded transition hover:bg-blue-50 hover:text-blue-500',
            'bg-blue-50 text-blue-500' => request()->routeIs('departments')
        ]) >
            <x-icon name="briefcase" class="size-5" />
            <span>Departemen</span>
        </a>
        @endcan
        @can('view-employees')
        <a href="{{ route('employees') }}" @class([
            'text-sm flex flex-row gap-2 items-center p-2 rounded transition hover:bg-blue-50 hover:text-blue-500',
            'bg-blue-50 text-blue-500' => request()->routeIs('employees')
        ]) >
            <x-icon name="users" class="size-5" />
            <span>Karyawan</span>
        </a>
        @endcan
        @can('manage-catalog')
        <a href="{{ route('patients') }}" @class([
            'text-sm flex flex-row gap-2 items-center p-2 rounded transition hover:bg-blue-50 hover:text-blue-500',
            'bg-blue-50 text-blue-500' => request()->routeIs('patients')
        ]) >
            <x-icon name="user" class="size-5" />
            <span>Data Pasien</span>
        </a>
        <a href="{{ route('services') }}" @class([
            'text-sm flex flex-row gap-2 items-center p-2 rounded transition hover:bg-blue-50 hover:text-blue-500',
            'bg-blue-50 text-blue-500' => request()->routeIs('services')
        ]) >
            <x-icon name="stethoscope" class="size-5" />
            <span>Katalog Layanan</span>
        </a>
        @endcan
        @can('view-inventory')
        <a href="{{ route('inventory') }}" @class([
            'text-sm flex flex-row gap-2 items-center p-2 rounded transition hover:bg-blue-50 hover:text-blue-500',
            'bg-blue-50 text-blue-500' => request()->routeIs('inventory')
        ]) >
            <x-icon name="briefcase" class="size-5" />
            <span>{{ in_array(auth()->user()->role, ['doctor', 'nurse']) ? 'Data Obat' : 'Inventaris Obat' }}</span>
        </a>
        @endcan
        @can('manage-catalog')
        <a href="{{ route('landing') }}" @class([
            'text-sm flex flex-row gap-2 items-center p-2 rounded transition hover:bg-blue-50 hover:text-blue-500',
            'bg-blue-50 text-blue-500' => request()->routeIs('landing')
        ]) >
            <x-icon name="info" class="size-5" />
            <span>Info Landing</span>
        </a>
        @endcan
        @can('manage-schedules')
        <a href="{{ route('schedules') }}" @class([
            'text-sm flex flex-row gap-2 items-center p-2 rounded transition hover:bg-blue-50 hover:text-blue-500',
            'bg-blue-50 text-blue-500' => request()->routeIs('schedules')
        ]) >
            <x-icon name="map-pin-pen" class="size-5" />
            <span>Jadwal Kerja</span>
        </a>
        @endcan
        @can('view-reports')
        <a href="{{ route('reports') }}" @class([
            'text-sm flex flex-row gap-2 items-center p-2 rounded transition hover:bg-blue-50 hover:text-blue-500',
            'bg-blue-50 text-blue-500' => request()->routeIs('reports')
        ]) >
            <x-icon name="calendar" class="size-5" />
            <span>Laporan Klinik</span>
        </a>
        @endcan
    </div>
</aside>