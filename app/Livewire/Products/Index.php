<?php

namespace App\Livewire\Products;

use App\Models\Product;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Mary\Traits\Toast;

class Index extends Component
{
    use WithPagination, WithFileUploads, Toast;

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
    public string $sku = '';
    public string $price = '';
    public string $description = '';
    public bool $is_active = true;
    public $image = null;
    public ?string $existingImageUrl = null;
    public bool $removeExistingImage = false;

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
            'sku' => 'nullable|string|max:100',
            'price' => 'nullable|numeric|min:0',
            'description' => 'nullable|string|max:1000',
            'is_active' => 'boolean',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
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
        $product = Product::findOrFail($id);
        $this->selectedId = $product->id;
        $this->name = $product->name;
        $this->category = $product->category ?? '';
        $this->sku = $product->sku ?? '';
        $this->price = $product->price !== null ? (string)(int)$product->price : '';
        $this->description = $product->description ?? '';
        $this->is_active = (bool) $product->is_active;
        $this->image = null;
        $this->existingImageUrl = $product->imageUrl();
        $this->removeExistingImage = false;

        $this->isEditing = true;
        $this->showModal = true;
    }

    public function save(): void
    {
        $this->validate();

        $numericPrice = $this->price !== '' ? (float) $this->price : null;

        if ($this->isEditing && $this->selectedId) {
            $product = Product::findOrFail($this->selectedId);
            $imagePath = $product->image_path;

            if ($this->removeExistingImage && $imagePath) {
                if (Storage::disk('public')->exists($imagePath)) {
                    Storage::disk('public')->delete($imagePath);
                }
                $imagePath = null;
            }

            if ($this->image) {
                if ($imagePath && Storage::disk('public')->exists($imagePath)) {
                    Storage::disk('public')->delete($imagePath);
                }
                $imagePath = $this->image->store('products', 'public');
            }

            $product->update([
                'name' => trim($this->name),
                'category' => trim($this->category) ?: null,
                'sku' => trim($this->sku) ?: null,
                'image_path' => $imagePath,
                'price' => $numericPrice,
                'description' => trim($this->description) ?: null,
                'is_active' => $this->is_active,
            ]);
            $this->success("Produk '{$product->name}' berhasil diperbarui.");
        } else {
            $imagePath = $this->image ? $this->image->store('products', 'public') : null;

            Product::create([
                'name' => trim($this->name),
                'category' => trim($this->category) ?: null,
                'sku' => trim($this->sku) ?: null,
                'image_path' => $imagePath,
                'price' => $numericPrice,
                'description' => trim($this->description) ?: null,
                'is_active' => $this->is_active,
            ]);
            $this->success("Produk baru '{$this->name}' berhasil ditambahkan.");
        }

        $this->showModal = false;
        $this->resetForm();
    }

    public function toggleActive(string $id): void
    {
        $product = Product::findOrFail($id);
        $product->update(['is_active' => !$product->is_active]);
        $status = $product->is_active ? 'diaktifkan' : 'dinonaktifkan';
        $this->success("Produk '{$product->name}' telah {$status}.");
    }

    public function confirmDelete(string $id): void
    {
        $product = Product::withCount('kols')->findOrFail($id);
        $this->deletingId = $product->id;
        $this->deletingName = $product->name;
        $this->deletingKolCount = $product->kols_count;
        $this->showDeleteModal = true;
    }

    public function removeImage(): void
    {
        $this->image = null;
        $this->existingImageUrl = null;
        $this->removeExistingImage = true;
    }

    public function delete(): void
    {
        if ($this->deletingId) {
            $product = Product::findOrFail($this->deletingId);
            $name = $product->name;
            if ($product->image_path && Storage::disk('public')->exists($product->image_path)) {
                Storage::disk('public')->delete($product->image_path);
            }
            $product->delete();
            $this->success("Produk '{$name}' berhasil dihapus.");
        }

        $this->showDeleteModal = false;
        $this->deletingId = null;
        $this->deletingName = null;
    }

    private function resetForm(): void
    {
        $this->reset(['name', 'category', 'sku', 'price', 'description', 'is_active', 'selectedId', 'image', 'existingImageUrl', 'removeExistingImage']);
        $this->is_active = true;
        $this->resetValidation();
    }

    public function render()
    {
        $query = Product::query()->withCount('kols');

        if (!empty($this->search)) {
            $searchTerm = '%' . trim($this->search) . '%';
            $query->where(function ($q) use ($searchTerm) {
                $q->where('name', 'like', $searchTerm)
                  ->orWhere('category', 'like', $searchTerm)
                  ->orWhere('sku', 'like', $searchTerm)
                  ->orWhere('description', 'like', $searchTerm);
            });
        }

        if (!empty($this->categoryFilter)) {
            $query->where('category', $this->categoryFilter);
        }

        if ($this->statusFilter !== '') {
            $query->where('is_active', (bool) $this->statusFilter);
        }

        $products = $query->latest()->paginate($this->perPage);

        // Stats
        $totalCount = Product::count();
        $activeCount = Product::where('is_active', true)->count();
        $categories = Product::whereNotNull('category')->distinct()->pluck('category')->filter()->values();

        return view('livewire.products.index', [
            'products' => $products,
            'totalCount' => $totalCount,
            'activeCount' => $activeCount,
            'categories' => $categories,
        ])->layout('layouts.app');
    }
}

