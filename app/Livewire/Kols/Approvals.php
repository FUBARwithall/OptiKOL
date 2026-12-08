<?php

namespace App\Livewire\Kols;

use App\Models\Kol;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Mary\Traits\Toast;

class Approvals extends Component
{
    use WithPagination, Toast;

    public bool $compact = false;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: 'pending')]
    public string $statusFilter = 'pending';

    // Approve modal
    public bool $showApproveModal = false;
    public ?string $approvingUserId = null;
    public string $approvingUserName = '';
    public string $approvingUserEmail = '';
    public string $approveRole = 'kol_specialist';
    public string $approveKolId = '';

    // Reject modal
    public bool $showRejectModal = false;
    public ?string $rejectingUserId = null;
    public string $rejectingUserName = '';
    public string $rejectionReason = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    protected function ensureAdmin(): void
    {
        abort_unless(Auth::user()?->role === 'admin' && Auth::user()?->isApproved(), 403);
    }

    public function openApproveModal(string $userId): void
    {
        $this->ensureAdmin();

        $user = User::findOrFail($userId);

        $this->approvingUserId = $user->id;
        $this->approvingUserName = $user->name;
        $this->approvingUserEmail = $user->email;
        $this->approveRole = in_array($user->role, ['kol_specialist', 'kol', 'admin'], true) ? $user->role : 'kol_specialist';

        $matchedKol = Kol::where('email', $user->email)
            ->where(function ($q) use ($user) {
                $q->whereNull('user_id')->orWhere('user_id', $user->id);
            })
            ->first();
        $this->approveKolId = $matchedKol?->id ?? '';
        $this->showApproveModal = true;
    }

    public function confirmApprove(): void
    {
        $this->ensureAdmin();

        $this->validate([
            'approveRole' => 'required|in:kol_specialist,kol,admin',
            'approveKolId' => 'nullable|uuid|exists:kols,id',
        ]);

        if (! $this->approvingUserId) {
            return;
        }

        $user = User::findOrFail($this->approvingUserId);

        DB::transaction(function () use ($user) {
            $user->update([
                'role' => $this->approveRole,
                'approval_status' => 'approved',
                'approved_by' => Auth::id(),
                'approved_at' => now(),
                'rejection_reason' => null,
            ]);

            if ($this->approveRole === 'kol' && $this->approveKolId !== '') {
                $kol = Kol::where('id', $this->approveKolId)
                    ->where(function ($q) use ($user) {
                        $q->whereNull('user_id')->orWhere('user_id', $user->id);
                    })
                    ->first();

                if ($kol) {
                    $kolUpdates = ['user_id' => $user->id];
                    if (blank($user->avatar_path) && filled($kol->avatar_path)) {
                        $user->update(['avatar_path' => $kol->avatar_path]);
                        $kolUpdates['avatar_path'] = null;
                    }
                    $kol->update($kolUpdates);
                }
            }
        });

        $this->showApproveModal = false;
        $this->success("Akun {$user->name} disetujui sebagai " . strtoupper(str_replace('_', ' ', $this->approveRole)) . '.');
        $this->reset(['approvingUserId', 'approvingUserName', 'approvingUserEmail', 'approveKolId']);
    }

    public function openRejectModal(string $userId): void
    {
        $this->ensureAdmin();

        if ($userId === Auth::id()) {
            $this->error('Anda tidak dapat menolak akun Anda sendiri.');
            return;
        }

        $user = User::findOrFail($userId);
        $this->rejectingUserId = $user->id;
        $this->rejectingUserName = $user->name;
        $this->rejectionReason = '';
        $this->showRejectModal = true;
    }

    public function confirmReject(): void
    {
        $this->ensureAdmin();

        if (! $this->rejectingUserId) {
            return;
        }

        if ($this->rejectingUserId === Auth::id()) {
            $this->error('Anda tidak dapat menolak akun Anda sendiri.');
            $this->showRejectModal = false;
            return;
        }

        $this->validate([
            'rejectionReason' => 'nullable|string|max:255',
        ]);

        $user = User::findOrFail($this->rejectingUserId);
        $user->update([
            'approval_status' => 'rejected',
            'approved_by' => Auth::id(),
            'approved_at' => now(),
            'rejection_reason' => trim($this->rejectionReason) ?: null,
        ]);

        $this->showRejectModal = false;
        $this->warning("Akun {$user->name} ditolak.");
        $this->reset(['rejectingUserId', 'rejectingUserName', 'rejectionReason']);
    }

    public function render()
    {
        $users = User::query()
            ->where('approval_status', 'pending')
            ->when($this->search !== '', function ($q) {
                $term = '%' . mb_strtolower(trim($this->search)) . '%';
                $q->where(function ($sub) use ($term) {
                    $sub->whereRaw('LOWER(name) LIKE ?', [$term])
                        ->orWhereRaw('LOWER(email) LIKE ?', [$term]);
                });
            })
            ->latest()
            ->paginate(12);

        $availableKols = Kol::query()
            ->where(function ($q) {
                $q->whereNull('user_id');
                if ($this->approvingUserId) {
                    $q->orWhere('user_id', $this->approvingUserId);
                }
            })
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        $view = view('livewire.kols.approvals', [
            'users' => $users,
            'pendingCount' => $users->total(),
            'availableKols' => $availableKols,
        ]);

        return $this->compact ? $view : $view->layout('layouts.app');
    }
}
