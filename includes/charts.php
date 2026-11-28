<?php
/* ============================================================
   FILE: includes/charts.php
   ------------------------------------------------------------
   FILE INI UNTUK APA?
   Membuat diagram ringkasan laporan SAPA tanpa library luar.
   Semua diagram digambar dengan SVG + CSS, jadi ringan dan
   otomatis mengikuti tema terang/gelap.

   DIPAKAI DI
   - index.php (landing page)
   - riwayat_publik.php (halaman Riwayat Laporan)

   ALUR
   1. sapa_data_diagram()     -> ambil angka dari database.
   2. sapa_status_items()     -> ubah angka status jadi daftar item.
   3. sapa_jenis_items()      -> ubah angka jenis jadi daftar item.
   4. render_donut_chart()    -> diagram donut status.
   5. render_bar_chart()      -> diagram batang jenis.
   6. render_column_chart()   -> tren 6 bulan.
   7. render_diagram_laporan()-> gabungkan semuanya.

   ISTILAH DI FILE INI
   $status  = jumlah laporan per status
   $jenis   = jumlah laporan per jenis
   $bulan   = data tren 6 bulan (key: YYYY-MM)
   $items   = daftar item diagram: label, value, color
   $r       = jari-jari lingkaran donut
   $circ    = keliling lingkaran (2 x pi x r)
   $len     = panjang potongan donut untuk satu item
   $offset  = posisi mulai potongan donut
   data-chart-tip = atribut yang dibaca main.js untuk tooltip
   ============================================================ */

/**
 * Ambil ringkasan laporan: status, jenis, dan tren 6 bulan terakhir.
 */
function sapa_data_diagram($koneksi) {
    // 1) Hitung laporan per status. Semua status diisi 0 dulu,
    //    supaya status yang belum ada tetap tampil di diagram.
    $status_order = ['Menunggu Validasi', 'Diproses', 'Menunggu Konfirmasi', 'Selesai', 'Ditolak'];
    $status = array_fill_keys($status_order, 0);
    if ($res = $koneksi->query("SELECT status, COUNT(*) AS n FROM laporan GROUP BY status")) {
        while ($row = $res->fetch_assoc()) {
            if (array_key_exists($row['status'], $status)) {
                $status[$row['status']] = (int)$row['n'];
            }
        }
    }

    // 2) Hitung laporan per jenis (Pengaduan/Kritik/Saran).
    $jenis_order = ['Pengaduan', 'Kritik', 'Saran'];
    $jenis = array_fill_keys($jenis_order, 0);
    if ($res = $koneksi->query("SELECT jenis, COUNT(*) AS n FROM laporan GROUP BY jenis")) {
        while ($row = $res->fetch_assoc()) {
            if (array_key_exists($row['jenis'], $jenis)) {
                $jenis[$row['jenis']] = (int)$row['n'];
            }
        }
    }

    // 3) Siapkan 6 bulan terakhir (termasuk bulan ini).
    //    Setiap bulan mulai dari nilai 0; nanti diisi dari query di bawah.
    $nama_bulan = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $bulan_ini = new DateTimeImmutable('first day of this month');
    $bulan = [];
    for ($i = 5; $i >= 0; $i--) {
        $d = $bulan_ini->modify("-$i months");
        $key = $d->format('Y-m');
        $bulan[$key] = [
            'label' => $nama_bulan[(int)$d->format('n')],
            'judul' => $nama_bulan[(int)$d->format('n')] . ' ' . $d->format('Y'),
            'value' => 0,
        ];
    }

    $mulai = $bulan_ini->modify('-5 months')->format('Y-m-01');
    $stmt = $koneksi->prepare("SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym, COUNT(*) AS n FROM laporan WHERE created_at >= ? GROUP BY ym");
    if ($stmt) {
        $stmt->bind_param('s', $mulai);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) {
            if (isset($bulan[$row['ym']])) {
                $bulan[$row['ym']]['value'] = (int)$row['n'];
            }
        }
        $stmt->close();
    }

    return [
        'total'  => array_sum($status),
        'status' => $status,
        'jenis'  => $jenis,
        'bulan'  => $bulan,
    ];
}

