<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workflow_tabs', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 80)->unique();
            $table->string('name', 120);
            $table->string('icon', 80)->default('fa-folder');
            $table->string('color', 30)->default('#0284c7');
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('workflow_tab_keywords', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workflow_tab_id')->constrained('workflow_tabs')->cascadeOnDelete();
            $table->string('keyword', 255);
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['workflow_tab_id', 'keyword'], 'unique_tab_keyword');
        });

        $now = now();
        $defaults = [
            [
                'slug' => 'client_rfq',
                'name' => 'Client RFQ',
                'icon' => 'fa-file-circle-question',
                'color' => '#0284c7',
                'keywords' => ['RFQ and enquiry', 'Request for quote', 'Request for Proposal', 'Request for quotation'],
            ],
            [
                'slug' => 'supplier_rfq',
                'name' => 'Supplier RFQ',
                'icon' => 'fa-paper-plane',
                'color' => '#2563eb',
                'keywords' => ['Enquiry', 'RFQ to Supplier', 'Request for quotation'],
            ],
            [
                'slug' => 'supplier_quotation',
                'name' => 'Supplier Quotation',
                'icon' => 'fa-file-invoice-dollar',
                'color' => '#d97706',
                'keywords' => ['Supplier Quotation', 'Quotation', 'Proposal', 'Offer', 'commercial Offer', 'Prices'],
            ],
            [
                'slug' => 'quotation_to_client',
                'name' => 'Quotation To Client',
                'icon' => 'fa-share-from-square',
                'color' => '#ea580c',
                'keywords' => ['Quotation', 'Proposal', 'Offer', 'commercial Offer', 'Prices'],
            ],
            [
                'slug' => 'client_order',
                'name' => 'Client Order',
                'icon' => 'fa-cart-shopping',
                'color' => '#059669',
                'keywords' => ['PO', 'Client purchase order'],
            ],
            [
                'slug' => 'client_order_confirmation',
                'name' => 'Client Order Confirmation',
                'icon' => 'fa-circle-check',
                'color' => '#16a34a',
                'keywords' => ['PO acknowledgement', 'PO Confirmation'],
            ],
            [
                'slug' => 'supplier_order',
                'name' => 'Supplier Order',
                'icon' => 'fa-file-signature',
                'color' => '#7c3aed',
                'keywords' => ['PO number', 'Our Purchase order'],
            ],
            [
                'slug' => 'supplier_order_confirmation',
                'name' => 'Supplier Order Confirmation',
                'icon' => 'fa-clipboard-check',
                'color' => '#9333ea',
                'keywords' => ['Order acknowledgement', 'order confirmation'],
            ],
            [
                'slug' => 'supplier_payments',
                'name' => 'Supplier Payments',
                'icon' => 'fa-money-bill-transfer',
                'color' => '#dc2626',
                'keywords' => ['Payment Confirmation', 'Supplier Invoice'],
            ],
            [
                'slug' => 'shipment',
                'name' => 'Shipment',
                'icon' => 'fa-truck-fast',
                'color' => '#0f766e',
                'keywords' => ['Commercial invoice', 'Packing List', 'shipping Invoice'],
            ],
            [
                'slug' => 'client_payments',
                'name' => 'Client Payments',
                'icon' => 'fa-hand-holding-dollar',
                'color' => '#0d9488',
                'keywords' => ['payment Notification', 'Payment Receipt'],
            ],
        ];

        foreach ($defaults as $index => $tab) {
            $tabId = DB::table('workflow_tabs')->insertGetId([
                'slug' => $tab['slug'],
                'name' => $tab['name'],
                'icon' => $tab['icon'],
                'color' => $tab['color'],
                'sort_order' => $index + 1,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            foreach ($tab['keywords'] as $kw) {
                DB::table('workflow_tab_keywords')->insert([
                    'workflow_tab_id' => $tabId,
                    'keyword' => $kw,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('workflow_tab_keywords');
        Schema::dropIfExists('workflow_tabs');
    }
};
