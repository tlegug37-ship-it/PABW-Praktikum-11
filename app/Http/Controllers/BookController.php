<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookRequest;
use App\Http\Requests\UpdateBookRequest;
use App\Models\Book;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BookController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(Book::latest()->get());
    }

    public function store(StoreBookRequest $request): JsonResponse
    {
        $data = $request->safe()->only([
            'judul',
            'penulis',
            'penerbit',
            'tahun_terbit',
            'stok',
        ]);

        if ($request->hasFile('cover')) {
            $data = [...$data, ...$this->storeCover($request->file('cover'))];
        }

        $book = Book::create($data);

        return response()->json($book, 201);
    }

    public function show(string $id): JsonResponse
    {
        $book = $this->findBook((int) $id);

        return response()->json($book);
    }

    public function update(UpdateBookRequest $request, string $id): JsonResponse
    {
        $book = $this->findBook((int) $id);
        $data = $request->safe()->only([
            'judul',
            'penulis',
            'penerbit',
            'tahun_terbit',
            'stok',
        ]);

        if ($request->hasFile('cover')) {
            $this->deleteCover($book);
            $data = [...$data, ...$this->storeCover($request->file('cover'))];
        } elseif ($request->boolean('remove_cover')) {
            $this->deleteCover($book);
            $data = [...$data, 'cover_path' => null, 'cover_name' => null];
        }

        $book->update($data);

        return response()->json($book);
    }

    public function destroy(string $id): JsonResponse
    {
        $book = $this->findBook((int) $id);
        $this->deleteCover($book);
        $book->delete();

        return response()->json(['message' => 'Buku berhasil dihapus']);
    }

    public function cover(string $id): StreamedResponse
    {
        $book = $this->findBook((int) $id);
        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk('local');
        $coverPath = $book->cover_path;
        $coverName = $book->cover_name;

        if (! $coverPath || ! $disk->exists($coverPath)) {
            abort(404, 'Sampul buku tidak ditemukan');
        }

        return $disk->response($coverPath, $coverName, [], 'inline');
    }

    private function findBook(int $id): Book
    {
        $book = Book::find($id);

        if (! $book) {
            abort(404, 'Buku tidak ditemukan');
        }

        return $book;
    }

    private function storeCover(UploadedFile $file): array
    {
        return [
            'cover_path' => $file->store('covers', 'local'),
            'cover_name' => $file->getClientOriginalName(),
        ];
    }

    private function deleteCover(Book $book): void
    {
        if ($book->cover_path) {
            Storage::disk('local')->delete($book->cover_path);
        }
    }
}