@extends('layouts.app')
@section('title', 'Integração Marketplace')

@section('content')

<section class="content-header">
    <h1>Integração Marketplace
        <small>Gerencie seus pedidos de marketplaces externos</small>
    </h1>
</section>

<section class="content">
    <div class="box box-primary">
        <div class="box-header with-border">
            <h3 class="box-title">Sincronização</h3>
        </div>
        <div class="box-body">
            <div class="row">
                <div class="col-md-12">
                    @if($settings && $settings->mercadolivre_enabled)
                        <button class="btn btn-warning btn-sync" data-platform="mercadolivre">
                            <i class="fa fa-refresh"></i> Sincronizar Mercado Livre
                        </button>
                    @endif
                    
                    @if($settings && $settings->shopee_enabled)
                        <button class="btn btn-danger btn-sync" data-platform="shopee">
                            <i class="fa fa-refresh"></i> Sincronizar Shopee
                        </button>
                    @endif

                    @if($settings && $settings->amazon_enabled)
                        <button class="btn btn-default btn-sync" data-platform="amazon">
                            <i class="fa fa-refresh"></i> Sincronizar Amazon
                        </button>
                    @endif

                    <button class="btn btn-success btn-sync" data-platform="all">
                        <i class="fa fa-refresh"></i> Sincronizar Todos
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="box box-solid">
        <div class="box-header with-border">
            <h3 class="box-title">Pedidos Importados</h3>
        </div>
        <div class="box-body">
            <div class="table-responsive">
                <table class="table table-bordered table-striped" id="marketplace_orders_table" style="width: 100%;">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Data</th>
                            <th>Plataforma</th>
                            <th>ID Externo</th>
                            <th>Total</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
</section>

@endsection

@section('javascript')
<script>
    $(document).ready(function(){
        var marketplace_orders_table = $('#marketplace_orders_table').DataTable({
            processing: true,
            serverSide: true,
            ajax: '/marketplace-integration',
            columns: [
                {data: 'id', name: 'id'},
                {data: 'transaction_date', name: 'transaction_date'},
                {data: 'ecommerce_platform', name: 'ecommerce_platform'},
                {data: 'ecommerce_external_id', name: 'ecommerce_external_id'},
                {data: 'final_total', name: 'final_total'},
                {data: 'status', name: 'status'}
            ]
        });

        $('.btn-sync').click(function(){
            var platform = $(this).data('platform');
            var btn = $(this);
            // Check if button plugin is available, otherwise manage state manually
            if (typeof btn.button === 'function') {
                btn.button('loading');
            } else {
                btn.prop('disabled', true);
                btn.data('original-text', btn.html());
                btn.html('<i class="fa fa-spinner fa-spin"></i> Sincronizando...');
            }
            
            $.ajax({
                url: '/marketplace-integration/sync',
                type: 'POST',
                data: {platform: platform},
                success: function(result){
                    if(result.success == true){
                        toastr.success(result.msg);
                        marketplace_orders_table.ajax.reload();
                    } else {
                        toastr.error(result.msg);
                    }
                    if (typeof btn.button === 'function') {
                        btn.button('reset');
                    } else {
                        btn.prop('disabled', false);
                        btn.html(btn.data('original-text'));
                    }
                },
                error: function(){
                    toastr.error('Erro ao sincronizar');
                    if (typeof btn.button === 'function') {
                        btn.button('reset');
                    } else {
                        btn.prop('disabled', false);
                        btn.html(btn.data('original-text'));
                    }
                }
            });
        });
    });
</script>
@endsection
