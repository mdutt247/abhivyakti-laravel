<?php

namespace App\Http\Controllers;

use App\Models\PostRevision;
use Illuminate\Http\Request;

class PostRevisionController extends Controller
{
    public function restore(Request $request, PostRevision $revision)
    {
        $this->authorize('update', $revision->post);
        $revision->post->update($revision->snapshot);

        return back()->with('success', 'Revision restored.');
    }
}
