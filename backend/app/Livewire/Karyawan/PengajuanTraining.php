<?php

namespace App\Livewire\Karyawan;

use App\Models\Room;
use App\Models\TrainingRequest;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class PengajuanTraining extends Component
{
    use WithPagination;

    public string $filterStatus = '';
    public string $search = '';

    // Detail Modal Properties
    public ?int $selectedId = null;
    public ?TrainingRequest $selectedRequest = null;

    // Form Properties
    public bool $modalOpen = false;
    public string $title = '';
    public string $email = '';
    public string $kind = 'training'; // 'training' | 'room'
    public string $type = 'internal'; // 'internal' | 'external'
    public ?string $estimated_budget = null;
    public ?int $room_id = null;
    public string $start_time = '';
    public string $end_time = '';
    public string $reason = '';
    public string $objective = '';
    public string $description = '';

    public function mount(): void
    {
        if (request()->routeIs('karyawan.training.create')) {
            $this->bukaModal();
        }
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedFilterStatus(): void
    {
        $this->resetPage();
    }

    protected function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'kind' => ['required', 'in:training,room'],
            'type' => ['required', 'in:internal,external'],
            'estimated_budget' => [
                $this->kind === 'training' && $this->type === 'external' ? 'required' : 'nullable',
                'nullable',
                'numeric',
                'min:0',
            ],
            'room_id' => ['nullable', 'exists:rooms,id'],
            'start_time' => ['required', 'date'],
            'end_time' => ['required', 'date', 'after:start_time'],
            'reason' => ['required', 'string', 'min:5'],
            'objective' => ['required', 'string', 'min:5'],
            'description' => ['nullable', 'string'],
        ];
    }

    public function bukaModal(): void
    {
        $this->reset(['title', 'reason', 'objective', 'description', 'room_id', 'start_time', 'end_time', 'estimated_budget']);
        $this->email = Auth::guard('karyawan')->user()?->email ?? '';
        $this->kind = 'training';
        $this->type = 'internal';
        $this->modalOpen = true;
    }

    public function tutupModal(): void
    {
        $this->modalOpen = false;
        $this->resetValidation();
    }

    public function lihatDetail(int $id): void
    {
        $karyawan = Auth::guard('karyawan')->user();
        if (! $karyawan) {
            return;
        }

        $this->selectedRequest = TrainingRequest::with(['room', 'reviewer'])
            ->where('karyawan_id', $karyawan->id)
            ->find($id);

        if ($this->selectedRequest) {
            $this->selectedId = $id;
        }
    }

    public function tutupDetail(): void
    {
        $this->selectedId = null;
        $this->selectedRequest = null;
    }

    public function simpan(): void
    {
        if ($this->estimated_budget !== null && $this->estimated_budget !== '') {
            $digits = preg_replace('/[^\d]/', '', (string) $this->estimated_budget);
            $this->estimated_budget = $digits !== '' ? $digits : null;
        }

        $this->validate();

        $karyawan = Auth::guard('karyawan')->user();
        if (! $karyawan) {
            return;
        }

        $start = Carbon::parse($this->start_time);
        $end = Carbon::parse($this->end_time);

        // Atomic check bentrok ruangan jika ruangan dipilih
        if ($this->room_id) {
            $bentrok = TrainingRequest::query()
                ->inRoom($this->room_id)
                ->blocking()
                ->overlapping($start, $end)
                ->exists();

            if ($bentrok) {
                $this->addError('room_id', __('Ruangan ini sudah dipesan/terpakai pada rentang waktu yang dipilih.'));
                return;
            }
        }

        TrainingRequest::create([
            'title' => $this->title,
            'email' => $this->email,
            'kind' => $this->kind,
            'type' => $this->type,
            'estimated_budget' => ($this->kind === 'training' && $this->type === 'external' && $this->estimated_budget !== null && $this->estimated_budget !== '')
                ? (float) $this->estimated_budget
                : null,
            'room_id' => $this->room_id,
            'start_time' => $start,
            'end_time' => $end,
            'reason' => $this->reason,
            'objective' => $this->objective,
            'description' => $this->description,
            'karyawan_id' => $karyawan->id,
            'status' => TrainingRequest::STATUS_PENDING,
        ]);

        $this->modalOpen = false;
        session()->flash('success', __('Pengajuan pelatihan berhasil dikirim dan menunggu persetujuan HRD.'));
    }

    public function render()
    {
        $karyawan = Auth::guard('karyawan')->user();

        $baseQuery = TrainingRequest::where('karyawan_id', $karyawan ? $karyawan->id : 0);

        $counts = [
            'all' => (clone $baseQuery)->count(),
            'pending' => (clone $baseQuery)->where('status', TrainingRequest::STATUS_PENDING)->count(),
            'approved' => (clone $baseQuery)->where('status', TrainingRequest::STATUS_APPROVED)->count(),
            'rejected' => (clone $baseQuery)->where('status', TrainingRequest::STATUS_REJECTED)->count(),
        ];

        $requests = TrainingRequest::with('room')
            ->where('karyawan_id', $karyawan ? $karyawan->id : 0)
            ->when($this->filterStatus !== '', fn ($q) => $q->where('status', $this->filterStatus))
            ->when($this->search !== '', function ($q) {
                $term = '%' . trim($this->search) . '%';
                $q->where(function ($sub) use ($term) {
                    $sub->where('title', 'like', $term)
                        ->orWhere('reason', 'like', $term)
                        ->orWhere('objective', 'like', $term)
                        ->orWhereHas('room', fn ($rq) => $rq->where('name', 'like', $term));
                });
            })
            ->latest()
            ->paginate(10);

        $rooms = Room::where('is_active', true)->orderBy('name')->get();

        return view('livewire.karyawan.pengajuan-training', [
            'requests' => $requests,
            'rooms' => $rooms,
            'counts' => $counts,
        ])->layout('layouts.layouts-karyawan', [
            'title' => __('Pengajuan Training Karyawan'),
        ]);
    }
}
