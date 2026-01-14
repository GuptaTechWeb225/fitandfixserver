@php use Illuminate\Support\Str; @endphp
@extends('layouts.back-end.app')

@section('title', translate('branch_stocks'))

@section('content')
<div class="content container-fluid">
    <div class="mb-4">
        <h2 class="h1 mb-0 text-capitalize d-flex align-items-center gap-2">
            <img src="{{dynamicAsset(path: 'public/assets/back-end/img/add-new-seller.png')}}" alt="">
            {{translate('branch_Stocks')}}
            <span class="badge badge-soft-dark radius-50 fz-12">{{ $branches->total() }}</span>
        </h2>
    </div>
    <div class="card mb-3">
        <div class="card-body">
            <form action="{{ url()->current() }}" method="GET">
                <div class="row g-3 align-items-end">
                    <div class="col-md-4">
                        <label class="form-label">{{ translate('Branch') }}</label>
                        <select name="branch_id" class="form-control">
                            <option value="">{{ translate('All') }}</option>
                            @foreach($branchList as $id => $name)
                            <option value="{{ $id }}" {{ request('branch_id') == $id ? 'selected' : '' }}>{{ $name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">{{ translate('Product') }}</label>
                        <select name="product_id" class="form-control">
                            <option value="">{{ translate('All') }}</option>
                            @foreach($productList as $id => $name)
                            <option value="{{ $id }}" {{ request('product_id') == $id ? 'selected' : '' }}>{{ $name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">{{ translate('Attribute') }}</label>
                        <input type="text" name="attribute" class="form-control" value="{{ request('attribute') }}">
                    </div>

                    <div class="col-md-12 d-flex justify-content-end gap-4">
                        <button type="submit" class="btn btn--primary"> <i class="tio-filter-list"></i> {{ translate('Filter') }}
                        </button>
                        <a href="{{ url()->current() }}" class="btn btn-secondary">{{ translate('Reset') }}</a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="row mt-4">
        <div class="col-md-12">
            <div class="card">
                <div class="px-3 py-4">
                    <div class="d-flex justify-content-between gap-10 flex-wrap align-items-center">
                        <div class="">
                            <form action="{{ url()->current() }}" method="GET">
                                <div class="input-group input-group-merge input-group-custom width-500px">
                                    <div class="input-group-prepend">
                                        <div class="input-group-text">
                                            <i class="tio-search"></i>
                                        </div>
                                    </div>
                                    <input id="datatableSearch_" type="search" name="searchValue" class="form-control"
                                        placeholder="{{translate('search_by_branch_name_or_product_name')}}" aria-label="Search orders" value="{{ request('searchValue') }}">
                                    <button type="submit" class="btn btn--primary">{{translate('search')}}</button>
                                </div>
                            </form>
                        </div>
                        <div class="d-flex justify-content-end gap-2">
                            <div class="dropdown">
                                <a type="button" class="btn btn-outline--primary text-nowrap btn-block"
                                    href="{{ route('admin.branch.export', request()->only(['searchValue', 'branch_id', 'product_id', 'attribute'])) }}">
                                    <img width="14" src="{{dynamicAsset(path: 'public/assets/back-end/img/excel.png')}}" class="excel" alt="">
                                    <span class="ps-2">{{ translate('export') }}</span>
                                </a>

                            </div>
                            <!--  <a href="{{route('admin.branch.add')}}" type="button" class="btn btn--primary text-nowrap">
                                    <i class="tio-add"></i>
                                    {{translate('add_New_Branch')}}
                                </a> -->
                        </div>
                    </div>
                </div>
                <div class="table-responsive">
                    <table
                        style="text-align: {{Session::get('direction') === "rtl" ? 'right' : 'left'}};"
                        class="table table-hover table-borderless table-thead-bordered table-nowrap table-align-middle card-table w-100">
                        <thead class="thead-light thead-50 text-capitalize">
                            <tr>
                                <th class="text-center">{{translate('SL')}}</th>

                                <th>{{translate('branch_name')}}</th>
                                <th>{{translate('product_name')}}</th>
                                <th>{{translate('variation')}}</th>

                                <th class="text-center">{{translate('Current_stock')}}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($branches as $key => $stock)
                            <tr>
                                <td class="text-center">{{ $key + 1 + ($branches->currentPage() - 1) * $branches->perPage() }}</td>
                                <td>{{ $stock->branch->branch_name ?? translate('N/A') }}</td>
                                <td>{{ $stock->product->name ?? translate('N/A') }}</td>
                                <td>
                                    @if($stock->variation_type)
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="badge badge-soft-primary">{{ $stock->variation_type }}</span>
                                            @if($stock->variation_key)
                                                <small class="text-muted">
                                                    ({{ Str::replace('|', ' • ', Str::replace(':', ' : ', $stock->variation_key)) }})
                                                </small>
                                            @endif
                                        </div>
                                    @else
                                        <span class="badge badge-soft-dark"></span>
                                    @endif
                                </td>                                <td class="text-center">{{ $stock->total_stock }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="text-center">{{ translate('No data available') }}</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="table-responsive mt-4">
                    <div class="px-4 d-flex justify-content-center justify-content-md-end">
                        {!! $branches->links() !!}
                    </div>
                </div>
                @if(count($branches)==0)
                @include('layouts.back-end._empty-state',['text'=>'no_data_found'],['image'=>'default'])
                @endif
            </div>
        </div>
    </div>
</div>
@endsection