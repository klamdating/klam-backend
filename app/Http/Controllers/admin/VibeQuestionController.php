<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\VibeQuestion;
use Illuminate\Http\Request;

class VibeQuestionController extends Controller
{
    public function index(Request $request)
    {
        $questions = VibeQuestion::query()
            ->when($request->search, function ($query, $search) {
                $query->where('question_text', 'like', "%{$search}%");
            })
            ->orderBy('updated_at', 'desc')
            ->get();

        return view('admin.vibe_questions.index', compact('questions'));
    }

    public function update(Request $request, VibeQuestion $question)
    {
        $request->validate([
            'question_text' => 'required|string|max:255',
        ]);

        $question->update($request->only('question_text'));

        return redirect()->back()->with('success', 'Question updated successfully.');
    }
}
