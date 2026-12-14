<?php

namespace App\Filament\Pages;

use App\Models\Muhafadzoh\bukuinduk;
use App\Models\Muhafadzoh\DataHafalan;
use App\Models\Muhafadzoh\HafalanSantri;
use App\Models\Muhafadzoh\jurusan;
use App\Models\Muhafadzoh\kelas;
use App\Models\Muhafadzoh\Madin;
use App\Models\Muhafadzoh\TahunAjaran;
use App\Models\Muhafadzoh\unit;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use App\Exports\RekapHafalanTableExport;
use Maatwebsite\Excel\Facades\Excel;

class RekapHafalan extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-check';
    protected static ?string $navigationLabel = 'Hafalan';
    protected static ?string $title = 'Rekapitulasi Hafalan';
    protected static string $view = 'muhafadzoh.filament.pages.rekap-hafalan';
    protected static ?string $navigationGroup = 'Laporan';

    public static function canAccess(): bool
    {
        return auth()->user()?->hasAnyRole(['admin', 'inputer', 'unit']) ?? false;
    }

    public ?array $data = [];

    
    public array $hasilRekap = [];

    
    public array $headerHafalan = [];

    
    public bool $showHasil = false;

    
    public string $filterLabel = '';

    
    public string $jenisPendidikan = '';

    public function mount(): void
    {
        $aktif = TahunAjaran::getAktif();
        $this->form->fill([
            'tahun_ajaran_id' => $aktif?->id,
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->statePath('data')
            ->schema([
                Section::make('Filter Rekap Hafalan')
                    ->description('Pilih filter untuk menampilkan rekapan hafalan santri.')
                    ->icon('heroicon-o-funnel')
                    ->schema([

                        Select::make('tahun_ajaran_id')
                            ->label('Tahun Ajaran')
                            ->options(
                                TahunAjaran::orderByDesc('id')
                                    ->pluck('nama_tahun_ajaran', 'id')
                            )
                            ->searchable()
                            ->preload()
                            ->required()
                            ->columnSpan(1),

                        Select::make('jenis_pendidikan')
                            ->label('Jenis Pendidikan')
                            ->options([
                                'kurikulum' => 'Kurikulum',
                                'madin' => 'Madin',
                            ])
                            ->required()
                            ->live()
                            ->afterStateUpdated(function (Set $set) {
                                
                                $set('unit_id', null);
                                $set('jurusan_id', null);
                                $set('kelas_id', null);
                                $set('bagian', null);
                                $set('madin_mkls', null);
                                $set('madin_mbag', null);
                                $set('madin_tkt', null);
                                $set('madin_jk', null);
                                $this->showHasil = false;
                            })
                            ->columnSpan(1),

                        
                        
                        

                        Select::make('unit_id')
                            ->label('Unit')
                            ->options(
                                unit::orderBy('urut')->pluck('unit', 'id')
                            )
                            ->searchable()
                            ->preload()
                            ->required()
                            ->live()
                            ->afterStateUpdated(function (Set $set) {
                                $set('jurusan_id', null);
                                $set('kelas_id', null);
                                $set('bagian', null);
                                $this->showHasil = false;
                            })
                            ->visible(fn(Get $get) => $get('jenis_pendidikan') === 'kurikulum')
                            ->columnSpan(1),

                        Select::make('jurusan_id')
                            ->label('Jurusan')
                            ->options(function (Get $get) {
                                $unitId = $get('unit_id');
                                if (!$unitId) return [];
                                return jurusan::where('unit', $unitId)
                                    ->where('jurusan', '!=', '-')
                                    ->pluck('jurusan', 'id')
                                    ->toArray();
                            })
                            ->searchable()
                            ->preload()
                            ->visible(function (Get $get) {
                                $unitId = $get('unit_id');
                                if (!$unitId) return false;
                                if ($get('jenis_pendidikan') !== 'kurikulum') return false;
                                return jurusan::where('unit', $unitId)
                                    ->where('jurusan', '!=', '-')
                                    ->exists();
                            })
                            ->columnSpan(1),

                        Select::make('kelas_id')
                            ->label('Kelas')
                            ->options(function (Get $get) {
                                $unitId = $get('unit_id');
                                if (!$unitId) return [];
                                return kelas::where('idunit', $unitId)
                                    ->pluck('nmkls', 'idkls')
                                    ->toArray();
                            })
                            ->searchable()
                            ->preload()
                            ->required()
                            ->visible(fn(Get $get) => $get('jenis_pendidikan') === 'kurikulum' && $get('unit_id'))
                            ->columnSpan(1),

                        Select::make('bagian')
                            ->label('Bagian')
                            ->options(function (Get $get) {
                                $unitId = (int) $get('unit_id');
                                if (!$unitId) return [];

                                
                                if (in_array($unitId, [1, 2, 3, 20, 21])) {
                                    return array_combine(range('A', 'Z'), range('A', 'Z'));
                                }

                                
                                if (in_array($unitId, [4, 5, 6])) {
                                    $nums = range(1, 10);
                                    return array_combine($nums, $nums);
                                }

                                return [];
                            })
                            ->searchable()
                            ->preload()
                            ->visible(function (Get $get) {
                                if ($get('jenis_pendidikan') !== 'kurikulum') return false;
                                $unitId = (int) $get('unit_id');
                                if (!$unitId) return false;
                                
                                return !in_array($unitId, [7, 18, 19, 22]);
                            })
                            ->columnSpan(1),

                        
                        
                        

                        Select::make('madin_mkls')
                            ->label('Kelas Madin')
                            ->options([
                                1 => 'Kelas 1',
                                2 => 'Kelas 2',
                                3 => 'Kelas 3',
                                4 => 'Kelas 4',
                                5 => 'Kelas 5',
                                6 => 'Kelas 6',
                            ])
                            ->required()
                            ->visible(fn(Get $get) => $get('jenis_pendidikan') === 'madin')
                            ->columnSpan(1),

                        Select::make('madin_mbag')
                            ->label('Bagian Madin')
                            ->options(array_combine(range('A', 'Z'), range('A', 'Z')))
                            ->searchable()
                            ->required()
                            ->visible(fn(Get $get) => $get('jenis_pendidikan') === 'madin')
                            ->columnSpan(1),

                        Select::make('madin_tkt')
                            ->label('Jenjang / Tingkat')
                            ->options(
                                Madin::whereNotIn('id', [4, 5, 6]) 
                                    ->pluck('madin', 'id')
                            )
                            ->searchable()
                            ->preload()
                            ->required()
                            ->visible(fn(Get $get) => $get('jenis_pendidikan') === 'madin')
                            ->columnSpan(1),

                        Select::make('madin_jk')
                            ->label('Jenis Kelamin')
                            ->options([
                                1 => 'Putra',
                                2 => 'Putri',
                            ])
                            ->required()
                            ->visible(fn(Get $get) => $get('jenis_pendidikan') === 'madin')
                            ->columnSpan(1),

                    ])
                    ->columns(3),
            ]);
    }

    
    public function cariRekap(): void
    {
        $this->validate();

        $jenis = $this->data['jenis_pendidikan'] ?? null;
        $tahunAjaranId = $this->data['tahun_ajaran_id'] ?? null;

        if (!$jenis || !$tahunAjaranId) {
            Notification::make()
                ->title('Filter belum lengkap')
                ->body('Silakan lengkapi semua filter yang diperlukan.')
                ->danger()
                ->send();
            return;
        }

        $this->jenisPendidikan = $jenis;

        if ($jenis === 'kurikulum') {
            $this->cariRekapKurikulum($tahunAjaranId);
        } else {
            $this->cariRekapMadin($tahunAjaranId);
        }
    }

    
    protected function cariRekapKurikulum(int $tahunAjaranId): void
    {
        $unitId = $this->data['unit_id'] ?? null;
        $kelasId = $this->data['kelas_id'] ?? null;
        $jurusanId = $this->data['jurusan_id'] ?? null;
        $bagian = $this->data['bagian'] ?? null;
        //$jk = $this->data['jk'] ?? null;

        if (!$unitId || !$kelasId) {
            Notification::make()
                ->title('Filter belum lengkap')
                ->body('Unit dan Kelas wajib diisi.')
                ->danger()
                ->send();
            return;
        }

        
        $hafalanQuery = HafalanSantri::where('tahun_ajaran_id', $tahunAjaranId)
            ->where('unit', $unitId)
            ->where('kls', $kelasId);

        $santriIdsFromHafalan = (clone $hafalanQuery)
            ->distinct()
            ->pluck('santri_id')
            ->toArray();

        
        $bukuindukQuery = bukuinduk::with(['Funkelas', 'unitSekolah'])
            ->where('unit', $unitId)
            ->where('kls', $kelasId)
            ->where('deleted', 0);

        if ($jurusanId) {
            $bukuindukQuery->where('jur', $jurusanId);
        }
        if ($bagian) {
            $bukuindukQuery->where('bag', $bagian);
        }

        $santriDariBukuinduk = $bukuindukQuery
            ->whereNotIn('id', $santriIdsFromHafalan)
            ->get();

        
        $santriDariHafalan = bukuinduk::with(['Funkelas', 'unitSekolah'])->whereIn('id', $santriIdsFromHafalan)/*->where('jk', $jk)*/->get();

        
        if ($jurusanId) {
            $santriDariHafalan = $santriDariHafalan->filter(fn($s) => $s->jur == $jurusanId);
        }
        if ($bagian) {
            $santriDariHafalan = $santriDariHafalan->filter(fn($s) => $s->bag == $bagian);
        }

        
        $semuaSantri = $santriDariHafalan->merge($santriDariBukuinduk)->unique('id')->sortBy('nm');

        if ($semuaSantri->isEmpty()) {
            $this->showHasil = true;
            $this->hasilRekap = [];
            $this->headerHafalan = [];
            $this->buildFilterLabel();
            Notification::make()
                ->title('Data tidak ditemukan')
                ->body('Tidak ada santri yang sesuai dengan filter.')
                ->warning()
                ->send();
            return;
        }

        
        $this->buildHeaderAndResult($semuaSantri, $tahunAjaranId);
        $this->buildFilterLabel();
    }

    
    protected function cariRekapMadin(int $tahunAjaranId): void
    {
        $mkls = $this->data['madin_mkls'] ?? null;
        $mbag = $this->data['madin_mbag'] ?? null;
        $tkt = $this->data['madin_tkt'] ?? null;
        $jk = $this->data['madin_jk'] ?? null;

        if (!$mkls || !$mbag || !$tkt || !$jk) {
            Notification::make()
                ->title('Filter belum lengkap')
                ->body('Kelas, Bagian, Tingkat, dan Jenis Kelamin Madin wajib diisi.')
                ->danger()
                ->send();
            return;
        }

        
        $santriDariBukuinduk = bukuinduk::with(['Funkelas', 'unitSekolah'])
            ->where('mkls', $mkls)
            ->where('mbag', $mbag)
            ->where('tkt', $tkt)
            ->where('jk', $jk)
            ->get();

        $santriIdsDariBukuinduk = $santriDariBukuinduk->pluck('id')->toArray();

        
        
        
        
        $santriIdsInSameMklsTkt = bukuinduk::where('mkls', $mkls)
            ->where('tkt', $tkt)
            ->where('jk', $jk)
            ->pluck('id')
            ->toArray();

        $santriIdsFromHafalan = HafalanSantri::where('tahun_ajaran_id', $tahunAjaranId)
            ->where('mkls', $mkls)
            ->where('tkt', $tkt)
            ->whereNotIn('santri_id', $santriIdsInSameMklsTkt)
            ->distinct()
            ->pluck('santri_id')
            ->toArray();

        $santriDariHafalan = bukuinduk::with(['Funkelas', 'unitSekolah'])->whereIn('id', $santriIdsFromHafalan)->where('jk', $jk)->get();

        
        $semuaSantri = $santriDariBukuinduk->merge($santriDariHafalan)->unique('id')->sortBy('nm');

        if ($semuaSantri->isEmpty()) {
            $this->showHasil = true;
            $this->hasilRekap = [];
            $this->headerHafalan = [];
            $this->buildFilterLabel();
            Notification::make()
                ->title('Data tidak ditemukan')
                ->body('Tidak ada santri yang sesuai dengan filter.')
                ->warning()
                ->send();
            return;
        }

        
        $this->buildHeaderAndResult($semuaSantri, $tahunAjaranId);
        $this->buildFilterLabel();
    }

    protected function buildHeaderAndResult($semuaSantri, int $tahunAjaranId): void
    {
        
        $santriIds = $semuaSantri->pluck('id')->toArray();
        
        $hafalanQuery = HafalanSantri::whereIn('santri_id', $santriIds);
        if ($this->jenisPendidikan === 'kurikulum') {
            $hafalanQuery->where('tahun_ajaran_id', '<=', $tahunAjaranId);
        } else {
            $hafalanQuery->where('tahun_ajaran_id', $tahunAjaranId);
        }

        $hafalanTuntas = $hafalanQuery->get()->groupBy('santri_id');

        if ($this->jenisPendidikan === 'madin') {
            
            $maxTkt = (int) ($this->data['madin_tkt'] ?? 1);
            $maxMkls = (int) ($this->data['madin_mkls'] ?? 1);
        } else {
            
            $maxTkt = 1;
            $maxMkls = 1;

            
            foreach ($semuaSantri as $santri) {
                $sTkt = (int) $santri->tkt;
                $sMkls = (int) $santri->mkls;

                if ($sTkt > $maxTkt) {
                    $maxTkt = $sTkt;
                    $maxMkls = $sMkls;
                } elseif ($sTkt === $maxTkt) {
                    if ($sMkls > $maxMkls) {
                        $maxMkls = $sMkls;
                    }
                }
            }

            
            foreach ($hafalanTuntas as $sId => $setorans) {
                foreach ($setorans as $setoran) {
                    $hTkt = (int) $setoran->tkt;
                    $hMkls = (int) $setoran->mkls;

                    if ($hTkt > $maxTkt) {
                        $maxTkt = $hTkt;
                        $maxMkls = $hMkls;
                    } elseif ($hTkt === $maxTkt) {
                        if ($hMkls > $maxMkls) {
                            $maxMkls = $hMkls;
                        }
                    }
                }
            }
        }

        
        $dataHafalanQuery = DataHafalan::query();
        if ($this->jenisPendidikan === 'madin') {
            $dataHafalanQuery->where('tkt', $maxTkt)
                ->where('mkls', $maxMkls);
        } else {
            $dataHafalanQuery->where(function ($query) use ($maxTkt, $maxMkls) {
                $query->where('tkt', '<', $maxTkt)
                    ->orWhere(function ($q) use ($maxTkt, $maxMkls) {
                        $q->where('tkt', $maxTkt)
                            ->where('mkls', '<=', $maxMkls);
                    });
            });
        }
        $dataHafalan = $dataHafalanQuery
            ->orderBy('tkt')
            ->orderBy('mkls')
            ->orderBy('kriteria') 
            ->orderBy('nama_hafalan')
            ->get();

        $this->headerHafalan = $dataHafalan->map(function ($h) {
            $madin = Madin::find($h->tkt);
            return [
                'id' => $h->id,
                'nama_hafalan' => $h->nama_hafalan,
                'kriteria' => $h->kriteria,
                'mkls' => $h->mkls,
                'tkt' => $h->tkt,
                'tkt_label' => $madin?->madin ?? '-',
            ];
        })->toArray();

        
        $madinCache = Madin::pluck('madin', 'id')->toArray();

        
        $this->hasilRekap = $semuaSantri->values()->map(function ($santri) use ($hafalanTuntas, $dataHafalan, $madinCache) {
            $tuntasIds = [];
            if (isset($hafalanTuntas[$santri->id])) {
                $tuntasIds = $hafalanTuntas[$santri->id]->pluck('data_hafalan_id')->map(fn($id) => (int) $id)->toArray();
            }

            $hafalanStatus = [];
            foreach ($dataHafalan as $hafalan) {
                $hafalanStatus[$hafalan->id] = in_array($hafalan->id, $tuntasIds);
            }

            
            $madinLabel = $santri->mkls . ' ' . ($santri->mbag ?? '') . ' ' . ($madinCache[$santri->tkt] ?? '-');

            
            $unitName = $santri->unitSekolah?->unit ?? '';
            $kelasName = $santri->Funkelas?->nmkls ?? '';
            $bagName = $santri->bag ?? '';
            $kurikulumLabel = trim("{$kelasName} {$bagName} {$unitName}");
            if (empty($kurikulumLabel)) {
                $kurikulumLabel = '-';
            }

            return [
                'id' => $santri->id,
                'noin' => $santri->noin,
                'nama' => $santri->nm,
                'tkt' => $santri->tkt,
                'madin_label' => trim($madinLabel),
                'kurikulum_label' => $kurikulumLabel,
                'hafalan' => $hafalanStatus,
            ];
        })->toArray();

        $this->showHasil = true;
    }

    
    protected function buildFilterLabel(): void
    {
        $tahunAjaran = TahunAjaran::find($this->data['tahun_ajaran_id'] ?? 0);
        $jenis = $this->data['jenis_pendidikan'] ?? '';

        $label = ($tahunAjaran?->nama_tahun_ajaran ?? '-');

        if ($jenis === 'kurikulum') {
            $unitModel = unit::find($this->data['unit_id'] ?? 0);
            $kelasModel = kelas::where('idkls', $this->data['kelas_id'] ?? 0)->first();
            $label .= ' | ' . ($unitModel?->unit ?? '-');
            $label .= ' | Kelas ' . ($kelasModel?->nmkls ?? '-');
            if (!empty($this->data['bagian'])) {
                $label .= ' ' . $this->data['bagian'];
            }
            if (!empty($this->data['jurusan_id'])) {
                $jur = jurusan::find($this->data['jurusan_id']);
                $label .= ' | ' . ($jur?->jurusan ?? '');
            }
        } else {
            $madinModel = Madin::find($this->data['madin_tkt'] ?? 0);
            $jkLabel = match ((int) ($this->data['madin_jk'] ?? 0)) {
                1 => 'Putra',
                2 => 'Putri',
                default => '-',
            };
            $label .= ' | ' . ($madinModel?->madin ?? '-');
            $label .= ' | Kelas ' . ($this->data['madin_mkls'] ?? '-');
            $label .= ($this->data['madin_mbag'] ?? '');
            $label .= ' | ' . $jkLabel;
        }

        $this->filterLabel = $label;
    }

    
    public function downloadExcel()
    {
        if (empty($this->hasilRekap)) {
            Notification::make()
                ->title('Tidak ada data')
                ->body('Silakan cari data terlebih dahulu sebelum mengunduh.')
                ->warning()
                ->send();
            return null;
        }

        $filename = 'Rekap_Hafalan_' . str_replace(['/', ' ', '|', '-'], '_', $this->filterLabel) . '.xlsx';

        Notification::make()
            ->title('Mengunduh rekapitulasi...')
            ->success()
            ->send();

        return Excel::download(
            new RekapHafalanTableExport(
                $this->hasilRekap,
                $this->headerHafalan,
                $this->filterLabel,
                $this->jenisPendidikan
            ),
            $filename
        );
    }
}
