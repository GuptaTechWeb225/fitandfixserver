<?php

namespace App\Http\Controllers\Admin\Branch;

use App\Contracts\Repositories\DeliveryManRepositoryInterface;
use App\Contracts\Repositories\DeliveryZipCodeRepositoryInterface;
use App\Contracts\Repositories\OrderRepositoryInterface;
use App\Contracts\Repositories\OrderTransactionRepositoryInterface;
use App\Contracts\Repositories\ProductRepositoryInterface;
use App\Contracts\Repositories\ReviewRepositoryInterface;
use App\Contracts\Repositories\ShippingAddressRepositoryInterface;
use App\Contracts\Repositories\ShopRepositoryInterface;
use App\Contracts\Repositories\StockClearanceProductRepositoryInterface;
use App\Contracts\Repositories\StockClearanceSetupRepositoryInterface;
use App\Contracts\Repositories\VendorRepositoryInterface;
use App\Contracts\Repositories\BranchRepositoryInterface;
use App\Contracts\Repositories\VendorWalletRepositoryInterface;
use App\Contracts\Repositories\WithdrawRequestRepositoryInterface;
use App\Contracts\Repositories\DeliveryAreaRepositoryInterface;
use App\Contracts\Repositories\ShippingMethodAreaRepositoryInterface;
use App\Contracts\Repositories\TranslationRepositoryInterface;
use App\Enums\ExportFileNames\Admin\Branch as BranchExport;
use App\Enums\ViewPaths\Admin\Branch;
use App\Enums\WebConfigKey;
use App\Events\VendorRegistrationEvent;
use App\Events\WithdrawStatusUpdateEvent;
use App\Exports\VendorListExport;
use App\Exports\BranchListExport;
use App\Exports\VendorWithdrawRequest;
use App\Exports\VendorOrderListExport;
use App\Http\Controllers\BaseController;
use App\Http\Requests\Admin\BranchAddRequest;
use App\Http\Requests\Admin\BranchUpdateRequest;
use App\Http\Requests\Admin\ManagerAddRequest;
use App\Http\Requests\Admin\ManagerUpdateRequest;
use App\Services\ShopService;
use App\Services\BranchService;
use App\Traits\CommonTrait;
use App\Traits\EmailTemplateTrait;
use App\Traits\PaginatorTrait;
use App\Traits\PushNotificationTrait;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use App\Models\ShippingMethodArea;
use App\Models\ManageBranchProductStock;
use Illuminate\Support\Facades\DB;
use App\Models\Admin;
use App\Models\State;
use App\Models\Branch as BranchModel;



class BranchController extends BaseController
{
    use PaginatorTrait;
    use CommonTrait;
    use PushNotificationTrait;
    use EmailTemplateTrait;

    public function __construct(
        private readonly VendorRepositoryInterface              $vendorRepo,
        private readonly BranchRepositoryInterface              $branchRepo,
        private readonly BranchService                          $branchService,
        private readonly DeliveryAreaRepositoryInterface        $deliveryAreaRepo,
        private readonly ShippingMethodAreaRepositoryInterface  $shippingMethodAreaRepo,
        private readonly TranslationRepositoryInterface     $translationRepo,

    ) {}

    /**
     * @param Request|null $request
     * @param string|null $type
     * @return View
     * Index function is the starting point of a controller
     */
    public function index(Request|null $request, string $type = null): View
    {
        return $this->getListView($request);
    }

    public function getListView(Request $request): View
    {
        $current_date = date('Y-m-d');
        $branches = $this->branchRepo->getListWhere(
            orderBy: ['id' => 'desc'],
            searchValue: $request['searchValue'],
            relations: ['manager', 'translations'],
            dataLimit: getWebConfig(name: WebConfigKey::PAGINATION_LIMIT)
        );
        foreach ($branches as $branch) {
            $branch->shipping_method_areas = $branch->getShippingMethodsAreas();
            $branch->delivery_restrictions = $branch->getDeliveryRestriction();
        }

        return view(Branch::LIST[VIEW], compact('branches', 'current_date'));
    }


    public function getAddView(Request $request): View
    {
        $aShippingMethodArea = $this->shippingMethodAreaRepo->getListWhere(
            orderBy: ['id' => 'desc'],
            filters: ['status' => 1],
            dataLimit: 'all'
        );
        $aDeliveryRestriction = $this->deliveryAreaRepo->getListWhere(
            orderBy: ['id' => 'desc'],
            filters: ['status' => 1],
            dataLimit: 'all'
        );
        $aUniqueCities = ShippingMethodArea::with('city')
            ->get()
            ->unique('city_id')
            ->map(function ($item) {
                return [
                    'city_id' => $item->city->id,
                    'city_name' => $item->city->name,
                ];
            });

        $admins = Admin::where('admin_role_id', 2)->where('status', 1)->get();

        $states = State::all();

        return view(Branch::ADD[VIEW], compact('aShippingMethodArea', 'aDeliveryRestriction', 'aUniqueCities', 'admins', 'states'));
    }

