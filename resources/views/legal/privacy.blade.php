{{-- Draf awal: isi perlu ditinjau dan disetujui bagian hukum / pengelola data LKPP sebelum dipakai resmi. --}}
<x-legal.layout
    title="Kebijakan Privasi"
    eyebrow="Pelindungan data pribadi"
    lead="Kebijakan ini menjelaskan data apa yang kami kumpulkan saat Anda menggunakan Kuesioner LKPP, untuk apa data itu digunakan, siapa yang dapat melihatnya, dan hak Anda atas data tersebut."
    :last-updated="$lastUpdated"
    :sections="[
        'pengelola' => 'Pengelola data',
        'data-dikumpulkan' => 'Data yang kami kumpulkan',
        'tujuan' => 'Tujuan penggunaan data',
        'dasar' => 'Dasar pemrosesan',
        'kerahasiaan' => 'Kerahasiaan jawaban',
        'pembagian' => 'Siapa yang dapat mengakses data',
        'keamanan' => 'Keamanan data',
        'retensi' => 'Lama penyimpanan',
        'hak' => 'Hak Anda',
        'cookie' => 'Cookie dan penyimpanan peramban',
        'perubahan' => 'Perubahan kebijakan',
        'kontak' => 'Hubungi kami',
    ]"
>
    <section id="pengelola">
        <h2>Pengelola data</h2>
        <p>Data pribadi di platform ini dikelola oleh Direktorat Sertifikasi Profesi Pengadaan Barang/Jasa, Lembaga Kebijakan Pengadaan Barang/Jasa Pemerintah (LKPP), sebagai pengendali data pribadi sesuai Undang-Undang Nomor 27 Tahun 2022 tentang Pelindungan Data Pribadi.</p>
    </section>

    <section id="data-dikumpulkan">
        <h2>Data yang kami kumpulkan</h2>
        <ul>
            <li><strong>Data akun:</strong> nama lengkap, alamat email, nomor telepon (opsional), dan password yang disimpan dalam bentuk terenkripsi satu arah (<em>hash</em>), sehingga tidak dapat dibaca siapa pun, termasuk admin.</li>
            <li><strong>Data profil tambahan:</strong> nomor identitas, instansi, dan tanggal lahir, bila Anda melengkapinya atau bila tercantum dalam data peserta kegiatan.</li>
            <li><strong>Data dari Google:</strong> bila Anda masuk dengan Google, kami menerima nama, alamat email, foto profil, dan ID akun Google Anda. Kami tidak menerima password Google Anda.</li>
            <li><strong>Data kegiatan:</strong> kegiatan Uji Kompetensi tempat Anda terdaftar, peran Anda (misalnya peserta atau pengawas), serta catatan kehadiran yang diisi pengawas.</li>
            <li><strong>Jawaban kuesioner:</strong> pilihan jawaban, isian teks, dan waktu pengiriman.</li>
            <li><strong>Data teknis:</strong> waktu masuk terakhir, waktu persetujuan atas ketentuan ini, serta data sesi yang diperlukan agar Anda tetap masuk.</li>
        </ul>
    </section>

    <section id="tujuan">
        <h2>Tujuan penggunaan data</h2>
        <ul>
            <li>Membuat dan mengelola akun Anda, termasuk menghubungkan akun dengan data peserta kegiatan yang sudah terdaftar berdasarkan alamat email.</li>
            <li>Menampilkan kuesioner sesuai kegiatan dan peran Anda.</li>
            <li>Mengolah jawaban menjadi laporan dan indeks evaluasi penyelenggaraan Uji Kompetensi.</li>
            <li>Memantau tingkat partisipasi dan mengirim pengingat tenggat pengisian.</li>
            <li>Menjaga keamanan platform dan mencegah penyalahgunaan.</li>
        </ul>
        <p>Kami tidak menggunakan data Anda untuk iklan dan tidak menjualnya kepada pihak mana pun.</p>
    </section>

    <section id="dasar">
        <h2>Dasar pemrosesan</h2>
        <p>Kami memproses data berdasarkan persetujuan yang Anda berikan saat mendaftar atau pertama kali masuk, serta dalam rangka pelaksanaan tugas LKPP di bidang sertifikasi profesi pengadaan barang/jasa pemerintah.</p>
    </section>

    <section id="kerahasiaan">
        <h2>Kerahasiaan jawaban</h2>
        <ul>
            <li>Jawaban yang dijanjikan bersifat rahasia <strong>tidak ditampilkan secara individual</strong> kepada pengawas maupun penyelenggara kegiatan.</li>
            <li>Petugas kegiatan hanya dapat melihat jumlah respons untuk memantau partisipasi, bukan isi jawaban rahasia.</li>
            <li>Hasil evaluasi disajikan dalam bentuk agregat (rekapitulasi dan indeks), bukan per orang.</li>
            <li>Masukan Anda tidak memengaruhi hasil Uji Kompetensi Anda.</li>
        </ul>
    </section>

    <section id="pembagian">
        <h2>Siapa yang dapat mengakses data</h2>
        <ul>
            <li><strong>Admin dan pengelola platform</strong> di lingkungan LKPP, sesuai peran dan hak akses masing-masing.</li>
            <li><strong>Pimpinan atau pemangku kepentingan</strong> di lingkungan LKPP, hanya untuk laporan dalam bentuk agregat.</li>
            <li><strong>Google</strong>, sebatas proses masuk dengan akun Google yang Anda pilih sendiri.</li>
            <li><strong>Pihak berwenang</strong>, bila diwajibkan oleh peraturan perundang-undangan.</li>
        </ul>
    </section>

    <section id="keamanan">
        <h2>Keamanan data</h2>
        <p>Kami menerapkan langkah keamanan yang wajar, antara lain koneksi terenkripsi (HTTPS), password yang di-<em>hash</em>, pembatasan akses berdasarkan peran, dan pencatatan aktivitas sistem. Tidak ada sistem yang sepenuhnya bebas risiko, sehingga mohon jaga juga kerahasiaan password Anda.</p>
    </section>

    <section id="retensi">
        <h2>Lama penyimpanan</h2>
        <p>Data akun disimpan selama akun Anda aktif. Jawaban kuesioner disimpan selama diperlukan untuk evaluasi dan pelaporan, serta mengikuti ketentuan kearsipan yang berlaku. Data yang tidak lagi diperlukan akan dihapus atau dianonimkan.</p>
    </section>

    <section id="hak">
        <h2>Hak Anda</h2>
        <p>Sesuai Undang-Undang Pelindungan Data Pribadi, Anda berhak untuk:</p>
        <ul>
            <li>mendapatkan informasi tentang pemrosesan data Anda;</li>
            <li>mengakses dan memperbarui data profil Anda;</li>
            <li>meminta koreksi atas data yang tidak akurat;</li>
            <li>meminta penghapusan akun dan data pribadi Anda, dengan memperhatikan kewajiban penyimpanan yang diatur peraturan;</li>
            <li>menarik kembali persetujuan, dengan konsekuensi akun tidak dapat digunakan lagi.</li>
        </ul>
        <p>Permintaan dapat diajukan melalui kontak di bagian akhir halaman ini.</p>
    </section>

    <section id="cookie">
        <h2>Cookie dan penyimpanan peramban</h2>
        <p>Kami hanya menggunakan cookie yang diperlukan agar platform berfungsi, yaitu cookie sesi untuk menjaga Anda tetap masuk, cookie keamanan formulir (CSRF), dan cookie "Ingat saya" bila Anda memilihnya. Pilihan tema terang/gelap disimpan di peramban Anda. Kami tidak menggunakan cookie iklan atau pelacak pihak ketiga.</p>
    </section>

    <section id="perubahan">
        <h2>Perubahan kebijakan</h2>
        <p>Kebijakan ini dapat diperbarui sewaktu-waktu. Tanggal pembaruan terakhir selalu tercantum di bagian atas halaman ini. Bila perubahan bersifat penting, kami akan meminta persetujuan Anda kembali saat masuk.</p>
    </section>

    <section id="kontak">
        <h2>Hubungi kami</h2>
        <p>Pertanyaan atau permintaan terkait data pribadi dapat disampaikan melalui helpdesk WhatsApp Direktorat Sertifikasi Profesi PBJ di <a href="https://wa.me/{{ config('services.support.whatsapp_number') }}" target="_blank" rel="noopener">{{ config('services.support.whatsapp_display') }}</a>.</p>
    </section>
</x-legal.layout>
