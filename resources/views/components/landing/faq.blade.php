@php
    $questions = [
        [
            'question' => 'Apakah mengisi kuesioner memengaruhi nilai atau kelulusan saya?',
            'answer' => 'Tidak seharusnya. Kuesioner digunakan untuk mengevaluasi pelaksanaan kegiatan, bukan untuk menilai Anda. Berikan jawaban yang jujur sesuai pengalaman.',
        ],
        [
            'question' => 'Siapa yang bisa melihat jawaban saya?',
            'answer' => 'Jawaban yang dijanjikan rahasia tidak dapat dilihat per individu oleh pengawas maupun penyelenggara. Petugas hanya melihat jumlah respons untuk memantau partisipasi.',
        ],
        [
            'question' => 'Bisakah saya mengisi dari ponsel?',
            'answer' => 'Bisa. Tampilan portal menyesuaikan layar ponsel, tablet, maupun komputer, sehingga Anda dapat mengisi dari perangkat yang paling nyaman.',
        ],
        [
            'question' => 'Apakah saya perlu mendaftar?',
            'answer' => 'Tidak perlu jika akun PPSDM LKPP Anda sudah terhubung. Cukup masuk dengan email yang sama, lalu buat password saat pertama kali masuk. Pilihan mendaftar baru muncul bila email Anda tidak ditemukan.',
        ],
        [
            'question' => 'Saya tidak melihat kuesioner yang seharusnya diisi.',
            'answer' => 'Pastikan akun Anda sudah disetujui, kegiatan telah dibuka, dan Anda masuk dengan akun yang sesuai dengan penugasan. Jika masih belum muncul, hubungi pengelola kegiatan.',
        ],
        [
            'question' => 'Apakah jawaban yang sudah dikirim bisa diubah?',
            'answer' => 'Kebijakan perubahan jawaban mengikuti ketentuan penyelenggara. Periksa kembali jawaban sebelum mengirim, dan hubungi pengelola kegiatan bila perlu koreksi.',
        ],
    ];
@endphp

<section class="landing-faq landing-shell" id="faq" data-faq>
    <div class="faq-intro">
        <span class="landing-eyebrow">Pertanyaan umum</span>
        <h2>Ragu sebelum mulai? <em>Ini jawabannya.</em></h2>
        <p>Hal-hal yang paling sering ditanyakan sebelum mengisi kuesioner pertama.</p>
        <div class="faq-help">
            <span class="faq-help-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M9.6 9.3a2.5 2.5 0 0 1 4.8 1c0 1.7-2.4 2.2-2.4 3.7"/><path d="M12 17.2h.01"/></svg></span>
            <span><strong>Belum menemukan jawaban?</strong><small>Setelah masuk, buka menu Bantuan untuk mengirim laporan atau saran.</small></span>
        </div>
    </div>

    <div class="faq-list-landing" data-faq-list>
        @foreach($questions as $item)
            <details class="faq-item" name="landing-faq" style="--i:{{ $loop->index }}" @if($loop->first) open @endif>
                <summary>
                    <span class="faq-index" aria-hidden="true">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                    <span class="faq-question">{{ $item['question'] }}</span>
                    <span class="faq-toggle" aria-hidden="true"><i></i><i></i></span>
                </summary>
                <div class="faq-answer"><p>{{ $item['answer'] }}</p></div>
            </details>
        @endforeach
    </div>
</section>
