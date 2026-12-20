<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AiConsultation;
use App\Support\FishoAnalysis;
use Illuminate\Http\Request;

class AiConsultationController extends Controller
{
    public function analyze(Request $request, FishoAnalysis $analysis)
    {
        $request->validate(['image' => 'required|image|mimes:jpeg,png,jpg|max:15360']);
        $image = $request->file('image');
        $path = $analysis->upload($image);
        $consultation = AiConsultation::create([
            'user_id' => $request->user()->getKey(),
            'image_path' => $path,
        ] + $analysis->analyze($image));

        return response()->json(['success' => true, 'message' => 'Analisa AI berhasil!', 'data' => $consultation]);
    }
}