    public function assignManager(Request $request, $seller_id): View
    {
        $seller     = $this->branchRepo->getFirstWhere(params: ['id' => $seller_id]);
        $managers   = $this->branchRepo->getManager(params: ['branch_id' => $seller_id]);
        $AdminData   = $this->branchRepo->getAdminData(params: ['branch_id' => $seller_id]);
        return view(Branch::ASSIGN_MANAGER[VIEW], compact('seller', 'managers', 'AdminData'));
    }

    public function addManager(ManagerAddRequest $request, $seller_id): JsonResponse
    {
        $this->branchRepo->addManager(data: $this->branchService->getAddManager($request));
        $this->branchRepo->addToAdmin(data: $this->branchService->getAddDataToLogin($request));
        return response()->json(['message' => translate('Manager_added_successfully')]);
    }
    public function updateManager(ManagerUpdateRequest $request, $seller_id): JsonResponse
    {
        $this->branchRepo->updateManager(id: $request['branch_id'], data: $this->branchService->getUpdateManager($request));
        /* $this->branchRepo->addToAdmin(data: $this->branchService->getAddDataToLogin($request));*/
        return response()->json(['message' => translate('Manager_updated_successfully')]);
    }

    public function add(BranchAddRequest $request, $seller_id = 0): JsonResponse
    {

        $branch = $this->branchRepo->add(data: $this->branchService->getAddData($request));
        $id = $branch->id;
        $this->translationRepo->add(
            request: $request,
            model: BranchModel::class,
            id: $id
        );
        return response()->json(['message' => translate('Branch_added_successfully')]);
    }

    public function updateStatus(Request $request): RedirectResponse
    {
        $vendor = $this->branchRepo->getFirstWhere(params: ['id' => $request['id']]);
        $this->branchRepo->update(id: $request['id'], data: ['status' => $request['status']]);
        if ($request['status'] == "active") {
            Toastr::success(translate('branch_has_been_approved_successfully'));
        } else if ($request['status'] == "inactive") {
            Toastr::info(translate('branch_has_been_rejected_successfully'));
        } else if ($request['status'] == "suspended") {
            $this->branchRepo->update(id: $request['id'], data: ['auth_token' => Str::random(80)]);
            Toastr::info(translate('branch_has_been_suspended_successfully'));
        }

        return back();
    }

    public function exportList(Request $request): BinaryFileResponse
    {
        $vendors = $this->branchRepo->getListWhere(
            orderBy: ['id' => 'desc'],
            searchValue: $request['searchValue'],
            relations: [],
            dataLimit: 'all'
        );

        $active = $vendors->where('status', 'active')->count();
        $inactive = $vendors->where('status', '!=', 'active')->count();
        $data = [
            'vendors' => $vendors,
            'search' => $request['searchValue'],
            'active' => $active,
            'inactive' => $inactive,
        ];
        return Excel::download(new BranchListExport($data), BranchExport::EXPORT_XLSX);
    }

    public function getView(Request $request, $id, $tab = null): View|RedirectResponse
    {
        $seller = $this->branchRepo->getFirstWhere(
            params: ['id' => $id],
            relations: []
        );

        if (!$seller) {
            return redirect()->route('admin.branch.branch-list');
        }


        if (!isset($seller)) {
            Toastr::error(translate('vendor_not_found_It_may_be_deleted'));
            return back();
        }

        if ($tab == 'order') {
            return $this->getOrderListTabView(request: $request, seller: $seller);
        } else if ($tab == 'product') {
            return $this->getProductListTabView(request: $request, seller: $seller);
        } else if ($tab == 'setting') {
            return $this->getSettingListTabView(request: $request, seller: $seller, id: $id);
        } else if ($tab == 'transaction') {
            return $this->getTransactionListTabView(request: $request, seller: $seller);
        } else if ($tab == 'review') {
            return $this->getReviewListTabView(request: $request, seller: $seller);
        } else if ($tab == 'clearance_sale') {
            return $this->getClearanceSaleTabView(request: $request, seller: $seller);
        }

        return view(Branch::VIEW[VIEW], [
            'seller' => $seller,
            'current_date' => date('Y-m-d'),
        ]);
    }

