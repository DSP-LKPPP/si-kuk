{{-- Draf awal: isi perlu ditinjau dan disetujui bagian hukum / pengelola data LKPP sebelum dipakai resmi. --}}
<x-legal.layout
    title="Syarat & Ketentuan"
    eyebrow="Aturan penggunaan"
    lead="Ketentuan ini mengatur penggunaan Kuesioner LKPP, platform untuk mengisi kuesioner evaluasi Uji Kompetensi Pengadaan Barang/Jasa Pemerintah. Mohon dibaca sebelum membuat akun atau mengisi kuesioner."
    :last-updated="$lastUpdated"
    :sections="[
        'tentang-layanan' => 'Tentang layanan',
        'persetujuan' => 'Persetujuan atas ketentuan',
        'akun' => 'Akun dan pendaftaran',
        'pengisian' => 'Pengisian kuesioner',
        'larangan' => 'Hal yang tidak diperbolehkan',
        'penangguhan' => 'Penangguhan dan penonaktifan akun',
        'hak-cipta' => 'Hak atas konten',
        'tanggung-jawab' => 'Batasan tanggung jawab',
        'perubahan' => 'Perubahan ketentuan',
        'hukum' => 'Hukum yang berlaku',
        'kontak' => 'Hubungi kami',
    ]"
