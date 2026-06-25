<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use App\Models\Business;
use App\Models\Currency;
use App\Utils\BusinessUtil;
use App\Utils\TransactionUtil;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;

class MobileController extends Controller
{
    protected $businessUtil;
    protected $transactionUtil;

    public function __construct(BusinessUtil $businessUtil, TransactionUtil $transactionUtil)
    {
        $this->businessUtil = $businessUtil;
        $this->transactionUtil = $transactionUtil;
    }

    public function login(Request $request)
    {
        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        if (Auth::attempt(['username' => $request->username, 'password' => $request->password])) {
            /** @var \App\Models\User $user */
            $user = Auth::user();
            $token = $user->createToken('mobile-app')->plainTextToken;

            return response()->json([
                'success' => true,
                'token' => $token,
                'user' => [
                    'id' => $user->id,
                    'username' => $user->username,
                    'first_name' => $user->first_name,
                    'last_name' => $user->last_name,
                    'business_id' => $user->business_id,
                ]
            ]);
        }

        return response()->json(['success' => false, 'message' => 'Credenciais inválidas'], 401);
    }

    public function dashboard(Request $request)
    {
        $user = $request->user();
        $business_id = $user->business_id;

        // Basic stats logic (mocked or simple query)
        // We can expand this with real data using TransactionUtil
        
        $today = \Carbon\Carbon::today()->format('Y-m-d');
        
        // Example: Get total sales today
        // Assuming transactions table exists and has business_id, type='sell', transaction_date
        $total_sales_today = \App\Models\Transaction::where('business_id', $business_id)
            ->where('type', 'sell')
            ->where('status', 'final')
            ->whereDate('transaction_date', $today)
            ->sum('final_total');

        return response()->json([
            'success' => true,
            'data' => [
                'business_name' => $user->business->name ?? 'Minha Empresa',
                'total_sales_today' => $total_sales_today,
                'user_name' => $user->first_name,
                'date' => $today
            ]
        ]);
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'business_name' => 'required|string|max:255',
            'first_name' => 'required|string|max:255',
            'username' => 'required|string|min:4|max:255|unique:users,username',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:8|max:255',
            'state' => 'required|string|max:255',
            'city' => 'required|string|max:255',
            'zip_code' => 'required|string|max:20',
            'currency_id' => 'nullable|numeric',
            'request_id' => 'required|string|max:100'
        ]);

        $requestId = $validated['request_id'] ?? null;
        if (!empty($requestId)) {
            $cached = Cache::get('mobile_register:' . $requestId);
            if (!empty($cached)) {
                return response()->json($cached);
            }
        }

        try {
            DB::beginTransaction();

            $currencyId = $validated['currency_id'] ?? null;
            if (empty($currencyId)) {
                $currencyId = Currency::query()->value('id');
            }
            if (empty($currencyId)) {
                return response()->json(['success' => false, 'message' => 'Moeda não configurada'], 422);
            }

            $ownerDetails = [
                'surname' => '',
                'first_name' => $validated['first_name'],
                'last_name' => '',
                'username' => $validated['username'],
                'email' => $validated['email'],
                'password' => $validated['password'],
                'language' => config('app.locale')
            ];

            $user = User::create_user($ownerDetails);

            $businessDetails = [
                'name' => $validated['business_name'],
                'start_date' => now()->toDateString(),
                'currency_id' => $currencyId,
                'time_zone' => config('app.timezone'),
                'fy_start_month' => 1,
                'owner_id' => $user->id,
                'enabled_modules' => ['purchases','add_sale','pos_sale','stock_transfers','stock_adjustment', 'expenses', 'cte', 'mdfe', ''],
                'stop_selling_before' => 1,
                'weighing_scale_setting' => 1,
                'certificado' => '',
                'business_logo' => '',
                'alternate_number' => '',
                'website' => ''
            ];

            $business = $this->businessUtil->createNewBusiness($businessDetails);

            $businessLocation = [
                'name' => $validated['business_name'],
                'country' => 'Brasil',
                'state' => $validated['state'],
                'city' => $validated['city'],
                'zip_code' => $validated['zip_code'],
                'landmark' => '',
                'website' => '',
                'mobile' => '',
                'alternate_number' => ''
            ];

            $newLocation = $this->businessUtil->addLocation($business->id, $businessLocation);
            Permission::create(['name' => 'location.' . $newLocation->id]);

            $business = Business::find($business->id);
            $business->date_format = 'd/m/Y';
            $business->start_date = now()->toDateString();
            $business->save();

            $user->business_id = $business->id;
            $user->save();

            $this->businessUtil->newBusinessDefaultResources($business->id, $user->id);

            DB::commit();

            $token = $user->createToken('mobile-app')->plainTextToken;

            $response = [
                'success' => true,
                'token' => $token,
                'user' => [
                    'id' => $user->id,
                    'username' => $user->username,
                    'first_name' => $user->first_name,
                    'last_name' => $user->last_name ?? '',
                    'business_id' => $user->business_id
                ],
                'message' => 'Cadastro realizado com sucesso'
            ];

            if (!empty($requestId)) {
                Cache::put('mobile_register:' . $requestId, $response, now()->addMinutes(10));
            }

            return response()->json($response, 201);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Falha ao cadastrar. Tente novamente.'
            ], 500);
        }
    }
}
