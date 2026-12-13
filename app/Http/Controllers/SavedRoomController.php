<?php

namespace App\Http\Controllers;

use App\Models\Phong;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SavedRoomController extends Controller
{
    public function index(Request $request)
    {
        $phongs = $request->user()->savedRooms()->orderByPivot('created_at', 'desc')->paginate(12);

        return view('rooms.saved', compact('phongs'));
    }

    public function update(Request $request, Phong $phong)
    {
        $request->validate(['luu' => ['required', 'boolean']]);
        $luu = $request->boolean('luu');

        if ($luu) {
            abort_unless($phong->dang_mo_ban, 404);
            DB::table('phong_da_luu')->insertOrIgnore([
                'user_id' => $request->user()->id,
                'phong_id' => $phong->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } else {
            $request->user()->savedRooms()->detach($phong->id);
        }

        $message = $luu ? 'Đã lưu phòng.' : 'Đã bỏ lưu phòng.';

        return $request->expectsJson()
            ? response()->json(['luu' => $luu, 'message' => $message])
            : back()->with('success', $message);
    }
}
