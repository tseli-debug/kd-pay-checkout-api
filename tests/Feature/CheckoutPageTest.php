<?php

namespace Tests\Feature;

use Tests\TestCase;

class CheckoutPageTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('app.key', 'base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=');
    }

    public function test_public_payment_link_opens_the_checkout_page(): void
    {
        $this->get('/9dc55026-1dbf-48b1-8229-aebbac2b52d2')
            ->assertOk()
            ->assertSee('Choose how to pay')
            ->assertSee('Select your country')
            ->assertSee('id="mobile-methods"', false)
            ->assertSee('/api/v1/checkout/9dc55026-1dbf-48b1-8229-aebbac2b52d2');
    }

    public function test_invalid_checkout_identifiers_are_not_routed_to_checkout(): void
    {
        $this->get('/not-a-payment-link')->assertNotFound();
    }
}
