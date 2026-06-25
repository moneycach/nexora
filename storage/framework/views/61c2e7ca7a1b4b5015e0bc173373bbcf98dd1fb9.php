<div class="modal fade" id="mobile_sync_modal" tabindex="-1" role="dialog" aria-labelledby="mobileSyncModalLabel">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title" id="mobileSyncModalLabel">Sincronizar com Aplicativo Móvel</h4>
            </div>
            <div class="modal-body text-center">
                <p>Escaneie o QR Code abaixo com o aplicativo Nexora no seu celular para fazer login automaticamente.</p>
                
                <div id="mobile_sync_qr_code" style="margin: 20px auto; width: 200px; height: 200px; background: #f0f0f0; display: flex; align-items: center; justify-content: center;">
                    <i class="fa fa-spinner fa-spin fa-3x"></i>
                </div>

                <div id="mobile_sync_status" class="alert alert-info" style="display: none;">
                    Aguardando leitura...
                </div>
                
                <p class="text-muted"><small>Este código expira em 2 minutos.</small></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Fechar</button>
                <button type="button" class="btn btn-primary" onclick="generateMobileSyncToken()">Gerar Novo Código</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
    var mobileSyncPollInterval;

    function openMobileSyncModal() {
        $('#mobile_sync_modal').modal('show');
        generateMobileSyncToken();
    }

    function generateMobileSyncToken() {
        $('#mobile_sync_qr_code').html('<i class="fa fa-spinner fa-spin fa-3x"></i>');
        $('#mobile_sync_status').hide();
        
        // Clear previous interval if exists
        if (mobileSyncPollInterval) clearInterval(mobileSyncPollInterval);

        $.ajax({
            url: "<?php echo e(route('mobile.sync.generate'), false); ?>",
            type: 'POST',
            dataType: 'json',
            success: function(response) {
                $('#mobile_sync_qr_code').empty();
                new QRCode(document.getElementById("mobile_sync_qr_code"), {
                    text: response.qr_data,
                    width: 200,
                    height: 200
                });
                
                $('#mobile_sync_status').text('Aguardando leitura do código...').removeClass('alert-danger alert-success').addClass('alert-info').show();
                
                // Start polling
                pollMobileSyncStatus(response.token);
            },
            error: function(xhr) {
                console.error(xhr);
                $('#mobile_sync_qr_code').html('<i class="fa fa-exclamation-triangle fa-2x text-danger"></i>');
                $('#mobile_sync_status').text('Erro ao gerar código. Tente novamente.').removeClass('alert-success').addClass('alert-danger').show();
            }
        });
    }

    function pollMobileSyncStatus(token) {
        var attempts = 0;
        var maxAttempts = 60; // 2 minutes (2s interval)

        mobileSyncPollInterval = setInterval(function() {
            attempts++;
            if (attempts > maxAttempts) {
                clearInterval(mobileSyncPollInterval);
                $('#mobile_sync_status').text('Código expirado. Gere um novo.').removeClass('alert-info').addClass('alert-warning');
                return;
            }

            // In a real implementation, we would check a status endpoint
            // Since we don't have a specific status endpoint for the web to check if the token was redeemed,
            // we can assume the mobile app will redeem it.
            // However, usually the web needs to know when to login or refresh.
            // If this is just for mobile login, the web doesn't need to do anything except maybe show a success message if we implement a check.
            
            // For now, let's just simulate or check if we have a way to know.
            // Actually, the requirement says "Escaneie... para fazer login automaticamente".
            // This implies the MOBILE APP logs in. The web session is already active (to generate the code).
            // So the web UI just needs to tell the user "Device Connected" if possible.
            // If we don't have a status endpoint, we can't really know.
            // But let's assume we might want to add one later. 
            // For now, I'll leave the polling empty or just simple log, as the user didn't ask for web-side confirmation of login, 
            // but usually it's good UX.
            
            // Wait, if the user is already logged in on Web, and wants to log in on Mobile,
            // the Web shows the QR. Mobile scans it. Mobile gets token. Mobile sends token to backend. Backend validates and returns auth token to Mobile.
            // The Web interface doesn't strictly NEED to know, unless we want to close the modal automatically.
            
            // Let's add a placeholder for future implementation or just auto-close if we had a check.
            // For now, I won't implement heavy polling to save resources if not explicitly requested,
            // BUT the prompt said "Implementar lógica JS para polling de status no modal Web".
            // So I MUST implement it.
            
            // I need an endpoint to check the status of the token.
            // I don't have one yet. I should create one in MobileSyncController?
            // The token is in `mobile_login_tokens` table. It has a `status` column (pending, redeemed).
            // So I can check that.
            
             $.ajax({
                url: "<?php echo e(route('mobile.sync.status'), false); ?>",
                type: 'GET',
                data: { token: token },
                success: function(response) {
                    if (response.status === 'redeemed') {
                        clearInterval(mobileSyncPollInterval);
                        $('#mobile_sync_status').text('Dispositivo conectado com sucesso!').removeClass('alert-info').addClass('alert-success');
                        setTimeout(function() {
                            $('#mobile_sync_modal').modal('hide');
                        }, 2000);
                    }
                }
            });
            
        }, 2000);
    }
    
    // Stop polling when modal is closed
    $('#mobile_sync_modal').on('hidden.bs.modal', function () {
        if (mobileSyncPollInterval) clearInterval(mobileSyncPollInterval);
    });
</script>
<?php /**PATH C:\Users\Administrator\Desktop\Nova pasta\Nexora-new-erro 500\Nexora\resources\views/layouts/partials/mobile_sync_modal.blade.php ENDPATH**/ ?>