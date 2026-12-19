import {
    BarController,
    BarElement,
    CategoryScale,
    Chart,
    Filler,
    LinearScale,
    LineController,
    LineElement,
    PointElement,
    Tooltip,
} from 'chart.js';

Chart.register(BarController, BarElement, CategoryScale, LinearScale, LineController, LineElement, PointElement, Tooltip, Filler);

// Warna mengikuti cabang, bukan urutan: Sukapura selalu biru, Sukabirus
// selalu jingga, juga saat koordinator hanya melihat satu cabang.
const WARNA_CABANG = { SKP: '#2f6fd0', SKB: '#f16506' };
const TINTA = '#1a2254';
const TINTA_2 = '#56608a';
const GARIS = '#ebeff6';
const ESTIMASI = '#8891b3';
const KRITIS = '#b83232';
const NILA = '#293991';

const BULAN = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
const HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

const angka = (nilai, desimal = 2) =>
    Number(nilai).toLocaleString('id-ID', { maximumFractionDigits: desimal });
const rupiah = (nilai) => 'Rp ' + Math.round(nilai).toLocaleString('id-ID');
const ringkas = (nilai) =>
    nilai >= 1e6 ? angka(nilai / 1e6, 1) + ' jt' : nilai >= 1e3 ? angka(nilai / 1e3, 0) + ' rb' : angka(nilai, 0);
const tanggal = (teks) => {
    const [, bulan, hari] = teks.split('-').map(Number);
    return `${hari} ${BULAN[bulan - 1]}`;
};
const namaHari = (teks) => HARI[new Date(teks + 'T00:00:00').getDay()];

Chart.defaults.font.family = "'Plus Jakarta Sans', system-ui, sans-serif";
Chart.defaults.font.size = 12;
Chart.defaults.color = TINTA_2;

const dasarOpsi = () => ({
    responsive: true,
    maintainAspectRatio: false,
    animation: false,
    interaction: { mode: 'index', intersect: false },
    layout: { padding: { top: 18, right: 8 } },
    plugins: {
        legend: { display: false },
        tooltip: {
            backgroundColor: '#ffffff',
            titleColor: TINTA,
            bodyColor: TINTA,
            borderColor: '#dde3ef',
            borderWidth: 1,
            padding: 10,
            boxPadding: 4,
            usePointStyle: true,
            titleFont: { weight: '700' },
        },
    },
    scales: {
        x: {
            grid: { display: false },
            border: { color: '#dde3ef' },
            ticks: { maxRotation: 0, autoSkipPadding: 14 },
        },
        y: {
            beginAtZero: true,
            grid: { color: GARIS },
            border: { display: false },
            ticks: { maxTicksLimit: 5 },
        },
    },
});

// Garis tegak di titik yang sedang disorot.
const garisSorot = {
    id: 'garisSorot',
    afterDatasetsDraw(chart) {
        const aktif = chart.tooltip?.getActiveElements?.() ?? [];
        if (!aktif.length) return;
        const { ctx, chartArea } = chart;
        ctx.save();
        ctx.strokeStyle = '#c3cbe0';
        ctx.lineWidth = 1;
        ctx.beginPath();
        ctx.moveTo(aktif[0].element.x, chartArea.top);
        ctx.lineTo(aktif[0].element.x, chartArea.bottom);
        ctx.stroke();
        ctx.restore();
    },
};

const legenda = (wadah, butir) => {
    wadah.replaceChildren(
        ...butir.map(({ label, warna, putus, bulat }) => {
            const li = document.createElement('li');
            li.className = 'flex items-center gap-2 text-tinta';
            const tanda = document.createElement('span');
            tanda.setAttribute('aria-hidden', 'true');
            if (bulat) {
                tanda.style.cssText = `width:10px;height:10px;border-radius:50%;border:2px solid ${warna};background:#fff`;
            } else {
                tanda.style.cssText = `width:18px;height:0;border-top:2px ${putus ? 'dashed' : 'solid'} ${warna}`;
            }
            li.append(tanda, label);
            return li;
        }),
    );
};

const data = JSON.parse(document.getElementById('data-dasbor').textContent);

/* ---------- Transaksi harian ---------- */

const UKURAN = {
    kg: { keterangan: 'Kilogram cucian kiloan per hari, 30 hari terakhir', sumbu: (v) => angka(v, 0), nilai: (v) => angka(v) + ' kg' },
    jumlah: { keterangan: 'Jumlah nota per hari, 30 hari terakhir', sumbu: (v) => angka(v, 0), nilai: (v) => angka(v, 0) + ' nota' },
    omzet: { keterangan: 'Omzet per hari, 30 hari terakhir', sumbu: ringkas, nilai: rupiah },
};