function sapa_status_items($status) {
    return [
        ['label' => 'Menunggu Validasi',   'value' => (int)$status['Menunggu Validasi'],   'color' => 'var(--warning)'],
        ['label' => 'Diproses',            'value' => (int)$status['Diproses'],            'color' => 'var(--info)'],
        ['label' => 'Menunggu Konfirmasi', 'value' => (int)$status['Menunggu Konfirmasi'], 'color' => 'var(--konfirmasi)'],
        ['label' => 'Selesai',             'value' => (int)$status['Selesai'],             'color' => 'var(--success)'],
        ['label' => 'Ditolak',             'value' => (int)$status['Ditolak'],             'color' => 'var(--danger)'],
    ];
}

function sapa_jenis_items($jenis) {
    return [
        ['label' => 'Pengaduan', 'value' => (int)$jenis['Pengaduan'], 'color' => 'var(--danger)'],
        ['label' => 'Kritik',    'value' => (int)$jenis['Kritik'],    'color' => 'var(--warning)'],
        ['label' => 'Saran',     'value' => (int)$jenis['Saran'],     'color' => 'var(--info)'],
    ];
}

/**
 * Donut chart SVG + legenda.
 */
function render_donut_chart($items, $total, $caption = 'laporan') {
    $total = max(0, (int)$total);
    $r = 52;                    // jari-jari donut
    $circ = 2 * M_PI * $r;      // keliling lingkaran
    $offset = 0;                // posisi mulai potongan berikutnya
    $segments = '';             // kumpulan <circle> untuk tiap status
    $i = 0;                     // nomor urut untuk animasi CSS

    foreach ($items as $item) {
        $value = max(0, (int)$item['value']);
        if ($value === 0 || $total === 0) continue;
        // Panjang busur = porsi nilai terhadap total.
        $len = ($value / $total) * $circ;
        $pct = (int)round($value / $total * 100);
        $segments .= '<circle cx="70" cy="70" r="' . $r . '" fill="none" stroke-width="16"'
            . ' class="donut-seg" tabindex="0" role="button" aria-pressed="false"'
            . ' data-chart-tip data-label="' . e($item['label']) . '"'
            . ' data-value="' . $value . '" data-pct="' . $pct . '"'
            . ' aria-label="' . e($item['label']) . ': ' . $value . ' ' . e($caption) . ' (' . $pct . '%)"'
            . ' style="stroke:' . e($item['color']) . ';--seg-len:' . round($len, 2)
            . ';--circ:' . round($circ, 2) . ';--seg-off:' . round(-$offset, 2) . ';--i:' . $i . '"'
            . ' transform="rotate(-90 70 70)"></circle>';
        $offset += $len;
        $i++;
    }

    $legend = '<ul class="chart-legend">';
    foreach ($items as $item) {
        $value = max(0, (int)$item['value']);
        $pct = $total > 0 ? (int)round($value / $total * 100) : 0;
        $legend .= '<li class="chart-legend-item" tabindex="0" role="button" aria-pressed="false"'
            . ' data-chart-tip data-label="' . e($item['label']) . '"'
            . ' data-value="' . $value . '" data-pct="' . $pct . '"'
            . ' aria-label="' . e($item['label']) . ': ' . $value . ' ' . e($caption) . ' (' . $pct . '%)">'
            . '<span class="legend-dot" style="background:' . e($item['color']) . '"></span>'
            . '<span class="legend-label">' . e($item['label']) . '</span>'
            . '<strong class="legend-val">' . $value . '</strong>'
            . '<span class="legend-pct">' . $pct . '%</span>'
            . '</li>';
    }
    $legend .= '</ul>';

    $svg = '<svg viewBox="0 0 140 140" class="donut-svg" role="img"'
        . ' aria-label="Diagram status laporan, total ' . $total . ' ' . e($caption) . '">'
        . '<circle cx="70" cy="70" r="' . $r . '" fill="none" stroke-width="16" class="donut-track"></circle>'
        . $segments
        . '<text x="70" y="68" text-anchor="middle" class="donut-total">' . number_format($total, 0, ',', '.') . '</text>'
        . '<text x="70" y="86" text-anchor="middle" class="donut-caption">' . e($caption) . '</text>'
        . '</svg>';

    return '<div class="donut-wrap" data-chart="donut">' . $svg . $legend . '</div>';
}

/**
 * Bar chart horizontal untuk jenis laporan.
 */
