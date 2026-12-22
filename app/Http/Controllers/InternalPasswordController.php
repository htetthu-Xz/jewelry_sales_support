<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class InternalPasswordController extends Controller
{
    public function show(Request $request): Response
    {
        return response()->view('app',['screen'=>'internal-password','payload'=>['required'=>(bool)$request->user()->must_change_password]])->header('Cache-Control','private, no-store');
    }

    public function update(Request $request): RedirectResponse
    {
        $data=$request->validate(['current_password'=>'required|string|max:255','password'=>'required|string|min:8|max:72|confirmed|different:current_password']);
        $actor=$request->user();
        $version=DB::transaction(function() use($actor,$data){
            $user=\App\Models\User::query()->whereKey($actor->id)->lockForUpdate()->firstOrFail();
            if(!$user->is_active||(int)$user->auth_version!==(int)$actor->auth_version||!Hash::check($data['current_password'],$user->password)){
                throw ValidationException::withMessages(['current_password'=>'The current password is incorrect or the account changed.']);
            }
            $user->forceFill(['password'=>$data['password'],'must_change_password'=>false,'auth_version'=>$user->auth_version+1,'remember_token'=>null])->save();
            DB::table('internal_account_events')->insert(['user_id'=>$user->id,'actor_id'=>$user->id,'action'=>'password_changed','details'=>'{}','created_at'=>now()]);
            return $user->auth_version;
        },3);
        $actor->refresh();
        $request->session()->regenerate();
        $request->session()->put('internal.auth_version',$version);
        return to_route('dashboard')->with('internal_password_saved',true);
    }
}
