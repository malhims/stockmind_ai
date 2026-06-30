<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public function index()
    {
        $categories = Category::orderBy('nama_kategori')
            ->get();

        return view('categories.index', [
            'title' => 'Kategori Barang',
            'categories' => $categories,
        ]);
    }

    public function create()
    {
        return view('categories.create', [
            'title' => 'Tambah Kategori',
        ]);
    }

    public function store(Request $request)
    {
        $validatedData = $request->validate([
            'nama_kategori' => [
                'required',
                'string',
                'max:100',
                'unique:categories,nama_kategori',
            ],

            'deskripsi' => [
                'nullable',
                'string',
                'max:1000',
            ],

            'status' => [
                'required',
                'boolean',
            ],
        ], [
            'nama_kategori.required' =>
            'Nama kategori wajib diisi.',

            'nama_kategori.unique' =>
            'Nama kategori sudah digunakan.',

            'nama_kategori.max' =>
            'Nama kategori maksimal 100 karakter.',

            'deskripsi.max' =>
            'Deskripsi maksimal 1000 karakter.',

            'status.required' =>
            'Status kategori wajib dipilih.',
        ]);

        Category::create($validatedData);

        return redirect()
            ->route('categories.index')
            ->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function edit(Category $category)
    {
        return view('categories.edit', [
            'title' => 'Edit Kategori',
            'category' => $category,
        ]);
    }

    public function update(
        Request $request,
        Category $category
    ) {
        $validatedData = $request->validate([
            'nama_kategori' => [
                'required',
                'string',
                'max:100',

                Rule::unique(
                    'categories',
                    'nama_kategori'
                )->ignore($category->id),
            ],

            'deskripsi' => [
                'nullable',
                'string',
                'max:1000',
            ],

            'status' => [
                'required',
                'boolean',
            ],
        ], [
            'nama_kategori.required' =>
            'Nama kategori wajib diisi.',

            'nama_kategori.unique' =>
            'Nama kategori sudah digunakan.',

            'nama_kategori.max' =>
            'Nama kategori maksimal 100 karakter.',

            'deskripsi.max' =>
            'Deskripsi maksimal 1000 karakter.',

            'status.required' =>
            'Status kategori wajib dipilih.',
        ]);

        $category->update($validatedData);

        return redirect()
            ->route('categories.index')
            ->with('success', 'Kategori berhasil diperbarui.');
    }

    public function destroy(Category $category)
    {
        if ($category->products()->exists()) {
            return redirect()
                ->route('categories.index')
                ->with(
                    'error',
                    'Kategori tidak dapat dihapus karena masih digunakan oleh data barang.'
                );
        }

        $category->delete();

        return redirect()
            ->route('categories.index')
            ->with('success', 'Kategori berhasil dihapus.');
    }
}
