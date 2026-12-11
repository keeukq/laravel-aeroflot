<?php

namespace App\Http\Controllers;

use App\Models\Plane;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;

class PlaneCommentController extends Controller
{
    public function store(Request $request, Plane $plane): RedirectResponse
    {
        Gate::authorize('view', $plane);

        $validator = Validator::make($request->all(), [
            'body' => ['required', 'string', 'max:1000'],
        ], [
            'body.required' => 'Введите текст комментария.',
            'body.string' => 'Комментарий должен быть текстом.',
            'body.max' => 'Комментарий может содержать до 1000 символов.',
        ]);

        $destination = redirect()->route('planes.show', $plane)->withFragment('comments');

        if ($validator->fails()) {
            return $destination->withErrors($validator)->withInput($request->only('body'));
        }

        $comment = $plane->comments()->make($validator->validated());
        $comment->user()->associate($request->user());
        $comment->save();

        return $destination->with('status', 'Комментарий добавлен.');
    }
}
