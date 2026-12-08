<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreApplicantRequest;
use App\Models\Applicant;
use Illuminate\Http\JsonResponse;

class ApplicantController extends Controller
{
    public function index(): JsonResponse
    {
        $applicants = Applicant::query()
            ->latest('id')
            ->paginate(20);

        return response()->json($applicants);
    }

    public function store(StoreApplicantRequest $request): JsonResponse
    {
        $applicant = Applicant::create($request->validated());

        return response()->json([
            'data' => $applicant,
        ], 201);
    }
}
