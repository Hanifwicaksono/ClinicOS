<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.16em] text-clinic-600">Dokumentasi klinis</p>
            <h1 class="mt-1 text-xl font-extrabold text-clinic-950">Rekam medis</h1>
        </div>
    </x-slot>

    <div class="mb-7">
        <h2 class="text-2xl font-extrabold text-clinic-950">Riwayat pasien</h2>
        <p class="mt-2 text-sm text-slate-500">Hanya menampilkan rekam medis pasien yang di tangani.</p>
    </div>

    <section class="mb-6 grid grid-cols-3 gap-2 sm:gap-4">
        @foreach ([
            ['Semua', $summary['total'], 'text-clinic-700'],
            ['Draft', $summary['draft'], 'text-[#8A5427]'],
            ['Final', $summary['final'], 'text-clinic-600'],
        ] as [$label, $value, $color])
            <article class="clinic-card p-4 sm:p-5">
                <p class="text-sm font-semibold text-slate-500">{{ $label }}</p>
                <p class="mt-3 font-display text-3xl font-extrabold {{ $color }}">{{ $value }}</p>
            </article>
        @endforeach
    </section>

    <form method="GET" class="clinic-card mb-6 grid gap-4 p-5 sm:grid-cols-2 xl:grid-cols-4">
        <div>
            <label class="clinic-label" for="search">Cari</label>
            <input class="clinic-input" id="search" name="search" value="{{ $search }}" placeholder="Nama, no. RM, diagnosis, layanan…">
        </div>
        <div>
            <label class="clinic-label" for="status">Status</label>
            <select class="clinic-input" id="status" name="status">
                <option value="">Semua status</option>
                <option value="DRAFT" @selected($status === 'DRAFT')>Draft</option>
                <option value="FINAL" @selected($status === 'FINAL')>Final</option>
            </select>
        </div>
        <div>
            <label class="clinic-label" for="from">Dari tanggal</label>
            <input class="clinic-input" id="from" name="from" type="date" value="{{ $from }}">
        </div>
        <div>
            <label class="clinic-label" for="to">Sampai tanggal</label>
            <input class="clinic-input" id="to" name="to" type="date" value="{{ $to }}">
        </div>
        <div class="flex flex-wrap items-end gap-2 sm:col-span-2 xl:col-span-4">
            <x-clinic-button variant="primary" class="flex-1 px-4">Terapkan</x-clinic-button>
            @if ($search !== '' || $status !== '' || $from !== '' || $to !== '')
                <x-clinic-button href="{{ route('doctor.medical-records.index') }}" variant="secondary" class="px-4" wire:navigate>Reset</x-clinic-button>
            @endif
        </div>
    </form>

    <div class="clinic-card overflow-hidden">
        <div class="overflow-x-auto clinic-table-scroll clinic-table-stack" tabindex="0" role="region" aria-label="Daftar rekam medis">
            <table role="table" class="clinic-table w-full min-w-[64rem]"><colgroup><col style="width:9rem"><col><col style="width:14rem"><col style="width:14rem"><col style="width:8rem"><col style="width:7rem"></colgroup>
                <thead role="rowgroup">
                    <tr role="row">
                        <th role="columnheader">Tanggal</th>
                        <th role="columnheader">Pasien</th>
                        <th role="columnheader">Layanan</th>
                        <th role="columnheader">Diagnosis</th>
                        <th role="columnheader">Status</th>
                        <th role="columnheader" class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody role="rowgroup">
                    @forelse ($medicalRecords as $medicalRecord)
                        @php($primaryDiagnosis = $medicalRecord->diagnoses->firstWhere('is_primary', true) ?? $medicalRecord->diagnoses->first())
                        <tr role="row">
                            <td role="cell" data-label="Tanggal">
                                <p class="font-bold text-slate-900">{{ $medicalRecord->visit->started_at->timezone(auth()->user()->clinic->settings?->timezone ?? 'Asia/Jakarta')->translatedFormat('d M Y') }}</p>
                                <p class="mt-1 text-xs text-slate-500">{{ $medicalRecord->visit->started_at->timezone(auth()->user()->clinic->settings?->timezone ?? 'Asia/Jakarta')->format('H:i') }}</p>
                            </td>
                            <td role="cell" data-label="Pasien">
                                <p class="font-bold text-slate-900">{{ $medicalRecord->patient->name }}</p>
                                <p class="mt-1 text-xs font-semibold text-clinic-600">{{ $medicalRecord->patient->medical_record_number }}</p>
                            </td>
                            <td role="cell" data-label="Layanan">
                                <p class="font-semibold text-slate-800">{{ $medicalRecord->visit->service_name }}</p>
                                <p class="mt-1 text-xs text-slate-500">{{ $medicalRecord->subjective ?: $medicalRecord->chief_complaint ?: 'Anamnesa belum dicatat' }}</p>
                            </td>
                            <td role="cell" data-label="Diagnosis">
                                @if ($medicalRecord->assessment)
                                    <p class="font-semibold text-slate-800">{{ $medicalRecord->assessment }}</p>
                                @elseif ($primaryDiagnosis)
                                    <p class="font-semibold text-slate-800">{{ $primaryDiagnosis->name }}</p>
                                    <p class="mt-1 text-xs text-slate-500">{{ $primaryDiagnosis->code ?: 'Tanpa kode' }}{{ $medicalRecord->diagnoses->count() > 1 ? ' · +'.($medicalRecord->diagnoses->count() - 1).' lainnya' : '' }}</p>
                                @else
                                    <span class="text-sm text-slate-500">Belum ada diagnosis</span>
                                @endif
                            </td>
                            <td role="cell" data-label="Status">
                                <span class="{{ $medicalRecord->status === \App\MedicalRecordStatus::Final ? 'clinic-status-active' : 'rounded-full bg-[#F7F1EA] px-3 py-1.5 text-xs font-bold text-[#8A5427]' }}">
                                    {{ $medicalRecord->status === \App\MedicalRecordStatus::Final ? 'Final' : 'Draft' }}
                                </span>
                            </td>
                            <td role="cell" data-label="Aksi" class="text-right">
                                <a href="{{ route('doctor.visits.show', $medicalRecord->visit) }}" class="font-bold text-clinic-600" wire:navigate>
                                    {{ $medicalRecord->status === \App\MedicalRecordStatus::Final ? 'Lihat' : 'Lanjutkan' }}
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr role="row">
                            <td role="cell" colspan="6" class="py-14 text-center">
                                <p class="font-bold text-slate-700">Rekam medis tidak ditemukan</p>
                                <p class="mt-2 text-sm text-slate-500">Ubah filter atau mulai pemeriksaan dari halaman antrean.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($medicalRecords->hasPages())
            <div class="border-t border-slate-100 px-5 py-4">{{ $medicalRecords->links() }}</div>
        @endif
    </div>
</x-app-layout>
