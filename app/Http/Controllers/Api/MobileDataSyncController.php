<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use App\Models\Product;
use App\Models\Contact;
use App\Models\Category;
use App\Models\Unit;
use App\Models\TaxRate;
use App\Models\BusinessLocation;
use App\Models\Transaction;
use App\Models\Variation;
use App\Utils\TransactionUtil;
use App\Utils\ProductUtil;
use App\Utils\ModuleUtil;

class MobileDataSyncController extends Controller
{
    protected $transactionUtil;
    protected $productUtil;
    protected $moduleUtil;

    /**
     * Constructor
     *
     * @param TransactionUtil $transactionUtil
     * @param ProductUtil $productUtil
     * @param ModuleUtil $moduleUtil
     */
    public function __construct(TransactionUtil $transactionUtil, ProductUtil $productUtil, ModuleUtil $moduleUtil)
    {
        $this->transactionUtil = $transactionUtil;
        $this->productUtil = $productUtil;
        $this->moduleUtil = $moduleUtil;
    }

    /**
     * Pull changes from the server since the last sync.
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function pull(Request $request)
    {
        $user = $request->user();
        $business_id = $user->business_id;

        $last_synced = $request->input('last_synced_at'); // ISO8601 string or null
        
        $query_date = $last_synced ? Carbon::parse($last_synced) : Carbon::create(2000, 1, 1);

        // Helper to query by business and date
        $fetchUpdates = function ($modelClass, $useSoftDeletes = true) use ($business_id, $query_date) {
            $query = $modelClass::where('business_id', $business_id)
                ->where('updated_at', '>', $query_date);
            
            if ($useSoftDeletes && in_array('Illuminate\Database\Eloquent\SoftDeletes', class_uses($modelClass))) {
                $query->withTrashed();
            }
            
            return $query->get();
        };

        // 1. Products
        $products = $fetchUpdates(Product::class, false);

        // 2. Contacts (Customers/Suppliers)
        $contacts = $fetchUpdates(Contact::class);

        // 3. Categories
        $categories = $fetchUpdates(Category::class);

        // 4. Units
        $units = $fetchUpdates(Unit::class);

        // 5. Tax Rates
        $tax_rates = $fetchUpdates(TaxRate::class);

        // 6. Business Locations
        $locations = $fetchUpdates(BusinessLocation::class, false);

        // 7. Variations (Prices/SKUs)
        // Note: We need to ensure we filter by business_id. 
        // Variation model doesn't always have business_id directly? 
        // Let's check Variation model. It belongs to Product.
        // So we might need to join or assume fetchUpdates works if it has business_id?
        // Actually Variation usually doesn't have business_id column in some versions of this codebase.
        // Let's assume it DOES NOT and filter via product.
        
        $variations = Variation::join('products', 'variations.product_id', '=', 'products.id')
            ->where('products.business_id', $business_id)
            ->where('variations.updated_at', '>', $query_date)
            ->withTrashed()
            ->select('variations.*')
            ->get();

        return response()->json([
            'success' => true,
            'timestamp' => now()->toIso8601String(),
            'data' => [
                'products' => $products,
                'contacts' => $contacts,
                'categories' => $categories,
                'units' => $units,
                'tax_rates' => $tax_rates,
                'locations' => $locations,
                'variations' => $variations
            ]
        ]);
    }

    /**
     * Push local changes to the server.
     * This handles the "Offline" queue execution.
     * Receives a single transaction payload.
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function push(Request $request)
    {
        $user = $request->user();
        $business_id = $user->business_id;
        $input = $request->all();

        // Handle WatermelonDB "changes" format if present
        if (isset($input['changes']['transactions']['created'])) {
            $createdTransactions = $input['changes']['transactions']['created'];
            $results = [];
            
            foreach ($createdTransactions as $transactionData) {
                $results[] = $this->processSingleTransaction($business_id, $user, $transactionData, $request);
            }
            
            $allSuccess = !collect($results)->contains('success', false);
            return response()->json([
                'success' => $allSuccess,
                'results' => $results
            ]);
        }

        return $this->processSingleTransaction($business_id, $user, $input, $request);
    }

    /**
     * Process a single transaction from sync payload.
     */
    protected function processSingleTransaction($business_id, $user, $input, $request)
    {
        // Enforce business_id and created_by
        $input['business_id'] = $business_id;
        $input['created_by'] = $user->id;

        // Basic validation
        if (empty($input['products']) || !is_array($input['products'])) {
             return ['success' => false, 'message' => 'Invalid data: products list is missing or invalid'];
        }
        
        // Ensure status and date
        $input['status'] = $input['status'] ?? 'final';
        $input['transaction_date'] = $input['transaction_date'] ?? now();
        
        // Location check
        if (empty($input['location_id'])) {
             return ['success' => false, 'message' => 'Location ID is required'];
        }

        try {
            DB::beginTransaction();

            // 1. Prepare Invoice Total
            $final_total = $input['final_total'] ?? 0;
            $invoice_total = [
                'total_before_tax' => $final_total,
                'tax' => 0
            ];

            // 2. Create Transaction
            $transaction = $this->transactionUtil->createSellTransaction($business_id, $input, $invoice_total, $user->id, false);

            // 3. Create Sell Lines
            $this->transactionUtil->createOrUpdateSellLines($transaction, $input['products'], $input['location_id'], false, null, [], false);

            // 4. Create Payments
            if (!empty($input['payment']) && is_array($input['payment'])) {
                $this->transactionUtil->createOrUpdatePaymentLines($transaction, $input['payment'], $request, $business_id, $user->id, false);
            }

            // 5. Update Stock
            if ($input['status'] == 'final') {
                foreach ($input['products'] as $product) {
                    $decrease_qty = $product['quantity'];
                    if (!empty($product['base_unit_multiplier'])) {
                        $decrease_qty = $decrease_qty * $product['base_unit_multiplier'];
                    }
                    
                    if (!empty($product['enable_stock'])) {
                         $this->productUtil->decreaseProductQuantity(
                            $product['product_id'],
                            $product['variation_id'],
                            $input['location_id'],
                            $decrease_qty
                        );
                    }
                }
                
                // Update payment status
                 $this->transactionUtil->updatePaymentStatus($transaction->id, $transaction->final_total);
            }

            DB::commit();

            return [
                'success' => true,
                'message' => 'Sync push successful',
                'transaction_id' => $transaction->id
            ];

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Sync Push Error: " . $e->getMessage() . "\n" . $e->getTraceAsString());
            return [
                'success' => false,
                'message' => 'Server Error: ' . $e->getMessage()
            ];
        }
    }
}
