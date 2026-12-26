<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\Support\SupportTicketArea;
use App\Enums\Support\SupportTicketCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SupportTicketController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->account_status === 'approved', 403);

        $data = $request->validateWithBag('support', [
            'category' => ['required', Rule::enum(SupportTicketCategory::class)],
            'area' => ['nullable', Rule::enum(SupportTicketArea::class)],
            'subject' => ['required', 'string', 'max:150'],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
            'details' => ['nullable', 'array'],
            'details.*' => ['nullable', 'string', 'max:2000'],
        ], [
            'category.*' => 'Pilih jenis laporan.',
            'area.*' => 'Pilih bagian portal dari daftar.',
            'details.*' => 'Isian tambahan maksimal 2.000 karakter.',
            'subject.required' => 'Judul laporan wajib diisi.',
            'subject.max' => 'Judul laporan maksimal 150 karakter.',
            'message.required' => 'Penjelasan laporan wajib diisi.',
            'message.min' => 'Penjelasan laporan minimal 10 karakter.',
            'message.max' => 'Penjelasan laporan maksimal 5.000 karakter.',
        ]);

        $category = SupportTicketCategory::from($data['category']);
        $details = array_filter(array_intersect_key($data['details'] ?? [], $category->detailFields()), filled(...));

        if ($category === SupportTicketCategory::Bug && filled($request->userAgent())) {
            $details['browser'] = str($request->userAgent())->limit(500, '')->toString();
        }

        $user->supportTickets()->create([...$data, 'details' => $details ?: null]);

        return redirect()
            ->route('home', ['tab' => 'bantuan'])
            ->with('status', 'Laporan Anda sudah terkirim. Pantau tanggapan tim di halaman ini.');
    }
}