function render_bar_chart($items, $total = null) {
    // Cari nilai terbesar untuk menentukan skala panjang batang.
    $max = 1;
    foreach ($items as $item) {
        $max = max($max, (int)$item['value']);
    }

    $html = '<div class="bar-list" data-chart="bar">';
    $i = 0;
    foreach ($items as $item) {
        $value = max(0, (int)$item['value']);
        // Lebar batang: 4% minimum supaya batang kecil tetap terlihat.
        $width = $value > 0 ? max(4, (int)round($value / $max * 100)) : 0;
        $pct = $total > 0 ? (int)round($value / $total * 100) : 0;
        $html .= '<div class="bar-row" tabindex="0" role="button" aria-pressed="false"'
            . ' data-chart-tip data-label="' . e($item['label']) . '"'
            . ' data-value="' . $value . '" data-pct="' . $pct . '"'
            . ' aria-label="' . e($item['label']) . ': ' . $value . ' laporan (' . $pct . '%)">'
            . '<span class="bar-label">' . e($item['label']) . '</span>'
            . '<div class="bar-track"><span class="bar-fill" style="--bar-w:' . $width . '%;--i:' . $i . ';background:' . e($item['color']) . '"></span></div>'
            . '<span class="bar-val">' . $value . '</span>'
            . '</div>';
        $i++;
    }
    $html .= '</div>';

    if ($total === 0) {
        return '<div class="chart-empty">Belum ada laporan yang masuk.</div>';
    }
    return $html;
}

/**
 * Column chart tren 6 bulan terakhir.
 */
function render_column_chart($bulan) {
    // Skala tinggi kolom mengikuti nilai tertinggi dalam 6 bulan.
    $max = 1;
    foreach ($bulan as $b) {
        $max = max($max, (int)$b['value']);
    }

    // Total semua bulan, dipakai untuk menghitung persentase.
    $total_bulan = 0;
    foreach ($bulan as $b) {
        $total_bulan += (int)$b['value'];
    }

    $html = '<div class="chart-columns" data-chart="column" role="group" aria-label="Tren jumlah laporan 6 bulan terakhir">';
    $i = 0;
    foreach ($bulan as $b) {
        $value = (int)$b['value'];
        // Tinggi kolom: 8% minimum supaya bulan yang sedikit tetap terlihat.
        $height = $value > 0 ? max(8, (int)round($value / $max * 100)) : 0;
        $pct = $total_bulan > 0 ? (int)round($value / $total_bulan * 100) : 0;
        $html .= '<div class="chart-col" tabindex="0" role="button" aria-pressed="false"'
            . ' data-chart-tip data-label="' . e($b['judul']) . '"'
            . ' data-value="' . $value . '" data-pct="' . $pct . '"'
            . ' aria-label="' . e($b['judul']) . ': ' . $value . ' laporan (' . $pct . '%)">'
            . '<span class="chart-col-val">' . $value . '</span>'
            . '<div class="chart-col-track"><span class="chart-col-bar" style="--col-h:' . $height . '%;--i:' . $i . '"></span></div>'
            . '<span class="chart-col-label">' . e($b['label']) . '</span>'
            . '</div>';
        $i++;
    }
    $html .= '</div>';
    return $html;
}

/**
 * Grid diagram lengkap (status + jenis + tren).
 */
function render_diagram_laporan($data) {
    $total = (int)$data['total'];
    $status_items = sapa_status_items($data['status']);
    $jenis_items = sapa_jenis_items($data['jenis']);
    $total_bulan = array_sum(array_column($data['bulan'], 'value'));

    return '<div class="chart-grid">'
        . '<div class="chart-card">'
        . '<div class="chart-card-head"><h3>Status Laporan</h3><span class="chart-total">' . $total . ' laporan</span></div>'
        . render_donut_chart($status_items, $total)
        . '</div>'
        . '<div class="chart-card">'
        . '<div class="chart-card-head"><h3>Jenis Laporan</h3><span class="chart-total">' . $total . ' laporan</span></div>'
        . render_bar_chart($jenis_items, $total)
        . '</div>'
        . '<div class="chart-card chart-span-2">'
        . '<div class="chart-card-head"><h3>Tren 6 Bulan Terakhir</h3><span class="chart-total">' . $total_bulan . ' laporan</span></div>'
        . render_column_chart($data['bulan'])
        . '</div>'
        . '</div>';
}