let ukuran = 'kg';
const harian = data.harian;

const grafikHarian = new Chart(document.getElementById('grafik-harian'), {
    type: 'line',
    data: {
        labels: harian.tanggal.map(tanggal),
        datasets: harian.seri.map((s) => ({
            label: s.nama,
            data: s[ukuran],
            borderColor: WARNA_CABANG[s.kode],
            backgroundColor: WARNA_CABANG[s.kode],
            borderWidth: 2,
            pointRadius: 0,
            pointHoverRadius: 5,
            pointHoverBorderColor: '#fff',
            pointHoverBorderWidth: 2,
            tension: 0.25,
        })),
    },
    options: (() => {
        const opsi = dasarOpsi();
        opsi.scales.y.ticks.callback = (v) => UKURAN[ukuran].sumbu(v);
        opsi.plugins.tooltip.callbacks = {
            title: (butir) => `${namaHari(harian.tanggal[butir[0].dataIndex])}, ${butir[0].label}`,
            label: (butir) => ` ${butir.dataset.label}: ${UKURAN[ukuran].nilai(butir.parsed.y)}`,
        };
        return opsi;
    })(),
    plugins: [garisSorot],
});

legenda(
    document.getElementById('legenda-harian'),
    harian.seri.map((s) => ({ label: s.nama, warna: WARNA_CABANG[s.kode] })),
);

document.querySelectorAll('[data-ukuran]').forEach((tombol) => {
    tombol.addEventListener('click', () => {
        ukuran = tombol.dataset.ukuran;
        document.querySelectorAll('[data-ukuran]').forEach((t) => t.setAttribute('aria-pressed', String(t === tombol)));
        document.getElementById('keterangan-harian').textContent = UKURAN[ukuran].keterangan;
        grafikHarian.data.datasets.forEach((set, i) => {
            set.data = harian.seri[i][ukuran];
        });
        grafikHarian.update();
    });
});

/* ---------- Tren konsumsi ---------- */

const konsumsi = data.konsumsi;
const pilihCabang = document.getElementById('pilih-cabang-konsumsi');
const pilihBahan = document.getElementById('pilih-bahan-konsumsi');

konsumsi.cabang.forEach((c, i) => pilihCabang.add(new Option(c.nama, i)));
(konsumsi.cabang[0]?.bahan ?? []).forEach((b, i) => pilihBahan.add(new Option(b.nama, i)));

// Label persen hanya pada titik yang melewati ambang.
const labelMenyimpang = {
    id: 'labelMenyimpang',
    afterDatasetsDraw(chart) {
        const titik = chart.$titik ?? [];
        const meta = chart.getDatasetMeta(1);
        const { ctx } = chart;
        ctx.save();
        ctx.font = "700 11px 'Plus Jakarta Sans', system-ui, sans-serif";
        ctx.textAlign = 'center';
        ctx.fillStyle = TINTA;
        titik.forEach((t, i) => {
            if (!t.menyimpang || !meta.data[i]) return;
            const teks = (t.persen > 0 ? '+' : '−') + angka(Math.abs(t.persen), 0) + ' %';
            ctx.fillText(teks, meta.data[i].x, meta.data[i].y - 11);
        });
        ctx.restore();
    },
};

const grafikKonsumsi = new Chart(document.getElementById('grafik-konsumsi'), {
    type: 'line',
    data: { labels: [], datasets: [] },
    options: (() => {
        const opsi = dasarOpsi();
        opsi.scales.y.ticks.callback = (v) => angka(v, 1);
        return opsi;
    })(),
    plugins: [garisSorot, labelMenyimpang],
});

