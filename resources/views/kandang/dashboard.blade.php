<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Dashboard Pintu Kandang Otomatis - IoT</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/paho-mqtt/1.0.1/mqttws31.min.js"></script>
</head>
<body class="bg-slate-100 text-slate-800 font-sans">

    <div class="max-w-5xl mx-auto py-8 px-4">
        <!-- Header -->
        <div class="bg-white rounded-xl shadow-sm p-6 mb-6 flex flex-col md:flex-row justify-between items-center border border-slate-200">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Smart Kandang Monitoring</h1>
                <p class="text-sm text-slate-500">Sistem Pintu Kandang Otomatis & Terjadwal Berbasis IoT</p>
            </div>
            <div class="mt-4 md:mt-0 flex items-center gap-2 bg-slate-50 px-4 py-2 rounded-full border">
                <span id="status-dot" class="w-3 h-3 rounded-full bg-amber-500 animate-pulse"></span>
                <span id="mqtt-status" class="text-xs font-semibold text-slate-600">Menghubungkan MQTT...</span>
            </div>
        </div>

        <!-- Kartu Status Utama -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <div class="bg-white p-5 rounded-xl shadow-sm border border-slate-200">
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Status Pintu</p>
                <p id="val-status" class="text-2xl font-extrabold mt-2 {{ ($latest->status_pintu ?? '') == 'TERBUKA' ? 'text-emerald-600' : 'text-rose-600' }}">
                    {{ $latest->status_pintu ?? 'TERTUTUP' }}
                </p>
            </div>

            <div class="bg-white p-5 rounded-xl shadow-sm border border-slate-200">
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Sudut Servo</p>
                <p id="val-sudut" class="text-2xl font-extrabold text-indigo-600 mt-2">
                    {{ $latest->pintu_sudut ?? 0 }}°
                </p>
            </div>

            <div class="bg-white p-5 rounded-xl shadow-sm border border-slate-200">
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Jarak Sensor</p>
                <p id="val-jarak" class="text-2xl font-extrabold text-amber-600 mt-2">
                    {{ $latest->jarak_sensor ?? 0 }} cm
                </p>
            </div>

            <div class="bg-white p-5 rounded-xl shadow-sm border border-slate-200">
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Keamanan Area</p>
                <p id="val-kondisi" class="text-2xl font-extrabold text-teal-600 mt-2">
                    {{ $latest->kondisi_hewan ?? 'AMAN' }}
                </p>
            </div>
        </div>

        <!-- Panel Kontrol Manual & Pengaturan Jadwal RTC -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
            <!-- Kontrol Manual -->
            <div class="bg-white p-6 rounded-xl shadow-sm border border-slate-200">
                <h2 class="text-base font-bold text-slate-800 mb-4">Kontrol Manual Pintu Kandang</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <button onclick="kirimPerintah('BUKA')" class="bg-emerald-600 hover:bg-emerald-700 active:scale-[0.99] text-white font-bold py-3.5 px-6 rounded-lg shadow transition flex items-center justify-center gap-2">
                        <span>BUKA PINTU (90°)</span>
                    </button>
                    <button onclick="kirimPerintah('TUTUP')" class="bg-rose-600 hover:bg-rose-700 active:scale-[0.99] text-white font-bold py-3.5 px-6 rounded-lg shadow transition flex items-center justify-center gap-2">
                        <span>TUTUP PINTU (0°)</span>
                    </button>
                </div>
            </div>

            <!-- Setting Time Jadwal RTC -->
            <div class="bg-white p-6 rounded-xl shadow-sm border border-slate-200">
                <h2 class="text-base font-bold text-slate-800 mb-4">Pengaturan Jadwal Otomatis (RTC)</h2>
                <form id="form-jadwal" class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                    <div>
                        <label class="block text-xs font-semibold text-slate-500 mb-1">Jam Buka</label>
                        <input type="time" id="waktu_buka" value="{{ $jadwal->waktu_buka }}" required
                            class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm font-semibold focus:outline-none focus:border-indigo-500">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-500 mb-1">Jam Tutup</label>
                        <input type="time" id="waktu_tutup" value="{{ $jadwal->waktu_tutup }}" required
                            class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm font-semibold focus:outline-none focus:border-indigo-500">
                    </div>
                    <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 active:scale-[0.99] text-white font-bold py-2.5 px-4 rounded-lg shadow text-sm transition">
                        Simpan Jadwal
                    </button>
                </form>
            </div>
        </div>

        <!-- Tabel Riwayat Database MySQL -->
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="p-6 border-b border-slate-200 flex justify-between items-center">
                <h2 class="text-base font-bold text-slate-800">Laporan & Riwayat Aktivitas Pintu</h2>
                <button onclick="location.reload()" class="text-xs bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold px-3 py-1.5 rounded-md transition">
                    Refresh Tabel
                </button>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50 text-slate-500 text-xs uppercase border-b border-slate-200">
                            <th class="py-3 px-6">Waktu</th>
                            <th class="py-3 px-6">Status Pintu</th>
                            <th class="py-3 px-6">Sudut</th>
                            <th class="py-3 px-6">Jarak</th>
                            <th class="py-3 px-6">Kondisi</th>
                            <th class="py-3 px-6">Pemicu</th>
                        </tr>
                    </thead>
                    <tbody id="tabel-log-body" class="divide-y divide-slate-100 text-sm">
                        @forelse($logs as $log)
                        <tr class="hover:bg-slate-50">
                            <td class="py-3 px-6 text-slate-600">{{ $log->created_at->format('d M Y, H:i:s') }}</td>
                            <td class="py-3 px-6 font-bold {{ $log->status_pintu == 'TERBUKA' ? 'text-emerald-600' : 'text-rose-600' }}">
                                {{ $log->status_pintu }}
                            </td>
                            <td class="py-3 px-6">{{ $log->pintu_sudut }}°</td>
                            <td class="py-3 px-6">{{ $log->jarak_sensor }} cm</td>
                            <td class="py-3 px-6">
                                <span class="px-2.5 py-1 text-xs font-semibold rounded-full {{ $log->kondisi_hewan == 'AMAN' ? 'bg-teal-100 text-teal-700' : 'bg-amber-100 text-amber-700' }}">
                                    {{ $log->kondisi_hewan }}
                                </span>
                            </td>
                            <td class="py-3 px-6">
                                @if($log->pemicu == 'JADWAL_RTC')
                                    <span class="px-2.5 py-1 text-xs font-bold rounded-full bg-indigo-100 text-indigo-700">JADWAL RTC</span>
                                @else
                                    <span class="px-2.5 py-1 text-xs font-mono rounded-full bg-slate-100 text-slate-600">{{ $log->pemicu }}</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr id="row-kosong">
                            <td colspan="6" class="py-8 text-center text-slate-400">Belum ada data log. Coba klik tombol Buka/Tutup atau atur jadwal RTC!</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        const client = new Paho.MQTT.Client("broker.hivemq.com", 8884, "WebKandang-" + Math.floor(Math.random() * 10000));

        client.connect({
            onSuccess: () => {
                document.getElementById('mqtt-status').innerText = "MQTT Broker Terhubung";
                document.getElementById('status-dot').className = "w-3 h-3 rounded-full bg-emerald-500";
                client.subscribe("polindra/kandang/pintu/status");
            },
            onFailure: () => {
                document.getElementById('mqtt-status').innerText = "Mode Offline / Lokal";
                document.getElementById('status-dot').className = "w-3 h-3 rounded-full bg-rose-500";
            },
            useSSL: true
        });

        // 1. Terima Status Real-time & Laporan Otomatis dari ESP32-C6
        client.onMessageArrived = (message) => {
            if (message.destinationName === "polindra/kandang/pintu/status") {
                const data = JSON.parse(message.payloadString);

                // Update Kartu Atas
                const elStatus = document.getElementById('val-status');
                elStatus.innerText = data.status_pintu;
                elStatus.className = "text-2xl font-extrabold mt-2 " + (data.status_pintu === 'TERBUKA' ? 'text-emerald-600' : 'text-rose-600');
                document.getElementById('val-sudut').innerText = data.pintu_sudut + "°";
                document.getElementById('val-jarak').innerText = (data.jarak_sensor ?? 45.0) + " cm";
                document.getElementById('val-kondisi').innerText = data.kondisi_hewan ?? "AMAN";

                // Jika pemicunya dari JADWAL_RTC, simpan laporan otomatis ke database & munculkan di tabel
                if (data.pemicu === "JADWAL_RTC") {
                    fetch("{{ route('kandang.log') }}", {
                        method: "POST",
                        headers: {
                            "Content-Type": "application/json",
                            "Accept": "application/json",
                            "X-CSRF-TOKEN": csrfToken
                        },
                        body: JSON.stringify(data)
                    })
                    .then(res => res.json())
                    .then(() => {
                        tambahBarisLaporan(data);
                    });
                }
            }
        };

        function tambahBarisLaporan(data) {
            const rowKosong = document.getElementById('row-kosong');
            if (rowKosong) rowKosong.remove();

            const tbody = document.getElementById('tabel-log-body');
            const now = new Date();
            const waktuFormat = now.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }) + ', ' + now.toTimeString().split(' ')[0];
            const warnaStatus = data.status_pintu === 'TERBUKA' ? 'text-emerald-600' : 'text-rose-600';

            const rowBaru = `
                <tr class="bg-indigo-50/60 transition">
                    <td class="py-3 px-6 text-slate-600">${waktuFormat}</td>
                    <td class="py-3 px-6 font-bold ${warnaStatus}">${data.status_pintu}</td>
                    <td class="py-3 px-6">${data.pintu_sudut}°</td>
                    <td class="py-3 px-6">${data.jarak_sensor ?? 45.0} cm</td>
                    <td class="py-3 px-6">
                        <span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-teal-100 text-teal-700">
                            ${data.kondisi_hewan ?? 'AMAN'}
                        </span>
                    </td>
                    <td class="py-3 px-6">
                        <span class="px-2.5 py-1 text-xs font-bold rounded-full bg-indigo-100 text-indigo-700">JADWAL RTC</span>
                    </td>
                </tr>
            `;
            tbody.insertAdjacentHTML('afterbegin', rowBaru);
        }

        // 2. Simpan Jadwal & Kirim ke ESP32-C6 via MQTT
        document.getElementById('form-jadwal').addEventListener('submit', function(e) {
            e.preventDefault();
            const waktuBuka = document.getElementById('waktu_buka').value;
            const waktuTutup = document.getElementById('waktu_tutup').value;
            const [jamBuka, menitBuka] = waktuBuka.split(':').map(Number);
            const [jamTutup, menitTutup] = waktuTutup.split(':').map(Number);

            if (client.isConnected()) {
                const payload = JSON.stringify({
                    jam_buka: jamBuka,
                    menit_buka: menitBuka,
                    jam_tutup: jamTutup,
                    menit_tutup: menitTutup
                });
                const msg = new Paho.MQTT.Message(payload);
                msg.destinationName = "polindra/kandang/pintu/jadwal";
                msg.retained = true; // Agar jika ESP32 baru nyala langsung dapat jadwal terbaru
                client.send(msg);
            }

            fetch("{{ route('kandang.jadwal') }}", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "Accept": "application/json",
                    "X-CSRF-TOKEN": csrfToken
                },
                body: JSON.stringify({ waktu_buka: waktuBuka, waktu_tutup: waktuTutup })
            })
            .then(res => res.json())
            .then(data => alert(data.message));
        });

        // 3. Tombol Kontrol Manual
        function kirimPerintah(cmd) {
            if (client.isConnected()) {
                const message = new Paho.MQTT.Message(cmd);
                message.destinationName = "polindra/kandang/pintu/kontrol";
                client.send(message);
            }

            fetch("{{ route('kandang.kontrol') }}", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "Accept": "application/json",
                    "X-CSRF-TOKEN": csrfToken
                },
                body: JSON.stringify({ perintah: cmd })
            })
            .then(res => res.json())
            .then(() => location.reload());
        }
    </script>
</body>
</html>
