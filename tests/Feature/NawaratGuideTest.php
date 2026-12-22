<?php

namespace Tests\Feature;

use Tests\TestCase;

final class NawaratGuideTest extends TestCase
{
    public function test_public_nawarat_routes_are_available_and_separate_from_inventory(): void
    {
        $this->get('/nine-gems')->assertOk()->assertViewHas('nawarat',['gem'=>null]);
        foreach (['ruby','emerald','diamond','cats-eye','sapphire','gaw-meik','topaz','coral','pearl'] as $gem) {
            $this->get('/nine-gems/'.$gem)->assertOk()->assertViewHas('nawarat',['gem'=>$gem]);
            $this->assertFileExists(public_path('storefront/nawarat/'.$gem.'.webp'));
        }
        $this->get('/nine-gems/not-a-gem')->assertNotFound();
    }
}
