<?php

    use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

    use function Livewire\Volt\{state, mount, placeholder, on};
    state([
        'userid',
        'patient'
    ]);

    placeholder(function () {
        return view('livewire.placeholders.card-info-profile');
    });

    mount(function () {
        $this->userid = Auth::user()->id;
        $this->patient = DB::table('patients')
            ->where('userid', '=', $this->userid)
            ->select(['full_name', 'medical_number', 'birthdate', 'gender'])
            ->first();
    });

    on([
        'updated-profile' => function () {
            $this->patient = DB::table('patients')
                ->where('userid', '=', $this->userid)
                ->select(['full_name', 'medical_number', 'birthdate', 'gender'])
                ->first();
        }
    ]);

?>

<div class="bg-white overflow-hidden rounded-lg w-full shadow">
    <div class="p-6 flex flex-col items-center justify-center gap-3 bg-gradient-to-br from-blue-500 to-indigo-500 text-white" >
        <div class="rounded-full size-20 bg-blue-50/20 border-2 border-blue-50 flex items-center justify-center text-2xl font-bold" >
            {{ generateAliasName(optional($patient)->full_name ?? '') }}
        </div>
        <div class="text-center" >
            <h4 class="text-lg font-bold" >{{ optional($patient)->full_name ?? '' }}</h4>
            <span class="text-sm font-light" >{{ optional($patient)->medical_number ?? '' }}</span>
        </div>
    </div>
    <div class="p-7 space-y-4">
        <div class="flex flex-col gap-3">
            <div class="flex flex-row items-center justify-between text-lg font-bold text-slate-500">
                <span class="uppercase" >Umur</span>
                <span class="text-slate-800" >{{ calculateAge(optional($patient)->birthdate ?? '') }}</span>
            </div>
            <div class="flex flex-row items-center justify-between text-lg font-bold text-slate-500">
                <span class="uppercase" >Jenis Kelamin</span>
                <span class="text-slate-800" >{{ getGenderAs(optional($patient)->gender ?? 'man') }}</span>
            </div>
        </div>
        <div class="border-t border-slate-100 pt-4">
            <span class="uppercase text-sm font-bold text-slate-400 mb-2 block">Riwayat Rekam Medis</span>
            <div class="flex flex-row gap-2 flex-wrap">
                <div class="text-xs font-bold py-0.5 px-1.5 bg-slate-200 text-slate-700 rounded-sm">
                    Asma
                </div>
                <div class="text-xs font-bold py-0.5 px-1.5 bg-slate-200 text-slate-700 rounded-sm">
                    Migrain Kronis
                </div>
            </div>
        </div>
    </div>
</div>
