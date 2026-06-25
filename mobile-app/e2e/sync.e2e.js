import { device } from 'detox';

describe('Sync Flow', () => {
  beforeAll(async () => {
    await device.launchApp();
    // Assuming we start logged in or have a helper to log in
  });

  beforeEach(async () => {
    await device.reloadReactNative();
  });

  it('should pull changes from server', async () => {
    await element(by.id('sync_button')).tap();
    await expect(element(by.text('Sincronização concluída'))).toBeVisible();
  });

  it('should push local changes to server', async () => {
    // 1. Create a local transaction (offline)
    await element(by.id('pos_screen_tab')).tap();
    await element(by.id('add_product_1')).tap();
    await element(by.id('checkout_button')).tap();
    await element(by.id('pay_cash')).tap();
    await element(by.id('complete_order')).tap();
    
    // 2. Trigger sync
    await element(by.id('sync_button')).tap();
    
    // 3. Verify it shows success (which now should work with my backend fix)
    await expect(element(by.text('1 transação sincronizada'))).toBeVisible();
  });
});
