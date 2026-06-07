<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\CareerSelectionService;
use Illuminate\Http\Request;

class CareerSelectionController extends Controller
{
    public function __construct(
        private readonly CareerSelectionService $selectionService,
    ) {}

    public function store(Request $request)
    {
        $validated = $request->validate([
            'career_id' => 'required|integer|exists:careers,id',
        ]);

        try {
            $result = $this->selectionService->selectCareer(
                $request->user(),
                $validated['career_id']
            );

            return response()->json([
                'message' => 'Karir berhasil dipilih.',
                'data' => $result,
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'type' => 'https://api.suluh.app/problems/career-not-found',
                'title' => 'Karir Tidak Ditemukan',
                'status' => 404,
                'detail' => 'Karir yang diminta tidak ditemukan atau sudah tidak aktif.',
                'error_code' => 'career_not_found',
            ], 404);
        } catch (\Illuminate\Http\Exceptions\HttpResponseException $e) {
            return response()->json([
                'type' => 'https://api.suluh.app/problems/career-not-recommended',
                'title' => 'Karir Tidak Sesuai Rekomendasi',
                'status' => 422,
                'detail' => 'Karir yang dipilih tidak termasuk dalam rekomendasi hasil asesmen terbaru.',
                'error_code' => 'career_not_recommended',
            ], 422);
        }
    }
}
