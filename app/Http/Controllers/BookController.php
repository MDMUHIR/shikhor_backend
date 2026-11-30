<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class BookController extends Controller
{
    private const WITH = ['category', 'images'];

    /** Public catalogue: active books only. */
    public function index(Request $request)
    {
        $query = Product::books()->with(self::WITH)->where('status', 'active');
        $this->applyFilters($query, $request);

        $books = $query->paginate(min(48, max(1, (int) $request->query('per_page', 12))))->withQueryString();

        return $this->success('Books retrieved successfully', $books);
    }

    public function show($identifier)
    {
        $query = Product::books()->with(self::WITH)->where('status', 'active');
        $book = is_numeric($identifier) ? $query->find($identifier) : $query->where('slug', $identifier)->first();

        if (! $book) {
            return $this->bookNotFound();
        }

        return $this->success('Book retrieved successfully', $book);
    }

    /** Authors list for the public filter. */
    public function authors()
    {
        $authors = Product::books()->where('status', 'active')->whereNotNull('author')->where('author', '!=', '')
            ->distinct()->orderBy('author')->pluck('author');

        return $this->success('Authors retrieved successfully', $authors);
    }

    public function adminIndex(Request $request)
    {
        $query = Product::books()->with(self::WITH);
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        $this->applyFilters($query, $request);

        return $this->success('Books retrieved successfully', $query->paginate(min(100, max(1, (int) $request->query('per_page', 20))))->withQueryString());
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['slug'] = $data['slug'] ?? $this->uniqueSlug($data['name']);

        $book = Product::create($data + ['type' => 'book']);
        $this->saveCover($book, $request);

        return $this->success('Book added successfully', $book->load(self::WITH));
    }

    public function update(Request $request)
    {
        $this->validate($request, ['book_id' => 'required|integer']);
        $book = Product::books()->find($request->book_id);
        if (! $book) {
            return $this->bookNotFound();
        }

        $data = $this->validated($request, $book->id);
        $data['slug'] = $data['slug'] ?? $book->slug;
        $book->update($data);
        $this->saveCover($book, $request);

        return $this->success('Book updated successfully', $book->fresh(self::WITH));
    }

    public function destroy($id)
    {
        $book = Product::books()->with('images')->find($id);
        if (! $book) {
            return $this->bookNotFound();
        }

        foreach ($book->images as $image) {
            @unlink(public_path($image->url));
            $image->delete();
        }
        $book->delete();

        return $this->success('Book deleted successfully');
    }

    private function bookNotFound()
    {
        return response()->json(['status' => false, 'message' => 'Book not found', 'data' => []], 404);
    }

    private function validated(Request $request, ?int $ignoreId = null): array
    {
        if ($request->has('slug') && $request->slug === '') {
            $request->merge(['slug' => null]);
        }

        $this->validate($request, [
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:products,slug'.($ignoreId ? ','.$ignoreId : ''),
            'author' => 'required|string|max:255',
            'publisher' => 'nullable|string|max:255',
            'isbn' => 'nullable|string|max:40',
            'language' => 'nullable|string|max:40',
            'edition' => 'nullable|string|max:60',
            'pages' => 'nullable|integer|min:1|max:20000',
            'description' => 'nullable|string',
            'short_description' => 'nullable|string|max:500',
            'price' => 'required|numeric|min:0',
            'offer_price' => 'nullable|numeric|min:0|lte:price',
            'stock' => 'nullable|integer|min:0',
            'category_id' => 'nullable|exists:categories,id',
            'status' => 'nullable|in:active,draft,discontinued',
            'cover' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:4096',
        ]);

        return [
            'name' => $request->name,
            'slug' => $request->slug,
            'author' => $request->author,
            'publisher' => $request->publisher,
            'isbn' => $request->isbn,
            'language' => $request->language,
            'edition' => $request->edition,
            'pages' => $request->pages,
            'description' => $request->description ?? '',
            'short_description' => $request->short_description ?? '',
            'price' => $request->price,
            'offer_price' => $request->offer_price,
            'stock' => $request->stock ?? 0,
            'category_id' => $request->category_id,
            'status' => $request->status ?? 'active',
        ];
    }

    private function saveCover(Product $book, Request $request): void
    {
        if (! $request->hasFile('cover')) {
            return;
        }

        foreach ($book->images as $old) {
            @unlink(public_path($old->url));
            $old->delete();
        }

        $file = $request->file('cover');
        $name = time().'-'.uniqid().'.'.$file->extension();
        $file->move(public_path('images'), $name);
        ProductImage::create(['product_id' => $book->id, 'url' => 'images/'.$name, 'is_featured' => true]);
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'book';
        $slug = $base;
        $i = 2;
        while (Product::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    private function applyFilters($query, Request $request): void
    {
        $term = trim((string) ($request->query('search') ?? $request->query('q')));
        if ($term !== '') {
            $like = '%'.$term.'%';
            $query->where(fn ($q) => $q->where('name', 'like', $like)
                ->orWhere('author', 'like', $like)
                ->orWhere('publisher', 'like', $like)
                ->orWhere('isbn', 'like', $like));
        }
        if ($request->filled('author')) {
            $query->where('author', $request->author);
        }
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }
        if ($request->filled('language')) {
            $query->where('language', $request->language);
        }
        if ($request->boolean('in_stock')) {
            $query->where('stock', '>', 0);
        }

        match ($request->query('sort', 'latest')) {
            'price_asc' => $query->orderByRaw('COALESCE(offer_price, price) asc'),
            'price_desc' => $query->orderByRaw('COALESCE(offer_price, price) desc'),
            'title' => $query->orderBy('name'),
            default => $query->latest('id'),
        };
    }
}
