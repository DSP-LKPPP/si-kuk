<form method="GET" action="{{ url()->current() }}" class="report-filters">
    <div class="filter-heading">
        <div>
            <strong>Filter laporan</strong>
            <span>Sesuaikan data Google Form ini yang ingin dianalisis (dapat memilih lebih dari satu program{{ $this->isNonLevelOneReport() ? ' dan skema' : '' }}).</span>
        </div>
        <a href="{{ url()->current() }}" class="reset-filter">Reset filter</a>
    </div>
    <div class="filter-fields">
        <label>
            <span>{{ $this->isNonLevelOneReport() ? 'Lokasi ujian' : 'Mode ujian' }}</span>
            <select name="mode">
                <option value="all" @selected($mode === 'all')>{{ $this->isNonLevelOneReport() ? 'Semua lokasi' : 'Semua mode' }}</option>
                <option value="online" @selected($mode === 'online')>Online</option>
                <option value="ujian_daerah" @selected($mode === 'ujian_daerah')>{{ $this->isNonLevelOneReport() ? 'Offline' : 'Ujian Daerah (Onsite)' }}</option>
            </select>
        </label>

        {{-- Level tetap per laporan (satu Google Form) --}}
        <div class="filter-fixed-level">
            <span class="filter-field-label">Level kuesioner</span>
            <span class="filter-fixed-value" title="{{ $this->getLevelLabel() }}">{{ $this->getLevelLabel() }}</span>
        </div>

        @if($this->isNonLevelOneReport())
        {{-- Dropdown Checkbox Skema Uji Kompetensi (Non Level 1) --}}
        <div class="filter-dropdown-wrap" x-data="{
            open: false,
            selected: @js(array_values($skemas)),
            get label() {
                if (this.selected.length === 0) return 'Semua skema';
                if (this.selected.length === 1) return this.selected[0];
                return this.selected.length + ' skema terpilih';
            },
            selectAll() {
                this.selected = @js(array_values($skemaOptions));
            },
            clearAll() {
                this.selected = [];
            }
        }" @click.outside="open = false" @keydown.escape.window="open = false">
            <span class="filter-field-label">Skema uji kompetensi</span>
            <button type="button" class="filter-dropdown-trigger" @click="open = !open" :aria-expanded="open" :title="label" title="{{ $this->getSkemaLabel() }}">
                <span class="filter-trigger-text" x-text="label">{{ $this->getSkemaLabel() }}</span>
                <span class="filter-count-badge" x-show="selected.length > 0" x-text="selected.length" @if(count($skemas) === 0) x-cloak style="display: none;" @endif>{{ count($skemas) }}</span>
                <x-filament::icon icon="heroicon-m-chevron-down" class="h-4 w-4 filter-chevron" ::class="open ? 'rotate-180' : ''" />
            </button>
            <div class="filter-dropdown-panel" x-show="open" x-transition.origin.top x-cloak style="display: none;">
                <div class="filter-panel-header">
                    <span class="panel-counter" x-text="selected.length + ' dipilih'">{{ count($skemas) }} dipilih</span>
                    <div class="panel-quick-actions">
                        <button type="button" class="quick-btn" @click="selectAll()">Pilih semua</button>
                        <span class="divider">·</span>
                        <button type="button" class="quick-btn" @click="clearAll()">Batal</button>
                    </div>
                </div>
                <div class="filter-options-list">
                    @forelse($skemaOptions as $skemaOption)
                        <label class="filter-option-item" title="{{ $skemaOption }}">
                            <input type="checkbox" name="skema[]" value="{{ $skemaOption }}" x-model="selected" class="filter-checkbox" />
                            <span class="filter-option-name">{{ $skemaOption }}</span>
                        </label>
                    @empty
                        <div class="filter-option-empty">Belum ada data skema.</div>
                    @endforelse
                </div>
            </div>
        </div>
        @endif

        {{-- Dropdown Checkbox Program / Pelaksana --}}
        <div class="filter-dropdown-wrap" x-data="{
            open: false,
            search: '',
            selected: @js(array_values(array_map('strval', $programIds))),
            labels: @js($programOptions),
            get label() {
                if (this.selected.length === 0) return 'Semua program';
                if (this.selected.length === 1) return this.labels[this.selected[0]] || '1 program terpilih';
                return this.selected.length + ' program terpilih';
            },
            selectAll() {
                this.selected = Object.keys(this.labels).map(String);
            },
            clearAll() {
                this.selected = [];
            }
        }" @click.outside="open = false" @keydown.escape.window="open = false">
            <span class="filter-field-label">Program / pelaksana</span>
            <button type="button" class="filter-dropdown-trigger" @click="open = !open" :aria-expanded="open" :title="label" title="{{ $this->getProgramLabel() }}">
                <span class="filter-trigger-text" x-text="label">{{ $this->getProgramLabel() }}</span>
                <span class="filter-count-badge" x-show="selected.length > 0" x-text="selected.length" @if(count($programIds) === 0) x-cloak style="display: none;" @endif>{{ count($programIds) }}</span>
                <x-filament::icon icon="heroicon-m-chevron-down" class="h-4 w-4 filter-chevron" ::class="open ? 'rotate-180' : ''" />
            </button>
            <div class="filter-dropdown-panel" x-show="open" x-transition.origin.top x-cloak style="display: none;">
                @if(count($programOptions) > 6)
                    <div class="filter-panel-search">
                        <input type="text" x-model="search" placeholder="Cari program / pelaksana..." class="filter-search-input" />
                    </div>
                @endif
                <div class="filter-panel-header">
                    <span class="panel-counter" x-text="selected.length + ' dipilih'">{{ count($programIds) }} dipilih</span>
                    <div class="panel-quick-actions">
                        <button type="button" class="quick-btn" @click="selectAll()">Pilih semua</button>
                        <span class="divider">·</span>
                        <button type="button" class="quick-btn" @click="clearAll()">Batal</button>
                    </div>
                </div>
                <div class="filter-options-list">
                    @forelse($programOptions as $id => $name)
                        <label class="filter-option-item" title="{{ $name }}" x-show="!search || '{{ strtolower(addslashes($name)) }}'.includes(search.toLowerCase())">
                            <input type="checkbox" name="programs[]" value="{{ $id }}" x-model="selected" class="filter-checkbox" />
                            <span class="filter-option-name" title="{{ $name }}">{{ $name }}</span>
                        </label>
                    @empty
                        <div class="filter-option-empty">Tidak ada program yang sesuai.</div>
                    @endforelse
                </div>
            </div>
        </div>

        <label>
            <span>Periode laporan</span>
            <select name="period">
                <option value="7d" @selected($period === '7d')>7 hari terakhir</option>
                <option value="30d" @selected($period === '30d')>30 hari terakhir</option>
                <option value="90d" @selected($period === '90d')>90 hari terakhir</option>
                <option value="12m" @selected($period === '12m')>12 bulan terakhir</option>
                <option value="last_month" @selected($period === 'last_month')>Bulan lalu</option>
                <option value="this_year" @selected($period === 'this_year')>Tahun ini</option>
                <option value="quarter" @selected($period === 'quarter')>Triwulan kalender</option>
                <option value="year" @selected($period === 'year')>Tahunan</option>
                <option value="all" @selected($period === 'all')>Semua periode</option>
                <option value="custom" @selected($period === 'custom' || $startDate || $endDate)>Rentang khusus</option>
            </select>
        </label>
        <label class="calendar-field calendar-year-field" @if(! in_array($period, ['quarter', 'year'], true)) hidden @endif>
            <span>Tahun laporan</span>
            <input type="number" name="year" min="1900" max="{{ now()->year + 1 }}" value="{{ $year }}" inputmode="numeric" @disabled(! in_array($period, ['quarter', 'year'], true)) />
        </label>
        <label class="calendar-field calendar-quarter-field" @if($period !== 'quarter') hidden @endif>
            <span>Triwulan kalender</span>
            <select name="quarter" @disabled($period !== 'quarter')>
                <option value="1" @selected($quarter === 1)>TW 1 · Jan–Mar</option>
                <option value="2" @selected($quarter === 2)>TW 2 · Apr–Jun</option>
                <option value="3" @selected($quarter === 3)>TW 3 · Jul–Sep</option>
                <option value="4" @selected($quarter === 4)>TW 4 · Okt–Des</option>
            </select>
        </label>
        <label class="date-field" @if($period !== 'custom' && ! $startDate && ! $endDate) hidden @endif>
            <span>Dari tanggal</span>
            <input type="date" name="start_date" value="{{ $startDate }}" aria-label="Tanggal mulai" />
        </label>
        <label class="date-field" @if($period !== 'custom' && ! $startDate && ! $endDate) hidden @endif>
            <span>Sampai tanggal</span>
            <input type="date" name="end_date" value="{{ $endDate }}" aria-label="Tanggal akhir" />
        </label>
        <button type="submit" class="apply-filter">
            <x-filament::icon icon="heroicon-o-funnel" class="h-4 w-4" />
            <span>Terapkan filter</span>
        </button>
    </div>
</form>

