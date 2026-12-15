<?php

namespace Tests\Unit;

use App\Http\Controllers\Admin\KaryawanController;
use App\Models\Position;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

class BajuEligibilityTest extends TestCase
{
    private function isEligible(string $name): bool
    {
        $controller = new KaryawanController();
        $method = new ReflectionMethod($controller, 'isBajuEligiblePosition');
        $method->setAccessible(true);

        return $method->invoke($controller, new Position(['name' => $name]));
    }

    private function normalize(array $data, ?Position $position): array
    {
        $controller = new KaryawanController();
        $method = new ReflectionMethod($controller, 'normalizeBajuData');
        $method->setAccessible(true);

        return $method->invoke($controller, $data, $position);
    }

    public function test_only_pengawas_and_above_are_eligible(): void
    {
        foreach (['PENGAWAS', 'SUPERVISOR', 'KABAG', 'ASSISTEN MANAGER', 'MANAGER'] as $name) {
            $this->assertTrue($this->isEligible($name), $name . ' harus eligible');
        }

        foreach (['OPERATOR', 'STAFF', 'DRIVER', 'MEKANIK', 'TRANSLATOR'] as $name) {
            $this->assertFalse($this->isEligible($name), $name . ' tidak boleh eligible');
        }

        $this->assertFalse($this->isEligible(''));
    }

    public function test_normalize_baju_data(): void
    {
        $staff = $this->normalize(
            ['baju_dapat' => 1, 'baju_ukuran' => 'L', 'baju_qty' => 2],
            new Position(['name' => 'STAFF'])
        );
        $this->assertFalse($staff['baju_dapat']);
        $this->assertNull($staff['baju_ukuran']);
        $this->assertNull($staff['baju_qty']);

        $pengawasTidak = $this->normalize(
            ['baju_dapat' => 0, 'baju_ukuran' => 'L', 'baju_qty' => 2],
            new Position(['name' => 'PENGAWAS'])
        );
        $this->assertFalse($pengawasTidak['baju_dapat']);
        $this->assertNull($pengawasTidak['baju_ukuran']);
        $this->assertNull($pengawasTidak['baju_qty']);

        $pengawasYa = $this->normalize(
            ['baju_dapat' => 1, 'baju_ukuran' => 'L', 'baju_qty' => 2],
            new Position(['name' => 'PENGAWAS'])
        );
        $this->assertTrue($pengawasYa['baju_dapat']);
        $this->assertSame('L', $pengawasYa['baju_ukuran']);
        $this->assertSame(2, $pengawasYa['baju_qty']);
    }
}
