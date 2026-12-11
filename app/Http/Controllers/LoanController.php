<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreLoanRequest;
use App\Http\Requests\UpdateLoanRequest;
use App\Models\Book;
use App\Models\Loan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LoanController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $loans = Loan::with(['book', 'user:id,name,email'])
            ->where('user_id', $request->user()->id)
            ->latest()
            ->get();

        return response()->json($loans);
    }

    public function store(StoreLoanRequest $request): JsonResponse
    {
        $data = $request->validated();

        $loan = DB::transaction(function () use ($request, $data) {
            $book = Book::lockForUpdate()->findOrFail($data['book_id']);

            if ($book->stok < 1) {
                abort(422, 'Stok buku tidak mencukupi untuk dipinjam.');
            }

            $book->decrement('stok');

            return $request->user()->loans()->create([
                'book_id' => $book->id,
                'tanggal_pinjam' => $data['tanggal_pinjam'],
                'tanggal_kembali' => $data['tanggal_kembali'] ?? null,
                'status' => $data['status'] ?? 'Dipinjam',
            ]);
        });

        return response()->json($loan->load('book'), 201);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $loan = $this->findOwnedLoan($request, (int) $id);

        return response()->json($loan->load('book'));
    }

    public function update(UpdateLoanRequest $request, string $id): JsonResponse
    {
        $loan = $this->findOwnedLoan($request, (int) $id);
        $data = $request->validated();

        DB::transaction(function () use ($loan, $data) {
            $previousStatus = $loan->status;
            $nextStatus = $data['status'] ?? $previousStatus;

            if ($previousStatus === 'Dipinjam' && $nextStatus === 'Dikembalikan') {
                $loan->book()->increment('stok');
                if (empty($data['tanggal_kembali'])) {
                    $data['tanggal_kembali'] = now()->toDateString();
                }
            } elseif ($previousStatus === 'Dikembalikan' && $nextStatus === 'Dipinjam') {
                $book = Book::lockForUpdate()->findOrFail($loan->book_id);
                if ($book->stok < 1) {
                    abort(422, 'Stok buku tidak tersedia untuk mengubah status kembali menjadi Dipinjam.');
                }
                $book->decrement('stok');
            }

            $loan->update($data);
        });

        return response()->json($loan->fresh()->load('book'));
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $loan = $this->findOwnedLoan($request, (int) $id);

        DB::transaction(function () use ($loan) {
            if ($loan->status === 'Dipinjam') {
                $loan->book()->increment('stok');
            }
            $loan->delete();
        });

        return response()->json(['message' => 'Data peminjaman berhasil dihapus']);
    }

    private function findOwnedLoan(Request $request, int $id): Loan
    {
        $loan = Loan::find($id);

        if (! $loan) {
            abort(404, 'Data peminjaman tidak ditemukan');
        }

        if ($loan->user_id !== $request->user()->id) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses atau mengubah data peminjaman ini');
        }

        return $loan;
    }
}