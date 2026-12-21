@php
    // Fixtures stand in for the report API; filtering happens here (the caller), never inside the components.
    $branches = ['jkt' => 'Cabang Jakarta Selatan', 'bdg' => 'Cabang Bandung'];
    $fixtureRows = [
        ['branch' => 'jkt', 'date' => '2026-11-24', 'doctor' => 'dr. Maya Putri', 'visits' => 12, 'patients' => 11, 'revenue_minor' => 2_160_000_00],
        ['branch' => 'jkt', 'date' => '2026-11-25', 'doctor' => 'drg. Raka Adinata', 'visits' => 8, 'patients' => 8, 'revenue_minor' => 1_840_000_00],
        ['branch' => 'jkt', 'date' => '2026-11-26', 'doctor' => 'dr. Maya Putri', 'visits' => 10, 'patients' => 9, 'revenue_minor' => 1_750_000_00],
        ['branch' => 'bdg', 'date' => '2026-11-24', 'doctor' => 'dr. Sinta Wardhani', 'visits' => 6, 'patients' => 6, 'revenue_minor' => 930_000_00],
        ['branch' => 'bdg', 'date' => '2026-11-26', 'doctor' => 'drg. Bima Pratama', 'visits' => 4, 'patients' => 4, 'revenue_minor' => 1_120_000_50],
    ];

    $isDate = fn (mixed $value): bool => is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1;
    $branch = array_key_exists((string) request('branch'), $branches) ? (string) request('branch') : array_key_first($branches);
    $from = $isDate(request('from')) ? request('from') : '2026-11-24';
    $to = $isDate(request('to')) ? request('to') : '2026-11-30';

    $rows = array_values(array_filter($fixtureRows, fn (array $row): bool => $row['branch'] === $branch && $row['date'] >= $from && $row['date'] <= $to));
    $visitsByDoctor = [];
    foreach ($rows as $row) {
        $visitsByDoctor[$row['doctor']] = ($visitsByDoctor[$row['doctor']] ?? 0) + $row['visits'];
    }
@endphp

<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Preview Laporan Owner - ClinicOS</title>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&family=plus-jakarta-sans:600,700,800" rel="stylesheet" />
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-clinic-background px-4 py-8 font-sans text-clinic-text sm:px-8 sm:py-12">
        <main class="mx-auto max-w-6xl space-y-6">
            <header>
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-clinic-600">Component preview - mock data</p>
                <h1 class="mt-2 text-3xl font-extrabold text-clinic-950">Laporan owner: {{ $branches[$branch] }}</h1>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-500">Fixtures tanpa API atau database. Label KPI sementara sampai definisi KPI dari BA tersedia.</p>
            </header>

            <x-report.filter-bar :from="$from" :to="$to" timezone="Asia/Jakarta" :branches="$branches" :branch="$branch" />

            <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3" aria-label="Ringkasan laporan">
                <x-report.kpi-card label="Kunjungan selesai" :value="array_sum(array_column($rows, 'visits'))" description="Jumlah pemeriksaan final pada periode" />
                <x-report.kpi-card label="Pasien unik harian" :value="array_sum(array_column($rows, 'patients'))" description="Dijumlah per hari dari fixtures" />
                <x-report.kpi-card label="Nilai layanan" description="Bukan penerimaan kas"><x-slot:value><x-billing.money :minor="array_sum(array_column($rows, 'revenue_minor'))" /></x-slot:value></x-report.kpi-card>
            </section>

            <div class="grid gap-6 xl:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)]">
                <x-report.table title="Rincian harian" :rows="$rows" :money="['revenue_minor']"
                    :columns="['date' => 'Tanggal', 'doctor' => 'Dokter', 'visits' => 'Kunjungan', 'patients' => 'Pasien', 'revenue_minor' => 'Nilai layanan']" />
                <x-report.chart-shell title="Kunjungan per dokter" :items="array_map(fn ($label, $value) => ['label' => $label, 'value' => $value], array_keys($visitsByDoctor), $visitsByDoctor)" />
            </div>
        </main>
    </body>
</html>
