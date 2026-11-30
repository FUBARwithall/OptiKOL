<?php

namespace App\Livewire\Personas;

use App\Models\Persona;
use Livewire\Component;
use Livewire\WithPagination;
use Mary\Traits\Toast;

class Index extends Component
{
    use WithPagination, Toast;

    public string $search = '';
    public string $categoryFilter = '';
    public string $statusFilter = '';
    public int $perPage = 10;

    // Modal state
    public bool $showModal = false;
    public bool $isEditing = false;
    public ?string $selectedId = null;

    // Form fields
    public string $name = '';
    public string $category = '';
    public string $description = '';
    public bool $is_active = true;

    // Delete modal
    public bool $showDeleteModal = false;
    public ?string $deletingId = null;
    public ?string $deletingName = null;
    public int $deletingKolCount = 0;

    protected $queryString = [
        'search' => ['except' => ''],
        'categoryFilter' => ['except' => ''],
        'statusFilter' => ['except' => ''],
        'perPage' => ['except' => 10],
    ];

    protected function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'category' => 'nullable|string|max:100',
            'description' => 'nullable|string|max:1000',
            'is_active' => 'boolean',
        ];
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedCategoryFilter(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedPerPage(): void
    {
        $this->resetPage();
    }

    public function openCreateModal(): void
    {
        $this->resetForm();
        $this->isEditing = false;
        $this->showModal = true;
    }

    public function openEditModal(string $id): void
    {
        $persona = Persona::findOrFail($id);
        $this->selectedId = $persona->id;
        $this->name = $persona->name;
        $this->category = $persona->category ?? '';
        $this->description = $persona->description ?? '';
        $this->is_active = (bool) $persona->is_active;

        $this->isEditing = true;
        $this->showModal = true;
    }

    public function save(): void
    {
        $this->validate();

        if ($this->isEditing && $this->selectedId) {
            $persona = Persona::findOrFail($this->selectedId);
            $persona->update([
                'name' => trim($this->name),
                'category' => trim($this->category) ?: null,
                'description' => trim($this->description) ?: null,
                'is_active' => $this->is_active,
            ]);
            $this->success("Persona '{$persona->name}' berhasil diperbarui.");
        } else {
            Persona::create([
                'name' => trim($this->name),
                'category' => trim($this->category) ?: null,
                'description' => trim($this->description) ?: null,
                'is_active' => $this->is_active,
            ]);
            $this->success("Persona baru '{$this->name}' berhasil ditambahkan.");
        }

        $this->showModal = false;
        $this->resetForm();
    }

    public function toggleActive(string $id): void
    {
        $persona = Persona::findOrFail($id);
        $persona->update(['is_active' => !$persona->is_active]);
        $status = $persona->is_active ? 'diaktifkan' : 'dinonaktifkan';
        $this->success("Persona '{$persona->name}' telah {$status}.");
    }

    public function confirmDelete(string $id): void
    {
        $persona = Persona::withCount('kols')->findOrFail($id);
        $this->deletingId = $persona->id;
        $this->deletingName = $persona->name;
        $this->deletingKolCount = $persona->kols_count;
        $this->showDeleteModal = true;
    }

    public function delete(): void
    {
        if ($this->deletingId) {
            $persona = Persona::findOrFail($this->deletingId);
            $name = $persona->name;
            $persona->delete();
            $this->success("Persona '{$name}' berhasil dihapus.");
        }

        $this->showDeleteModal = false;
        $this->deletingId = null;
        $this->deletingName = null;
    }

    private function resetForm(): void
    {
        $this->reset(['name', 'category', 'description', 'is_active', 'selectedId']);
        $this->is_active = true;
        $this->resetValidation();
    }

    public function render()
    {
        $query = Persona::query()->withCount('kols');

        if (!empty($this->search)) {
            $searchTerm = '%' . trim($this->search) . '%';
            $query->where(function ($q) use ($searchTerm) {
                $q->where('name', 'like', $searchTerm)
                  ->orWhere('category', 'like', $searchTerm)
                  ->orWhere('description', 'like', $searchTerm);
            });
        }

        if (!empty($this->categoryFilter)) {
            $query->where('category', $this->categoryFilter);
        }

        if ($this->statusFilter !== '') {
            $query->where('is_active', (bool) $this->statusFilter);
        }

        $personas = $query->latest()->paginate($this->perPage);

        // Stats
        $totalCount = Persona::count();
        $activeCount = Persona::where('is_active', true)->count();
        $categories = Persona::whereNotNull('category')->distinct()->pluck('category')->filter()->values();

        return view('livewire.personas.index', [
            'personas' => $personas,
            'totalCount' => $totalCount,
            'activeCount' => $activeCount,
            'categories' => $categories,
        ])->layout('layouts.app');
    }
}

