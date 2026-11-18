<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AlertController extends Controller
{
    public function index()
    {
        return response()->json(DB::table('alerts')->get());
    }

    public function ack($id)
    {
        $alert = DB::table('alerts')->where('id', $id)->first();

        if (!$alert) {
            abort(404, 'Alert not found');
        }

        DB::table('alerts')->where('id', $id)->update(['acknowledged' => 'acknowledged', 'updated_at' => now()]);

        return response()->json(['status' => 'acknowledged']);
    }
}