>
    <section id="tentang-layanan">
        <h2>Tentang layanan</h2>
        <p>Kuesioner LKPP adalah platform yang dikelola oleh Direktorat Sertifikasi Profesi Pengadaan Barang/Jasa, Lembaga Kebijakan Pengadaan Barang/Jasa Pemerintah (LKPP). Platform ini digunakan untuk mengumpulkan masukan dari peserta, pengawas, dan pihak terkait atas penyelenggaraan Uji Kompetensi PBJP, sebagai bahan evaluasi dan perbaikan layanan.</p>
    </section>

    <section id="persetujuan">
        <h2>Persetujuan atas ketentuan</h2>
        <p>Dengan membuat akun, masuk dengan akun Google, atau menggunakan platform ini, Anda menyatakan telah membaca, memahami, dan menyetujui Syarat &amp; Ketentuan ini serta <a href="{{ route('legal.privacy') }}">Kebijakan Privasi</a>. Persetujuan diminta satu kali, yaitu saat mendaftar atau saat pertama kali masuk, dan waktu persetujuan dicatat oleh sistem.</p>
        <p>Jika Anda tidak menyetujui ketentuan ini, mohon untuk tidak menggunakan platform.</p>
    </section>

    <section id="akun">
        <h2>Akun dan pendaftaran</h2>
        <ul>
            <li>Data yang Anda isi saat mendaftar harus benar, terkini, dan milik Anda sendiri. Gunakan nama sesuai identitas resmi.</li>
            <li>Satu akun hanya untuk satu orang dan tidak boleh dipinjamkan atau digunakan bersama.</li>
            <li>Anda bertanggung jawab menjaga kerahasiaan password dan seluruh aktivitas yang dilakukan melalui akun Anda.</li>
            <li>Akun yang didaftarkan melalui halaman pendaftaran otomatis menjadi akun <strong>Peserta</strong>. Peran lain (misalnya pengawas) diberikan oleh admin sesuai penugasan.</li>
            <li>Segera hubungi kami bila Anda menduga akun Anda digunakan oleh orang lain.</li>
        </ul>
    </section>

    <section id="pengisian">
        <h2>Pengisian kuesioner</h2>
        <ul>
            <li>Isilah kuesioner secara jujur dan objektif berdasarkan pengalaman Anda sendiri.</li>
            <li>Kuesioner hanya dapat diisi selama periode kegiatan yang ditetapkan penyelenggara dan hanya untuk kegiatan tempat Anda terdaftar.</li>
            <li>Jawaban yang sudah dikirim dapat dikunci sesuai pengaturan kegiatan, sehingga mohon periksa kembali sebelum mengirim.</li>
            <li>Masukan Anda tidak memengaruhi hasil Uji Kompetensi Anda.</li>
        </ul>
        <p class="legal-callout">Jawaban yang dijanjikan bersifat rahasia tidak ditampilkan secara individual kepada pengawas maupun penyelenggara kegiatan. Rincian perlakuan data dijelaskan di <a href="{{ route('legal.privacy') }}">Kebijakan Privasi</a>.</p>
    </section>

    <section id="larangan">
        <h2>Hal yang tidak diperbolehkan</h2>
        <p>Saat menggunakan platform, Anda tidak diperbolehkan:</p>
        <ul>
            <li>mendaftar dengan identitas palsu atau atas nama orang lain;</li>
            <li>mengisi kuesioner atas nama orang lain atau mengirim jawaban secara berulang untuk memanipulasi hasil;</li>
            <li>memuat kata-kata kasar, SARA, ancaman, atau data pribadi orang lain di kolom isian;</li>
            <li>mencoba mengakses data, akun, atau bagian sistem yang bukan hak Anda;</li>
            <li>mengganggu kinerja sistem, misalnya dengan pengiriman otomatis, <em>scraping</em>, atau menyebarkan kode berbahaya.</li>
        </ul>
    </section>

    <section id="penangguhan">
        <h2>Penangguhan dan penonaktifan akun</h2>
        <p>Pengelola dapat menangguhkan, menolak, atau menonaktifkan akun yang melanggar ketentuan ini, terindikasi menggunakan data tidak benar, atau membahayakan keamanan sistem. Jawaban yang terbukti hasil manipulasi dapat dikecualikan dari pengolahan hasil evaluasi.</p>
    </section>

    <section id="hak-cipta">
        <h2>Hak atas konten</h2>
        <p>Seluruh isi platform, termasuk butir pertanyaan, tampilan, dan laporan, merupakan milik LKPP dan hanya boleh digunakan untuk keperluan pengisian kuesioner. Anda tidak diperkenankan menyalin atau menyebarluaskan butir kuesioner tanpa izin.</p>
        <p>Dengan mengirim jawaban, Anda memberikan izin kepada LKPP untuk mengolah jawaban tersebut sebagai bahan evaluasi, sesuai <a href="{{ route('legal.privacy') }}">Kebijakan Privasi</a>.</p>
    </section>

    <section id="tanggung-jawab">
        <h2>Batasan tanggung jawab</h2>
        <p>Kami berupaya menjaga platform tetap tersedia dan aman, namun layanan dapat terganggu sementara karena pemeliharaan, gangguan jaringan, atau hal di luar kendali kami. Kami akan berupaya memberi informasi atau perpanjangan waktu pengisian bila gangguan berdampak pada kegiatan Anda.</p>
    </section>

    <section id="perubahan">
        <h2>Perubahan ketentuan</h2>
        <p>Ketentuan ini dapat diperbarui sewaktu-waktu. Tanggal pembaruan terakhir selalu tercantum di bagian atas halaman ini. Bila perubahan bersifat penting, kami akan meminta persetujuan Anda kembali saat masuk.</p>
    </section>

    <section id="hukum">
        <h2>Hukum yang berlaku</h2>
        <p>Ketentuan ini tunduk pada peraturan perundang-undangan Republik Indonesia, termasuk Undang-Undang Nomor 27 Tahun 2022 tentang Pelindungan Data Pribadi.</p>
    </section>

    <section id="kontak">
        <h2>Hubungi kami</h2>
        <p>Pertanyaan tentang ketentuan ini dapat disampaikan melalui helpdesk WhatsApp Direktorat Sertifikasi Profesi PBJ di <a href="https://wa.me/{{ config('services.support.whatsapp_number') }}" target="_blank" rel="noopener">{{ config('services.support.whatsapp_display') }}</a>.</p>
    </section>
</x-legal.layout>
