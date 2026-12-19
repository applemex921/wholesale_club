<?php

namespace Tests\Feature;

use App\Models\ShopkeeperProfile;
use Illuminate\Encryption\Encrypter;
use Tests\TestCase;

class SafeEncryptedTest extends TestCase
{
    public function test_nid_encrypted_with_old_key_does_not_crash(): void
    {
        $p = new ShopkeeperProfile();
        $p->nid_no = '1234567890';
        $this->assertSame('******7890', $p->maskedNid());

        $old = new Encrypter(random_bytes(32), 'AES-256-CBC');
        $p->setRawAttributes(['nid_no' => $old->encryptString('1234567890')]);
        $this->assertNull($p->nid_no);
        $this->assertSame('', $p->maskedNid());
    }
}
