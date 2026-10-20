<?php

namespace Tests\Feature;

use App\Models\Grpo;
use App\Models\Incoming;
use App\Models\Migi;
use App\Services\StagingModuleDedupe;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class StagingDedupeLineNumTest extends TestCase
{
    use DatabaseTransactions;

    public function test_grpo_same_item_different_line_num_are_not_duplicates(): void
    {
        Grpo::create([
            'po_no' => 'PO-1',
            'grpo_no' => '260507628',
            'item_code' => 'CONSIGNMENT',
            'line_num' => 0,
        ]);

        $this->assertFalse(StagingModuleDedupe::grpoRowExists('PO-1', '260507628', 'CONSIGNMENT', 1));
    }

    public function test_grpo_same_line_num_is_duplicate(): void
    {
        Grpo::create([
            'po_no' => 'PO-1',
            'grpo_no' => '260507628',
            'item_code' => 'CONSIGNMENT',
            'line_num' => 2,
        ]);

        $this->assertTrue(StagingModuleDedupe::grpoRowExists('PO-1', '260507628', 'CONSIGNMENT', 2));
    }

    public function test_grpo_legacy_null_line_num_matches_null_caller(): void
    {
        Grpo::create([
            'po_no' => 'PO-1',
            'grpo_no' => '260507628',
            'item_code' => 'CONSIGNMENT',
            'line_num' => null,
        ]);

        $this->assertTrue(StagingModuleDedupe::grpoRowExists('PO-1', '260507628', 'CONSIGNMENT', null));
    }

    public function test_grpo_legacy_null_line_num_matches_numbered_caller(): void
    {
        Grpo::create([
            'po_no' => 'PO-1',
            'grpo_no' => '260507628',
            'item_code' => 'CONSIGNMENT',
            'line_num' => null,
        ]);

        $this->assertTrue(StagingModuleDedupe::grpoRowExists('PO-1', '260507628', 'CONSIGNMENT', 3));
    }

    public function test_migi_same_item_different_line_num_are_not_duplicates(): void
    {
        Migi::create([
            'posting_date' => '2026-01-15',
            'doc_type' => 'GI',
            'doc_no' => 'DOC-100',
            'item_code' => 'ITEM-A',
            'project_code' => 'P1',
            'dept_code' => 'D1',
            'line_num' => 0,
        ]);

        $this->assertFalse(StagingModuleDedupe::migiStyleRowExists(
            Migi::class,
            '2026-01-15',
            'GI',
            'DOC-100',
            'ITEM-A',
            'P1',
            'D1',
            1
        ));
    }

    public function test_migi_same_line_num_is_duplicate(): void
    {
        Migi::create([
            'posting_date' => '2026-01-15',
            'doc_type' => 'GI',
            'doc_no' => 'DOC-100',
            'item_code' => 'ITEM-A',
            'project_code' => 'P1',
            'dept_code' => 'D1',
            'line_num' => 3,
        ]);

        $this->assertTrue(StagingModuleDedupe::migiStyleRowExists(
            Migi::class,
            '2026-01-15',
            'GI',
            'DOC-100',
            'ITEM-A',
            'P1',
            'D1',
            3
        ));
    }

    public function test_incoming_legacy_null_line_num_matches_null_caller(): void
    {
        Incoming::create([
            'posting_date' => '2026-02-01',
            'doc_type' => 'GR',
            'doc_no' => 'INC-50',
            'item_code' => 'ITEM-B',
            'project_code' => 'P2',
            'dept_code' => 'D2',
            'line_num' => null,
            'batch' => 1,
        ]);

        $this->assertTrue(StagingModuleDedupe::migiStyleRowExists(
            Incoming::class,
            '2026-02-01',
            'GR',
            'INC-50',
            'ITEM-B',
            'P2',
            'D2',
            null
        ));
    }
}
