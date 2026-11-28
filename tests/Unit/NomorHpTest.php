<?php

namespace Tests\Unit;

use App\Support\NomorHp;
use PHPUnit\Framework\TestCase;

/** Nomor di bawah adalah nomor dummy. */
class NomorHpTest extends TestCase
{
    public function test_berbagai_format_dinormalisasi_ke_62(): void
    {
        $this->assertSame('6281234567890', NomorHp::normalisasi('081234567890'));
        $this->assertSame('6281234567890', NomorHp::normalisasi('+62 812-3456-7890'));
        $this->assertSame('6281234567890', NomorHp::normalisasi('6281234567890'));
        $this->assertSame('6281234567890', NomorHp::normalisasi('81234567890'));
    }

    public function test_nomor_tidak_valid_menjadi_null(): void
    {
        $this->assertNull(NomorHp::normalisasi(null));
        $this->assertNull(NomorHp::normalisasi(''));
        $this->assertNull(NomorHp::normalisasi('0711-123456'));   // telepon rumah
        $this->assertNull(NomorHp::normalisasi('08123'));         // terlalu pendek
        $this->assertNull(NomorHp::normalisasi('60123456789'));   // bukan Indonesia
    }

    public function test_nomor_disamarkan(): void
    {
        $this->assertSame('6281******890', NomorHp::samarkan('6281234567890'));
        $this->assertSame('***', NomorHp::samarkan('123'));
    }
}
