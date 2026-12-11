<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\CategoryBudget;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        $type = 'todo';
        $categories = Category::query()
            ->todo()
            ->withCount('todos')
            ->orderBy('name')
            ->get();

        return view('categories.index', compact('categories', 'type'));
    }

    public function habitIndex(): View
    {
        $type = 'habit';
        $categories = Category::query()
            ->habit()
            ->withCount('habits')
            ->orderBy('name')
            ->get();

        return view('categories.index', compact('categories', 'type'));
    }

    public function financeIndex(Request $request): View
    {
        $type = $request->string('type', 'expense')->toString();
        if (! in_array($type, ['expense', 'income'], true)) {
            $type = 'expense';
        }

        $categories = Category::query()
            ->where('type', $type)
            ->with('budget')
            ->withCount('transactions')
            ->orderBy('name')
            ->get();

        return view('categories.index', compact('categories', 'type'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'type' => ['required', 'in:todo,habit,expense,income'],
            'color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'monthly_limit' => ['nullable', 'integer', 'min:0'],
        ]);

        $category = Category::query()->create([
            'name' => $data['name'],
            'type' => $data['type'],
            'color' => $data['color'],
            'exclude_from_budget' => $data['type'] === 'expense' && $request->boolean('exclude_from_budget'),
        ]);

        if ($data['type'] === 'expense' && isset($data['monthly_limit']) && (int) $data['monthly_limit'] > 0) {
            CategoryBudget::query()->updateOrCreate(
                ['category_id' => $category->id],
                ['monthly_limit' => (int) $data['monthly_limit']]
            );
        }

        return back()->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'monthly_limit' => ['nullable', 'integer', 'min:0'],
        ]);

        $category->update([
            'name' => $data['name'],
            'color' => $data['color'],
            'exclude_from_budget' => $category->type === 'expense'
                ? $request->boolean('exclude_from_budget')
                : false,
        ]);

        if ($category->type === 'expense' && $request->has('monthly_limit')) {
            $limit = (int) ($data['monthly_limit'] ?? 0);
            if ($limit > 0) {
                CategoryBudget::query()->updateOrCreate(
                    ['category_id' => $category->id],
                    ['monthly_limit' => $limit]
                );
            } else {
                $category->budget()->delete();
            }
        }

        return back()->with('success', 'Kategori berhasil diperbarui.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        $category->delete();

        return back()->with('success', 'Kategori dihapus. Data terkait tetap aman.');
    }
}
