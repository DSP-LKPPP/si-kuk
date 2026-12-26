<?php

declare(strict_types=1);

use App\Enums\Support\SupportTicketStatus;
use App\Filament\Resources\SupportTickets\Pages\ManageSupportTickets;
use App\Filament\Resources\SupportTickets\SupportTicketResource;
use App\Models\SupportTicket;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

function createSupportPanelUser(string $role): User
{
    Role::findOrCreate($role, 'web');
    $user = User::create([
        'name' => 'Pengguna '.$role,
        'email' => $role.'@example.com',
        'password' => 'Password123!',
        'account_status' => 'approved',
    ]);
    $user->assignRole($role);

    return $user;
}

it('lets admins respond to a report', function (string $role): void {
    $admin = createSupportPanelUser($role);
    $ticket = SupportTicket::factory()->create();

    $this->actingAs($admin)->get(SupportTicketResource::getUrl())->assertOk()->assertSee('Laporan Pengguna');

    Livewire::actingAs($admin)
        ->test(ManageSupportTickets::class)
        ->assertCanSeeTableRecords([$ticket])
        ->callAction(TestAction::make('edit')->table($ticket), [
            'status' => SupportTicketStatus::Resolved->value,
            'admin_response' => 'Sudah kami perbaiki.',
        ])
        ->assertHasNoFormErrors();

    expect($ticket->refresh()->status)->toBe(SupportTicketStatus::Resolved)
        ->and($ticket->admin_response)->toBe('Sudah kami perbaiki.')
        ->and($ticket->handled_by)->toBe($admin->id)
        ->and($ticket->handled_at)->not->toBeNull();
})->with(['admin', 'super_admin']);

it('shows the extra details of a bug report to admins', function (): void {
    $ticket = SupportTicket::factory()->create(['category' => 'bug', 'area' => 'survey', 'details' => ['steps' => 'Buka menu lalu tekan Kirim', 'browser' => 'Peramban Uji']]);

    Livewire::actingAs(createSupportPanelUser('admin'))
        ->test(ManageSupportTickets::class)
        ->mountAction(TestAction::make('edit')->table($ticket))
        ->assertMountedActionModalSee(['Langkah sampai bug muncul', 'Buka menu lalu tekan Kirim', 'Peramban Uji', 'Daftar survei'])
        ->assertMountedActionModalDontSee('Manfaatnya untuk siapa?');
});

it('filters reports by status', function (): void {
    $newTicket = SupportTicket::factory()->create();
    $resolvedTicket = SupportTicket::factory()->create(['status' => SupportTicketStatus::Resolved]);

    Livewire::actingAs(createSupportPanelUser('admin'))
        ->test(ManageSupportTickets::class)
        ->filterTable('status', SupportTicketStatus::New->value)
        ->assertCanSeeTableRecords([$newTicket])
        ->assertCanNotSeeTableRecords([$resolvedTicket]);
});

it('hides reports from other panel roles', function (string $role): void {
    $this->actingAs(createSupportPanelUser($role))
        ->get(SupportTicketResource::getUrl())
        ->assertForbidden();
})->with(['pengelola', 'pimpinan']);
