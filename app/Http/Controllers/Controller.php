<?php
namespace App\Http\Controllers\Muhafadzoh;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB as EDB;
use Spatie\Permission\Models\Permission;
use Exception;
use DB;
use WhereClause;
use Auth;

class MhfdController extends Controller{
    /* public function home(){
        return view('muhafadzoh.mhfd_dashboard');
    } */
    public function home(Request $request){
        if ($request->header('HX-Request')) {
            return view('muhafadzoh.mhfd_dashboard');
        }

        // full layout
        return view('muhafadzoh.mhfd_layout')
            ->with('title', 'Dashboard')
            ->with('content', view('muhafadzoh.mhfd_dashboard'));
    }

    public function profile(Request $request){
        if ($request->header('HX-Request')) {
            return view('muhafadzoh.pages.profile');
        }
        return view('muhafadzoh.mhfd_layout')
            ->with('title', 'Profile')
            ->with('content', view('muhafadzoh.pages.profile'));
    }
}