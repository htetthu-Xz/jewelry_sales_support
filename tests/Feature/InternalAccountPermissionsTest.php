<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

final class InternalAccountPermissionsTest extends TestCase
{
    public function test_roles_accounts_and_sales_access():void
    {
        $db=DB::connection();
        $this->assertSame('mysql',$db->getDriverName());
        $this->assertSame('127.0.0.1',$db->getConfig('host'));
        $this->assertSame(3306,(int)$db->getConfig('port'));
        $this->assertSame('jewelry_sales',$db->selectOne('select database() as name')->name);
        foreach(['users','internal_account_events','sales','sale_payments','customer_order_requests','customer_order_quotes','customer_order_acceptances','customer_order_pickups'] as $table){
            $this->assertSame('InnoDB',$db->selectOne('select ENGINE as engine from information_schema.tables where table_schema=database() and table_name=?',[$table])->engine);
        }
        $db->beginTransaction();
        try{
            $admin=User::factory()->create()->forceFill(['is_admin'=>true]);$admin->save();
            $customer=User::factory()->create();
            $suffix=Str::lower(Str::random(12));
            $staffEmail='qa-staff-'.$suffix.'@example.invalid';
            $managerEmail='qa-manager-'.$suffix.'@example.invalid';
            $temp='QA-temp-123!';$secret='QA-new-456!';
            $this->actingAs($admin)->post('/admin/team',['name'=>'QA Staff','email'=>$staffEmail,'role'=>'staff','password'=>$temp])->assertRedirect('/admin/team');
            $this->post('/admin/team',['name'=>'QA Manager','email'=>$managerEmail,'role'=>'manager','password'=>$temp])->assertRedirect('/admin/team');
            $staff=User::where('email',$staffEmail)->sole();$manager=User::where('email',$managerEmail)->sole();
            $this->assertTrue(Hash::check($temp,$staff->password));$this->assertTrue($staff->must_change_password);
            $this->get('/admin/team?q='.$suffix)->assertOk()->assertViewHas('payload',fn($p)=>$p['accounts']->total()===2);
            $this->get('/admin/team?q='.$customer->email)->assertViewHas('payload',fn($p)=>$p['accounts']->total()===0);
            $this->from('/admin/team')->post('/admin/team',['name'=>'Duplicate','email'=>$customer->email,'role'=>'staff','password'=>$temp])->assertSessionHasErrors('email');
            $this->from('/admin/team')->patch('/admin/team/'.$admin->id,['name'=>$admin->name,'email'=>$admin->email,'role'=>'staff'])->assertSessionHasErrors('account');
            $this->from('/admin/team')->patch('/admin/team/'.$admin->id.'/status',['active'=>false])->assertSessionHasErrors('account');
            $this->post('/logout');
            $this->post('/admin/login',['email'=>$staffEmail,'password'=>$temp])->assertRedirect('/admin/change-password');
            $this->get('/inventory')->assertRedirect('/admin/change-password');
            $this->postJson('/sales/checkout',[])->assertForbidden();
            $this->from('/admin/change-password')->patch('/admin/change-password',['current_password'=>'wrong','password'=>$secret,'password_confirmation'=>$secret])->assertSessionHasErrors('current_password');
            $this->patch('/admin/change-password',['current_password'=>$temp,'password'=>$secret,'password_confirmation'=>$secret])->assertRedirect('/dashboard');
            $this->assertFalse($staff->fresh()->must_change_password);
            $this->assertTrue(Hash::check($secret,$staff->fresh()->password));
            $this->get('/inventory')->assertOk();
            $this->get('/shop-rates')->assertOk();
            $this->get('/sales/new')->assertOk();
            $this->get('/dashboard')->assertOk();
            foreach(['/admin/team','/admin/orders','/shop-settings','/shop-rates/purities','/inventory/register','/inventory/JSS-000000000000/edit'] as $url)$this->get($url)->assertForbidden();
            $this->postJson('/inventory',[])->assertForbidden();
            $this->patchJson('/shop-rates',[])->assertForbidden();
            $this->patchJson('/shop-rates/local',[])->assertForbidden();
            $this->postJson('/admin/orders/'.Str::ulid().'/pickup-cash',[])->assertForbidden();
            $this->postJson('/sales/checkout',[])->assertUnprocessable();

            $makeSale=function(User $cashier,string $total)use($db){
                $code=(string)Str::ulid();
                $id=$db->table('sales')->insertGetId(['receipt_code'=>$code,'cashier_id'=>$cashier->id,'request_id'=>(string)Str::uuid(),'request_hash'=>hash('sha256',$code),'rate_date'=>today()->toDateString(),'sold_at'=>now(),'shop_snapshot'=>json_encode(['name'=>'QA Shop']),'customer_name'=>'QA Customer','subtotal_mmk'=>$total,'discount_mmk'=>'0','total_mmk'=>$total]);
                $db->table('sale_payments')->insert(['sale_id'=>$id,'method'=>'cash','amount_mmk'=>$total,'details'=>json_encode(['received'=>$total,'change'=>'0'])]);
                return [$id,$code];
            };
            [, $own]=$makeSale($staff,'12345');
            [, $other]=$makeSale($admin,'9876');
            [$onlineId,$online]=$makeSale($staff,'6789');
            // Simulate a previous online sale made while the operator held a higher role.
            $orderId=$db->table('customer_order_requests')->insertGetId(['reference'=>(string)Str::ulid(),'customer_id'=>$customer->id,'status'=>'accepted','pieces'=>'[]','fulfilment'=>'pickup','contact_phone'=>'09900000000','created_at'=>now(),'updated_at'=>now()]);
            $quoteId=$db->table('customer_order_quotes')->insertGetId(['order_id'=>$orderId,'issued_by'=>$admin->id,'version'=>1,'issued_at'=>now(),'expires_at'=>now()->addHours(3),'snapshot'=>'{}']);
            $acceptId=$db->table('customer_order_acceptances')->insertGetId(['order_id'=>$orderId,'quote_id'=>$quoteId,'shop_snapshot'=>'{}','accepted_at'=>now(),'due_at'=>now()->addHours(24)]);
            $db->table('customer_order_pickups')->insert(['acceptance_id'=>$acceptId,'sale_id'=>$onlineId,'collected_by'=>$admin->id,'collected_at'=>now()]);
            $this->postJson('/sales/history/search',['query'=>'','period'=>'all','page'=>1])->assertOk()->assertJsonPath('total',1)->assertJsonPath('rows.0.code',$own);
            $this->get('/sales/history/receipts/'.$own)->assertOk();
            $this->get('/sales/history/receipts/'.$other)->assertNotFound();
            $this->get('/sales/receipts/'.$online)->assertNotFound();
            $this->get('/dashboard')->assertViewHas('payload',fn($p)=>$p['sales']['amount']==='12345'&&$p['sales']['receipts']===1);
            $this->post('/logout');
            $this->post('/admin/login',['email'=>$managerEmail,'password'=>$temp])->assertRedirect('/admin/change-password');
            $this->patch('/admin/change-password',['current_password'=>$temp,'password'=>$secret,'password_confirmation'=>$secret])->assertRedirect('/dashboard');
            $this->get('/admin/orders')->assertOk();$this->get('/inventory/register')->assertOk();$this->get('/shop-rates')->assertOk();
            $this->patchJson('/shop-rates',[])->assertUnprocessable();
            foreach(['/admin/team','/shop-settings','/shop-rates/purities'] as $url)$this->get($url)->assertForbidden();
            $this->get('/sales/history/receipts/'.$own)->assertOk();
            $this->get('/sales/history/receipts/'.$other)->assertOk();
            $this->get('/sales/history/receipts/'.$online)->assertOk();
            $this->actingAs($admin)->withSession(['internal.auth_version'=>0])->patch('/admin/team/'.$staff->id.'/status',['active'=>false])->assertRedirect('/admin/team');
            $this->actingAs($staff->fresh())->withSession(['internal.auth_version'=>1])->get('/dashboard')->assertRedirect('/admin/login');
            $this->post('/admin/login',['email'=>$staffEmail,'password'=>$secret])->assertSessionHas('login_error','invalid');
            $this->actingAs($admin)->withSession(['internal.auth_version'=>0])->patch('/admin/team/'.$staff->id.'/status',['active'=>true])->assertRedirect('/admin/team');
            $this->assertTrue($staff->fresh()->is_active);
            $this->actingAs($staff->fresh())->withSession(['internal.auth_version'=>1])->get('/dashboard')->assertRedirect('/admin/login');
            $this->post('/admin/login',['email'=>$staffEmail,'password'=>$secret])->assertRedirect('/dashboard');
            $this->get('/dashboard')->assertOk();
            $this->assertSame(1,$db->table('sales')->where('receipt_code',$own)->count());
            $this->assertSame(4,$db->table('internal_account_events')->where('user_id',$staff->id)->count());
        } finally { $db->rollBack(); }
    }
}
