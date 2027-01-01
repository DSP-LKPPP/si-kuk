@php
    $page = $getLivewire();
    $requests = $page->getPendingRequests();
    $loginCodes = resolve(\App\Services\LoginCodeService::class);
@endphp

<div>
@if ($requests->isNotEmpty())
    <section class="kuk-requests" aria-label="Permintaan kode">
        <h2>Menunggu kode <span>{{ $requests->count() }}</span></h2>
        <ul>
            @foreach ($requests as $codeRequest)
                @php($denialReason = $loginCodes->denialReason($codeRequest->user, auth()->user()))
                <li wire:key="code-request-{{ $codeRequest->getKey() }}">
                    <div class="kuk-code-who">
                        <strong>{{ $codeRequest->user->name ?? 'Pendaftar baru' }}</strong>
                        <span>{{ $codeRequest->email }}</span>
                    </div>
                    <dl>
                        <div><dt>Telepon terdaftar</dt><dd>{{ $codeRequest->user?->phone ?: '—' }}</dd></div>
                        <div><dt>Diminta</dt><dd>Pukul {{ $codeRequest->created_at->format('H:i') }}</dd></div>
                    </dl>
                    <div class="kuk-request-actions">
                        @if ($denialReason === null)
                            {{ ($page->issueForRequestAction)(['request' => $codeRequest->getKey()]) }}
                        @else
                            <p class="kuk-code-note">{{ $denialReason }}</p>
                        @endif
                        {{ ($page->rejectRequestAction)(['request' => $codeRequest->getKey()]) }}
                    </div>
                </li>
            @endforeach
        </ul>
    </section>
@endif
</div>
