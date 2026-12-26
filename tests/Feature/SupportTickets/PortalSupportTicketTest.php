<?php

declare(strict_types=1);

use App\Enums\Support\SupportTicketArea;
use App\Enums\Support\SupportTicketCategory;
use App\Enums\Support\SupportTicketStatus;
use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Role::findOrCreate('peserta', 'web');
    $this->participant = User::create([
        'name' => 'Peserta Pelapor',
        'email' => 'pelapor@example.com',
        'password' => 'Password123!',
        'account_status' => 'approved',
    ]);
    $this->participant->forceFill(['terms_accepted_at' => now()])->save();
    $this->participant->assignRole('peserta');
});

it('stores a report for the signed-in user and shows it on the help tab', function (SupportTicketCategory $category): void {
    $this->actingAs($this->participant)
        ->post(route('portal.support.store'), [
            'category' => $category->value,
            'subject' => 'Judul laporan saya',
            'message' => 'Penjelasan laporan yang cukup panjang.',
            'status' => 'resolved',
            'admin_response' => 'Tanggapan palsu',
        ])
        ->assertRedirect(route('home', ['tab' => 'bantuan']));

    $ticket = SupportTicket::query()->sole();
    expect($ticket->user_id)->toBe($this->participant->id)
        ->and($ticket->category)->toBe($category)
        ->and($ticket->status)->toBe(SupportTicketStatus::New)
        ->and($ticket->admin_response)->toBeNull();

    $this->get(route('home', ['tab' => 'bantuan']))
        ->assertOk()
        ->assertSee('Judul laporan saya')
        ->assertDontSee('https://wa.me/', false)
        ->assertDontSee('Apakah jawaban yang sudah dikirim bisa diubah?');
})->with(SupportTicketCategory::cases());

it('shows the admin response only to the reporter', function (): void {
    $otherUser = User::create(['name' => 'Peserta Lain', 'email' => 'lain@example.com', 'password' => 'Password123!']);
    SupportTicket::factory()->for($this->participant)->create(['subject' => 'Laporan milik saya', 'admin_response' => 'Sudah kami perbaiki.']);
    SupportTicket::factory()->for($otherUser)->create(['subject' => 'Laporan orang lain']);

    $this->actingAs($this->participant)
        ->get(route('home', ['tab' => 'bantuan']))
        ->assertSee('Laporan milik saya')
        ->assertSee('Sudah kami perbaiki.')
        ->assertDontSee('Laporan orang lain');
});

it('keeps only the extra details that belong to the chosen category', function (SupportTicketCategory $category, array $expectedDetails): void {
    $this->actingAs($this->participant)
        ->withHeader('User-Agent', 'Peramban Uji')
        ->post(route('portal.support.store'), [
            'category' => $category->value,
            'area' => 'survey_filling',
            'subject' => 'Judul laporan',
            'message' => 'Penjelasan laporan yang cukup panjang.',
            'details' => ['tried' => 'Dicoba', 'steps' => 'Langkah', 'expected' => '', 'benefit' => 'Manfaat', 'asing' => 'x'],
        ])
        ->assertSessionHasNoErrors();

    $ticket = SupportTicket::query()->sole();
    expect($ticket->details)->toEqual($expectedDetails)
        ->and($ticket->area)->toBe(SupportTicketArea::SurveyFilling);
})->with([
    'problem' => [SupportTicketCategory::Problem, ['tried' => 'Dicoba']],
    'bug' => [SupportTicketCategory::Bug, ['steps' => 'Langkah', 'browser' => 'Peramban Uji']],
    'innovation' => [SupportTicketCategory::Innovation, ['benefit' => 'Manfaat']],
]);

it('restores the chosen category and its fields after a validation error', function (): void {
    $this->actingAs($this->participant)
        ->from(route('home', ['tab' => 'bantuan']))
        ->followingRedirects()
        ->post(route('portal.support.store'), [
            'category' => 'bug',
            'subject' => 'Judul bug',
            'message' => 'pendek',
            'details' => ['steps' => 'Langkah yang sudah ditulis'],
        ])
        ->assertSee('Penjelasan laporan minimal 10 karakter.')
        ->assertSee('Contoh: Tombol Kirim tidak merespons di ponsel')
        ->assertSee('Langkah yang sudah ditulis');
});

it('rejects invalid reports', function (): void {
    $this->actingAs($this->participant)
        ->post(route('portal.support.store'), ['category' => 'lainnya', 'subject' => '', 'message' => 'pendek'])
        ->assertSessionHasErrorsIn('support', ['category', 'subject', 'message']);

    expect(SupportTicket::query()->count())->toBe(0);
});

it('requires signing in to send a report', function (): void {
    $this->postJson(route('portal.support.store'))->assertUnauthorized();
});
