<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('shipment_leads', function (Blueprint $table) {
            if (!Schema::hasColumn('shipment_leads', 'rfq_reference')) {
                $table->string('rfq_reference')->nullable()->index()->after('email_subject');
            }
            if (!Schema::hasColumn('shipment_leads', 'po_number')) {
                $table->string('po_number')->nullable()->index()->after('rfq_reference');
            }
            if (!Schema::hasColumn('shipment_leads', 'so_number')) {
                $table->string('so_number')->nullable()->index()->after('po_number');
            }
            if (!Schema::hasColumn('shipment_leads', 'project_name')) {
                $table->string('project_name')->nullable()->after('so_number');
            }
            if (!Schema::hasColumn('shipment_leads', 'closing_date')) {
                $table->string('closing_date')->nullable()->after('project_name');
            }
            if (!Schema::hasColumn('shipment_leads', 'delivery_location')) {
                $table->string('delivery_location')->nullable()->after('closing_date');
            }
            if (!Schema::hasColumn('shipment_leads', 'lead_time')) {
                $table->string('lead_time')->nullable()->after('delivery_location');
            }
            if (!Schema::hasColumn('shipment_leads', 'payment_terms')) {
                $table->text('payment_terms')->nullable()->after('lead_time');
            }
            if (!Schema::hasColumn('shipment_leads', 'manufacturer')) {
                $table->string('manufacturer')->nullable()->after('payment_terms');
            }
            if (!Schema::hasColumn('shipment_leads', 'part_number')) {
                $table->string('part_number')->nullable()->after('manufacturer');
            }
            if (!Schema::hasColumn('shipment_leads', 'line_items')) {
                $table->longText('line_items')->nullable()->after('part_number');
            }
            if (!Schema::hasColumn('shipment_leads', 'line_items_count')) {
                $table->unsignedInteger('line_items_count')->default(0)->after('line_items');
            }
            if (!Schema::hasColumn('shipment_leads', 'mandatory_requirements')) {
                $table->text('mandatory_requirements')->nullable()->after('line_items_count');
            }
            if (!Schema::hasColumn('shipment_leads', 'quoted_amount')) {
                $table->string('quoted_amount')->nullable()->after('mandatory_requirements');
            }
            if (!Schema::hasColumn('shipment_leads', 'order_update_status')) {
                $table->string('order_update_status')->nullable()->after('quoted_amount');
            }
            if (!Schema::hasColumn('shipment_leads', 'interaction_role')) {
                $table->string('interaction_role', 50)->default('buyer_rfq')->after('order_update_status');
            }
        });

        if (!Schema::hasTable('bi_vendor_quotes')) {
            Schema::create('bi_vendor_quotes', function (Blueprint $table) {
                $table->id();
                $table->foreignId('lead_id')->constrained('shipment_leads')->cascadeOnDelete();
                $table->string('vendor_name');
                $table->string('vendor_email')->nullable();
                $table->string('unit_price')->nullable();
                $table->string('total_price')->nullable();
                $table->string('currency', 16)->default('GBP');
                $table->string('lead_time')->nullable();
                $table->string('incoterms', 50)->nullable();
                $table->string('delivery_cost')->nullable();
                $table->string('payment_terms')->nullable();
                $table->string('warranty')->nullable();
                $table->boolean('certificate_of_conformity')->default(false);
                $table->boolean('is_selected')->default(false);
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        // Map any legacy shipment statuses onto BI Manager stages
        DB::table('shipment_leads')->where('lead_status', 'new')->update(['lead_status' => 'rfq']);
        DB::table('shipment_leads')->where('lead_status', 'quotation_sent')->update(['lead_status' => 'quotation_sharing']);
        DB::table('shipment_leads')->where('lead_status', 'final_lead')->update(['lead_status' => 'order_confirmation']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bi_vendor_quotes');

        Schema::table('shipment_leads', function (Blueprint $table) {
            $columns = [
                'rfq_reference',
                'po_number',
                'so_number',
                'project_name',
                'closing_date',
                'delivery_location',
                'lead_time',
                'payment_terms',
                'manufacturer',
                'part_number',
                'line_items',
                'line_items_count',
                'mandatory_requirements',
                'quoted_amount',
                'order_update_status',
                'interaction_role',
            ];
            foreach ($columns as $col) {
                if (Schema::hasColumn('shipment_leads', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
