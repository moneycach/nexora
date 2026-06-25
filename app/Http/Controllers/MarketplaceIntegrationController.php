<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\EcommerceSetting;
use App\Services\Ecommerce\MercadoLivreService;
use App\Services\Ecommerce\ShopeeService;
use App\Services\Ecommerce\AmazonService;
use App\Models\Transaction;
use App\Models\BusinessLocation;
use App\Models\Contact;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use Yajra\DataTables\Facades\DataTables;

class MarketplaceIntegrationController extends Controller
{
    public function index()
    {
        $business_id = request()->session()->get('user.business_id');
        
        $settings = EcommerceSetting::where('business_id', $business_id)->first();
        
        if (request()->ajax()) {
            $transactions = Transaction::where('business_id', $business_id)
                ->whereNotNull('ecommerce_platform')
                ->select(['id', 'transaction_date', 'invoice_no', 'final_total', 'status', 'ecommerce_platform', 'ecommerce_external_id']);
                
            return DataTables::of($transactions)
                ->editColumn('transaction_date', function ($row) {
                    return \Carbon\Carbon::parse($row->transaction_date)->format('d/m/Y H:i');
                })
                ->editColumn('final_total', function ($row) {
                    return 'R$ ' . number_format($row->final_total, 2, ',', '.');
                })
                ->editColumn('status', function ($row) {
                    return '<span class="label ' . ($row->status == 'final' ? 'label-success' : 'label-warning') . '">' . ucfirst($row->status) . '</span>';
                })
                ->rawColumns(['status'])
                ->make(true);
        }

        return view('marketplace_integration.index', compact('settings'));
    }

    public function sync(Request $request)
    {
        $business_id = request()->session()->get('user.business_id');
        $settings = EcommerceSetting::where('business_id', $business_id)->first();

        if (!$settings || !$settings->is_active) {
            return response()->json(['success' => false, 'msg' => 'E-commerce module not active']);
        }

        $platform = $request->input('platform'); // 'mercadolivre', 'shopee', 'amazon' or 'all'
        
        $results = [];

        try {
            DB::beginTransaction();
            
            if ($platform == 'mercadolivre' || $platform == 'all') {
                if ($settings->mercadolivre_enabled) {
                    $service = new MercadoLivreService($settings->mercadolivre_credentials);
                    $orders = $service->getOrders(); 
                    $results['mercadolivre'] = $this->processOrders($business_id, 'mercadolivre', $orders);
                }
            }
            
            if ($platform == 'shopee' || $platform == 'all') {
                if ($settings->shopee_enabled) {
                    $service = new ShopeeService($settings->shopee_credentials);
                    $orders = $service->getOrders(); 
                    $results['shopee'] = $this->processOrders($business_id, 'shopee', $orders);
                }
            }

            if ($platform == 'amazon' || $platform == 'all') {
                if ($settings->amazon_enabled) {
                    $service = new AmazonService($settings->amazon_credentials);
                    $orders = $service->getOrders(); 
                    $results['amazon'] = $this->processOrders($business_id, 'amazon', $orders);
                }
            }

            DB::commit();
            return response()->json(['success' => true, 'msg' => 'Sync completed', 'results' => $results]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Marketplace sync error: " . $e->getMessage());
            return response()->json(['success' => false, 'msg' => 'Error during sync: ' . $e->getMessage()]);
        }
    }

    private function processOrders($business_id, $platform, $orders)
    {
        $count = 0;
        $location = BusinessLocation::where('business_id', $business_id)->first(); // Default location
        
        if (!$location) {
            Log::error("No business location found for business ID: {$business_id}");
            return 0;
        }

        $contact = Contact::where('business_id', $business_id)->where('type', 'customer')->first(); // Default customer

        if (!$contact) {
            // Ensure a city exists
            $city = \App\Models\City::first();
            if (!$city) {
                $city = \App\Models\City::create(['nome' => 'Indefinida', 'uf' => 'XX', 'codigo' => '0000000']);
            }

            // Create dummy customer if none exists
             $contact = Contact::create([
                'business_id' => $business_id,
                'type' => 'customer',
                'name' => 'Cliente Marketplace',
                'created_by' => auth()->user()->id,
                'city_id' => $city->id,
                'mobile' => '0000000000'
            ]);
        }

        foreach ($orders as $order) {
            // Check if already exists
            $exists = Transaction::where('business_id', $business_id)
                ->where('ecommerce_platform', $platform)
                ->where('ecommerce_external_id', $order['id'])
                ->exists();

            if ($exists) {
                continue;
            }

            // Create Transaction
            Transaction::create([
                'business_id' => $business_id,
                'location_id' => $location->id,
                'type' => 'sell',
                'status' => ($order['status'] ?? 'pending') == 'paid' ? 'final' : 'draft',
                'contact_id' => $contact->id,
                'transaction_date' => Carbon::now(),
                'total_before_tax' => $order['total'] ?? 0,
                'final_total' => $order['total'] ?? 0,
                'ecommerce_platform' => $platform,
                'ecommerce_external_id' => $order['id'],
                'created_by' => auth()->user()->id,
                'invoice_no' => $order['id'], // Use external ID as invoice number for now
                'payment_status' => ($order['status'] ?? 'pending') == 'paid' ? 'paid' : 'due'
            ]);
            $count++;
        }
        return $count;
    }
}
