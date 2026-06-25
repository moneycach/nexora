<div class="pos-tab-content">
	<div class="row">
    <?php if(!empty($modules)): ?>
    <h4><?php echo app('translator')->get('lang_v1.enable_disable_modules'); ?></h4>
    <?php $__currentLoopData = $modules; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $v): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
    <?php if(!in_array($v['name'], $not_in_package)): ?>
    <div class="col-sm-4">
      <div class="form-group">
        <div class="checkbox">
          <br>
          <label>
            <?php echo Form::checkbox('enabled_modules[]', $k,  in_array($k, $enabled_modules), 
            ['class' => 'input-icheck']); ?> <?php echo e($v['name'], false); ?>

          </label>
          <?php if(!empty($v['tooltip'])): ?> <?php
            if(session('business.enable_tooltip')){
                echo '<i class="fa fa-info-circle text-info hover-q no-print " aria-hidden="true" 
                data-container="body" data-toggle="popover" data-placement="auto bottom" 
                data-content="' . $v['tooltip'] . '" data-html="true" data-trigger="hover"></i>';
            }
            ?> <?php endif; ?>
        </div>
      </div>
    </div>
    <?php endif; ?>

    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    <?php endif; ?>
  </div>
  
  <?php
    $delivery_module_available = !in_array('Delivery', $not_in_package); // Check name case sensitivity
    // Note: $not_in_package contains names like 'Delivery', not keys 'delivery'.
    // ModuleUtil defines 'delivery' => ['name' => 'Delivery']
  ?>

  <?php if($delivery_module_available): ?>
  <div class="row" id="delivery_configuration" <?php echo !in_array('delivery', $enabled_modules) ? 'style="display: none;"' : ''; ?>>
    <div class="col-xs-12">
        <hr>
        <div class="box box-solid">
            <div class="box-header">
                <h3 class="box-title">Configurações de Delivery</h3>
            </div>
            <div class="box-body">
                <div class="col-sm-12">
                    <div class="form-group">
                        <label>
                            <?php echo Form::checkbox('delivery_is_active', 1, $delivery_setting->is_active ?? false, ['class' => 'input-icheck']); ?> 
                            Ativar Integrações de Delivery
                        </label>
                    </div>
                </div>

                <div class="col-sm-6">
                    <h4>iFood</h4>
                    <div class="form-group">
                        <label>
                            <?php echo Form::checkbox('ifood_enabled', 1, $delivery_setting->ifood_enabled ?? false, ['class' => 'input-icheck']); ?> 
                            Habilitar iFood
                        </label>
                    </div>
                    <div class="form-group">
                        <?php echo Form::label('ifood_merchant_id', 'Merchant ID:'); ?>

                        <?php echo Form::text('ifood_merchant_id', $delivery_setting->ifood_credentials['merchant_id'] ?? '', ['class' => 'form-control']); ?>

                    </div>
                    <div class="form-group">
                        <?php echo Form::label('ifood_client_id', 'Client ID:'); ?>

                        <?php echo Form::text('ifood_client_id', $delivery_setting->ifood_credentials['client_id'] ?? '', ['class' => 'form-control']); ?>

                    </div>
                    <div class="form-group">
                        <?php echo Form::label('ifood_client_secret', 'Client Secret:'); ?>

                        <?php echo Form::text('ifood_client_secret', $delivery_setting->ifood_credentials['client_secret'] ?? '', ['class' => 'form-control']); ?>

                    </div>
                </div>

                <div class="col-sm-6">
                    <h4>Zé Delivery</h4>
                    <div class="form-group">
                        <label>
                            <?php echo Form::checkbox('ze_delivery_enabled', 1, $delivery_setting->ze_delivery_enabled ?? false, ['class' => 'input-icheck']); ?> 
                            Habilitar Zé Delivery
                        </label>
                    </div>
                    <div class="form-group">
                        <?php echo Form::label('ze_delivery_store_id', 'Store ID:'); ?>

                        <?php echo Form::text('ze_delivery_store_id', $delivery_setting->ze_delivery_credentials['store_id'] ?? '', ['class' => 'form-control']); ?>

                    </div>
                    <div class="form-group">
                        <?php echo Form::label('ze_delivery_client_id', 'Client ID:'); ?>

                        <?php echo Form::text('ze_delivery_client_id', $delivery_setting->ze_delivery_credentials['client_id'] ?? '', ['class' => 'form-control']); ?>

                    </div>
                    <div class="form-group">
                        <?php echo Form::label('ze_delivery_client_secret', 'Client Secret:'); ?>

                        <?php echo Form::text('ze_delivery_client_secret', $delivery_setting->ze_delivery_credentials['client_secret'] ?? '', ['class' => 'form-control']); ?>

                    </div>
                </div>
            </div>
        </div>
    </div>
  </div>
  <?php endif; ?>

  <?php
    $ecommerce_module_available = !in_array('Ecommerce', $not_in_package);
  ?>

  <?php if($ecommerce_module_available): ?>
  <div class="row" id="ecommerce_configuration" <?php echo !in_array('ecommerce', $enabled_modules) ? 'style="display: none;"' : ''; ?>>
    <div class="col-xs-12">
        <hr>
        <div class="box box-solid">
            <div class="box-header">
                <h3 class="box-title">Configurações de E-commerce</h3>
            </div>
            <div class="box-body">
                <div class="col-sm-12">
                    <div class="form-group">
                        <label>
                            <?php echo Form::checkbox('ecommerce_is_active', 1, $ecommerce_setting->is_active ?? false, ['class' => 'input-icheck']); ?> 
                            Ativar Integrações de E-commerce
                        </label>
                    </div>
                </div>

                <div class="col-sm-4">
                    <h4>Mercado Livre</h4>
                    <div class="form-group">
                        <label>
                            <?php echo Form::checkbox('mercadolivre_enabled', 1, $ecommerce_setting->mercadolivre_enabled ?? false, ['class' => 'input-icheck']); ?> 
                            Habilitar Mercado Livre
                        </label>
                    </div>
                    <div class="form-group">
                        <?php echo Form::label('mercadolivre_client_id', 'Client ID:'); ?>

                        <?php echo Form::text('mercadolivre_client_id', $ecommerce_setting->mercadolivre_credentials['client_id'] ?? '', ['class' => 'form-control']); ?>

                    </div>
                    <div class="form-group">
                        <?php echo Form::label('mercadolivre_client_secret', 'Client Secret:'); ?>

                        <?php echo Form::text('mercadolivre_client_secret', $ecommerce_setting->mercadolivre_credentials['client_secret'] ?? '', ['class' => 'form-control']); ?>

                    </div>
                </div>

                <div class="col-sm-4">
                    <h4>Shopee</h4>
                    <div class="form-group">
                        <label>
                            <?php echo Form::checkbox('shopee_enabled', 1, $ecommerce_setting->shopee_enabled ?? false, ['class' => 'input-icheck']); ?> 
                            Habilitar Shopee
                        </label>
                    </div>
                    <div class="form-group">
                        <?php echo Form::label('shopee_partner_id', 'Partner ID:'); ?>

                        <?php echo Form::text('shopee_partner_id', $ecommerce_setting->shopee_credentials['partner_id'] ?? '', ['class' => 'form-control']); ?>

                    </div>
                    <div class="form-group">
                        <?php echo Form::label('shopee_partner_key', 'Partner Key:'); ?>

                        <?php echo Form::text('shopee_partner_key', $ecommerce_setting->shopee_credentials['partner_key'] ?? '', ['class' => 'form-control']); ?>

                    </div>
                    <div class="form-group">
                        <?php echo Form::label('shopee_shop_id', 'Shop ID:'); ?>

                        <?php echo Form::text('shopee_shop_id', $ecommerce_setting->shopee_credentials['shop_id'] ?? '', ['class' => 'form-control']); ?>

                    </div>
                </div>

                <div class="col-sm-4">
                    <h4>Amazon</h4>
                    <div class="form-group">
                        <label>
                            <?php echo Form::checkbox('amazon_enabled', 1, $ecommerce_setting->amazon_enabled ?? false, ['class' => 'input-icheck']); ?> 
                            Habilitar Amazon
                        </label>
                    </div>
                    <div class="form-group">
                        <?php echo Form::label('amazon_seller_id', 'Seller ID:'); ?>

                        <?php echo Form::text('amazon_seller_id', $ecommerce_setting->amazon_credentials['seller_id'] ?? '', ['class' => 'form-control']); ?>

                    </div>
                    <div class="form-group">
                        <?php echo Form::label('amazon_access_key', 'Access Key:'); ?>

                        <?php echo Form::text('amazon_access_key', $ecommerce_setting->amazon_credentials['access_key'] ?? '', ['class' => 'form-control']); ?>

                    </div>
                    <div class="form-group">
                        <?php echo Form::label('amazon_secret_key', 'Secret Key:'); ?>

                        <?php echo Form::text('amazon_secret_key', $ecommerce_setting->amazon_credentials['secret_key'] ?? '', ['class' => 'form-control']); ?>

                    </div>
                    <div class="form-group">
                        <?php echo Form::label('amazon_region', 'Region:'); ?>

                        <?php echo Form::text('amazon_region', $ecommerce_setting->amazon_credentials['region'] ?? 'us-east-1', ['class' => 'form-control']); ?>

                    </div>
                </div>
            </div>
        </div>
    </div>
  </div>
  <?php endif; ?>

  <div class="row">

    <h4>Módulos não inclusos neste plano</h4>
    <?php $__currentLoopData = $not_in_package; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $v): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
    <div class="col-sm-4">
      <div class="form-group">
        <div class="">
          <br>
          <label>
            <?php echo e($v, false); ?>

          </label>
        </div>
      </div>
    </div>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
  </div>
</div>
<script>
    $(document).ready(function(){
        $('input[name="enabled_modules[]"][value="delivery"]').on('ifChanged', function(event){
            if(event.target.checked){
                $('#delivery_configuration').slideDown();
            } else {
                $('#delivery_configuration').slideUp();
            }
        });

        $('input[name="enabled_modules[]"][value="ecommerce"]').on('ifChanged', function(event){
            if(event.target.checked){
                $('#ecommerce_configuration').slideDown();
            } else {
                $('#ecommerce_configuration').slideUp();
            }
        });
    });
</script>
<?php /**PATH C:\Users\Administrator\Desktop\Nova pasta\Nexora-new-erro 500\Nexora\resources\views/business/partials/settings_modules.blade.php ENDPATH**/ ?>