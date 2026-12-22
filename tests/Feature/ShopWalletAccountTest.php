<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\ShopWalletAccounts;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class ShopWalletAccountTest extends TestCase
{
    public function test_admin_can_edit_each_wallet_independently_and_invalid_saves_preserve_both(): void
    {
        $db = DB::connection();
        $this->assertSame('mysql', $db->getDriverName());
        $this->assertSame('127.0.0.1', $db->getConfig('host'));
        $this->assertSame(3306, (int) $db->getConfig('port'));
        $this->assertSame('jewelry_sales', $db->selectOne('select database() as name')->name);
        foreach (['users','shop_wallet_accounts'] as $table) {
            $this->assertSame('InnoDB', $db->selectOne('select ENGINE as engine from information_schema.tables where table_schema=database() and table_name=?', [$table])->engine);
        }

        $db->beginTransaction();
        try {
            $admin = User::factory()->create()->forceFill(['is_admin'=>true,'internal_role'=>'admin']);
            $admin->save();
            $manager = User::factory()->create()->forceFill(['is_admin'=>true,'internal_role'=>'manager']);
            $manager->save();
            ShopWalletAccounts::save(['wavepay_name'=>'QA Wave', 'wavepay_number'=>'QA-WAVE', 'kbzpay_name'=>'QA KBZ', 'kbzpay_number'=>'QA-KBZ']);
            $initial = ShopWalletAccounts::all();

            $this->actingAs($admin)->withSession(['internal.auth_version'=>0])
                ->patch('/shop-settings/wallets/wavepay',['account_name'=>'QA Wave Edited','account_number'=>'QA-WAVE-2'])
                ->assertRedirect('/shop-settings')->assertSessionHas('wallet_saved', true);
            $this->assertSame(['name'=>'QA Wave Edited','number'=>'QA-WAVE-2'],ShopWalletAccounts::all()['wavepay']);
            $this->assertSame($initial['kbzpay'],ShopWalletAccounts::all()['kbzpay']);
            $saved = ShopWalletAccounts::all();

            $this->from('/shop-settings')->patch('/shop-settings/wallets/kbzpay',['account_name'=>'QA invalid','account_number'=>''])
                ->assertRedirect('/shop-settings')->assertSessionHasErrors('account_number')
                ->assertSessionHas('_old_input.wallet_method','kbzpay');
            $this->get('/shop-settings')->assertOk()->assertViewHas('payload',fn($p)=>$p['walletForm']['wallet_method']==='kbzpay' && $p['wallets']===$saved);
            $this->assertSame($saved,ShopWalletAccounts::all());

            $this->from('/shop-settings')->patch('/shop-settings/wallets/wavepay',[])
                ->assertSessionHasErrors(['account_name','account_number']);
            $this->assertSame($saved,ShopWalletAccounts::all());
            $this->patch('/shop-settings/wallets/other',['account_name'=>'QA','account_number'=>'QA'])->assertNotFound();
            $this->assertSame($saved,ShopWalletAccounts::all());

            $this->patch('/shop-settings/wallets/kbzpay',['account_name'=>'','account_number'=>''])
                ->assertRedirect('/shop-settings')->assertSessionHas('wallet_saved');
            $this->assertArrayNotHasKey('kbzpay',ShopWalletAccounts::all());
            $this->assertSame($saved['wavepay'],ShopWalletAccounts::all()['wavepay']);

            $this->actingAs($manager)->withSession(['internal.auth_version'=>0])
                ->patch('/shop-settings/wallets/wavepay',['account_name'=>'Unauthorized','account_number'=>'QA'])->assertForbidden();
            $this->assertSame($saved['wavepay'],ShopWalletAccounts::all()['wavepay']);
        } finally {
            $db->rollBack();
        }
    }
}