    //update branch
    public function getUpdateView($id): View
    {
        $aShippingMethodArea = $this->shippingMethodAreaRepo->getListWhere(
            orderBy: ['id' => 'desc'],
            filters: ['status' => 1],
            dataLimit: 'all'
        );
        $aDeliveryRestriction = $this->deliveryAreaRepo->getListWhere(
            orderBy: ['id' => 'desc'],
            filters: ['status' => 1],
            dataLimit: 'all'
        );
        $aBranchDetails = $this->branchRepo->getFirstWhere(
            params: ['id' => $id],
            relations: ['translations']
        );

        $shipping_methods_area = isset($aBranchDetails['shipping_methods_area'])
            ? explode(',', $aBranchDetails['shipping_methods_area'])
            : [];
        $delivery_restriction = isset($aBranchDetails['delivery_restriction'])
            ? explode(',', $aBranchDetails['delivery_restriction'])
            : [];
        $aUniqueCities = ShippingMethodArea::with('city')
            ->get()
            ->unique('city_id')
            ->map(function ($item) {
                return [
                    'city_id' => $item->city->id,
                    'city_name' => $item->city->name,
                ];
            });
        $states = State::all();

        $admins = Admin::where('admin_role_id', 2)->where('status', 1)->get();

        return view(Branch::UPDATE[VIEW], compact('aBranchDetails', 'aShippingMethodArea', 'aDeliveryRestriction', 'shipping_methods_area', 'delivery_restriction', 'aUniqueCities', 'admins', 'states'));
    }

    public function update(BranchUpdateRequest $request, BranchService $branchService): JsonResponse
    {
        $aBranchDetails = $this->branchRepo->getFirstWhere(params: ['id' => $request['id']]);
        if (!$aBranchDetails) {
            return response()->json(['message' => translate('Branch not found')]);
        }
        $this->branchRepo->update(id: $request['id'], data: $this->branchService->getAddData($request));
        $id = $request['id'];
        $this->translationRepo->update(
            request: $request,
            model: BranchModel::class,
            id: $id
        );

        return response()->json(['message' => translate('Branch_updated_successfully')]);
    }

    public function fGetCitiesArea(Request $request): JsonResponse
    {
        $success = 1;
        $iCityId = $request->input('iCityId');
        $aCitiesArea = ShippingMethodArea::where('city_id', $iCityId)
            ->select('id', 'area as name')
            ->get();

        return response()->json([
            'success' => $success,
            'data' => $aCitiesArea
        ], 200);
    }

    public function fGetBranchesStockList(Request $request): view
    {
        $searchValue = $request->input('searchValue', '');
        $branchFilter = $request->input('branch_id', '');
        $productFilter = $request->input('product_id', '');
        $attributeFilter = $request->input('attribute', '');

        $branches = ManageBranchProductStock::with(['branch', 'product'])
            ->select(
                'branch_id',
                'product_id',
                'variation_type',
                'variation_key',
                'attributes',
                DB::raw('SUM(current_stock) as total_stock')
            )
            ->whereHas('product', fn($q) => $q->where('product_type', 'physical'))
            ->when($searchValue, fn($q) => $q->whereHas('branch', fn($b) => $b->where('branch_name', 'LIKE', "%$searchValue%"))
                ->orWhereHas('product', fn($p) => $p->where('name', 'LIKE', "%$searchValue%")))
            ->when($branchFilter, fn($q) => $q->where('branch_id', $branchFilter))
            ->when($productFilter, fn($q) => $q->where('product_id', $productFilter))
            ->when($attributeFilter, fn($q) => $q->where('variation_type', 'LIKE', "%$attributeFilter%")
                ->orWhere('variation_key', 'LIKE', "%$attributeFilter%"))
            ->groupBy('branch_id', 'product_id', 'variation_type', 'variation_key', 'attributes')
            ->paginate(10);

        $branchList = BranchModel::pluck('branch_name', 'id');
        $productList = \App\Models\Product::where('product_type', 'physical')
            ->pluck('name', 'id');

        return view(Branch::BRANCH_STOCK_LIST[VIEW], compact('branches', 'branchList', 'productList'));
    }


    public function deleteBranch($id)
    {
        $branch = $this->branchRepo->getFirstWhere(params: ['id' => $id]);

        if ($branch) {
            $this->branchRepo->delete(['id' => $id]);
            $this->translationRepo->delete(
                model: BranchModel::class,
                id: $id
            );
            Toastr::success(translate('Branch_deleted_successfully'));
        } else {
            Toastr::error(translate('Branch_not_found'));
        }

        return back();
    }
}
