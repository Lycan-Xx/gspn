<?php

namespace App\Http\Controllers;

use App\Models\MemberProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * Serves private member files to administrators only.
 */
class AdminFileController extends Controller
{
    public function memberPhoto(Request $request, MemberProfile $profile): Response
    {
        abort_unless($request->user()?->isAdmin() && $request->user()->isActive(), 403);

        $disk = Storage::disk(config('gspn.files_disk'));
        abort_unless($profile->photo_path && $disk->exists($profile->photo_path), 404);

        return $disk->response($profile->photo_path, null, ['Cache-Control' => 'private, max-age=600']);
    }
}