const gambarKonsumsi = () => {
    const cabang = konsumsi.cabang[pilihCabang.value || 0];
    const bahan = cabang?.bahan[pilihBahan.value || 0];
    const titik = bahan?.titik ?? [];
    const warna = WARNA_CABANG[cabang?.kode] ?? '#2f6fd0';
    const kosong = titik.length === 0;

    document.getElementById('kosong-konsumsi').classList.toggle('hidden', !kosong);
    grafikKonsumsi.canvas.parentElement.classList.toggle('hidden', kosong);

    grafikKonsumsi.$titik = titik;
    grafikKonsumsi.data.labels = titik.map((t) => tanggal(t.tanggal));
    grafikKonsumsi.data.datasets = [
        {
            label: 'Estimasi',
            data: titik.map((t) => t.estimasi),
            borderColor: ESTIMASI,
            backgroundColor: ESTIMASI,
            borderWidth: 2,
            borderDash: [5, 4],
            pointRadius: 0,
            pointHoverRadius: 4,
            tension: 0,
        },
        {
            label: 'Aktual',
            data: titik.map((t) => t.aktual),
            borderColor: warna,
            backgroundColor: titik.map((t) => (t.menyimpang ? '#fff' : warna)),
            pointBorderColor: titik.map((t) => (t.menyimpang ? KRITIS : '#fff')),
            pointBorderWidth: titik.map((t) => (t.menyimpang ? 3 : 2)),
            pointRadius: titik.map((t) => (t.menyimpang ? 6 : 4)),
            pointHoverRadius: 7,
            borderWidth: 2,
            tension: 0,
        },
    ];
    grafikKonsumsi.options.plugins.tooltip.callbacks = {
        title: (butir) => {
            const t = titik[butir[0].dataIndex];
            return `${tanggal(t.mulai)} sampai ${tanggal(t.tanggal)}`;
        },
        label: (butir) => ` ${butir.dataset.label}: ${angka(butir.parsed.y)} ${bahan.satuan}`,
        footer: (butir) => {
            const t = titik[butir[0].dataIndex];
            if (t.persen === null) return '';
            const arah = t.persen > 0 ? 'di atas' : 'di bawah';
            return `${angka(Math.abs(t.persen), 1)} % ${arah} estimasi` + (t.menyimpang ? ' (melewati ambang)' : '');
        },
    };
    grafikKonsumsi.options.scales.y.title = { display: true, text: bahan?.satuan ?? '', color: TINTA_2 };
    grafikKonsumsi.update();

    legenda(document.getElementById('legenda-konsumsi'), [
        { label: 'Estimasi dari berat cucian', warna: ESTIMASI, putus: true },
        { label: `Aktual ${cabang?.nama ?? ''}`, warna },
        { label: 'Melewati ambang', warna: KRITIS, bulat: true },
    ]);

    document.getElementById('tabel-konsumsi').replaceChildren(
        ...titik
            .slice()
            .reverse()
            .map((t) => {
                const tr = document.createElement('tr');
                const sel = (teks, kelas = '') => {
                    const td = document.createElement('td');
                    td.className = kelas;
                    td.textContent = teks;
                    return td;
                };
                const persen = t.persen === null ? '–' : (t.persen > 0 ? '+' : t.persen < 0 ? '−' : '') + angka(Math.abs(t.persen), 1) + ' %';
                const status = document.createElement('td');
                const lencana = document.createElement('span');
                lencana.className = 'lencana ' + (t.menyimpang ? 'lencana-bahaya' : 'lencana-baik');
                lencana.textContent = t.menyimpang ? 'Melewati ambang' : 'Wajar';
                status.append(lencana);
                tr.append(
                    sel(`${tanggal(t.mulai)} sampai ${tanggal(t.tanggal)}`),
                    sel(`${angka(t.estimasi)} ${bahan.satuan}`, 'angka'),
                    sel(`${angka(t.aktual)} ${bahan.satuan}`, 'angka'),
                    sel(persen, 'angka font-semibold'),
                    status,
                );
                return tr;
            }),
    );
};

pilihCabang.addEventListener('change', gambarKonsumsi);
pilihBahan.addEventListener('change', gambarKonsumsi);
gambarKonsumsi();

/* ---------- Pelanggan baru (hanya pemilik) ---------- */

const kanvasPelanggan = document.getElementById('grafik-pelanggan-baru');
const pelangganBaru = data.pelangganBaru;

if (kanvasPelanggan && pelangganBaru) {
    new Chart(kanvasPelanggan, {
        type: 'bar',
        data: {
            labels: pelangganBaru.tanggal.map(tanggal),
            datasets: [
                {
                    label: 'Pelanggan baru',
                    data: pelangganBaru.jumlah,
                    backgroundColor: NILA,
                    borderRadius: 4,
                    maxBarThickness: 18,
                },
            ],
        },
        options: (() => {
            const opsi = dasarOpsi();
            opsi.scales.y.ticks.precision = 0;
            opsi.plugins.tooltip.callbacks = {
                title: (butir) => `${namaHari(pelangganBaru.tanggal[butir[0].dataIndex])}, ${butir[0].label}`,
                label: (butir) => ` ${angka(butir.parsed.y, 0)} pelanggan baru`,
            };
            return opsi;
        })(),
    });
}
