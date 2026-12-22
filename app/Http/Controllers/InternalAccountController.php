<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class InternalAccountController extends Controller
{
    public function index(Request $request): Response
    {
        $filters=$request->validate(['q'=>'nullable|string|max:100','role'=>'nullable|in:admin,manager,staff','status'=>'nullable|in:active,inactive']);
        $base=User::query()->where('is_admin',true);
        $counts=['all'=>(clone $base)->count(),'active'=>(clone $base)->where('is_active',true)->count(),'inactive'=>(clone $base)->where('is_active',false)->count()];
        $query=clone $base;
        $role=$filters['role']??null;
        if($role){
            $query->where(fn($q)=>$q->where('internal_role',$role)->when($role==='admin',fn($x)=>$x->orWhereNull('internal_role')));
        }
        if(isset($filters['status'])) $query->where('is_active',$filters['status']==='active');
        if(filled($filters['q']??null)){
            $pattern='%'.strtr($filters['q'],['!'=>'!!','%'=>'!%','_'=>'!_']).'%';
            $query->where(fn($q)=>$q->whereRaw("name LIKE ? ESCAPE '!'",[$pattern])->orWhereRaw("email LIKE ? ESCAPE '!'",[$pattern]));
        }
        $accounts=$query->orderBy('id')->paginate(10,['id','name','email','internal_role','is_admin','is_active','must_change_password','created_at'],'page')->withQueryString()
            ->through(fn(User $u)=>['id'=>$u->id,'name'=>$u->name,'email'=>$u->email,'role'=>$u->internalRole(),'active'=>$u->is_active,'temporary'=>$u->must_change_password,'created'=>$u->created_at?->setTimezone('Asia/Yangon')->format('d M Y'),'self'=>$u->id===$request->user()->id]);
        return response()->view('app',['screen'=>'admin-team','payload'=>['accounts'=>$accounts,'counts'=>$counts,'filters'=>$filters,'saved'=>(bool)$request->session()->get('team_saved')]])->header('Cache-Control','private, no-store');
    }

    public function create(Request $request): RedirectResponse
    {
        $request->merge(['email'=>strtolower(trim((string)$request->input('email')))]);
        $data=$request->validate(['name'=>'required|string|max:120','email'=>['required','email:rfc','max:255',Rule::unique('users','email')],'role'=>'required|in:admin,manager,staff','password'=>'required|string|min:8|max:72']);
        DB::transaction(function() use($data,$request){
            $locked=$this->lockTeam($request->user());
            $user=User::query()->create(['name'=>$data['name'],'email'=>$data['email'],'password'=>$data['password']]);
            $user->forceFill(['is_admin'=>true,'is_active'=>true,'internal_role'=>$data['role'],'must_change_password'=>true])->save();
            $this->audit($request->user(),$user,'created',['role'=>$data['role']]);
        },3);
        return to_route('admin.team.index')->with('team_saved',true);
    }

    public function update(Request $request,int $id): RedirectResponse
    {
        $request->merge(['email'=>strtolower(trim((string)$request->input('email')))]);
        $data=$request->validate(['name'=>'required|string|max:120','email'=>['required','email:rfc','max:255',Rule::unique('users','email')->ignore($id)],'role'=>'required|in:admin,manager,staff','password'=>'nullable|string|min:8|max:72']);
        DB::transaction(function() use($data,$request,$id){
            $team=$this->lockTeam($request->user());
            $user=$team->firstWhere('id',$id);
            abort_unless($user,404);
            if($user->id===$request->user()->id&&$data['role']!==$user->internalRole()) $this->reject('You cannot change your own role.');
            if($user->is_active&&$user->internalRole()==='admin'&&$data['role']!=='admin'&&$this->activeAdmins($team)<=1) $this->reject('At least one active Admin is required.');
            $old=$user->internalRole();
            $patch=['name'=>$data['name'],'email'=>$data['email'],'internal_role'=>$data['role']];
            $invalidate=$user->email!==$data['email']||$old!==$data['role']||filled($data['password']??null);
            if(filled($data['password']??null)) $patch+=['password'=>$data['password'],'must_change_password'=>true];
            if($invalidate) $patch+=['auth_version'=>$user->auth_version+1,'remember_token'=>null];
            $user->forceFill($patch)->save();
            $this->audit($request->user(),$user,'updated',['oldRole'=>$old,'role'=>$data['role'],'passwordReset'=>filled($data['password']??null)]);
        },3);
        return to_route('admin.team.index')->with('team_saved',true);
    }

    public function status(Request $request,int $id): RedirectResponse
    {
        $data=$request->validate(['active'=>'required|boolean']);
        DB::transaction(function() use($data,$request,$id){
            $team=$this->lockTeam($request->user());
            $user=$team->firstWhere('id',$id);
            abort_unless($user,404);
            $active=(bool)$data['active'];
            if($active===$user->is_active) return;
            if(!$active&&($user->id===$request->user()->id||($user->internalRole()==='admin'&&$this->activeAdmins($team)<=1))) $this->reject('You cannot deactivate your own account or the last active Admin.');
            $user->forceFill(['is_active'=>$active,'auth_version'=>$user->auth_version+1,'remember_token'=>null])->save();
            $this->audit($request->user(),$user,$active?'activated':'deactivated',[]);
        },3);
        return to_route('admin.team.index')->with('team_saved',true);
    }

    private function lockTeam(User $actor): \Illuminate\Support\Collection
    {
        $team=User::query()->where('is_admin',true)->orderBy('id')->lockForUpdate()->get();
        $current=$team->firstWhere('id',$actor->id);
        abort_unless($current&&$current->is_active&&$current->internalRole()==='admin'&&(int)$current->auth_version===(int)$actor->auth_version,403);
        return $team;
    }
    private function activeAdmins($team):int{return $team->filter(fn(User $u)=>$u->is_active&&$u->internalRole()==='admin')->count();}
    private function audit(User $actor,User $user,string $action,array $details):void
    {
        DB::table('internal_account_events')->insert(['user_id'=>$user->id,'actor_id'=>$actor->id,'action'=>$action,'details'=>json_encode($details,JSON_THROW_ON_ERROR),'created_at'=>now()]);
    }
    private function reject(string $message):never{throw ValidationException::withMessages(['account'=>$message]);}
}
